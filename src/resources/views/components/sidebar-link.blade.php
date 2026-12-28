@props(['route'])

@php($isActive = request()->routeIs(Str::replaceEnd('.index', '.*', $route)))

<a href="{{ route($route) }}" @if ($isActive) aria-current="page" @endif
    @class([
        'block rounded-md px-3 py-2 text-sm',
        'bg-teal-800 font-medium text-white' => $isActive,
        'hover:bg-teal-900' => ! $isActive,
    ])>
    {{ $slot }}
</a>
