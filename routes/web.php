<?php

use App\Http\Controllers\BotChallengeController;
use App\Http\Controllers\Billing\AccountBillingController;
use App\Http\Controllers\Billing\AdminBillingController;
use App\Http\Controllers\DrugController;
use App\Http\Controllers\FacilityController;
use App\Http\Controllers\Identity\AccountController;
use App\Http\Controllers\Identity\PatientDashboardController;
use App\Http\Controllers\Identity\PatientPersonalizationController;
use App\Http\Controllers\Identity\AdminVerificationController;
use App\Http\Controllers\Identity\AdminDashboardController;
use App\Http\Controllers\Identity\AdminAssistantController;
use App\Http\Controllers\Identity\AuthController;
use App\Http\Controllers\Identity\ClinicianApplicationController;
use App\Http\Controllers\Identity\EmailVerificationController;
use App\Http\Controllers\Identity\GoogleAuthController;
use App\Http\Controllers\Identity\OnboardingController;
use App\Http\Controllers\Identity\PasswordResetController;
use App\Http\Controllers\MediCheckController;
use Illuminate\Support\Facades\Route;

Route::get('/billing/trial-status', function(\Illuminate\Http\Request $request){
    abort_if($request->user()!==null,403);
    return response()->json(app(\App\Services\Billing\GuestTrialService::class)->remaining($request))->header('Cache-Control','private, no-store');
})->middleware('throttle:15,1,guest_trial_status')->name('billing.trial.status');
Route::get('/', [DrugController::class , 'home'])->middleware(['active.account', \App\Http\Middleware\EnsureMediCheckPerspective::class])->name('home');
Route::redirect('/id', '/')->name('social.home');
Route::get('/search', [DrugController::class , 'searchPage'])->name('drugs.search');
Route::get('/drugs/{id}', [DrugController::class , 'show'])->name('drugs.show');
Route::get('/drugs/fda/{slug}', [DrugController::class , 'showFda'])->name('drugs.show_fda');
Route::get('/interactions', [DrugController::class , 'interactionPage'])->name('interactions.index');

// ── Browser check ────────────────────────────────────────────────────────────
Route::post('/bot/verify', [BotChallengeController::class, 'verify'])->name('bot.verify');
// Risk check receives no symptoms or patient context. The middleware remains authoritative.
Route::post('/bot/preflight', fn () => response()->noContent()->header('Cache-Control', 'no-store'))->name('bot.preflight');




// ── CSRF token refresh (keeps long-lived tabs working without disabling CSRF) ─
Route::get('/csrf-token', function () {
    return response()->json(['token' => csrf_token()], 200, [
        'Cache-Control' => 'no-store, no-cache, must-revalidate, private',
        'Pragma' => 'no-cache',
    ]);
})->middleware('throttle:60,1,csrf')->name('csrf.token');

// ── Nearby healthcare facilities ──────────────────────────────────────────────
Route::get('/facilities', [FacilityController::class, 'index'])->name('facilities.index');
Route::post('/facilities/locate', [FacilityController::class, 'locate'])->middleware('throttle:30,1,facilities')->name('facilities.locate');
Route::post('/facilities/geocode', [FacilityController::class, 'geocode'])->middleware('throttle:20,1,geocode')->name('facilities.geocode');
Route::post('/facilities/search', [FacilityController::class, 'search'])->middleware('throttle:30,1,facilities')->name('facilities.search');
Route::post('/facilities/photos', [FacilityController::class, 'photos'])->middleware('throttle:30,1,facilities')->name('facilities.photos');

// ── MediCheck AI ─────────────────────────────────────────────────────────────
Route::middleware(['active.account', \App\Http\Middleware\EnsureMediCheckPerspective::class])->group(function () {
    Route::post('/medicheck/route', [MediCheckController::class, 'route'])->name('medicheck.route');
    Route::post('/medicheck/analyze', [MediCheckController::class, 'analyze'])->name('medicheck.analyze');
    Route::post('/medicheck/transcribe', [MediCheckController::class, 'transcribe'])->name('medicheck.transcribe');
    Route::post('/medicheck/screen', [MediCheckController::class, 'screen'])->name('medicheck.screen');
    Route::post('/medicheck/next', [MediCheckController::class, 'next'])->name('medicheck.next');
    Route::post('/medicheck/conclude', [MediCheckController::class, 'conclude'])->name('medicheck.conclude');
    Route::get('/medicheck/history', [MediCheckController::class, 'history'])->name('medicheck.history');
    Route::get('/medicheck/history/{id}', [MediCheckController::class, 'historyItem'])->name('medicheck.history.item');
});

