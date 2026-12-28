@php $prefs=$preferences??[]; $section=$section??'all'; @endphp
@if(in_array($section,['all','age'],true))
<div class="health-preference-field">
    <label for="age" data-health-i18n="age">{{ __('patient_personalization.age') }}</label>
    <input type="number" min="18" max="120" inputmode="numeric" id="age" name="age" value="{{ $prefs['age']??'' }}" class="auth-input" placeholder="18+" data-health-input>
</div>
@endif
@if(in_array($section,['all','goals'],true))
<div class="health-goal-options">
    @foreach(\App\Services\Identity\PatientPersonalizationService::GOALS as $goal)
        <label class="health-goal-option">
            <svg class="health-goal-icon" aria-hidden="true" viewBox="0 0 24 24" width="34" height="34" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                @switch($goal)
                    @case('medications')<path d="M8 4h8v4l-1 1v11H9V9L8 8V4Zm2 9h4m-2-2v4"/>@break
                    @case('consultation')<path d="M4 4h16v12H9l-5 4V4Zm4 5h8m-8 3h5"/>@break
                    @case('understanding')<path d="M4 5a5 5 0 0 1 8 1 5 5 0 0 1 8-1v13a5 5 0 0 0-8 1 5 5 0 0 0-8-1V5Zm8 1v13"/>@break
                    @default<path d="M20 8c0 5-8 10-8 10S4 13 4 8a4 4 0 0 1 8-1 4 4 0 0 1 8 1Z"/>
                @endswitch
            </svg>
            <span data-health-i18n="goal_{{ $goal }}">{{ __('patient_personalization.goal_'.$goal) }}</span>
            <input type="checkbox" name="goals[]" value="{{ $goal }}" @checked(in_array($goal,$prefs['goals']??[],true)) data-health-input>
        </label>
    @endforeach
</div>
@endif
@if(in_array($section,['all','conditions'],true))
<div class="health-preference-field">
    <label for="known_conditions" data-health-i18n="conditions">{{ __('patient_personalization.conditions') }}</label>
    <textarea id="known_conditions" name="known_conditions" maxlength="500" rows="3" class="auth-input" data-health-input>{{ $prefs['known_conditions']??'' }}</textarea>
</div>
@endif
@if(in_array($section,['all','medications'],true))
<div class="health-preference-field">
    <label for="allergies" data-health-i18n="allergies">{{ __('patient_personalization.allergies') }}</label>
    <textarea id="allergies" name="allergies" maxlength="500" rows="2" class="auth-input" data-health-input>{{ $prefs['allergies']??'' }}</textarea>
</div>
<div class="health-preference-field">
    <label for="current_medications" data-health-i18n="medications">{{ __('patient_personalization.medications') }}</label>
    <textarea id="current_medications" name="current_medications" maxlength="500" rows="2" class="auth-input" data-health-input>{{ $prefs['current_medications']??'' }}</textarea>
</div>
@endif
