<?php

return [
    'title' => 'Evidencia y referencias',
    'ai_summary' => 'Resumen generado por IA',
    'status' => [
        'verified' => 'Se ha asociado un fragmento de fuente a cada afirmación. Esto no constituye una verificación médica; consulte la fuente.',
        'partial' => 'Solo algunas afirmaciones tienen un fragmento de fuente coincidente. Considere las demás sin verificar.',
        'conflicting' => 'Algunas afirmaciones contradicen una fuente. Confírmelas con un médico o farmacéutico.',
        'insufficient' => 'No se encontró evidencia suficiente. Considere esta respuesta sin verificar.',
        'unavailable' => 'No se pudieron comprobar las fuentes. Considere esta respuesta sin verificar.',
    ],
    'claim' => [
        'supported' => 'Fragmento coincidente encontrado',
        'unsupported' => 'Sin verificar',
        'conflicting' => 'Fuentes contradictorias',
        'contradicted' => 'Contradicho por la fuente',
        'unchecked' => 'Sin comprobar',
    ],
    'level' => [
        'established' => 'Fuente oficial o internacional',
        'research' => 'Revisión de estudios; conclusiones no definitivas',
        'outdated' => 'Fuente posiblemente desactualizada',
    ],
    'tier' => [
        1 => 'Autoridad gubernamental',
        2 => 'Organización internacional de salud',
        3 => 'Revisión sistemática',
    ],
    'date_kind' => [
        'effective' => 'Vigente desde',
        'updated' => 'Actualizado',
        'published' => 'Publicado',
    ],
    'no_date' => 'Fecha no indicada',
    'stale' => 'Posiblemente desactualizado',
    'critical' => 'Relacionado con la seguridad',
    'against' => 'La fuente indica lo contrario',
    'count' => 'afirmaciones tienen un fragmento de fuente coincidente',
    'critical_warning' => 'afirmaciones relacionadas con la seguridad no están verificadas. Confírmelas con un médico o farmacéutico antes de actuar.',
    'show' => 'Mostrar cada afirmación',
    'hide' => 'Ocultar afirmaciones',
    'references' => 'Referencias',
    'checked_on' => 'Comprobado el',
    'method' => 'Comprobación automatizada mediante fragmentos de fuentes. Puede equivocarse; abra la fuente para confirmar.',
];
