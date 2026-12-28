<?php
namespace Tests\Feature;

use App\Models\PatientPersonalization;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class Phase1PatientPersonalizationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_consent_encrypts_optional_health_preferences_and_isolates_owner():void
    {
        Http::fake();
        $owner=User::factory()->create(['onboarding_completed_at'=>null,'preferred_locale'=>'id']);
        $other=User::factory()->create();
        $admin=User::factory()->superAdmin()->create();
        $fields=['name'=>'Demo Patient','preferred_locale'=>'id','onboarding_intent'=>'patient','health_consent'=>'1','age'=>25,'goals'=>['medications'],'known_conditions'=>'SYNTHETIC TEST CONDITION','allergies'=>'SYNTHETIC TEST ALLERGY','current_medications'=>'SYNTHETIC TEST MEDICATION'];
        $this->actingAs($owner)->post(route('onboarding.store'),$fields)->assertRedirect(route('account.show'));
        $stored=PatientPersonalization::where('user_id',$owner->id)->firstOrFail();
        $this->assertSame(25,(int)$stored->preferences['age']);
        $this->assertSame('SYNTHETIC TEST CONDITION',$stored->preferences['known_conditions']);
        $raw=DB::table('clinical.patient_personalizations')->where('user_id',$owner->id)->value('preferences');
        $this->assertStringNotContainsString('SYNTHETIC TEST CONDITION',$raw);
        $this->get(route('patient.preferences.show'))->assertOk()->assertSee('SYNTHETIC TEST CONDITION')->assertHeader('Cache-Control','no-store, private');
        $this->flushSession()->actingAs($other)->get(route('patient.preferences.show'))->assertOk()->assertDontSee('SYNTHETIC TEST CONDITION');
        $this->flushSession()->actingAs($admin)->get(route('patient.preferences.show'))->assertForbidden();
        $this->flushSession()->actingAs($owner)->post(route('patient.preferences.clear'),['confirm'=>'1'])->assertRedirect(route('patient.preferences.show'));
        $this->assertNull(PatientPersonalization::where('user_id',$owner->id)->first());
        Http::assertNothingSent();
    }

    public function test_skip_preserves_patient_access_and_later_profile_completion():void
    {
        Http::fake();
        $user=User::factory()->create(['onboarding_completed_at'=>null]);
        $this->actingAs($user)->post(route('onboarding.store'),['name'=>'Demo','preferred_locale'=>'id','onboarding_intent'=>'patient','known_conditions'=>'SHOULD NOT BE STORED'])->assertRedirect(route('account.show'));
        $this->assertNull(PatientPersonalization::where('user_id',$user->id)->first());
        $this->get(route('patient.dashboard'))->assertOk()->assertSee(route('patient.preferences.show'));
        $this->post(route('patient.preferences.store'),['health_consent'=>1,'age'=>28,'goals'=>['consultation']])->assertRedirect(route('patient.preferences.show'));
        $this->assertSame(28,(int)PatientPersonalization::where('user_id',$user->id)->firstOrFail()->preferences['age']);
        Http::assertNothingSent();
    }
}
