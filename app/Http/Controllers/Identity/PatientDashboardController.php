<?php

namespace App\Http\Controllers\Identity;

use App\Http\Controllers\Controller;
use App\Services\Identity\PersonalDashboardService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\RedirectResponse;

class PatientDashboardController extends Controller
{
    public function __construct(private PersonalDashboardService $dashboard, private \App\Services\Identity\PatientPersonalizationService $profiles) {}

    public function show(Request $request): Response|RedirectResponse
    {
        $user=$request->user()->load('clinicianProfile');
        // Pending or expired clinician accounts receive patient-level access only.
        abort_unless($user->isActive()&&!$user->isSuperAdmin()&&!$user->isVerifiedClinician(),403);
        if (!$user->onboarding_completed_at) return redirect()->route('onboarding.show');
        return response()->view('identity.patient-dashboard',[
            'user'=>$user,'profile'=>$user->clinicianProfile,
            'overview'=>$this->dashboard->overview($request,$user,false),
            'healthPersonalization'=>$user->isPatient()?$this->profiles->get($user):null,
        ])->header('Cache-Control','private, no-store');
    }
}
