<?php

namespace Tests\Feature;

use App\Models\Billing\CreditAccount;
use App\Models\Billing\CreditLedgerEntry;
use App\Models\Billing\Plan;
use App\Models\Billing\Subscription;
use App\Models\User;
use App\Services\Billing\CreditLedgerService;
use App\Services\Billing\InsufficientCreditsException;
use App\Services\Billing\PlanCatalogService;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use LogicException;
use Tests\TestCase;

class Phase2CreditLedgerTest extends TestCase
{
    use DatabaseTransactions;

    private CreditLedgerService $ledger;

    protected function setUp(): void
    {
        parent::setUp();
        app(PlanCatalogService::class)->syncFromConfig();
        $this->ledger = app(CreditLedgerService::class);
    }

    public function test_bootstrap_assigns_free_without_claiming_paid_and_is_idempotent(): void
    {
        $user = User::factory()->create();
        $expectedAllowance = (int) config('pharmasis_billing.plans.0.monthly_credit_allowance', 20);

        $first = $this->ledger->bootstrapAccount($user, isSynthetic: true);
        $second = $this->ledger->bootstrapAccount($user, isSynthetic: true);

        $this->assertSame($first->id, $second->id);
        $this->assertSame($expectedAllowance, $second->available_units);
        $this->assertSame(0, $second->reserved_units);

        $sub = Subscription::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame(Subscription::STATUS_FREE, $sub->status);
        $this->assertFalse($sub->isPaidActive());
        $this->assertTrue($this->ledger->reconcileAccount($user)['balanced']);
    }

    public function test_reserve_consume_idempotency_and_append_only_protection(): void
    {
        $user = User::factory()->create();
        $account = $this->ledger->bootstrapAccount($user, isSynthetic: true);
        $initial = $account->available_units;

        $r1 = $this->ledger->reserve($user, 'medicheck_conclude', 'op-idem-001', 2, [
            'provider' => 'groq',
            'prompt' => 'SENSITIVE-MUST-BE-STRIPPED',
            'symptoms' => 'CHEST-PAIN-STRIP',
            'email' => 'leak@example.test',
        ]);
        $r2 = $this->ledger->reserve($user, 'medicheck_conclude', 'op-idem-001', 2);

        $this->assertFalse($r1->replayed);
        $this->assertTrue($r2->replayed);
        $this->assertSame($r1->ledgerEntryId, $r2->ledgerEntryId);

        $account->refresh();
        $this->assertSame($initial - 2, $account->available_units);
        $this->assertSame(2, $account->reserved_units);

        $reserveRow = CreditLedgerEntry::query()->findOrFail($r1->ledgerEntryId);
        $this->assertArrayNotHasKey('prompt', $reserveRow->metadata ?? []);
        $this->assertArrayNotHasKey('symptoms', $reserveRow->metadata ?? []);
        $this->assertArrayNotHasKey('email', $reserveRow->metadata ?? []);

        $c1 = $this->ledger->consume($r1);
        $c2 = $this->ledger->consume($r2);
        $this->assertSame($c1->id, $c2->id);

        // Cannot release an already-consumed reservation.
        $this->assertNull($this->ledger->release($r1, 'late_cancel'));

        $account->refresh();
        $this->assertSame($initial - 2, $account->available_units);
        $this->assertSame(0, $account->reserved_units);
        $this->assertSame(2, $account->lifetime_consumed_units);
        $this->assertTrue($this->ledger->reconcileAccount($user)['balanced']);

        // Append-only ledger rejects updates and deletes.
        $this->expectException(LogicException::class);
        $c1->update(['units' => 99]);
    }

    public function test_release_restores_reserved_credits_and_blocks_consume_after_release(): void
    {
        $user = User::factory()->create();
        $account = $this->ledger->bootstrapAccount($user, isSynthetic: true);
        $initial = $account->available_units;

        $reservation = $this->ledger->reserve($user, 'medicheck_route', 'op-fail-001', 1);
        $this->ledger->release($reservation, 'provider_timeout');
        $this->ledger->release($reservation, 'retry_release'); // idempotent

        $account->refresh();
        $this->assertSame($initial, $account->available_units);
        $this->assertSame(0, $account->reserved_units);
        $this->assertTrue($this->ledger->reconcileAccount($user)['balanced']);

        $this->expectException(DomainException::class);
        $this->ledger->consume($reservation);
    }

