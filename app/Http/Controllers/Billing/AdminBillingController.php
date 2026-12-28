<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Services\Billing\BillingOverviewService;
use App\Models\Billing\Plan;
use App\Models\Billing\PlanEntitlement;
use App\Models\User;
use App\Services\Identity\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Super Admin aggregate-only billing & usage overview.
 * Zero patient content, zero raw prompts, zero fabricated revenue or pricing.
 */
class AdminBillingController extends Controller
{
    public function __construct(private BillingOverviewService $overview) {}

    public function index(Request $request): Response
    {
        abort_unless($request->user()?->isSuperAdmin() ?? false, 403);

        return response()->view('admin.billing', [
            'snapshot' => $this->overview->adminAggregates(),
            'sales' => app(\App\Services\Billing\SalesControlService::class)->status(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function attestSales(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin() && app()->environment('production'),403);
        $data=$request->validate(['merchant_approved'=>['accepted'],'webhook_verified'=>['accepted'],'current_password'=>['required','string','max:255']]);
        try {
            app(\App\Services\Billing\SalesControlService::class)->attest($request->user(),$data['current_password'],true,true);
        } catch(\DomainException $e) {
            return redirect()->route('admin.billing.index')->withErrors(['sales'=>__('billing.'.$e->getMessage())]);
        }
        return redirect()->route('admin.billing.index')->with('sales_saved',true);
    }

    public function sales(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin() && app()->environment('production'),403);
        $data=$request->validate(['enabled'=>['required','boolean'],'current_password'=>['required','string','max:255']]);
        try {
            app(\App\Services\Billing\SalesControlService::class)->set($request->user(),(bool)$data['enabled'],$data['current_password']);
        } catch(\DomainException $e) {
            return redirect()->route('admin.billing.index')->withErrors(['sales'=>__('billing.'.$e->getMessage())]);
        }
        return redirect()->route('admin.billing.index')->with('sales_saved',true);
    }

    /** Save an inactive plan version for review only; cannot activate purchases or grants. */
    public function draft(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin() ?? false,403);
        abort_unless(app()->environment(['local','testing']),403);
        $values=$request->validate([
            'plan_code'=>['required','in:free,premium'],
            'allowance'=>['required','integer','min:0','max:100000'],
            'currency'=>['required','in:IDR,USD'],
            'price_minor'=>['nullable','integer','min:0','max:100000000'],
            'features'=>['required','array'],
            'features.*.enabled'=>['required','boolean'],
            'features.*.cost'=>['required','integer','min:1','max:1000'],
            'current_password'=>['required','string','max:255'],
        ]);
        $definitions=config('pharmasis_billing.features',[]);
        $optional=array_filter($definitions,fn($item)=>!empty($item['chargeable'])&&empty($item['essential_unpaywalled'])&&empty($item['requires_super_admin']));
        if(array_diff_key($values['features'],$optional)||array_diff_key($optional,$values['features']))throw ValidationException::withMessages(['features'=>__('billing.draft_invalid')]);
        if($values['plan_code']==='free' && !empty($values['price_minor'])) throw ValidationException::withMessages(['price_minor'=>__('billing.draft_invalid')]);
        DB::transaction(function()use($request,$values,$definitions,$optional){
            $admin=User::query()->lockForUpdate()->findOrFail($request->user()->id);
            abort_unless($admin->isSuperAdmin(),403);
            if(!$admin->password||!Hash::check($values['current_password'],$admin->password))throw ValidationException::withMessages(['current_password'=>__('admin_settings.password_invalid')]);
            $source=Plan::query()->where('code',$values['plan_code'])->where('is_active',true)->where('is_internal',false)->orderByDesc('version')->lockForUpdate()->firstOrFail();
            $canonical=['allowance'=>(int)$values['allowance'],'currency'=>$values['currency'],'price_minor'=>$values['plan_code']==='free'?null:($values['price_minor']??null),'features'=>[]];
            foreach($optional as $key=>$definition)$canonical['features'][$key]=['enabled'=>(bool)$values['features'][$key]['enabled'],'cost'=>(int)$values['features'][$key]['cost']];
            $fingerprint=hash('sha256',json_encode($canonical));
            $latest=Plan::query()->where('code',$source->code)->orderByDesc('version')->firstOrFail();
            if(!$latest->is_active&&($latest->metadata['fingerprint']??null)===$fingerprint)return;
            $draft=Plan::query()->create(['code'=>$source->code,'version'=>$latest->version+1,'name_key'=>$source->name_key,'currency'=>$canonical['currency'],'billing_interval'=>'monthly','price_minor'=>$canonical['price_minor'],'monthly_credit_allowance'=>$canonical['allowance'],'is_active'=>false,'is_preview'=>true,'is_purchasable'=>false,'is_internal'=>false,'metadata'=>['draft_only'=>true,'fingerprint'=>$fingerprint]]);
            foreach($definitions as $key=>$definition){
                $essential=!empty($definition['essential_unpaywalled']);$choice=$canonical['features'][$key]??null;
                PlanEntitlement::query()->create(['plan_id'=>$draft->id,'feature_key'=>$key,'is_enabled'=>$essential||($choice?$choice['enabled']:false),'credit_cost'=>$essential?0:($choice?$choice['cost']:0),'is_essential_free'=>$essential]);
            }
            abort_unless(app(AuditLogger::class)->record('billing.plan_draft_created',$admin,null,'allowed','billing_plan',(string)$draft->id,['plan_code'=>$draft->code,'version'=>$draft->version,'allowance'=>$draft->monthly_credit_allowance,'currency'=>$draft->currency]),500);
        });
        return redirect()->route('admin.billing.index')->with('billing_draft_saved',true);
    }

    public function data(Request $request): JsonResponse
    {
        abort_unless($request->user()?->isSuperAdmin() ?? false, 403);

        return response()->json($this->overview->adminAggregates())
            ->header('Cache-Control', 'private, no-store');
    }
}
