<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Models\Billing\PaymentOrder;
use App\Models\Billing\Plan;
use App\Services\Billing\Gateways\MidtransSnapSandboxAdapter;
use App\Services\Billing\CreditLedgerService;
use App\Services\Billing\EntitlementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class SandboxCheckoutController extends Controller
{
    public function __construct(private MidtransSnapSandboxAdapter $gateway) {}

    private function authorizeSandbox(Request $request): void
    {
        abort_unless($request->user()?->isActive() && $this->gateway->isSandboxConfigured(),404);
    }
    private function owned(Request $request)
    {
        return PaymentOrder::query()->where('user_id',$request->user()->id)->where('is_sandbox',true)
            ->where('is_synthetic',true)->where('provider','midtrans_snap')->where('merchant_order_id','like','pharmasis-sandbox-%');
    }
    public function show(Request $request)
    {
        $this->authorizeSandbox($request);
        $packages=config('pharmasis_billing.sandbox_packages',[]);
        $selected=$request->query('plan','plus');
        abort_unless(is_string($selected)&&isset($packages[$selected]),404);
        if (!EntitlementService::canSelectSandboxPackage(app(EntitlementService::class)->resolveEffectivePlan($request->user())?->code,$selected)) return redirect()->route('account.billing');
        return response()->view('billing.sandbox',[
            'user'=>$request->user(),'orders'=>$this->owned($request)->latest('id')->limit(6)->get(),
            'selected'=>$selected,'package'=>$packages[$selected],
            'sandboxClientKey'=>$this->gateway->sandboxClientKey(),
            'demoUpgradeEnabled'=>app(CreditLedgerService::class)->demoSandboxAllowed($request->user()),
        ])->header('Cache-Control','private, no-store');
    }
    public function create(Request $request)
    {
        $this->authorizeSandbox($request);
        $packages=config('pharmasis_billing.sandbox_packages',[]);
        $validated=$request->validate(['method'=>['required',Rule::in(array_keys(MidtransSnapSandboxAdapter::METHODS))],'package'=>['required',Rule::in(array_keys($packages))]]);
        abort_unless(EntitlementService::canSelectSandboxPackage(app(EntitlementService::class)->resolveEffectivePlan($request->user())?->code,$validated['package']),409,__('billing.plan_current'));
        $package=$packages[$validated['package']];
        // Never accept browser-supplied user, plan, amount or currency.
        $plan=Plan::query()->where('code','admin_internal')->where('is_active',true)->firstOrFail();
        $id='pharmasis-sandbox-'.Str::lower(Str::random(24));
        $order=PaymentOrder::query()->create([
            'user_id'=>$request->user()->id,'plan_id'=>$plan->id,'provider'=>'midtrans_snap',
            'merchant_order_id'=>$id,'amount_minor'=>$package['amount_minor'],'currency'=>$package['currency'],'status'=>PaymentOrder::STATUS_DRAFT,
            'is_sandbox'=>true,'is_synthetic'=>true,'idempotency_key'=>$id,'expires_at'=>now()->addHour(),
        ]);
        try {
            $result=$this->gateway->createCheckout($order,['method'=>$validated['method']]);
            $order->update(['status'=>PaymentOrder::STATUS_PENDING]);
            if($request->expectsJson())return response()->json(['snap_token'=>$result['snap_token'],'redirect_url'=>$result['redirect_url'],'order_id'=>$order->public_id,'status_url'=>route('account.billing.sandbox.status',['order'=>$order->public_id])])->header('Cache-Control','private, no-store');
            return redirect()->away($result['redirect_url'])->header('Cache-Control','private, no-store');
        } catch(\Throwable $e) {
            // Unknown network status is deliberately not recorded as failed; user can reconcile.
            if($request->expectsJson())return response()->json(['message'=>__('billing.sandbox_error')],502);
            return redirect()->route('account.billing.sandbox')->with('sandbox_error',true);
        }
    }
    public function check(Request $request,string $order)
    {
        $this->authorizeSandbox($request);
        $local=$this->owned($request)->where('public_id',$order)->firstOrFail();
        try {
            $status=$this->gateway->queryStatus($local);
            $activated=DB::transaction(function() use($local,$status,$request){
                $locked=PaymentOrder::query()->lockForUpdate()->findOrFail($local->id);
                // Never trust callback values or regress a settled order.
                if(in_array($locked->status,[PaymentOrder::STATUS_PAID,PaymentOrder::STATUS_REFUNDED,PaymentOrder::STATUS_CHARGEBACK],true)
                    && !in_array($status['status'],[PaymentOrder::STATUS_PAID,PaymentOrder::STATUS_REFUNDED,PaymentOrder::STATUS_CHARGEBACK],true)) return false;
                $locked->status=$status['status'];
                if(!empty($status['provider_transaction_id']))$locked->provider_transaction_id=$status['provider_transaction_id'];
                if($locked->status===PaymentOrder::STATUS_PAID && !$locked->settled_at)$locked->settled_at=now();
                $locked->save();
                return $locked->status===PaymentOrder::STATUS_PAID ? app(CreditLedgerService::class)->activateSandboxDemo($request->user(),$locked) : false;
            });
        } catch(\Throwable $e){
            if($request->expectsJson())return response()->json(['message'=>__('billing.sandbox_error')],502);
            return redirect()->route('account.billing.sandbox')->with('sandbox_error',true);
        }
        if($activated)$request->session()->flash('sandbox_activated',true);
        if($request->expectsJson())return response()->json(['status'=>$local->fresh()->status,'activated'=>$activated,'billing_url'=>route('account.billing')])->header('Cache-Control','private, no-store');
        return redirect()->route('account.billing.sandbox')->with('sandbox_checked',true);
    }
}
