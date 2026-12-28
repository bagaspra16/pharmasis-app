<?php

namespace App\Services\Billing;

use App\Models\Billing\OutboxEvent;
use App\Models\Billing\PaymentOrder;
use App\Models\Billing\Plan;
use App\Models\Billing\WebhookEvent;
use App\Models\User;
use App\Services\Billing\Gateways\MidtransSnapLiveAdapter;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Production payment orchestration; a single verified order has at most one grant. */
final class LivePaymentService
{
    public function __construct(private MidtransSnapLiveAdapter $gateway,private PlanCatalogService $catalog,
        private CreditLedgerService $ledger,private EntitlementService $entitlements) {}

    public static function orders()
    {
        return PaymentOrder::query()->where('provider','midtrans_snap')->where('is_sandbox',false)
            ->where('is_synthetic',false)->where('merchant_order_id','like','pharmasis-live-%');
    }

    public function canSelect(User $user,string $code): bool
    {
        if (!$this->gateway->canStartCheckout() || !$user->isActive() || $user->role===User::ROLE_SUPER_ADMIN
            || !$user->hasVerifiedEmail() || !isset(config('pharmasis_billing.live_packages',[])[$code])) return false;
        $current=$this->entitlements->resolveEffectivePlan($user)?->code;
        return in_array($current,['free','plus','plus_max'],true) && EntitlementService::canSelectSandboxPackage($current,$code);
    }

    public function prepare(User $user,string $code): PaymentOrder
    {
        if (!$this->canSelect($user,$code)) throw new DomainException('Checkout is unavailable for this account or plan.');
        $this->catalog->ensureSynced();
        // Serialize checkout creation with activation. External HTTP runs only
        // after commit; uncertain create responses block replacement orders.
        [$order,$created]=DB::transaction(function()use($user,$code) {
            $locked=User::query()->lockForUpdate()->findOrFail($user->id);
            if (!$this->canSelect($locked,$code)) throw new DomainException('Plan no longer available.');
            $unresolved=self::orders()->where('user_id',$locked->id)->where(function($q){
                $q->whereIn('status',[PaymentOrder::STATUS_DRAFT,PaymentOrder::STATUS_PENDING])
                    ->orWhere(fn($q)=>$q->where('status',PaymentOrder::STATUS_PAID)->whereNull('activated_at'))
                    ->orWhereNotNull('review_reason');
            })->lockForUpdate()->first();
            if ($unresolved) {
                if ($unresolved->plan?->code!==$code || $unresolved->review_reason) throw new DomainException('Resolve the existing payment first.');
                return [$unresolved,false];
            }
            $account=$this->ledger->ensureCurrentPeriod($locked);
            if ($account->reserved_units>0) throw new DomainException('Complete pending usage before checkout.');
            $plan=Plan::query()->where('code',$code)->where('version',1)->where('is_active',true)
                ->where('is_purchasable',true)->where('is_internal',false)->firstOrFail();
            $package=config('pharmasis_billing.live_packages.'.$code);
            if ($plan->price_minor!==(int)$package['amount_minor'] || $plan->monthly_credit_allowance!==(int)$package['credits']
                || $plan->currency!==$package['currency']) throw new DomainException('Payment catalog mismatch.');
            $id='pharmasis-live-'.Str::lower(Str::random(32));
            return [PaymentOrder::query()->create(['user_id'=>$locked->id,'plan_id'=>$plan->id,'provider'=>'midtrans_snap',
                'merchant_order_id'=>$id,'amount_minor'=>$package['amount_minor'],'currency'=>$package['currency'],
                'status'=>PaymentOrder::STATUS_DRAFT,'is_sandbox'=>false,'is_synthetic'=>false,'idempotency_key'=>$id,
                'expires_at'=>now()->addMinutes(max(1,(int)config('pharmasis_billing.payment.order_ttl_minutes',60)))]),true];
        },3);
        if (!$created) return $order;
        $result=$this->gateway->createCheckout($order);
        // Do not overwrite a settlement that arrived while the provider call ran.
        DB::transaction(function()use($order,$result) {
            $locked=self::orders()->lockForUpdate()->findOrFail($order->id);
            if (in_array($locked->status,[PaymentOrder::STATUS_DRAFT,PaymentOrder::STATUS_PENDING],true) && !$locked->provider_transaction_id) {
                $locked->checkout_url=$result['redirect_url']; $locked->status=PaymentOrder::STATUS_PENDING; $locked->save();
            }
        },3);
        return $order->refresh();
    }

