<?php
namespace Tests\Feature;

use App\Models\User;
use App\Services\Billing\CreditLedgerService;
use App\Services\Billing\GuestTrialService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class Phase2HomeCreditStatusTest extends TestCase
{
    use DatabaseTransactions;

    public function test_home_displays_remaining_low_and_exhausted_without_hiding_healthcare(): void
    {
        $user=User::factory()->create(['preferred_locale'=>'id']);
        $ledger=app(CreditLedgerService::class);
        $ledger->bootstrapAccount($user,true);
        $this->actingAs($user)->get('/')->assertOk()->assertSee('data-credit-state="normal"',false)->assertSee('5 / 5');
        $ledger->consume($ledger->reserve($user,'ai_simplify','test-deplete-part',4));
        $this->get('/')->assertOk()->assertSee('data-credit-state="low"',false)->assertSee('1 / 5')->assertSee('href="#section-pricing"',false);
        $ledger->consume($ledger->reserve($user,'ai_simplify','test-deplete-final',1));
        $this->get('/')->assertOk()->assertSee('data-credit-state="empty"',false)->assertSee('0 / 5')->assertSee('mc-intake-shell',false);
        $this->getJson(route('account.billing.data'))->assertOk()->assertJsonPath('credits.available',0);
    }

    public function test_guest_trial_status_displays_exhausted_only_for_own_cookie(): void
    {
        config(['pharmasis_billing.guest_trial_enabled'=>true]);
        $service=app(GuestTrialService::class);
        $token=Str::random(48);$hash=hash('sha256',$token);
        foreach(range(1,3) as $i){$op=$service->reserve($hash,'test-home-'.$i,'ai_simplify');$service->finish($hash,$op,true);}
        $this->withSession(['pharmasis_guest_trial'=>$token])->getJson(route('billing.trial.status'))->assertOk()->assertJsonPath('remaining',0)->assertJsonPath('enabled',true);
        $this->get('/')->assertOk()->assertSee('data-home-guest-credit',false)->assertSee('data-credit-state="empty"',false);
        $this->withSession(['pharmasis_guest_trial'=>Str::random(48)])->getJson(route('billing.trial.status'))->assertOk()->assertJsonPath('remaining',3);
    }
}
