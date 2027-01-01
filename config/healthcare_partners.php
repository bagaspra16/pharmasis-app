<?php

return [
    // A documented/publication-approved relationship and separately approved logo are required.
    // Keep approval evidence privately; the public release contains no local design previews.
    'supporters' => [],
    'contributors' => [],

    // Factual acknowledgements with the owner-selected informational marks.
    // These are not formal partnerships, endorsements or evidence of brand approval.
    // Existing local public-source reference assets; no runtime external fetches.
    'attributions' => [
        ['name' => 'Puskesmas Cikarang', 'role_key' => 'contributor_puskesmas', 'mark' => 'puskesmas-emblem-monochrome.png', 'mark_contains_name' => false],
        ['name' => 'Groq', 'role_key' => 'contributor_groq', 'mark' => 'groq-official-demo-badge.svg', 'mark_contains_name' => true],
        ['name' => 'WebMD', 'role_key' => 'contributor_webmd', 'mark' => 'webmd-official-wordmark.svg', 'mark_contains_name' => true],
        ['name' => 'openFDA', 'role_key' => 'contributor_openfda', 'mark' => 'openfda-official-wordmark.png', 'mark_contains_name' => true],
        ['name' => 'DomaiNesia', 'role_key' => 'contributor_domainesia', 'mark' => 'domainesia-official-wordmark.svg', 'mark_contains_name' => true],
    ],
];
