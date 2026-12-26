<?php

return [
    'labels' => [
        'title' => 'Antes de actuar',
        'possibility' => 'Una posible explicación, no un diagnóstico confirmado.',
        'recommendation' => 'Sugerencias generales. Consúltelas con un farmacéutico o médico.',
    ],
    'warned' => 'Parte del texto parece más segura o tranquilizadora de lo que permite esta herramienta. No se base en ella.',
    'follow_assessment' => 'Si el texto y la valoración de urgencia difieren, siga la valoración.',
    'delay' => 'Algunas sugerencias indican esperar. No retrase la atención por ellas; siga la valoración de urgencia.',
    'unsafe' => 'No se base en esta frase: «:a»',
    'contradiction' => 'Dos afirmaciones pueden contradecirse: «:a» y «:b». Consulte a un farmacéutico o médico.',
    'off_topic' => 'Esta respuesta podría no abordar su pregunta. Exprésela de otra manera o consulte a un profesional de salud.',
    'limits' => [
        'no_exam' => 'Nadie le ha examinado. La explicación es solo una posibilidad basada en lo que escribió.',
        'general' => 'Información general; no tiene en cuenta su estado de salud particular.',
        'unanswered' => 'Hay :count pregunta(s) sin responder, por lo que la información es incompleta.',
        'medicine' => 'Un farmacéutico no ha verificado los medicamentos mencionados frente a sus alergias, enfermedades u otros medicamentos.',
        'language' => 'Las comprobaciones de redacción solo funcionan en inglés e indonesio.',
        'review_failed' => 'No se pudo realizar la comprobación de contradicciones.',
    ],
];
