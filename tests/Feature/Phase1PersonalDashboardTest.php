<?php

namespace Tests\Feature;

use App\Models\ClinicianProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class Phase1PersonalDashboardTest extends TestCase
{
    use DatabaseTransactions;

    private function clinician(bool $expired=false): User
    {
        $user=User::factory()->clinicianRole()->create();
        $profile=new ClinicianProfile([
            'user_id'=>$user->id,'legal_name'=>'Synthetic Professional','profession'=>'doctor',
            'jurisdiction'=>'ID','str_number'=>'SYNTHETIC-REG','str_is_lifetime'=>true,
            'sip_number'=>'SYNTHETIC-PRACTICE','sip_expires_at'=>$expired?now()->subDay()->toDateString():now()->addYear()->toDateString(),
            'is_synthetic'=>true,
        ]);
        $profile->verification_status=ClinicianProfile::STATUS_VERIFIED;
        $profile->save();
        return $user->fresh();
    }

    public function test_personal_dashboards_are_role_aware_and_only_count_owned_session_entries(): void
    {
        $patient=User::factory()->create();
        $clinician=$this->clinician();
        $expired=$this->clinician(true);
        $admin=User::factory()->superAdmin()->create();
        $this->get(route('patient.dashboard'))->assertRedirect(route('login'));
        $make=fn($owner,$role,$type)=>['owner_id'=>$owner,'role'=>$role,'classification'=>$type,'timestamp'=>now()->format('Y-m-d H:i:s'),'symptoms_preview'=>'PRIVATE REPORT CONTENT','result'=>['differential'=>'PRIVATE CLINICAL DETAIL']];
        $history=[
            $make($patient->id,'patient','medi_check'),$make($patient->id,'doctor','medi_combo'),
            $make($clinician->id,'patient','medi_facts'),$make($clinician->id,'doctor','medi_check'),
            $make(null,'patient','medi_check'),$make($expired->id,'doctor','medi_check'),
        ];
        $response=$this->actingAs($patient)->withSession(['medicheck_history'=>$history])
            ->get(route('patient.dashboard'))->assertOk()->assertDontSee('PRIVATE REPORT CONTENT')->assertDontSee('PRIVATE CLINICAL DETAIL');
        $this->assertSame(1,$response->viewData('overview')['total']);
        $this->assertSame(0,$response->viewData('overview')['perspectives']['doctor']);
        $response->assertHeader('Cache-Control','no-store, private');
        $this->get(route('account.show'))->assertRedirect(route('patient.dashboard'));
        $this->get(route('clinician.workspace'))->assertForbidden();
        $this->flushSession()->actingAs($clinician)->withSession(['medicheck_history'=>$history]);
        $this->get(route('account.show'))->assertRedirect(route('clinician.workspace'));
        $response=$this->get(route('clinician.workspace'))->assertOk()->assertDontSee('PRIVATE REPORT CONTENT')->assertDontSee('PRIVATE CLINICAL DETAIL');
        $this->assertSame(2,$response->viewData('overview')['total']);
        $this->assertSame(1,$response->viewData('overview')['perspectives']['doctor']);
        $this->get(route('patient.dashboard'))->assertForbidden();
        $this->flushSession()->actingAs($expired)->withSession(['medicheck_history'=>$history]);
        $this->get(route('account.show'))->assertRedirect(route('patient.dashboard'));
        $this->get(route('clinician.workspace'))->assertForbidden();
        $this->assertSame(0,$this->get(route('patient.dashboard'))->assertOk()->viewData('overview')['total']);
        $this->flushSession()->actingAs($admin)->get(route('patient.dashboard'))->assertForbidden();
        $this->get(route('clinician.workspace'))->assertForbidden();
    }

    public function test_clinician_settings_integrate_workspace_without_granting_other_role_access(): void
    {
        $clinician=$this->clinician();
        foreach(config('pharmasis_identity.locales') as $locale){
            $this->actingAs($clinician)->get(route('account.settings',['lang'=>$locale]))->assertOk()->assertSee('data-clinician-settings',false)->assertSee('data-professional-credentials',false)->assertSee('personal-mobile-nav',false)->assertSee(route('clinician.apply.show'))->assertDontSee(route('patient.preferences.show'))->assertDontSee(route('account.settings.password'))->assertDontSee(route('admin.users.index'));
        }
        $this->get(route('patient.preferences.show'))->assertForbidden();
        $this->post(route('account.settings.password'),[])->assertForbidden();
        $this->flushSession()->actingAs($this->clinician(true))->get(route('account.settings'))->assertOk()->assertSee('data-patient-settings',false)->assertDontSee('data-professional-credentials',false);
    }

    public function test_application_form_requires_explicit_synthetic_selection_and_preserves_patient_access(): void
    {
        $patient=User::factory()->create(['preferred_locale'=>'id']);
        $response=$this->actingAs($patient)->get(route('clinician.apply.show'))->assertOk()
            ->assertSee('Nomor STR')->assertSee('Referensi bukti SIP')->assertSee('Ajukan peninjauan');
        $this->assertDoesNotMatchRegularExpression('/name="is_synthetic"[^>]*checked/',$response->getContent());
        $this->assertSame(User::ROLE_PATIENT,$patient->fresh()->role);
    }
}
