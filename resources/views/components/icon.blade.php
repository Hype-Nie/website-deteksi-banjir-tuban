@props(['name', 'label' => null])
@php
    $paths = [
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2.5v2.5M12 19v2.5M2.5 12H5M19 12h2.5M5.3 5.3l1.8 1.8M16.9 16.9l1.8 1.8M18.7 5.3l-1.8 1.8M7.1 16.9l-1.8 1.8"/>',
        'moon' => '<path d="M19.5 14.5A7.5 7.5 0 0 1 9.5 4.5a7.5 7.5 0 1 0 10 10Z"/>',
        'download' => '<path d="M12 3v12M7.5 10.5 12 15l4.5-4.5M4 19.5h16"/>',
        'frame' => '<path d="M4 9V5.5A1.5 1.5 0 0 1 5.5 4H9M15 4h3.5A1.5 1.5 0 0 1 20 5.5V9M20 15v3.5a1.5 1.5 0 0 1-1.5 1.5H15M9 20H5.5A1.5 1.5 0 0 1 4 18.5V15"/>',
        'pin' => '<path d="M12 21s-6-5.5-6-11a6 6 0 1 1 12 0c0 5.5-6 11-6 11Z"/><circle cx="12" cy="10" r="2.2"/>',
        'close' => '<path d="M6 6l12 12M18 6 6 18"/>',
        'alert' => '<path d="M12 3.5 21.5 19.5h-19L12 3.5Z"/><path d="M12 10v4M12 17h.01"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
        'chev-left' => '<path d="M14.5 6 8.5 12l6 6"/>',
        'chev-right' => '<path d="M9.5 6 15.5 12l-6 6"/>',
        'check' => '<path d="M4.5 12.5 9.5 17.5 19.5 7"/>',
        'reset' => '<path d="M4.5 12a7.5 7.5 0 1 0 2.2-5.3L4.5 8.8M4.5 4.5v4.3h4.3"/>',
        'copy' => '<rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v1"/>',
        'arrow-right' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'search' => '<circle cx="11" cy="11" r="6.5"/><path d="m20 20-3.8-3.8"/>',
        'sliders' => '<path d="M4 7h9M17 7h3M4 17h3M11 17h9"/><circle cx="15" cy="7" r="2"/><circle cx="9" cy="17" r="2"/>',
    ];
    $markup = $paths[$name] ?? '';
@endphp
<svg
    {{ $attributes->merge(['class' => 'icon']) }}
    viewBox="0 0 24 24"
    fill="none"
    stroke="currentColor"
    stroke-width="1.65"
    stroke-linecap="round"
    stroke-linejoin="round"
    @if ($label)
        role="img"
        aria-label="{{ $label }}"
    @else
        aria-hidden="true"
    @endif
>{!! $markup !!}</svg>
