<?php

return [
    'labels' => [
        'title' => 'Avant d’agir',
        'possibility' => 'Une explication possible, pas un diagnostic confirmé.',
        'recommendation' => 'Conseils généraux. Vérifiez-les avec un pharmacien ou médecin.',
    ],
    'warned' => 'Certaines formulations semblent plus certaines ou rassurantes que ne le permet cet outil. Ne vous y fiez pas.',
    'follow_assessment' => 'Si le texte diffère de l’évaluation de l’urgence, suivez cette dernière.',
    'delay' => 'Certains conseils suggèrent d’attendre. Ne retardez pas les soins pour cette raison ; suivez l’évaluation de l’urgence.',
    'unsafe' => 'Ne vous fiez pas à cette phrase : « :a »',
    'contradiction' => 'Deux affirmations peuvent se contredire : « :a » et « :b ». Consultez un pharmacien ou médecin.',
    'off_topic' => 'Cette réponse ne traite peut-être pas votre question. Reformulez-la ou consultez un professionnel de santé.',
    'limits' => [
        'no_exam' => 'Personne ne vous a examiné. Cette explication est une possibilité fondée uniquement sur vos indications.',
        'general' => 'Informations générales, sans prise en compte de votre santé personnelle.',
        'unanswered' => ':count question(s) sont restées sans réponse ; les informations sont incomplètes.',
        'medicine' => 'Un pharmacien n’a pas vérifié les médicaments mentionnés au regard de vos allergies, maladies ou autres traitements.',
        'language' => 'Les contrôles de formulation ne fonctionnent qu’en anglais et en indonésien.',
        'review_failed' => 'Le contrôle des contradictions n’a pas pu être effectué.',
    ],
];
