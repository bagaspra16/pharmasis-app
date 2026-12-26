<?php

return [
    'title' => 'Evidenz und Quellen',
    'ai_summary' => 'KI-generierte Zusammenfassung',
    'status' => [
        'verified' => 'Zu jeder Aussage wurde eine passende Quellenpassage gefunden. Dies ist keine medizinische Überprüfung; lesen Sie die Quelle.',
        'partial' => 'Nur zu einigen Aussagen wurde eine passende Quellenpassage gefunden. Die übrigen gelten als nicht überprüft.',
        'conflicting' => 'Einige Aussagen widersprechen einer Quelle. Lassen Sie diese von einem Arzt oder Apotheker prüfen.',
        'insufficient' => 'Es wurde nicht genügend Evidenz gefunden. Betrachten Sie diese Antwort als nicht überprüft.',
        'unavailable' => 'Die Quellen konnten nicht geprüft werden. Betrachten Sie diese Antwort als nicht überprüft.',
    ],
    'claim' => [
        'supported' => 'Passende Passage gefunden',
        'unsupported' => 'Nicht überprüft',
        'conflicting' => 'Widersprüchliche Quellen',
        'contradicted' => 'Durch Quelle widerlegt',
        'unchecked' => 'Nicht geprüft',
    ],
    'level' => [
        'established' => 'Offizielle oder internationale Quelle',
        'research' => 'Forschungsübersicht; möglicherweise nicht abschließend',
        'outdated' => 'Quelle möglicherweise veraltet',
    ],
    'tier' => [
        1 => 'Staatliche Behörde',
        2 => 'Internationale Gesundheitsorganisation',
        3 => 'Systematische Übersichtsarbeit',
    ],
    'date_kind' => [
        'effective' => 'Gültig ab',
        'updated' => 'Aktualisiert',
        'published' => 'Veröffentlicht',
    ],
    'no_date' => 'Kein Datum angegeben',
    'stale' => 'Möglicherweise veraltet',
    'critical' => 'Sicherheitsrelevant',
    'against' => 'Quelle besagt das Gegenteil',
    'count' => 'Aussagen haben eine passende Quellenpassage',
    'critical_warning' => 'sicherheitsrelevante Aussagen sind nicht überprüft. Bestätigen Sie diese vor dem Handeln mit einem Arzt oder Apotheker.',
    'show' => 'Einzelne Aussagen anzeigen',
    'hide' => 'Aussagen ausblenden',
    'references' => 'Quellen',
    'checked_on' => 'Geprüft am',
    'method' => 'Automatisierte Prüfung anhand von Quellenauszügen. Sie kann fehlerhaft sein; öffnen Sie die Quelle zur Bestätigung.',
];
