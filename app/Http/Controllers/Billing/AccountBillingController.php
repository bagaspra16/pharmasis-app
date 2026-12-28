<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Services\Billing\BillingOverviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\RedirectResponse;

/**
 * Own-account read-only plan, credit, and usage history views.
 * Never exposes purchase mutations, refunds, adjustments, or other users' data.
 */
class AccountBillingController extends Controller
{
    public function __construct(private BillingOverviewService $overview) {}

    public function show(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null && $user->isActive(), 403);
        if($user->isSuperAdmin())return redirect()->route('admin.billing.index');

        return response()->view('billing.account', [
            'user' => $user,
            'summary' => $this->overview->userSummary($user),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function data(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null && $user->isActive(), 403);
        if($user->isSuperAdmin())return redirect()->route('admin.billing.data');

        return response()->json($this->overview->userSummary($user))
            ->header('Cache-Control', 'private, no-store');
    }
}
