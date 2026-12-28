@props(['item', 'resource', 'name', 'active'])

<div class="flex gap-3 font-medium whitespace-nowrap">
    <a href="{{ route("staf_dinas.{$resource}.edit", $item) }}" class="text-teal-800 hover:underline">Edit<span class="sr-only"> {{ $name }}</span></a>

    <form method="POST" action="{{ route("staf_dinas.{$resource}.".($active ? 'deactivate' : 'activate'), $item) }}">
        @csrf
        @method('PATCH')
        <button type="submit" class="text-teal-800 hover:underline">{{ $active ? 'Nonaktifkan' : 'Aktifkan' }}<span class="sr-only"> {{ $name }}</span></button>
    </form>

    @if ($item->events_count === 0)
        <form method="POST" action="{{ route("staf_dinas.{$resource}.destroy", $item) }}" data-confirm="Hapus {{ $name }} secara permanen?">
            @csrf
            @method('DELETE')
            <button type="submit" class="text-red-700 hover:underline">Hapus<span class="sr-only"> {{ $name }}</span></button>
        </form>
    @endif
</div>
