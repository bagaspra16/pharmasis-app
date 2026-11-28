<?php

return [
    'unknown' => "I don't know",
    'declined' => 'Prefer not to say',
    'none' => 'None of these',
    'noted' => 'Already noted from your message:',
    'meds_hint' => 'Add current medicines (with dose if known), past medicines, and allergies separately, or enter freely below. Do not include full names or ID numbers.',
    'questions' => [
        'associated' => 'Do you also have any of these?',
        'severity' => 'How bad is it?',
        'meds' => 'Do you take any regular medicine, or have any medicine allergy?',
        'allergies' => 'Does the patient have any medicine, food, or other allergies?',
        'patient' => 'Who is experiencing these symptoms?',
        'clarify' => 'Some details seem mixed — could you clarify which reflects the current condition?',
    ],
    'clinician_questions' => [
        'red_flags' => 'Emergency red-flag screening (rule out urgent criteria)',
        'age' => 'Patient age bracket',
        'duration' => 'Onset / duration of presenting complaint',
        'associated' => 'Targeted associated symptoms',
        'severity' => 'Symptom severity grade',
        'risk' => 'High-risk comorbidities / pregnancy status',
        'meds' => 'Active medications & documented allergies',
        'patient' => 'Patient subject vs informant',
        'clarify' => 'Clarify conflicting history or severity entries',
    ],
    'stages' => [
        1 => 'Safety Check',
        2 => 'Clinical Context',
        3 => 'Health History',
    ],
    'clarify_choices' => [
        'active_severe'   => 'Yes — currently severe or ongoing',
        'active_mild'     => 'Yes — currently mild / manageable',
        'past_or_resolved'=> 'No / resolved (mentioned past history)',
    ],
    'patient_roles' => [
        'self'   => 'Myself',
        'child'  => 'My child / dependent',
        'parent' => 'Parent / older relative',
        'other'  => 'Another person / patient',
    ],
    'allergy_suggestions' => ['Penicillin / Amoxicillin', 'Sulfa drugs', 'NSAIDs / Ibuprofen', 'Aspirin', 'Paracetamol', 'Latex', 'Seafood / Peanuts'],
    'severities' => ['Mild: I can do normal activities', 'Moderate: it gets in the way', 'Severe: I cannot do normal activities'],
    'known' => [
        'age' => ['under_3_months' => 'age under 3 months', '3_months_to_4' => 'age 3 months to 4 years', '5_to_17' => 'age 5 to 17', '18_to_64' => 'age 18 to 64', '65_plus' => 'age 65 or older'],
        'duration' => ['under_3' => 'less than 3 days', '3_to_7' => '3 to 7 days', 'over_7' => 'more than 7 days'],
        'severity' => ['mild' => 'mild', 'severe' => 'severe'],
    ],
];
