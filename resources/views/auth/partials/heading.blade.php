@php
    $text = (string) ($text ?? '');
    $parts = preg_split('/(Pharmasis)/', $text, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$text];
    $i18nKey = $i18nKey ?? null;
    $rendered = '';
    foreach ($parts as $part) {
        if ($part === 'Pharmasis') {
            $rendered .= '<span class="text-primary-deep">Pharmasis</span>';
        } elseif ($part !== '') {
            $rendered .= e($part);
        }
    }
@endphp
<h1 class="font-display text-[2rem] leading-[1.12] text-ink-900"@if ($i18nKey) data-auth-brand-heading="{{ $i18nKey }}"@endif>{!! $rendered !!}</h1>
