<?php
namespace App\Services\Identity;

use App\Models\PatientPersonalization;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidationResult;

class PatientPersonalizationService
{
    public const GOALS=['medications','consultation','understanding','general'];
    public const VERSION='local-v1';
    public function validate(Request $request): ValidationResult
    {
        return Validator::make($request->only(['health_consent','age','goals','known_conditions','allergies','current_medications']),[
            'health_consent'=>['required','accepted'],
            'age'=>['nullable','integer','min:18','max:120'],
            'goals'=>['nullable','array','max:4'],
            'goals.*'=>['string','distinct','in:'.implode(',',self::GOALS)],
            'known_conditions'=>['nullable','string','max:500'],
            'allergies'=>['nullable','string','max:500'],
            'current_medications'=>['nullable','string','max:500'],
        ]);
    }
    public function get(User $user): ?PatientPersonalization
    {
        abort_unless($user->isActive()&&!$user->isSuperAdmin()&&!$user->isVerifiedClinician(),403);
        return PatientPersonalization::where('user_id',$user->id)->first();
    }
    public function save(User $user, array $validated, bool $complete=true): PatientPersonalization
    {
        abort_unless($user->isActive()&&$user->isPatient()&&!empty($validated['health_consent']),403);
        unset($validated['health_consent']);
        $validated['profile_complete']=$complete;
        return PatientPersonalization::updateOrCreate(['user_id'=>$user->id],[
            'preferences'=>array_filter($validated,fn($value)=>$value!==null&&$value!==''&&$value!==[]),
            'consented_at'=>now(),'consent_version'=>self::VERSION,
        ]);
    }
    public function clear(User $user): void
    {
        abort_unless($user->isActive()&&!$user->isSuperAdmin()&&!$user->isVerifiedClinician(),403);
        PatientPersonalization::where('user_id',$user->id)->delete();
    }
}
