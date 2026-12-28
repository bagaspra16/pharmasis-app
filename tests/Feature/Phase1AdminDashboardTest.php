<?php

namespace Tests\Feature;

use App\Models\AuditEvent;
use App\Models\ClinicianProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Phase1AdminDashboardTest extends TestCase
{
    use DatabaseTransactions;

    public function test_overview_and_snapshot_are_restricted_to_active_super_admin(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->getJson(route('admin.overview.data'))->assertUnauthorized();
        $patient = User::factory()->create();
        $this->actingAs($patient)->get(route('admin.dashboard'))->assertForbidden();
        $this->getJson(route('admin.overview.data'))->assertForbidden();
        $clinician = User::factory()->clinicianRole()->create();
        $profile = new ClinicianProfile(['user_id'=>$clinician->id, 'legal_name'=>'Synthetic Verified', 'profession'=>'doctor','jurisdiction'=>'ID','str_is_lifetime'=>true,'sip_expires_at'=>now()->addYear()->toDateString(),'is_synthetic'=>true]);
        $profile->verification_status=ClinicianProfile::STATUS_VERIFIED;
        $profile->save();
        $this->actingAs($clinician)->getJson(route('admin.overview.data'))->assertForbidden();
    }

    public function test_admin_login_lands_on_dashboard_and_settings_remain_available(): void
    {
        $admin=User::factory()->superAdmin()->create(['password'=>Hash::make('SyntheticAdminPass!123')]);
        $this->post(route('login.attempt'),['email'=>$admin->email,'password'=>'SyntheticAdminPass!123'])->assertRedirect(route('admin.dashboard'));
        $this->get(route('account.show'))->assertRedirect(route('admin.dashboard'));
        $this->get(route('account.settings'))->assertOk()->assertSee('data-account-panel="identity"',false)->assertSee('admin-mobile-nav',false);
        $this->get(route('admin.dashboard', ['lang'=>'id']))->assertOk()
            ->assertSee('Dashboard manajemen')->assertSee('admin-mobile-nav',false)
            ->assertDontSee('id="nav-shell"',false)->assertDontSee('<footer',false)
            ->assertDontSee('id="admin-refresh"',false)->assertSee('setInterval(refresh,15000)',false);
        $this->get(route('admin.users.index'))->assertOk()->assertSee('admin-mobile-nav',false);
        $this->get(route('admin.verifications.index'))->assertOk()->assertSee('admin-mobile-nav',false);
    }

    public function test_dashboard_counts_real_records_and_snapshot_never_contains_private_metadata(): void
    {
        $admin=User::factory()->superAdmin()->create();
        $this->actingAs($admin);
        $baseline=$this->getJson(route('admin.overview.data'))->assertOk()->json();
        $patient=User::factory()->create();
        $clinician=User::factory()->clinicianRole()->create();
        $profile=new ClinicianProfile(['user_id'=>$clinician->id,'legal_name'=>'Synthetic Verified','profession'=>'doctor','jurisdiction'=>'ID','str_is_lifetime'=>true,'sip_expires_at'=>now()->addYear()->toDateString(),'is_synthetic'=>true]);
        $profile->verification_status=ClinicianProfile::STATUS_VERIFIED;$profile->save();
        $pending=new ClinicianProfile(['user_id'=>$patient->id,'legal_name'=>'Synthetic Pending','profession'=>'doctor','jurisdiction'=>'ID','is_synthetic'=>true]);
        $pending->verification_status=ClinicianProfile::STATUS_PENDING;$pending->save();
        AuditEvent::create(['event_type'=>'auth.login','outcome'=>'allowed','metadata'=>['secret'=>'SYNTHETIC-DO-NOT-EXPOSE'],'created_at'=>now(),'actor_user_id'=>$admin->id]);
        $response=$this->getJson(route('admin.overview.data'))->assertOk()
            ->assertJsonPath('total',$baseline['total']+2)
            ->assertJsonPath('active',$baseline['active']+2)
            ->assertJsonPath('verified',$baseline['verified']+1)
            ->assertJsonPath('pending',$baseline['pending']+1)
            ->assertJsonPath('roles.patient',$baseline['roles']['patient']+1)
            ->assertJsonPath('email_verification.verified',$baseline['email_verification']['verified']+2)
            ->assertJsonPath('queue_aging.recent',$baseline['queue_aging']['recent']+1)
            ->assertJsonCount(7,'registrations')->assertJsonCount(7,'audit_daily');
        $response->assertDontSee($patient->email)->assertDontSee('SYNTHETIC-DO-NOT-EXPOSE')->assertDontSee('actor_user_id');
        $this->assertStringContainsString('no-store',$response->headers->get('Cache-Control'));
        $profile->sip_expires_at=now()->subDay();$profile->save();
        $this->getJson(route('admin.overview.data'))->assertOk()->assertJsonPath('verified',$baseline['verified']);
    }
}
