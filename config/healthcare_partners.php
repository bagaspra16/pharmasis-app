<?php

return [
    // A documented/publication-approved relationship and separately approved logo are required.
    // Keep approval evidence privately; the public release contains no local design previews.
    'supporters' => [],
    'contributors' => [],

    // Factual text-only acknowledgements, not formal partnerships or approved logos.
    // Do not add logo paths to these records; the view renders only name and role.
    'attributions' => [
        ['name' => 'Puskesmas Cikarang', 'role_key' => 'contributor_puskesmas'],
        ['name' => 'Groq', 'role_key' => 'contributor_groq'],
        ['name' => 'WebMD', 'role_key' => 'contributor_webmd'],
        ['name' => 'openFDA', 'role_key' => 'contributor_openfda'],
        ['name' => 'DomaiNesia', 'role_key' => 'contributor_domainesia'],
    ],
];
