<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Supported Locales (must match existing Pharmasis 11-language UI)
    |--------------------------------------------------------------------------
    */
    'locales' => ['en', 'id', 'ja', 'es', 'zh', 'ar', 'fr', 'de', 'ko', 'pt', 'ru'],

    'locale_meta' => [
        'en' => ['code' => 'en', 'name' => 'English', 'native' => 'English', 'dir' => 'ltr'],
        'id' => ['code' => 'id', 'name' => 'Indonesian', 'native' => 'Bahasa Indonesia', 'dir' => 'ltr'],
        'ja' => ['code' => 'ja', 'name' => 'Japanese', 'native' => '日本語', 'dir' => 'ltr'],
        'es' => ['code' => 'es', 'name' => 'Spanish', 'native' => 'Español', 'dir' => 'ltr'],
        'zh' => ['code' => 'zh', 'name' => 'Chinese', 'native' => '简体中文', 'dir' => 'ltr'],
        'ar' => ['code' => 'ar', 'name' => 'Arabic', 'native' => 'العربية', 'dir' => 'rtl'],
        'fr' => ['code' => 'fr', 'name' => 'French', 'native' => 'Français', 'dir' => 'ltr'],
        'de' => ['code' => 'de', 'name' => 'German', 'native' => 'Deutsch', 'dir' => 'ltr'],
        'ko' => ['code' => 'ko', 'name' => 'Korean', 'native' => '한국어', 'dir' => 'ltr'],
        'pt' => ['code' => 'pt', 'name' => 'Portuguese', 'native' => 'Português', 'dir' => 'ltr'],
        'ru' => ['code' => 'ru', 'name' => 'Russian', 'native' => 'Русский', 'dir' => 'ltr'],
    ],

    'rtl_locales' => ['ar'],

    /*
    |--------------------------------------------------------------------------
    | Admin Sensitive-Action Re-authentication Window (seconds)
    |--------------------------------------------------------------------------
    */
    'mfa_required' => (bool) env('PHARMASIS_ADMIN_MFA_REQUIRED',false),
    'reauth_window_seconds' => (int) env('PHARMASIS_REAUTH_WINDOW', 900),

    /*
    |--------------------------------------------------------------------------
    | Clinician Verification Jurisdictions & Checklists
    |--------------------------------------------------------------------------
    | Only jurisdictions marked 'enabled' => true may move to 'verified' via
    | human primary-source review. All others fail closed and remain 'pending'.
    | Pharmasis does not license clinicians and never auto-approves credentials.
    */
    'default_jurisdiction' => 'ID',

    'professions' => [
        'doctor' => 'Medical Doctor',
        'dentist' => 'Dentist',
        'pharmacist' => 'Pharmacist',
        'nurse' => 'Nurse',
        'other_regulated' => 'Other Regulated Health Professional',
    ],

    'verification_sources' => [
        'applicant_submission' => 'Applicant submission (not a primary source)',
        'konsil_manual' => 'Konsil / Ministry registry manual check',
        'satusehat_sdmk_manual' => 'SATUSEHAT SDMK manual check (authorized)',
        'local_issuer_manual' => 'Authorized licensing issuer manual check',
        'mock_primary_source' => 'Synthetic / mock primary source (non-production only)',
        'admin_governance' => 'Administrative governance action',
    ],

    'jurisdictions' => [
        'ID' => [
            'label' => 'Indonesia',
            'enabled' => true,
            'requires_str' => true,
            'requires_sip_for_practice' => true,
            'recheck_interval_days' => 180,
            'primary_sources' => [
                'konsil_manual',
                'satusehat_sdmk_manual',
                'local_issuer_manual',
                'mock_primary_source',
            ],
            'notes' => 'STR represents registration (generally lifetime for WNI with statutory exceptions); SIP grants practice authorization (generally 5 years with applicable rules). Both require primary-source check.',
        ],
        'GB' => [
            'label' => 'United Kingdom (GMC)',
            'enabled' => false,
            'requires_str' => false,
            'requires_sip_for_practice' => false,
            'recheck_interval_days' => 180,
            'primary_sources' => [],
            'notes' => 'Future expansion: requires GMC registration plus licence to practise governance review.',
        ],
        'AU' => [
            'label' => 'Australia (Ahpra)',
            'enabled' => false,
            'requires_str' => false,
            'requires_sip_for_practice' => false,
            'recheck_interval_days' => 180,
            'primary_sources' => [],
            'notes' => 'Future expansion: requires Ahpra register governance review.',
        ],
        'US' => [
            'label' => 'United States (State Medical Board / FSMB)',
            'enabled' => false,
            'requires_str' => false,
            'requires_sip_for_practice' => false,
            'recheck_interval_days' => 180,
            'primary_sources' => [],
            'notes' => 'Future expansion: requires state-specific board / FSMB verification agreement.',
        ],
    ],
];
