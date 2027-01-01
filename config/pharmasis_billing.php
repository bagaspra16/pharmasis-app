<?php

$packages = [
    'plus' => ['amount_minor' => 19000, 'credits' => 20, 'currency' => 'IDR'],
    'plus_max' => ['amount_minor' => 29000, 'credits' => 40, 'currency' => 'IDR'],
];

return [
    /*
    |--------------------------------------------------------------------------
    | Enforcement & Pilot Feature Flags (SAFE DEFAULTS)
    |--------------------------------------------------------------------------
    | Enforcement stays OFF by default until pricing, allowances, legal/privacy
    | governance, and market research are formally approved by the owner.
    | Shadow mode records non-sensitive usage telemetry only without blocking
    | users or deducting real balances. Paid purchases remain disabled.
    */
    'enforcement_enabled' => (bool) env('PHARMASIS_BILLING_ENFORCEMENT_ENABLED', false),
    'shadow_mode_enabled' => (bool) env('PHARMASIS_BILLING_SHADOW_MODE_ENABLED', true),
    'purchases_enabled' => (bool) env('PHARMASIS_BILLING_PURCHASES_ENABLED', false),

    // Owner-selected first pricing experiment; Sandbox only, never activates paid entitlement.
    'sandbox_demo_account_email' => 'demo.patient@pharmasis.test',
    'sandbox_demo_usage_enabled' => true,
    'sandbox_packages' => $packages,
    'live_packages' => $packages,
    'guest_trial_allowance' => 3,
    'guest_trial_enabled' => (bool) env('PHARMASIS_BILLING_GUEST_TRIAL_ENABLED', false),
    'guest_trial_retention_days' => 90,
    // Existing guest trial quotas are unchanged. New sign-in/usage analytics require separate privacy approval.
    'guest_analytics_enabled' => (bool) env('PHARMASIS_BILLING_GUEST_ANALYTICS_ENABLED', false),
    'default_plan_code' => 'free',
    'default_currency' => 'IDR',
    'period_days' => 30,
    'rollover_unused_credits' => false,

    /*
    |--------------------------------------------------------------------------
    | Allowlisted Cost Usage Metadata & Optional Rate Table
    |--------------------------------------------------------------------------
    | Leave rates empty until commercial provider rates are confirmed.
    | Estimated costs are stored as integer minor units only when a rate
    | version is explicitly configured.
    */
    'rate_version' => null,
    'model_rates_minor_per_1k_tokens' => [
        // Example format (disabled / unapproved):
        // 'openai/gpt-oss-120b' => ['input' => 0, 'output' => 0, 'currency' => 'IDR'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Server-Only Versioned Plans (PILOT PLACEHOLDERS — NOT FINAL PRICING)
    |--------------------------------------------------------------------------
    | Identity role (patient, clinician, super_admin) is strictly independent
    | from plan. Premium never bypasses RBAC, clinician verification/expiry,
    | consent, or technical abuse rate limits.
    */
    'plans' => [
        [
            'code' => 'free',
            'version' => 1,
            'name_key' => 'billing.plan_free',
            'currency' => 'IDR',
            'billing_interval' => 'monthly',
            'price_minor' => null,
            'is_preview' => true,
            'is_purchasable' => false,
            'is_internal' => false,
            'is_active' => true,
            'monthly_credit_allowance' => (int) env('PHARMASIS_BILLING_FREE_ALLOWANCE', 5),
            'fair_use_rpm' => 20,
            'metadata' => [
                'placeholder' => true,
                'note' => 'Pilot placeholder allowance. Subject to market research approval.',
            ],
        ],
        [
            'code' => 'premium',
            'version' => 1,
            'name_key' => 'billing.plan_premium',
            'currency' => 'IDR',
            'billing_interval' => 'monthly',
            'price_minor' => null,
            'is_preview' => true,
            'is_purchasable' => false,
            'is_internal' => false,
            'is_active' => true,
            'monthly_credit_allowance' => (int) env('PHARMASIS_BILLING_PREMIUM_ALLOWANCE', 200),
            'fair_use_rpm' => 40,
            'metadata' => [
                'placeholder' => true,
                'note' => 'Preview tier only. Not purchasable; price not finalized.',
            ],
        ],
        [
            'code' => 'admin_internal',
            'version' => 1,
            'name_key' => 'billing.plan_admin_internal',
            'currency' => 'IDR',
            'billing_interval' => 'none',
            'price_minor' => null,
            'is_preview' => false,
            'is_purchasable' => false,
            'is_internal' => true,
            'is_active' => true,
            'monthly_credit_allowance' => 0,
            'fair_use_rpm' => 60,
            'metadata' => [
                'internal_only' => true,
                'note' => 'Super admin product-quota bypass only. Technical rate limits still apply.',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Feature Matrix (Server-Authoritative)
    |--------------------------------------------------------------------------
    | essential_unpaywalled = true guarantees the feature can NEVER be blocked
    | by quota or plan entitlement (drug references, safety warnings, emergency
    | triage, facilities, core interactions).
    */
    'features' => [
        'drug_reference' => [
            'label_key' => 'billing.feature_drug_reference',
            'chargeable' => false,
            'essential_unpaywalled' => true,
            'credit_cost' => 0,
            'safe_reserve_supported' => false,
        ],
        'emergency_triage' => [
            'label_key' => 'billing.feature_emergency_triage',
            'chargeable' => false,
            'essential_unpaywalled' => true,
            'credit_cost' => 0,
            'safe_reserve_supported' => false,
        ],
        'interactions_core' => [
            'label_key' => 'billing.feature_interactions_core',
            'chargeable' => false,
            'essential_unpaywalled' => true,
            'credit_cost' => 0,
            'safe_reserve_supported' => false,
        ],
        'facilities_lookup' => [
            'label_key' => 'billing.feature_facilities_lookup',
            'chargeable' => false,
            'essential_unpaywalled' => true,
            'credit_cost' => 0,
            'safe_reserve_supported' => false,
        ],
        'medicheck_route' => [
            'label_key' => 'billing.feature_medicheck_route',
            'chargeable' => false,
            'essential_unpaywalled' => true,
            'credit_cost' => 0,
            'safe_reserve_supported' => false,
            'plans' => ['free' => true, 'premium' => true, 'admin_internal' => true],
        ],
        'medicheck_screen' => [
            'label_key' => 'billing.feature_medicheck_screen',
            'chargeable' => false,
            'essential_unpaywalled' => true,
            'credit_cost' => 0,
            'safe_reserve_supported' => false,
            'plans' => ['free' => true, 'premium' => true, 'admin_internal' => true],
        ],
        'medicheck_conclude' => [
            'label_key' => 'billing.feature_medicheck_conclude',
            'chargeable' => false,
            'essential_unpaywalled' => true,
            'credit_cost' => 0,
            'safe_reserve_supported' => false,
            'plans' => ['free' => true, 'premium' => true, 'admin_internal' => true],
        ],
        'medifacts_report' => [
            'label_key' => 'billing.feature_medifacts_report',
            'chargeable' => true,
            'essential_unpaywalled' => false,
            'credit_cost' => 1,
            'safe_reserve_supported' => true,
            'plans' => ['free' => true, 'premium' => true, 'admin_internal' => true],
        ],
        'medicheck_report' => [
            'label_key' => 'billing.feature_medicheck_report',
            'chargeable' => true,
            'essential_unpaywalled' => false,
            'credit_cost' => 1,
            'safe_reserve_supported' => true,
            'plans' => ['free' => true, 'premium' => true, 'admin_internal' => true],
        ],
        'medicombo_report' => [
            'label_key' => 'billing.feature_medicombo_report',
            'chargeable' => true,
            'essential_unpaywalled' => false,
            'credit_cost' => 1,
            'safe_reserve_supported' => true,
            'plans' => ['free' => true, 'premium' => true, 'admin_internal' => true],
        ],
        'medicheck_analyze_clinical' => [
            'label_key' => 'billing.feature_medicheck_analyze',
            'chargeable' => true,
            'essential_unpaywalled' => false,
            'credit_cost' => 3,
            'safe_reserve_supported' => true,
            'requires_clinical_role' => true,
            'plans' => ['free' => true, 'premium' => true, 'admin_internal' => true],
        ],
        'medicheck_transcribe' => [
            'label_key' => 'billing.feature_medicheck_transcribe',
            'chargeable' => true,
            'essential_unpaywalled' => false,
            'credit_cost' => 1,
            'safe_reserve_supported' => true,
            'plans' => ['free' => true, 'premium' => true, 'admin_internal' => true],
        ],
        'ai_simplify' => [
            'label_key' => 'billing.feature_ai_simplify',
            'chargeable' => true,
            'essential_unpaywalled' => false,
            'credit_cost' => 1,
            'safe_reserve_supported' => true,
            'plans' => ['free' => true, 'premium' => true, 'admin_internal' => true],
        ],
        'ai_humanize_drug' => [
            'label_key' => 'billing.feature_ai_humanize_drug',
            'chargeable' => true,
            'essential_unpaywalled' => false,
            'credit_cost' => 2,
            'safe_reserve_supported' => true,
            'plans' => ['free' => true, 'premium' => true, 'admin_internal' => true],
        ],
        'mediops_assistant' => [
            'label_key' => 'billing.feature_mediops_assistant',
            'chargeable' => false,
            'essential_unpaywalled' => false,
            'credit_cost' => 0,
            'safe_reserve_supported' => false,
            'requires_super_admin' => true,
            'plans' => ['free' => false, 'premium' => false, 'admin_internal' => true],
        ],
        'mediops_transcribe' => [
            'label_key' => 'billing.feature_mediops_transcribe',
            'chargeable' => false,
            'essential_unpaywalled' => false,
            'credit_cost' => 0,
            'safe_reserve_supported' => false,
            'requires_super_admin' => true,
            'plans' => ['free' => false, 'premium' => false, 'admin_internal' => true],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Stage 2B / Phase 3 Payment Gateway Adapter Configuration (INACTIVE STUB)
    |--------------------------------------------------------------------------
    | Primary target: Midtrans Snap hosted checkout (IDR, QRIS/VA/e-wallet/cards
    | subject to onboarding and acquirer approval).
    | Stub mode performs ZERO outbound network requests.
    */
    'payment' => [
        'default_provider' => env('PHARMASIS_PAYMENT_PROVIDER', 'midtrans_snap'),
        'mode' => env('PHARMASIS_PAYMENT_MODE', 'stub'),
        'live_enabled' => (bool) env('PHARMASIS_PAYMENT_LIVE_ENABLED', false),
        'emergency_stop' => (bool) env('PHARMASIS_PAYMENT_EMERGENCY_STOP', false),
        'merchant_approved' => (bool) env('PHARMASIS_PAYMENT_MERCHANT_APPROVED', false),
        'webhook_configured' => (bool) env('PHARMASIS_PAYMENT_WEBHOOK_CONFIGURED', false),
        'order_ttl_minutes' => 60,
        'midtrans' => [
            'enabled' => (bool) env('MIDTRANS_ENABLED', false),
            'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),
            'server_key' => env('MIDTRANS_SERVER_KEY', ''),
            'signature_secret_key' => env('MIDTRANS_SIGNATURE_SECRET_KEY', ''),
            'client_key' => env('MIDTRANS_CLIENT_KEY', ''),
        ],
    ],
];
