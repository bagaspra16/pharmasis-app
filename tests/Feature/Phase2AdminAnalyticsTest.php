<?php

namespace Tests\Feature;

use App\Models\Billing\UsageEvent;
use App\Models\User;
use App\Services\Billing\GuestUsageAnalytics;
use App\Services\Billing\GuestTrialService;
use App\Services\Billing\PlanCatalogService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class Phase2AdminAnalyticsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_metrics_count_used_browser_only_and_record_sign_in_without_identity(): void
    {
        config(['pharmasis_billing.guest_analytics_enabled'=>true]);
        $service = app(GuestUsageAnalytics::class);
        $trial = app(GuestTrialService::class);
        $baseline = $service->summary();
        $token = Str::random(48);
        $hash = hash('sha256', $token);
        $failed = hash('sha256', Str::random(48));
        $op = $trial->reserve($failed, 'failed', 'ai_simplify');
        $trial->finish($failed, $op, false);
        $op = $trial->reserve($hash, 'success', 'ai_simplify');
        $trial->finish($hash, $op, true);

        $request = Request::create('/');
        $request->cookies->set('pharmasis_guest_trial', $token);
        $request->setLaravelSession(app('session')->driver());
        $service->recordSuccessfulUnmeteredAction($request);

        $summary = $service->summary();
        $this->assertSame($baseline['browsers'] + 1, $summary['browsers']);
        $this->assertSame($baseline['no_sign_in'] + 1, $summary['no_sign_in']);
        $this->assertSame($baseline['successful_actions'] + 2, $summary['successful_actions']);
        $directory = $service->anonymousDirectory();
        $this->assertStringNotContainsString($hash, json_encode($directory));
        $this->assertStringNotContainsString($token, json_encode($directory));

        $patient = User::factory()->create(['password'=>Hash::make('SyntheticTestPass!123')]);
        $this->withSession(['pharmasis_guest_trial'=>$token])->post(route('login.attempt'), [
            'email'=>$patient->email, 'password'=>'SyntheticTestPass!123',
        ])->assertRedirect();
        $this->assertNotNull(DB::table('billing.guest_trials')->where('trial_hash',$hash)->value('authenticated_at'));
        $after = $service->summary();
        $this->assertSame($baseline['no_sign_in'], $after['no_sign_in']);
        $this->assertSame($baseline['observed_sign_in'] + 1, $after['observed_sign_in']);
        $this->assertSame($summary['successful_actions'], $after['successful_actions']);
        $this->getJson(route('admin.overview.data'))->assertForbidden();

        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin)->getJson(route('admin.overview.data'))->assertOk()
            ->assertJsonPath('guest_usage.observed_sign_in', $baseline['observed_sign_in'] + 1)
            ->assertDontSee($token)->assertDontSee($hash)->assertDontSee($patient->email);
        $this->get(route('admin.users.index'))->assertOk()->assertSee('guest-browsers',false)->assertDontSee($hash);
    }

    public function test_guest_directory_has_all_qualifying_browsers_across_pages_and_wib_boundary(): void
    {
        $this->travelTo(Carbon::parse('2027-01-01 00:15:00', 'Asia/Jakarta'));
        try {
            $service = app(GuestUsageAnalytics::class);
            $baseline = $service->summary();
            $start = now('Asia/Jakarta')->startOfDay()->subDays(6)->utc();
            $insert = function (Carbon $seen, bool $signedIn = false, int $actions = 1) {
                $hash = hash('sha256', Str::random(48));
                DB::table('billing.guest_trials')->insert([
                    'trial_hash'=>$hash, 'consumed'=>$actions, 'reserved'=>0, 'observed_actions'=>0,
                    'authenticated_at'=>$signedIn ? $seen : null,
                    'last_seen_at'=>$seen, 'created_at'=>$seen, 'updated_at'=>$seen,
                ]);
                return 'G-'.strtoupper(substr(hash_hmac('sha256',$hash,(string)config('app.key')),0,10));
            };
            $included = [$insert($start->copy())];
            for ($i=1;$i<=24;$i++) $included[] = $insert($start->copy()->addMinutes($i));
            $before = $insert($start->copy()->subSecond());
            $signedIn = $insert($start->copy(), true);
            $failed = $insert($start->copy(), false, 0);
            $summary = $service->summary();
            $this->assertSame(7,$summary['window_days']);
            $this->assertSame($baseline['no_sign_in']+25,$summary['no_sign_in']);
            $this->assertSame($baseline['observed_sign_in']+1,$summary['observed_sign_in']);
            $admin = User::factory()->superAdmin()->create();
            $this->actingAs($admin);
            $found = [];
            $pages = (int) ceil($summary['no_sign_in']/20);
            for ($page=1;$page<=$pages;$page++) {
                $response = $this->get(route('admin.users.index',['guest'=>1,'guest_page'=>$page]))->assertOk();
                foreach ($included as $ref) {
                    if (str_contains($response->getContent(),$ref)) $found[] = $ref;
                }
                $response->assertDontSee($before)->assertDontSee($signedIn)->assertDontSee($failed);
            }
            $this->assertEqualsCanonicalizing($included,$found);
        } finally {
            $this->travelBack();
        }
    }

    public function test_billing_report_rolls_over_at_wib_midnight_and_guide_metric_is_event_based(): void
    {
        $this->travelTo(Carbon::parse('2027-01-01 00:15:00', 'Asia/Jakarta'));
        try {
            app(PlanCatalogService::class)->syncFromConfig();
            $admin = User::factory()->superAdmin()->create();
            $this->actingAs($admin);
            $baseline = $this->getJson(route('admin.billing.data'))->assertOk()->json('usage_7d.total_events');
            $start = now('Asia/Jakarta')->startOfDay()->subDays(6)->utc();
            foreach ([
                [$start->copy()->subSecond(), 'completed', 10],
                [$start->copy(), 'shadow_recorded', null],
                [now()->utc(), 'completed', 10],
            ] as [$when,$outcome,$tokens]) {
                UsageEvent::query()->create([
                    'feature_key'=>'ai_humanize_drug', 'units'=>0,
                    'outcome'=>$outcome, 'enforcement_mode'=>$outcome==='completed'?'enforced':'shadow',
                    'total_tokens'=>$tokens, 'is_synthetic'=>true, 'occurred_at'=>$when,
                ]);
            }
            $response = $this->getJson(route('admin.billing.data'))->assertOk()
                ->assertJsonPath('usage_7d.period_start','2026-12-26')
                ->assertJsonPath('usage_7d.period_end','2027-01-01')
                ->assertJsonPath('usage_7d.total_events',$baseline+2)
                ->assertJsonCount(7,'usage_7d.daily');
            $usage = $response->json('usage_7d');
            $this->assertSame($usage['total_events'], array_sum(array_column($usage['daily'],'count')));
            $this->assertSame('2027-01-01',$usage['daily'][6]['date']);
            $guide = collect($usage['by_feature'])->firstWhere('feature_key','ai_humanize_drug');
            $this->assertGreaterThanOrEqual(2,$guide['events']);
            $this->assertGreaterThanOrEqual(1,$guide['completed_events']);
            $this->assertGreaterThanOrEqual(1,$guide['token_measured_events']);
            $this->get(route('admin.billing.index'))->assertOk()->assertSee('data-guide-count',false)
                ->assertSee('data-billing-period',false)->assertSee('2027');
        } finally {
            $this->travelBack();
        }
    }
}
