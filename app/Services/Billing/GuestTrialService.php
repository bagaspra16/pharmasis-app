<?php
namespace App\Services\Billing;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/** First-party opaque trial identity, not a fingerprint or patient record. The browser may clear its cookie. */
final class GuestTrialService
{
    public function enabled(): bool{return (bool)config('pharmasis_billing.guest_trial_enabled',false);}
    public function identity(Request $request): string
    {
        $token=$request->cookies->get('pharmasis_guest_trial');
        if(!is_string($token)||!preg_match('/^[a-zA-Z0-9]{48}$/D',$token))$token=$request->hasSession()?$request->session()->get('pharmasis_guest_trial'):null;
        if(!is_string($token)||!preg_match('/^[a-zA-Z0-9]{48}$/D',$token)){
            $token=Str::random(48);
            if($request->hasSession())$request->session()->put('pharmasis_guest_trial',$token);
            Cookie::queue(Cookie::make('pharmasis_guest_trial',$token,max(1,(int)config('pharmasis_billing.guest_trial_retention_days',90))*1440,'/',null,$request->isSecure(),true,false,'Lax'));
        }
        return hash('sha256',$token);
    }
    public function remaining(Request $request): array
    {
        $limit=max(0,(int)config('pharmasis_billing.guest_trial_allowance',3));
        if(!$this->enabled())return ['enabled'=>false,'allowance'=>$limit,'remaining'=>$limit];
        $token=$request->cookies->get('pharmasis_guest_trial');
        if(!is_string($token)||!preg_match('/^[a-zA-Z0-9]{48}$/D',$token))$token=$request->hasSession()?$request->session()->get('pharmasis_guest_trial'):null;
        $row=is_string($token)&&preg_match('/^[a-zA-Z0-9]{48}$/D',$token)?DB::table('billing.guest_trials')->where('trial_hash',hash('sha256',$token))->first():null;
        return ['enabled'=>true,'allowance'=>$limit,'remaining'=>max(0,$limit-(int)($row->consumed??0)-(int)($row->reserved??0))];
    }
    public function reserve(string $trialHash,string $operationKey,string $feature): string
    {
        $op=hash('sha256',$feature.':'.$operationKey);$limit=max(0,(int)config('pharmasis_billing.guest_trial_allowance',3));
        return DB::transaction(function()use($trialHash,$op,$limit,$feature){
            $now=now();DB::table('billing.guest_trials')->insertOrIgnore(['trial_hash'=>$trialHash,'consumed'=>0,'reserved'=>0,'last_seen_at'=>$now,'created_at'=>$now,'updated_at'=>$now]);
            $row=DB::table('billing.guest_trials')->where('trial_hash',$trialHash)->lockForUpdate()->first();
            $existing=DB::table('billing.guest_trial_operations')->where('trial_hash',$trialHash)->where('operation_hash',$op)->first();
            if($existing&&$existing->state!=='released')throw new ConflictHttpException('This action has already been submitted.');
            if((int)$row->consumed+(int)$row->reserved >= $limit)throw new GuestTrialExhaustedException($feature);
            if($existing)DB::table('billing.guest_trial_operations')->where('id',$existing->id)->update(['state'=>'reserved','updated_at'=>$now]);
            else DB::table('billing.guest_trial_operations')->insert(['trial_hash'=>$trialHash,'operation_hash'=>$op,'state'=>'reserved','created_at'=>$now,'updated_at'=>$now]);
            DB::table('billing.guest_trials')->where('trial_hash',$trialHash)->update(['reserved'=>(int)$row->reserved+1,'last_seen_at'=>$now,'updated_at'=>$now]);
            return $op;
        });
    }
    public function finish(string $trialHash,string $op,bool $success): void
    {
        DB::transaction(function()use($trialHash,$op,$success){$row=DB::table('billing.guest_trials')->where('trial_hash',$trialHash)->lockForUpdate()->first();$operation=DB::table('billing.guest_trial_operations')->where('trial_hash',$trialHash)->where('operation_hash',$op)->first();if(!$row||!$operation||$operation->state!=='reserved')return;if((int)$row->reserved<1)throw new \DomainException('Guest reservation mismatch');$now=now();DB::table('billing.guest_trials')->where('trial_hash',$trialHash)->update(['reserved'=>(int)$row->reserved-1,'consumed'=>(int)$row->consumed+($success?1:0),'last_seen_at'=>$now,'updated_at'=>$now]);DB::table('billing.guest_trial_operations')->where('id',$operation->id)->update(['state'=>$success?'consumed':'released','updated_at'=>$now]);});
    }
}
