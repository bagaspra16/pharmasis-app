<?php

return [
    'title' => 'Éléments probants et références',
    'ai_summary' => 'Résumé généré par IA',
    'status' => [
        'verified' => 'Un extrait de source correspond à chaque affirmation. Cela ne constitue pas une validation médicale ; consultez la source.',
        'partial' => 'Seules certaines affirmations correspondent à un extrait de source. Considérez les autres comme non vérifiées.',
        'conflicting' => 'Certaines affirmations contredisent une source. Confirmez-les avec un médecin ou pharmacien.',
        'insufficient' => 'Les éléments probants sont insuffisants. Considérez cette réponse comme non vérifiée.',
        'unavailable' => 'Les sources n’ont pas pu être vérifiées. Considérez cette réponse comme non vérifiée.',
    ],
    'claim' => [
        'supported' => 'Extrait correspondant trouvé',
        'unsupported' => 'Non vérifié',
        'conflicting' => 'Sources contradictoires',
        'contradicted' => 'Contredit par la source',
        'unchecked' => 'Non contrôlé',
    ],
    'level' => [
        'established' => 'Source officielle ou internationale',
        'research' => 'Revue de recherches ; résultats non définitifs',
        'outdated' => 'Source potentiellement obsolète',
    ],
    'tier' => [
        1 => 'Autorité gouvernementale',
        2 => 'Organisation internationale de santé',
        3 => 'Revue systématique',
    ],
    'date_kind' => [
        'effective' => 'En vigueur',
        'updated' => 'Mis à jour',
        'published' => 'Publié',
    ],
    'no_date' => 'Date non indiquée',
    'stale' => 'Potentiellement obsolète',
    'critical' => 'Lié à la sécurité',
    'against' => 'La source dit le contraire',
    'count' => 'affirmations correspondent à un extrait de source',
    'critical_warning' => 'affirmations relatives à la sécurité ne sont pas vérifiées. Confirmez-les auprès d’un médecin ou pharmacien avant d’agir.',
    'show' => 'Afficher chaque affirmation',
    'hide' => 'Masquer les affirmations',
    'references' => 'Références',
    'checked_on' => 'Vérifié le',
    'method' => 'Contrôle automatisé à partir d’extraits de sources. Il peut être erroné ; consultez la source.',
];
