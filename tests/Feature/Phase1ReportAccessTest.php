<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\ClinicianProfile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class Phase1ReportAccessTest extends TestCase
{
    private function account(string $role, int $id, ?string $status = null, bool $expired = false): User
    {
        $user = (new User())->forceFill([
            'id' => $id, 'public_id' => 'synthetic-'.$id, 'role' => $role,
            'account_status' => 'active', 'session_version' => 1,
        ]);
        if ($role === 'clinician') {
            $profile = (new ClinicianProfile())->forceFill([
                'verification_status' => $status, 'str_is_lifetime' => true,
                'sip_expires_at' => $expired ? now()->subDay() : now()->addYear(),
            ]);
            $user->setRelation('clinicianProfile', $profile);
        }
        return $user;
    }

    public function test_guest_patient_pending_and_expired_cannot_request_clinical_pipeline(): void
    {
        Http::fake();
        $request = function () {
            foreach (['route', 'screen', 'next', 'conclude'] as $endpoint) {
                $this->postJson('/medicheck/'.$endpoint, [
                    'symptoms' => 'Synthetic example', 'input' => 'Synthetic example',
                    'role' => 'doctor', 'perspective' => 'doctor',
                ])->assertForbidden()->assertJsonPath('code', 'clinical_access_denied');
            }
            $this->postJson('/medicheck/analyze', ['symptoms' => 'Synthetic example'])->assertForbidden();
        };
        $request();
        foreach ([$this->account('patient', -11), $this->account('clinician', -12, 'pending'),
                  $this->account('clinician', -13, ClinicianProfile::STATUS_VERIFIED, true)] as $user) {
            $this->actingAs($user);
            $request();
            $html = view('partials.hero-medicheck-id')->render();
            $this->assertStringNotContainsString("switchPerspective('doctor')", $html);
        }
        Http::assertNothingSent();
    }

    public function test_verified_clinician_and_super_admin_can_request_both_perspectives(): void
    {
        config(['intake.enabled' => true, 'triage.enabled' => true, 'triage.allow_unreviewed' => true]);
        Http::fake();
        foreach ([$this->account('clinician', -14, ClinicianProfile::STATUS_VERIFIED), $this->account('super_admin', -15)] as $user) {
            $this->actingAs($user);
            foreach (['patient','doctor'] as $perspective) {
                $this->postJson('/medicheck/next', ['symptoms'=>'Mild runny nose since yesterday',
                    'perspective'=>$perspective,'lang'=>'en'])
                    ->assertOk()->assertJsonPath('perspective',$perspective);
            }
            $html = view('partials.hero-medicheck-id')->render();
            $this->assertStringContainsString("switchPerspective('doctor')", $html);
            $this->assertStringContainsString("switchPerspective('patient')", $html);
        }
    }

    public function test_history_is_both_owner_and_role_scoped(): void
    {
        $patient = $this->account('patient', -16);
        $admin = $this->account('super_admin', -17);
        $entry = fn ($id, $owner, $role) => [
            'id'=>$id,'owner_id'=>$owner,'role'=>$role,'timestamp'=>'2026-12-28',
            'symptoms_preview'=>'Synthetic only','conditions'=>[],'result'=>['role'=>$role],
        ];
        $this->actingAs($patient)->withSession(['medicheck_history'=>[
            $entry('own-patient', -16, 'patient'), $entry('own-clinical', -16, 'doctor'),
            $entry('admin-clinical', -17, 'doctor'),
        ]]);
        $this->getJson('/medicheck/history')->assertOk()->assertJsonCount(1,'history')->assertJsonPath('history.0.id','own-patient');
        $this->getJson('/medicheck/history/own-clinical')->assertNotFound();
        $this->getJson('/medicheck/history/admin-clinical')->assertNotFound();
        $this->actingAs($admin)->getJson('/medicheck/history/admin-clinical')->assertOk();
        $this->getJson('/medicheck/history/own-patient')->assertNotFound();
    }
}
