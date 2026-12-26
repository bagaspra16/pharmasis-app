<?php

return [
    'title' => '证据与参考资料',
    'ai_summary' => 'AI 生成的摘要',
    'status' => [
        'verified' => '每项陈述都找到了匹配的来源段落。这不是医学验证，请阅读原始来源。',
        'partial' => '只有部分陈述找到了匹配的来源段落。其余内容应视为未经验证。',
        'conflicting' => '部分陈述与来源内容冲突。请向医生或药师确认。',
        'insufficient' => '未找到足够证据。请将此回答视为未经验证。',
        'unavailable' => '无法核查来源。请将此回答视为未经验证。',
    ],
    'claim' => [
        'supported' => '找到匹配段落',
        'unsupported' => '未经验证',
        'conflicting' => '来源冲突',
        'contradicted' => '与来源矛盾',
        'unchecked' => '未核查',
    ],
    'level' => [
        'established' => '官方或国际来源',
        'research' => '研究综述，结论可能未确定',
        'outdated' => '来源可能已过时',
    ],
    'tier' => [
        1 => '政府主管部门',
        2 => '国际卫生组织',
        3 => '系统综述',
    ],
    'date_kind' => [
        'effective' => '生效日期',
        'updated' => '更新日期',
        'published' => '发布日期',
    ],
    'no_date' => '未注明日期',
    'stale' => '可能已过时',
    'critical' => '涉及安全',
    'against' => '来源有不同表述',
    'count' => '项陈述拥有匹配的来源段落',
    'critical_warning' => '项涉及安全的陈述未经验证。采取行动前请向医生或药师确认。',
    'show' => '显示每项陈述',
    'hide' => '隐藏陈述',
    'references' => '参考资料',
    'checked_on' => '核查日期',
    'method' => '基于来源摘录的自动核查可能出错，请打开原始来源确认。',
];
