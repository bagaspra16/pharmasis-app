<?php

return [
    'labels' => [
        'title' => 'Antes de agir',
        'possibility' => 'Uma possível explicação, não um diagnóstico confirmado.',
        'recommendation' => 'Sugestões gerais. Confirme com um farmacêutico ou médico.',
    ],
    'warned' => 'Algumas frases parecem mais certas ou tranquilizadoras do que esta ferramenta permite. Não confie nelas.',
    'follow_assessment' => 'Quando o texto e a avaliação da urgência divergirem, siga a avaliação.',
    'delay' => 'Algumas sugestões mencionam esperar. Não adie cuidados por isso; siga a avaliação de urgência.',
    'unsafe' => 'Não confie nesta frase: “:a”',
    'contradiction' => 'Duas afirmações podem discordar: “:a” e “:b”. Consulte um farmacêutico ou médico.',
    'off_topic' => 'Esta resposta pode não abordar sua pergunta. Reformule-a ou consulte um profissional de saúde.',
    'limits' => [
        'no_exam' => 'Ninguém o examinou. A explicação é apenas uma possibilidade baseada no que escreveu.',
        'general' => 'Informação geral, sem considerar a sua saúde individual.',
        'unanswered' => ':count pergunta(s) não foram respondidas; a informação está incompleta.',
        'medicine' => 'Um farmacêutico não verificou os medicamentos citados em relação às suas alergias, doenças ou outros medicamentos.',
        'language' => 'A verificação de redação funciona apenas em inglês e indonésio.',
        'review_failed' => 'Não foi possível verificar contradições.',
    ],
];
