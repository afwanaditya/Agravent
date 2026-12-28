@props(['count'])

<a href="{{ route('notifikasi.index') }}" aria-label="Notifikasi, {{ $count }} belum dibaca" class="relative rounded-md p-2 text-stone-700 hover:bg-stone-100">
    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="size-6">
        <path d="M6 9a6 6 0 0 1 12 0c0 6 2.5 7.5 2.5 7.5h-17S6 15 6 9Z" />
        <path d="M10 20a2.2 2.2 0 0 0 4 0" />
    </svg>
    @if ($count > 0)
        <span aria-hidden="true" class="absolute top-0 right-0 min-w-5 rounded-full bg-red-700 px-1 text-center text-xs leading-5 font-semibold text-white tabular-nums">{{ $count > 99 ? '99+' : $count }}</span>
    @endif
</a>