    public function refresh(PaymentOrder $order,?array $notification=null): PaymentOrder
    {
        // Always query authenticated provider directly, before any balance change.
        $verified=$this->gateway->queryStatus($order);
        return DB::transaction(function()use($order,$verified,$notification) {
            $user=User::query()->lockForUpdate()->findOrFail($order->user_id);
            $locked=self::orders()->lockForUpdate()->findOrFail($order->id);
            if ($verified['merchant_order_id']!==$locked->merchant_order_id || $verified['amount_minor']!==$locked->amount_minor
                || $verified['currency']!==$locked->currency) throw new DomainException('Payment mismatch.');
            if ($notification && $notification['amount_minor']!==$locked->amount_minor) throw new DomainException('Notification amount mismatch.');
            $providerId=$verified['provider_transaction_id'];
            if ($providerId && $locked->provider_transaction_id && $providerId!==$locked->provider_transaction_id) {
                throw new DomainException('Transaction identity mismatch.');
            }
            $previous=$locked->status; $next=$verified['status'];
            $reversals=[PaymentOrder::STATUS_REFUNDED,PaymentOrder::STATUS_CHARGEBACK];
            // Stale requests cannot undo paid, refunded, canceled or failed states.
            if (in_array($previous,$reversals,true) || ($previous===PaymentOrder::STATUS_PAID && !in_array($next,$reversals,true))
                || (in_array($previous,[PaymentOrder::STATUS_CANCELED,PaymentOrder::STATUS_FAILED,PaymentOrder::STATUS_EXPIRED],true)
                    && $next===PaymentOrder::STATUS_PENDING)) $next=$previous;
            $locked->status=$next; $locked->last_status_checked_at=now();
            if ($providerId) $locked->provider_transaction_id=$providerId;
            if (!in_array($next,[PaymentOrder::STATUS_DRAFT,PaymentOrder::STATUS_PENDING],true)) $locked->checkout_url=null;
            if ($next===PaymentOrder::STATUS_PAID) {
                $locked->settled_at??=now();
                if (!$locked->activated_at) {
                    // An unresolved different checkout after an allegedly failed
                    // order unexpectedly settles: hold for operator review.
                    $others=self::orders()->where('user_id',$user->id)->where('id','!=',$locked->id)
                        ->whereIn('status',[PaymentOrder::STATUS_DRAFT,PaymentOrder::STATUS_PENDING])->exists();
                    $locked->review_reason=$others?'late_payment_manual_review':$this->ledger->activateVerifiedLiveOrder($user,$locked);
                    if (!$locked->review_reason) $locked->activated_at=now();
                }
            } elseif (in_array($next,$reversals,true)) {
                $this->ledger->holdReversedLiveOrder($user,$locked);
                $locked->review_reason='provider_reversal_review';
            }
            $locked->save();
            if ($previous!==$next || ($locked->wasChanged('activated_at') && $locked->activated_at)) {
                OutboxEvent::query()->create(['event_type'=>'billing.payment_order.'.$next,'aggregate_type'=>'payment_order',
                    'aggregate_id'=>$locked->public_id,'payload'=>['provider'=>'midtrans_snap','merchant_order_id'=>$locked->merchant_order_id,
                        'previous_status'=>$previous,'status'=>$next,'amount_minor'=>$locked->amount_minor,'currency'=>$locked->currency,
                        'activated'=>$locked->activated_at!==null,'review_reason'=>$locked->review_reason],'status'=>'pending']);
            }
            if ($notification) {
                WebhookEvent::query()->updateOrCreate(['provider'=>'midtrans_snap','event_id'=>$notification['event_id']],[
                    'merchant_order_id'=>$locked->merchant_order_id,'signature_valid'=>true,'processing_status'=>'processed',
                    'payload_sha256'=>$notification['event_id'],'error_code'=>$locked->review_reason,'received_at'=>now(),'processed_at'=>now()]);
            }
            return $locked;
        },3);
    }
}
