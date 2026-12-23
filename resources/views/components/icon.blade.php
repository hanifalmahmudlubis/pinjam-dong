@props(['name'])
@php($paths = [
    'board' => '<path d="M4 5h16M4 5v14M4 10h9M9 15h11"/>',
    'calendar' => '<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M8 3v4M16 3v4"/>',
    'booking' => '<path d="M6 3h9l4 4v14H6z"/><path d="M9 12h7M9 16h5"/>',
    'approve' => '<path d="M9 11V6a3 3 0 0 1 6 0v5l3 3v2H6v-2z"/><path d="M6 20h12"/>',
    'asset' => '<path d="M4 8l8-4 8 4v8l-8 4-8-4z"/><path d="M4 8l8 4 8-4M12 12v8"/>',
    'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 20c1-4 4-6 8-6s7 2 8 6"/>',
    'report' => '<path d="M5 20V11M12 20V4M19 20v-6"/>',
    'bell' => '<path d="M6 16V11a6 6 0 0 1 12 0v5l2 2H4z"/><path d="M10 21h4"/>',
    'more' => '<path d="M5 12h.01M12 12h.01M19 12h.01" stroke-width="3"/>',
    'plus' => '<path d="M12 5v14M5 12h14"/>',
    'left' => '<path d="M15 5l-7 7 7 7"/>',
    'right' => '<path d="M9 5l7 7-7 7"/>',
    'logout' => '<path d="M14 4H5v16h9M10 12h11M17 8l4 4-4 4"/>',
    'replay' => '<path d="M5 12a7 7 0 1 0 2-5M5 4v4h4"/>',
    'pin' => '<path d="M12 21s7-6 7-11a7 7 0 1 0-14 0c0 5 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/>',
])
<svg {{ $attributes->class('size-5 shrink-0') }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $paths[$name] !!}</svg>
