@props(['count'])

<a href="{{ route('notifikasi.index') }}" aria-label="Notifikasi, {{ $count }} belum dibaca" class="focus-ring relative flex size-12 items-center justify-center rounded-full bg-white text-ink hover:bg-line motion-safe:transition-colors">
    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="size-6">
        <path d="M6 9a6 6 0 0 1 12 0c0 6 2.5 7.5 2.5 7.5h-17S6 15 6 9Z" />
        <path d="M10 20a2.2 2.2 0 0 0 4 0" />
    </svg>
    @if ($count > 0)
        <span aria-hidden="true" data-belum-dibaca class="absolute top-2.5 right-2.5 size-3 rounded-full border-2 border-white bg-danger"></span>
    @endif
</a>
