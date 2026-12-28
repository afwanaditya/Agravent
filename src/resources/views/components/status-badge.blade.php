@props(['active'])

<span @class([
    'rounded px-2 py-0.5 text-xs font-medium whitespace-nowrap',
    'bg-teal-100 text-teal-900' => $active,
    'bg-stone-200 text-stone-700' => ! $active,
])>{{ $slot }}</span>
