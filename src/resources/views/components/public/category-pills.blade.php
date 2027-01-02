{{-- "url" berupa fungsi yang menerima id kategori; nilai kosong berarti semua kategori. --}}
@props(['options', 'selected' => null, 'url'])

<ul aria-label="Filter kategori" {{ $attributes->class('flex flex-wrap gap-2') }}>
    @foreach (collect(['' => 'Semua'])->union($options) as $id => $name)
        @php($isSelected = (string) $id === (string) $selected)
        <li>
            <a href="{{ $url($id) }}" @if ($isSelected) aria-current="true" @endif
                @class([
                    'focus-ring flex min-h-11 items-center rounded-full border-2 border-ink px-5 text-sm font-semibold transition-colors',
                    'bg-ink text-cream' => $isSelected,
                    'hover:bg-white' => ! $isSelected,
                ])>{{ $name }}</a>
        </li>
    @endforeach
</ul>