// ── i18n Static Asset Fallback Route ─────────────────────────────────────────
Route::get('/js/pharmasis-i18n.js', function () {
    $paths = [
        public_path('js/pharmasis-i18n.js'),
        base_path('public/js/pharmasis-i18n.js'),
    ];
    foreach ($paths as $path) {
        if (file_exists($path)) {
            return response(file_get_contents($path), 200, [
                'Content-Type' => 'application/javascript; charset=utf-8',
                'Cache-Control' => 'public, max-age=31536000',
            ]);
        }
    }
    abort(404);
});

// ── Phase 1 Identity, Onboarding & Verification Foundation ───────────────────
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1,login')->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1,register')->name('register.store');

    Route::get('/forgot-password', [PasswordResetController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->middleware('throttle:5,1,forgot')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:10,1,reset')->name('password.update');
});

// Google OAuth handles both guest sign-in and authenticated explicit account linking
Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])->middleware('throttle:15,1,oauth')->name('auth.google.redirect');
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->middleware('throttle:20,1,oauth')->name('auth.google.callback');

Route::middleware(['auth', 'active.account'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Re-authentication for sensitive admin actions
    Route::get('/auth/reauth', [AuthController::class, 'showReauth'])->name('auth.reauth.show');
    Route::post('/auth/reauth', [AuthController::class, 'confirmReauth'])->middleware('throttle:10,1,reauth')->name('auth.reauth.confirm');

    // Email verification
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])->middleware('signed')->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])->middleware('throttle:6,1,verify')->name('verification.send');

    // Role-aware onboarding (with skip option)
    Route::get('/onboarding', [OnboardingController::class, 'show'])->name('onboarding.show');
    Route::post('/onboarding', [OnboardingController::class, 'store'])->name('onboarding.store');
    Route::post('/onboarding/skip', [OnboardingController::class, 'skip'])->name('onboarding.skip');

    // Authenticated account settings (own data only)
    Route::get('/patient/dashboard', [PatientDashboardController::class, 'show'])->name('patient.dashboard');
    Route::get('/patient/preferences',[PatientPersonalizationController::class,'show'])->name('patient.preferences.show');
    Route::post('/patient/preferences',[PatientPersonalizationController::class,'store'])->middleware('throttle:12,1,patient_preferences')->name('patient.preferences.store');
    Route::post('/patient/preferences/clear',[PatientPersonalizationController::class,'destroy'])->middleware('throttle:6,1,patient_preferences_clear')->name('patient.preferences.clear');
    Route::get('/account', [AccountController::class, 'show'])->name('account.show');
    Route::get('/account/settings', [AccountController::class, 'show'])->name('account.settings');
    Route::post('/account/settings/password', [AccountController::class, 'updatePassword'])->middleware(['role:super_admin','throttle:6,1,admin_password'])->name('account.settings.password');
    Route::post('/account/settings/sessions', [AccountController::class, 'revokeOtherSessions'])->middleware(['role:super_admin','throttle:6,1,admin_sessions'])->name('account.settings.sessions');
    Route::post('/account/locale', [AccountController::class, 'updateLocale'])->name('account.locale');
    Route::get('/account/billing', [AccountBillingController::class, 'show'])->name('account.billing');
    Route::get('/account/billing/sandbox', [\App\Http\Controllers\Billing\SandboxCheckoutController::class, 'show'])->name('account.billing.sandbox');
    Route::post('/account/billing/sandbox', [\App\Http\Controllers\Billing\SandboxCheckoutController::class, 'create'])->middleware('throttle:4,1,sandbox_checkout')->name('account.billing.sandbox.create');
    Route::post('/account/billing/sandbox/{order}/status', [\App\Http\Controllers\Billing\SandboxCheckoutController::class, 'check'])->middleware('throttle:10,1,sandbox_status')->name('account.billing.sandbox.status');
    Route::get('/account/billing/live', [\App\Http\Controllers\Billing\LiveCheckoutController::class, 'show'])->name('account.billing.live');
    Route::post('/account/billing/live', [\App\Http\Controllers\Billing\LiveCheckoutController::class, 'create'])->middleware('throttle:4,1,live_checkout')->name('account.billing.live.create');
    Route::post('/account/billing/live/{order}/status', [\App\Http\Controllers\Billing\LiveCheckoutController::class, 'check'])->middleware('throttle:10,1,live_status')->name('account.billing.live.status');
    Route::get('/account/billing/data', [AccountBillingController::class, 'data'])->middleware('throttle:30,1,account_billing')->name('account.billing.data');
    Route::post('/account/link/google/disconnect', [GoogleAuthController::class, 'disconnect'])->name('auth.google.disconnect');

    // Clinician application (accessible to authenticated users; NEVER grants clinician role)
    Route::get('/clinician/apply', [ClinicianApplicationController::class, 'show'])->name('clinician.apply.show');
    Route::post('/clinician/apply', [ClinicianApplicationController::class, 'store'])->middleware('throttle:15,1,clinician_apply')->name('clinician.apply.store');

    // Verified clinician workspace (requires role='clinician' AND currently verified non-expired profile)
    Route::get('/clinician/workspace', [ClinicianApplicationController::class, 'workspace'])
        ->middleware('role:verified_clinician')
        ->name('clinician.workspace');

    // Super Admin verification queue & user governance (no health content)
    Route::prefix('admin')->name('admin.')->middleware('role:super_admin')->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/overview-data', [AdminDashboardController::class, 'snapshot'])->middleware('throttle:30,1,admin_overview')->name('overview.data');
        Route::post('/assistant', [AdminAssistantController::class, 'ask'])->middleware('throttle:12,1,admin_assistant')->name('assistant.ask');
        Route::post('/assistant/transcribe', [AdminAssistantController::class, 'transcribe'])->middleware('throttle:6,1,admin_assistant_voice')->name('assistant.transcribe');
        Route::get('/assistant/history', [AdminAssistantController::class, 'history'])->middleware('throttle:30,1,admin_assistant_history')->name('assistant.history');
        Route::post('/assistant/history/clear', [AdminAssistantController::class, 'clearHistory'])->middleware('throttle:6,1,admin_assistant_history_clear')->name('assistant.history.clear');
        Route::get('/verifications', [AdminVerificationController::class, 'index'])->name('verifications.index');
        Route::get('/verifications/{profile}', [AdminVerificationController::class, 'show'])->name('verifications.show');
        Route::post('/verifications/{profile}/decision', [AdminVerificationController::class, 'decide'])
            ->middleware('reauth')
            ->name('verifications.decide');

        Route::get('/users', [AdminVerificationController::class, 'users'])->name('users.index');
        Route::post('/users/{user:public_id}/status', [AdminVerificationController::class, 'updateUserStatus'])
            ->middleware('reauth')
            ->name('users.status');

        Route::get('/billing', [AdminBillingController::class, 'index'])->name('billing.index');
        Route::get('/billing/data', [AdminBillingController::class, 'data'])->middleware('throttle:30,1,admin_billing')->name('billing.data');
        Route::post('/billing/sales/attest', [AdminBillingController::class,'attestSales'])->middleware('throttle:4,1,admin_billing_attestation')->name('billing.sales.attest');
        Route::post('/billing/sales', [AdminBillingController::class,'sales'])->middleware('throttle:4,1,admin_billing_sales')->name('billing.sales');
        Route::post('/billing/drafts', [AdminBillingController::class, 'draft'])->middleware('throttle:6,1,admin_billing_draft')->name('billing.drafts');
    });
});

// Note: The insecure /sync-env HTTP route with a static token has been removed.
// Manage secrets and environment variables via server configuration or a secret manager.