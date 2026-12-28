<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Models\Billing\PaymentOrder;
use App\Services\Billing\Gateways\MidtransSnapLiveAdapter;
use App\Services\Billing\LivePaymentService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class LiveCheckoutController extends Controller
{
    public function __construct(private MidtransSnapLiveAdapter $gateway,private LivePaymentService $payments) {}

    public function show(Request $request)
    {
        abort_unless($this->gateway->isLiveConfigured() && $request->user()->isActive() && !$request->user()->isSuperAdmin(),404);
        $packages=config('pharmasis_billing.live_packages',[]);
        $selected=$request->query('plan','plus');
        abort_unless(is_string($selected) && isset($packages[$selected]),404);
        return response()->view('billing.live',['user'=>$request->user(),'packages'=>$packages,'selected'=>$selected,'package'=>$packages[$selected],
            'orders'=>LivePaymentService::orders()->where('user_id',$request->user()->id)->latest('id')->limit(10)->get(),
            'canSelect'=>$this->payments->canSelect($request->user(),$selected)])->header('Cache-Control','private, no-store');
    }

    public function create(Request $request)
    {
        abort_unless($this->gateway->canStartCheckout() && !$request->user()->isSuperAdmin(),404);
        $validated=$request->validate(['package'=>['required',Rule::in(array_keys(config('pharmasis_billing.live_packages',[])))]]);
        try {
            $order=$this->payments->prepare($request->user(),$validated['package']);
            // Browser receives only a validated provider-hosted URL; never raw credentials or payment data.
            if ($order->checkout_url && MidtransSnapLiveAdapter::trustedCheckoutUrl($order->checkout_url)
                && $order->expires_at?->isFuture()) return redirect()->away($order->checkout_url)->header('Cache-Control','private, no-store');
        } catch(\Throwable $e) {
            // Do not log provider errors with credentials, raw bodies or personal data.
            return redirect()->route('account.billing.live',['plan'=>$validated['package']])->with('live_error',true);
        }
        return redirect()->route('account.billing.live',['plan'=>$validated['package']])->with('live_pending',true);
    }

    public function check(Request $request,string $order)
    {
        abort_unless($this->gateway->isLiveConfigured() && !$request->user()->isSuperAdmin(),404);
        $local=LivePaymentService::orders()->where('user_id',$request->user()->id)->where('public_id',$order)->firstOrFail();
        try {
            $checked=$this->payments->refresh($local);
        } catch(\Throwable) {
            return redirect()->route('account.billing.live',['plan'=>$local->plan?->code??'plus'])->with('live_error',true);
        }
        return redirect()->route('account.billing.live',['plan'=>$checked->plan?->code??'plus'])->with('live_checked',true);
    }

    public function webhook(Request $request)
    {
        abort_unless($this->gateway->isLiveConfigured(),404);
        $raw=$request->getContent();
        abort_if(strlen($raw)>16384,413);
        $verified=$this->gateway->verifyWebhook([],$raw,[]);
        if (!$verified['valid']) return response()->json(['accepted'=>false],403);
        $local=LivePaymentService::orders()->where('merchant_order_id',$verified['merchant_order_id'])->first();
        if (!$local || $local->amount_minor!==$verified['amount_minor']) return response()->json(['accepted'=>false],400);
        try {
            $this->payments->refresh($local,$verified);
        } catch(\Throwable) {
            // Return a retryable response; a signed notification alone never grants entitlement.
            return response()->json(['accepted'=>false],503);
        }
        return response()->json(['accepted'=>true])->header('Cache-Control','no-store');
    }
}
