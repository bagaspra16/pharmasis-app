<?php
namespace App\Http\Controllers\Identity;

use App\Http\Controllers\Controller;
use App\Services\Identity\PatientPersonalizationService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

class PatientPersonalizationController extends Controller
{
    public function __construct(private PatientPersonalizationService $profiles){}
    public function show(Request $request): Response
    {
        $user=$request->user();abort_unless($user->isActive()&&$user->isPatient(),403);
        $personalization=$this->profiles->get($user);
        return response()->view('identity.patient-preferences',['user'=>$user,'preferences'=>$personalization?->preferences??[],'personalization'=>$personalization])
            ->header('Cache-Control','private, no-store');
    }
    public function store(Request $request): RedirectResponse
    {
        $user=$request->user();abort_unless($user->isActive()&&$user->isPatient(),403);
        $validator=$this->profiles->validate($request);
        if($validator->fails())return back()->withErrors($validator);
        $this->profiles->save($user,$validator->validated());
        return redirect()->route('patient.preferences.show')->with('status',__('patient_personalization.saved'));
    }
    public function destroy(Request $request): RedirectResponse
    {
        $user=$request->user();abort_unless($user->isActive()&&$user->isPatient(),403);
        $request->validate(['confirm'=>['required','accepted']]);
        $this->profiles->clear($user);
        return redirect()->route('patient.preferences.show')->with('status',__('patient_personalization.deleted'));
    }
}
