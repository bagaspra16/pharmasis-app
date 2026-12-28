<?php

namespace App\Services\Identity;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/** Counts only the account's currently retained session records; never expose report content. */
class PersonalDashboardService
{
    public function overview(Request $request, User $user, bool $clinical): array
    {
        $clinical=$clinical && $user->isVerifiedClinician();
        $today=CarbonImmutable::today(config('app.timezone'));
        $daily=[];
        for($i=6;$i>=0;$i--)$daily[$today->subDays($i)->toDateString()]=0;
        $types=['medi_check'=>0,'medi_facts'=>0,'medi_combo'=>0];
        $perspectives=['patient'=>0,'doctor'=>0];
        $records=$request->session()->get('medicheck_history',[]);
        if(!is_array($records))$records=[];
        foreach($records as $item){
            if(!is_array($item)||!array_key_exists('owner_id',$item)||$item['owner_id']!==$user->getAuthIdentifier())continue;
            $role=$item['role']??($item['result']['role']??null);
            if($role!=='patient'&&($role!=='doctor'||!$clinical))continue;
            $classification=$item['classification']??($item['result']['classification']??'medi_check');
            if(!is_string($classification)||!array_key_exists($classification,$types))continue;
            $types[$classification]++;
            $perspectives[$role]++;
            if(!is_string($item['timestamp']??null))continue;
            try{$date=CarbonImmutable::parse($item['timestamp'],config('app.timezone'))->toDateString();}
            catch(\Throwable){continue;}
            if(array_key_exists($date,$daily))$daily[$date]++;
        }
        return [
            'total'=>array_sum($types),'recent_count'=>array_sum($daily),
            'daily'=>array_map(fn($date,$count)=>['date'=>$date,'count'=>$count],array_keys($daily),array_values($daily)),
            'types'=>$types,'perspectives'=>$perspectives,
        ];
    }
}
