<?php

namespace App\Http\Controllers\Identity;

use App\Http\Controllers\Controller;
use App\Services\Identity\AuditLogger;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailVerificationController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function notice(Request $request): View|RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('account.show');
        }

        return view('auth.verify-email');
    }

    public function verify(EmailVerificationRequest $request): RedirectResponse
    {
        $request->fulfill();
        $user = $request->user();

        $this->audit->record('auth.email_verified', $user, $user, 'allowed', 'user', $user->public_id);

        return redirect()->route('account.show')->with('status', 'Email address verified.');
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user->hasVerifiedEmail()) {
            return redirect()->route('account.show');
        }

        $user->sendEmailVerificationNotification();
        $this->audit->record('auth.email_verification_sent', $user, $user, 'info', 'user', $user->public_id);

        return back()->with('status', 'Verification link sent.');
    }
}
