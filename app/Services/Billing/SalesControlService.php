<?php

namespace App\Services\Billing;

use App\Models\User;
use App\Services\Billing\Gateways\MidtransSnapLiveAdapter;
use App\Services\Identity\AuditLogger;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/** Persistent kill switch for new sales only. It never approves the merchant or edits deployment keys. */
final class SalesControlService
{
    private function table() { return DB::table('billing.sales_control')->where('id',1); }

    private function fingerprint(): string
    {
        return hash_hmac('sha256',json_encode([
            config('app.url'),config('pharmasis_billing.payment.midtrans.server_key'),
            config('pharmasis_billing.payment.midtrans.client_key'),config('pharmasis_billing.payment.midtrans.signature_secret_key'),
            config('pharmasis_billing.live_packages'),
        ],JSON_THROW_ON_ERROR),(string)config('app.key'));
    }

    public function attested(): bool
    {
        try {
            $row=$this->table()->first();
            return $row && $row->attested_at && is_string($row->attestation_fingerprint)
                && hash_equals($row->attestation_fingerprint,$this->fingerprint());
        } catch(\Throwable) { return false; }
    }

    public static function meteringEnabled(): bool
    {
        if (!app()->environment('production')) return (bool)config('pharmasis_billing.enforcement_enabled',false);
        try { return (bool) DB::table('billing.sales_control')->where('id',1)->value('metering_started_at'); }
        catch(\Throwable) { return false; }
    }
    public static function guestEnabled(): bool
    {
        return (bool)config('pharmasis_billing.guest_trial_enabled',false) || (app()->environment('production') && self::meteringEnabled());
    }

    public function isEnabled(): bool
    {
        try {
            $row=$this->table()->first();
            return $this->attested() && $row && $row->enabled && $row->provider_verified_at && is_string($row->deployment_fingerprint)
                && hash_equals($row->deployment_fingerprint,$this->fingerprint());
        } catch(\Throwable) { return false; }
    }

    public function status(): array
    {
        $gateway=app(MidtransSnapLiveAdapter::class);
        try {$row=$this->table()->first();}catch(\Throwable){$row=null;}
        $ready=$gateway->deploymentReady();
        return ['enabled'=>$gateway->canStartCheckout(),'switch_enabled'=>$row && $row->enabled,
            'deployment_ready'=>$ready,'attested'=>$this->attested(),'provider_verified'=>$this->isEnabled(), 'available'=>$row!==null,
            'reason'=>!$row?'sales_reason_schema':(!$ready?'sales_reason_deployment':(!$this->attested()?'sales_reason_attestation':(!$this->isEnabled()?'sales_reason_off':'sales_reason_active')))];
    }

    private function authorize(User $admin,string $password): void
    {
        if (!$admin->isSuperAdmin() || !$admin->password || !Hash::check($password,$admin->password)) throw new DomainException('sales_reason_auth');
        // This release has MFA fields but no actual session-bound MFA verifier. Do not treat a historical
        // confirmed_at timestamp as authentication. Deny sensitive mutation if MFA is enabled or required.
        if ($admin->mfa_enabled || config('pharmasis_identity.mfa_required',false)) throw new DomainException('sales_reason_mfa');
    }

    public function attest(User $actor,string $password,bool $merchant,bool $webhook): void
    {
        $admin=User::query()->findOrFail($actor->id);
        try {
            $this->authorize($admin,$password);
            if (!$merchant || !$webhook) throw new DomainException('sales_reason_attestation');
            $revision=$this->table()->value('revision');
            if ($revision===null) throw new DomainException('sales_reason_schema');
            $gateway=app(MidtransSnapLiveAdapter::class);
            $fingerprint=$this->fingerprint();
            if (!$gateway->deploymentReady()) throw new DomainException('sales_reason_deployment');
            if (!$gateway->verifyProviderAccess()) throw new DomainException('sales_reason_provider');
            DB::transaction(function()use($actor,$password,$revision,$fingerprint,$gateway){
                $locked=User::query()->lockForUpdate()->findOrFail($actor->id);
                $this->authorize($locked,$password);
                $row=$this->table()->lockForUpdate()->first();
                if (!$row || $row->enabled || (int)$row->revision!==(int)$revision || !$gateway->deploymentReady() || !hash_equals($fingerprint,$this->fingerprint())) throw new DomainException('sales_reason_changed');
                $this->table()->update(['attested_at'=>now(),'attestation_fingerprint'=>$fingerprint,'revision'=>$row->revision+1]);
                if (!app(AuditLogger::class)->record('billing.sales_readiness_attested',$locked,null,'allowed','billing_sales','1',['merchant_operator_attested'=>true,'webhook_operator_attested'=>true,'provider_auth_verified'=>true])) throw new DomainException('sales_reason_audit');
            },3);
        } catch(\Throwable $e) {
            $reason=$e instanceof DomainException?$e->getMessage():'sales_reason_provider';
            app(AuditLogger::class)->record('billing.sales_readiness_denied',$admin,null,'denied','billing_sales','1',['reason'=>$reason]);
            throw new DomainException($reason);
        }
    }

    public function set(User $actor,bool $enabled,string $password): void
    {
        $admin=User::query()->findOrFail($actor->id);
        try {
            $this->authorize($admin,$password);
            $revision=$this->table()->value('revision');
            if ($revision===null) throw new DomainException('sales_reason_schema');
            $gateway=app(MidtransSnapLiveAdapter::class);
            $fingerprint=$this->fingerprint();
            if ($enabled && !$this->attested()) throw new DomainException('sales_reason_attestation');
            if ($enabled && !$gateway->deploymentReady()) throw new DomainException('sales_reason_deployment');
            if ($enabled && !$gateway->verifyProviderAccess()) throw new DomainException('sales_reason_provider');
            DB::transaction(function()use($actor,$enabled,$password,$revision,$fingerprint,$gateway){
                $locked=User::query()->lockForUpdate()->findOrFail($actor->id);
                $this->authorize($locked,$password);
                $row=$this->table()->lockForUpdate()->first();
                if (!$row) throw new DomainException('sales_reason_schema');
                // Disable always wins over an activation request still awaiting an authenticated provider response.
                if ($enabled && ((int)$row->revision!==(int)$revision || !$gateway->deploymentReady() || !$this->attested()
                    || !hash_equals($fingerprint,$this->fingerprint()))) throw new DomainException('sales_reason_changed');
                $this->table()->update(['enabled'=>$enabled,'revision'=>$row->revision+1,
                    'provider_verified_at'=>$enabled?now():null,'deployment_fingerprint'=>$enabled?$fingerprint:null,'changed_at'=>now(),
                    'metering_started_at'=>$row->metering_started_at??($enabled?now():null)]);
                if (!app(AuditLogger::class)->record('billing.sales_control_changed',$locked,null,'allowed','billing_sales','1',['enabled'=>$enabled])) throw new DomainException('sales_reason_audit');
            },3);
        } catch(\Throwable $e) {
            $reason=$e instanceof DomainException?$e->getMessage():'sales_reason_provider';
            app(AuditLogger::class)->record('billing.sales_control_denied',$admin,null,'denied','billing_sales','1',['reason'=>$reason]);
            throw new DomainException($reason);
        }
    }
}
