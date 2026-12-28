<?php

namespace App\Http\Controllers\Identity;

use App\Http\Controllers\Controller;
use App\Services\Identity\AccountService;
use App\Services\Identity\PatientPersonalizationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\View\View;

class OnboardingController extends Controller
{
    public function __construct(private AccountService $accounts) {}

    public function show(Request $request): View
    {
        return view('identity.onboarding', [
            'user' => $request->user(),
            'locales' => config('pharmasis_identity.locales', ['en']),
        ]);
    }

    public function store(Request $request, PatientPersonalizationService $profiles): RedirectResponse
    {
        $locales = config('pharmasis_identity.locales', ['en']);
        $validator = Validator::make($request->only(['name','preferred_locale','onboarding_intent','clinician_confirmation']),[
            'name' => ['nullable', 'string', 'max:255'],
            'preferred_locale' => ['required', 'string', 'in:' . implode(',', $locales)],
            'onboarding_intent' => ['required', 'string', 'in:patient,clinician'],
        ]);

        if($request->input('onboarding_intent')==='clinician' && !$request->user()->isVerifiedClinician()){
            $validator->after(function($validator)use($request){if(!$request->boolean('clinician_confirmation'))$validator->errors()->add('clinician_confirmation',__('auth_ui.onboarding_confirm_clinician_title'));});
        }
        if($validator->fails())return back()->withErrors($validator)->withInput($request->only(['name','preferred_locale','onboarding_intent']));
        $validated=$validator->validated();$health=null;
        if($validated['onboarding_intent']==='patient' && $request->user()->isPatient() && $request->boolean('health_consent')){
            $healthValidator=$profiles->validate($request);
            if($healthValidator->fails())return back()->withErrors($healthValidator)->withInput($request->only(['name','preferred_locale','onboarding_intent']));
            $health=$healthValidator->validated();
        }
        // Consent and profile save are atomic with onboarding; clinical data is never flashed to the session.
        $user=DB::transaction(function()use($request,$validated,$profiles,$health){
            $user=$this->accounts->completeOnboarding($request->user(),$validated,false);
            if($health!==null)$profiles->save($user,$health,$request->boolean('health_completion'));
            return $user;
        });
        $request->session()->put('pharmasis_lang', $user->preferred_locale);
        Cookie::queue(Cookie::make('pharmasis_lang', $user->preferred_locale, 60 * 24 * 365, '/', null, null, false, false, 'Lax'));

        if ($user->onboarding_intent === 'clinician' && ! $user->isVerifiedClinician()) {
            return redirect()->route('clinician.apply.show')
                ->with('status', __('auth_ui.onboarding_verification_notice',[], $user->preferred_locale));
        }

        return redirect()->route('account.show')->with('status', __('auth_ui.account_language_saved',[], $user->preferred_locale));
    }

    public function skip(Request $request): RedirectResponse
    {
        $this->accounts->completeOnboarding($request->user(), [
            'preferred_locale' => $request->user()->preferred_locale ?? 'en',
            'onboarding_intent' => 'patient',
        ], true);

        return redirect()->route('account.show')->with('status', __('auth_ui.account_onboarding_skipped'));
    }
}
