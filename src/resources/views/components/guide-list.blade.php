@props(['guides', 'route', 'showsAudience' => false])

<ul {{ $attributes->class('divide-y divide-line overflow-hidden rounded-card bg-white') }}>
    @foreach ($guides as $guide)
        <li class="flex flex-wrap items-center justify-between gap-x-6 gap-y-2 px-5 py-4">
            <div class="min-w-0">
                <a href="{{ route($route, $guide) }}" class="font-medium wrap-break-word text-primary hover:underline">{{ $guide->judul_panduan }}</a>
                <p class="mt-0.5 text-sm text-muted">Versi {{ $guide->versi }}, diperbarui {{ $guide->updated_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y') }}{{ $showsAudience ? '. Untuk: '.$guide->audienceLabel() : '' }}</p>
            </div>
            <div class="flex gap-4 text-sm font-medium text-primary">
                <a href="{{ route($route, $guide) }}" class="flex min-h-11 items-center hover:underline">Baca<span class="sr-only"> {{ $guide->judul_panduan }}</span></a>
                <a href="{{ route('panduan.download', $guide) }}" class="flex min-h-11 items-center hover:underline">Unduh<span class="sr-only"> {{ $guide->judul_panduan }}</span></a>
            </div>
        </li>
    @endforeach
</ul>
