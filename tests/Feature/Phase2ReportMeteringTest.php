<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Billing\CreditLedgerEntry;
use App\Services\Billing\CreditLedgerService;
use App\Services\Billing\UsageGuardService;
use App\Services\Billing\InsufficientCreditsException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Tests\TestCase;

class Phase2ReportMeteringTest extends TestCase
{
    use DatabaseTransactions;

    public function test_each_completed_report_debits_once_optional_cache_or_failure_does_not(): void
    {
        $user=User::factory()->create(['email'=>'sandbox-meter-demo@pharmasis.test']);
        config([
            'pharmasis_billing.sandbox_demo_account_email'=>$user->email,
            'pharmasis_billing.sandbox_demo_usage_enabled'=>true,
            'pharmasis_billing.payment.mode'=>'sandbox',
            'pharmasis_billing.payment.midtrans.enabled'=>true,
            'pharmasis_billing.payment.midtrans.is_production'=>false,
            'pharmasis_billing.payment.midtrans.server_key'=>'SB-meter-test',
            'pharmasis_billing.payment.midtrans.client_key'=>'SB-meter-client',
            'pharmasis_billing.payment.midtrans.signature_secret_key'=>'meter-signature',
        ]);
        $guard=app(UsageGuardService::class);$ledger=app(CreditLedgerService::class);
        $this->assertSame(5,$ledger->bootstrapAccount($user,true)->available_units);
        $this->assertSame('enforced',$guard->modeForUser($user));
        foreach(['medifacts_report','medicheck_report','medicombo_report'] as $i=>$feature){
            $guard->chargeCompletedReport($user,$feature,'usage-'.$i);
            $guard->chargeCompletedReport($user,$feature,'usage-'.$i);
            $this->assertSame(4-$i,$ledger->ensureCurrentPeriod($user)->available_units);
        }
        $guard->execute($user,'ai_simplify',fn()=>['success'=>true,'cache_hit'=>true],'cached');
        $this->assertSame(2,$ledger->ensureCurrentPeriod($user)->available_units);
        $guard->execute($user,'ai_simplify',fn()=>['success'=>false],'error');
        $this->assertSame(2,$ledger->ensureCurrentPeriod($user)->available_units);
        $guard->execute($user,'ai_simplify',fn()=>['success'=>true,'simplified'=>'Synthetic'],'optional-ok');
        $this->assertSame(1,$ledger->ensureCurrentPeriod($user)->available_units);
        $guard->chargeCompletedReport($user,'medifacts_report','last-report');
        $this->assertSame(0,$ledger->ensureCurrentPeriod($user)->available_units);
        try{$guard->assertFreshFactsAvailable($user,Request::create('/','GET'));$this->fail('Expected quota error');}catch(InsufficientCreditsException $e){$this->assertSame(0,$e->availableUnits);}
        $this->assertSame('safety',$guard->execute($user,'emergency_triage',fn()=> 'safety','safety'));
        $this->assertSame(0,$ledger->ensureCurrentPeriod($user)->available_units);
        $this->assertSame(5,CreditLedgerEntry::where('user_id',$user->id)->where('entry_type','consume')->count());
        $this->assertTrue($ledger->reconcileAccount($user)['balanced']);
        $other=User::factory()->create();$this->assertNotSame('enforced',$guard->modeForUser($other));
    }
}
