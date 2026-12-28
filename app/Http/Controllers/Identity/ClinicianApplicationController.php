<?php

namespace App\Http\Controllers\Identity;

use App\Http\Controllers\Controller;
use App\Services\Identity\ClinicianVerificationService;
use App\Services\Identity\PersonalDashboardService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ClinicianApplicationController extends Controller
{
    public function __construct(private ClinicianVerificationService $verifications) {}

    public function show(Request $request): View
    {
        $user = $request->user()->load(['clinicianProfile.verifications']);

        return view('identity.clinician-apply', [
            'user' => $user,
            'profile' => $user->clinicianProfile,
            'professions' => config('pharmasis_identity.professions', []),
            'jurisdictions' => config('pharmasis_identity.jurisdictions', []),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $professions = array_keys(config('pharmasis_identity.professions', ['doctor' => 'Doctor']));
        $jurisdictions = array_keys(config('pharmasis_identity.jurisdictions', ['ID' => []]));

        $validated = $request->validate([
            'legal_name' => ['required', 'string', 'max:255'],
            'profession' => ['required', 'string', 'in:' . implode(',', $professions)],
            'specialization' => ['nullable', 'string', 'max:120'],
            'jurisdiction' => ['required', 'string', 'in:' . implode(',', $jurisdictions)],
            'str_number' => ['nullable', 'string', 'max:100'],
            'str_reference' => ['nullable', 'string', 'max:255'],
            'str_is_lifetime' => ['nullable', 'boolean'],
            'str_expires_at' => ['nullable', 'date'],
            'sip_number' => ['nullable', 'string', 'max:100'],
            'sip_reference' => ['nullable', 'string', 'max:255'],
            'sip_practice_location' => ['nullable', 'string', 'max:255'],
            'sip_scope' => ['nullable', 'string', 'max:255'],
            'sip_expires_at' => ['nullable', 'date'],
            'institution_name' => ['nullable', 'string', 'max:255'],
            'institution_confirmation_ref' => ['nullable', 'string', 'max:255'],
            'action' => ['nullable', 'string', 'in:draft,submit'],
        ]);

        $submit = ($validated['action'] ?? 'submit') === 'submit';

        try {
            $profile = $this->verifications->saveApplication(
                $request->user(),
                $validated,
                $submit,
                isSynthetic: app()->environment(['local', 'testing']) && $request->boolean('is_synthetic')
            );
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['application' => $e->getMessage()]);
        }

        $message = $submit
            ? ($profile->isJurisdictionEnabled()
                ? 'Application submitted and is pending human primary-source review. Your account remains patient-level until verified.'
                : 'Application saved as pending. This jurisdiction is not enabled yet and cannot be approved.')
            : 'Draft application saved.';

        return redirect()->route('clinician.apply.show')->with('status', $message);
    }

    public function workspace(Request $request, PersonalDashboardService $dashboard): Response|RedirectResponse
    {
        $user = $request->user()->load('clinicianProfile');

        abort_unless($user->isVerifiedClinician(),403);
        if (!$user->onboarding_completed_at) return redirect()->route('onboarding.show');
        return response()->view('identity.clinician-workspace', [
            'user' => $user,
            'profile' => $user->clinicianProfile,
            'overview' => $dashboard->overview($request,$user,true),
        ])->header('Cache-Control','private, no-store');
    }
}
