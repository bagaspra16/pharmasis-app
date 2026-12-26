<?php

return [
    'title' => 'Evidências e referências',
    'ai_summary' => 'Resumo gerado por IA',
    'status' => [
        'verified' => 'Foi associado um trecho de fonte a cada afirmação. Isto não é uma verificação médica; consulte a fonte.',
        'partial' => 'Apenas algumas afirmações têm trecho de fonte correspondente. Considere as restantes não verificadas.',
        'conflicting' => 'Algumas afirmações contradizem uma fonte. Confirme-as com um médico ou farmacêutico.',
        'insufficient' => 'Não foram encontradas evidências suficientes. Considere esta resposta não verificada.',
        'unavailable' => 'Não foi possível verificar as fontes. Considere esta resposta não verificada.',
    ],
    'claim' => [
        'supported' => 'Trecho correspondente encontrado',
        'unsupported' => 'Não verificado',
        'conflicting' => 'Fontes contraditórias',
        'contradicted' => 'Contradito pela fonte',
        'unchecked' => 'Não analisado',
    ],
    'level' => [
        'established' => 'Fonte oficial ou internacional',
        'research' => 'Revisão de estudos, possivelmente inconclusiva',
        'outdated' => 'Fonte possivelmente desatualizada',
    ],
    'tier' => [
        1 => 'Autoridade governamental',
        2 => 'Organização internacional de saúde',
        3 => 'Revisão sistemática',
    ],
    'date_kind' => [
        'effective' => 'Em vigor',
        'updated' => 'Atualizado',
        'published' => 'Publicado',
    ],
    'no_date' => 'Data não informada',
    'stale' => 'Possivelmente desatualizado',
    'critical' => 'Relacionado à segurança',
    'against' => 'A fonte diz o contrário',
    'count' => 'afirmações têm um trecho de fonte correspondente',
    'critical_warning' => 'afirmações relacionadas à segurança não foram verificadas. Confirme-as com um médico ou farmacêutico antes de agir.',
    'show' => 'Mostrar cada afirmação',
    'hide' => 'Ocultar afirmações',
    'references' => 'Referências',
    'checked_on' => 'Verificado em',
    'method' => 'Verificação automatizada de trechos de fontes. Pode estar errada; abra a fonte para confirmar.',
];
