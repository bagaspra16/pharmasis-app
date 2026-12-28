<?php
namespace Tests\Feature;
use App\Models\Billing\UsageEvent;
use App\Models\User;
use App\Services\Billing\GuestTrialService;
use App\Services\Billing\GuestTrialExhaustedException;
use App\Services\Billing\UsageMeter;
use App\Services\Billing\UsageGuardService;
use App\Services\Billing\CreditLedgerService;
use App\Services\Billing\EntitlementService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Phase2GuestTrialTest extends TestCase
{
    use DatabaseTransactions;
    public function test_guest_trial_three_actions_failures_release_and_replays_do_not_count(): void
    {
        $service=app(GuestTrialService::class);$identity=hash('sha256','synthetic-guest');$other=hash('sha256','other-synthetic');
        $r=$service->reserve($identity,'failed','ai_simplify');$service->finish($identity,$r,false);
        $r=$service->reserve($identity,'failed','ai_simplify');$service->finish($identity,$r,true);$service->finish($identity,$r,true);
        try{$service->reserve($identity,'failed','ai_simplify');$this->fail('Duplicate expected');}catch(\Symfony\Component\HttpKernel\Exception\ConflictHttpException){$this->assertTrue(true);}
        foreach(['two','three'] as $key){$r=$service->reserve($identity,$key,'ai_simplify');$service->finish($identity,$r,true);}
        $row=DB::table('billing.guest_trials')->where('trial_hash',$identity)->first();$this->assertSame(3,(int)$row->consumed);$this->assertSame(0,(int)$row->reserved);
        try{$service->reserve($identity,'four','ai_simplify');$this->fail('Trial limit expected');}catch(GuestTrialExhaustedException){$this->assertTrue(true);}
        $r=$service->reserve($other,'first','ai_simplify');$service->finish($other,$r,true);
        $user=User::factory()->create();$account=app(CreditLedgerService::class)->bootstrapAccount($user,true);$this->assertSame(5,(int)$account->available_units);
        $this->assertSame(1,app(EntitlementService::class)->evaluate($user,'ai_humanize_drug')['credit_cost']);
    }
    public function test_production_guest_trial_is_independent_of_paid_sales_and_preserves_safety(): void
    {
        $this->app->instance('env','production');
        config(['app.env'=>'production','pharmasis_billing.guest_trial_enabled'=>true,
            'pharmasis_billing.enforcement_enabled'=>false,'pharmasis_billing.purchases_enabled'=>false]);
        $this->assertFalse(app(\App\Services\Billing\Gateways\MidtransSnapLiveAdapter::class)->canStartCheckout());
        $this->assertFalse(\App\Services\Billing\SalesControlService::meteringEnabled());
        $token=\Illuminate\Support\Str::random(48);
        $this->withSession(['pharmasis_guest_trial'=>$token])->getJson(route('billing.trial.status'))->assertOk()->assertJsonPath('remaining',3)->assertJsonPath('enabled',true);
        $this->get('/')->assertOk()->assertSee('data-home-guest-credit',false)->assertSee('3 / 3');
        $this->getJson(route('billing.trial.status'))->assertOk()->assertJsonPath('remaining',3);
        $guard=app(UsageGuardService::class);
        $guard->execute(null,'ai_simplify',fn()=>['success'=>false],'failed',isSynthetic:true);
        $this->getJson(route('billing.trial.status'))->assertOk()->assertJsonPath('remaining',3);
        for($i=1;$i<=3;$i++){
            $guard->execute(null,'ai_simplify',fn()=>['success'=>true],'guest-report-'.$i,isSynthetic:true);
            $this->getJson(route('billing.trial.status'))->assertOk()->assertJsonPath('remaining',3-$i);
        }
        $called=false;
        try{$guard->execute(null,'ai_simplify',function()use(&$called){$called=true;return 'unexpected';},'guest-report-four',isSynthetic:true);$this->fail('Guest trial limit expected');}
        catch(GuestTrialExhaustedException){$this->assertFalse($called);}
        $this->assertSame('safety guidance',$guard->execute(null,'emergency_triage',fn()=>'safety guidance','guest-safety',isSynthetic:true));
        $this->get('/')->assertOk()->assertSee('data-credit-state="empty"',false)->assertSee(route('register'));
        $this->app->instance('env','testing');
        config(['app.env'=>'testing']);
    }
    public function test_real_reported_numeric_usage_accumulates_without_prompt_or_cross_request_leak(): void
    {
        config(['pharmasis_billing.shadow_mode_enabled'=>true]);
        $user=User::factory()->create();$guard=app(UsageGuardService::class);$meter=app(UsageMeter::class);
        $guard->execute($user,'medicheck_route',function()use($meter){$meter->record('synthetic-model',['prompt_tokens'=>10,'completion_tokens'=>4,'total_tokens'=>14,'prompt'=>'Never record']);$meter->record('synthetic-model',['prompt_tokens'=>20,'completion_tokens'=>6,'total_tokens'=>26]);return 'result';},isSynthetic:true);
        $event=UsageEvent::where('user_id',$user->id)->latest('id')->firstOrFail();$this->assertSame(30,$event->input_tokens);$this->assertSame(10,$event->output_tokens);$this->assertSame(40,$event->total_tokens);$this->assertSame(0,$event->units);$this->assertSame('synthetic-model',$event->model_id);
        $guard->execute($user,'medicheck_route',fn()=> 'no tokens',isSynthetic:true);$this->assertNull(UsageEvent::where('user_id',$user->id)->latest('id')->firstOrFail()->total_tokens);
    }
}