    public function test_refund_requires_super_admin_and_is_idempotent(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->superAdmin()->create();
        $account = $this->ledger->bootstrapAccount($user, isSynthetic: true);
        $initial = $account->available_units;

        $res = $this->ledger->reserve($user, 'medicheck_conclude', 'op-ref-001', 2);
        $consume = $this->ledger->consume($res);

        try {
            $this->ledger->refund($consume, $user, 'self_refund_attempt');
            $this->fail('Non-admin must not refund credits.');
        } catch (DomainException) {
            // expected
        }

        $ref1 = $this->ledger->refund($consume, $admin, 'verified_outage');
        $ref2 = $this->ledger->refund($consume, $admin, 'duplicate_call');
        $this->assertSame($ref1->id, $ref2->id);

        $account->refresh();
        $this->assertSame($initial, $account->available_units);
        $this->assertTrue($this->ledger->reconcileAccount($user)['balanced']);
    }

    public function test_last_credit_cannot_be_double_reserved_and_unique_constraint_enforced(): void
    {
        $user = User::factory()->create();
        $account = $this->ledger->bootstrapAccount($user, isSynthetic: true);
        $drain = $account->available_units - 1;
        if ($drain > 0) {
            $r = $this->ledger->reserve($user, 'medicheck_route', 'op-drain', $drain);
            $this->ledger->consume($r);
        }

        // Only 1 credit left; first claim succeeds.
        $last = $this->ledger->reserve($user, 'medicheck_route', 'op-last-a', 1);
        $this->assertSame(1, $last->units);

        // Second claim with different operation key must fail without negative balance.
        try {
            $this->ledger->reserve($user, 'medicheck_route', 'op-last-b', 1);
            $this->fail('Should reject reservation exceeding remaining balance.');
        } catch (InsufficientCreditsException $e) {
            $this->assertSame(0, $e->availableUnits);
        }

        $account->refresh();
        $this->assertSame(0, $account->available_units);
        $this->assertSame(1, $account->reserved_units);

        // Direct duplicate insert must be rejected by PostgreSQL UNIQUE constraint.
        $this->expectException(QueryException::class);
        CreditLedgerEntry::query()->create([
            'credit_account_id' => $account->id,
            'user_id' => $user->id,
            'entry_type' => CreditLedgerEntry::TYPE_RESERVE,
            'status' => CreditLedgerEntry::STATUS_PENDING,
            'feature_key' => 'medicheck_route',
            'operation_key' => 'op-last-a',
            'units' => 1,
            'available_delta' => -1,
            'reserved_delta' => 1,
            'balance_after_available' => 0,
            'balance_after_reserved' => 1,
        ]);
    }

    public function test_expired_period_rolls_over_and_expired_paid_plan_reverts_to_free(): void
    {
        $user = User::factory()->create();
        $premium = Plan::query()->where('code', 'premium')->firstOrFail();
        $free = Plan::query()->where('code', 'free')->firstOrFail();

        $oldSubscription = Subscription::query()->create([
            'user_id' => $user->id,
            'plan_id' => $premium->id,
            'status' => Subscription::STATUS_ACTIVE,
            'is_synthetic' => true,
            'current_period_start' => now()->subDays(35),
            'current_period_end' => now()->subDays(5),
            'source' => 'system',
        ]);

        $oldAccount = CreditAccount::query()->create([
            'user_id' => $user->id,
            'available_units' => 12,
            'reserved_units' => 0,
            'lifetime_granted_units' => 12,
            'lifetime_consumed_units' => 0,
            'period_start' => now()->subDays(35),
            'period_end' => now()->subDays(5),
        ]);

        CreditLedgerEntry::query()->create([
            'credit_account_id'=>$oldAccount->id,'user_id'=>$user->id,'subscription_id'=>$oldSubscription->id,
            'entry_type'=>CreditLedgerEntry::TYPE_GRANT,'status'=>CreditLedgerEntry::STATUS_SETTLED,
            'feature_key'=>'plan_allowance','operation_key'=>'synthetic-opening-grant','units'=>12,
            'available_delta'=>12,'reserved_delta'=>0,'balance_after_available'=>12,'balance_after_reserved'=>0,
            'period_start'=>$oldAccount->period_start,'period_end'=>$oldAccount->period_end,'created_at'=>now()->subDays(35),
        ]);
        $this->assertTrue($this->ledger->reconcileAccount($user)['balanced']);
        $account = $this->ledger->ensureCurrentPeriod($user);

        $currentSub = Subscription::query()
            ->where('user_id', $user->id)
            ->whereIn('status', Subscription::CURRENT_STATUSES)
            ->firstOrFail();
        $this->assertSame($free->id, $currentSub->plan_id);
        $this->assertSame(Subscription::STATUS_FREE, $currentSub->status);
        $this->assertSame($free->monthly_credit_allowance, $account->available_units);
        $this->assertTrue($this->ledger->reconcileAccount($user)['balanced']);
    }
}
