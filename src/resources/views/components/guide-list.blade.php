@props(['guides', 'route', 'showsAudience' => false])

<ul {{ $attributes->class('divide-y divide-stone-200 rounded-md border border-stone-200 bg-white') }}>
    @foreach ($guides as $guide)
        <li class="flex flex-wrap items-center justify-between gap-x-6 gap-y-2 p-4">
            <div class="min-w-0">
                <a href="{{ route($route, $guide) }}" class="font-medium wrap-break-word text-teal-800 hover:underline">{{ $guide->judul_panduan }}</a>
                <p class="mt-0.5 text-sm text-stone-600">Versi {{ $guide->versi }}, diperbarui {{ $guide->updated_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y') }}{{ $showsAudience ? '. Untuk: '.$guide->audienceLabel() : '' }}</p>
            </div>
            <div class="flex gap-4 text-sm font-medium text-teal-800">
                <a href="{{ route($route, $guide) }}" class="flex min-h-11 items-center hover:underline">Baca<span class="sr-only"> {{ $guide->judul_panduan }}</span></a>
                <a href="{{ route('panduan.download', $guide) }}" class="flex min-h-11 items-center hover:underline">Unduh<span class="sr-only"> {{ $guide->judul_panduan }}</span></a>
            </div>
        </li>
    @endforeach
</ul>
