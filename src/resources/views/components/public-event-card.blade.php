@props(['event'])

<li data-animasi-kartu class="group relative flex overflow-hidden rounded-lg border border-stone-200 bg-white transition-shadow duration-300 focus-within:border-teal-800 hover:border-teal-800 hover:shadow-lg hover:shadow-teal-950/10 sm:flex-col">
    <div class="relative w-28 shrink-0 self-stretch overflow-hidden bg-stone-100 sm:aspect-[4/3] sm:w-full">
        <x-event-poster :event="$event" :promotion="$event->livePromotion()" class="absolute inset-0 motion-safe:transition-transform motion-safe:duration-500 motion-safe:group-hover:scale-105" />
    </div>
    <div class="min-w-0 flex-1 p-4">
        <x-public-event-label :event="$event" class="mb-2" />
        <h3 class="text-lg leading-snug font-semibold wrap-break-word">
            <a href="{{ route('portal.event', $event) }}" class="outline-none after:absolute after:inset-0">{{ $event->nama_event }}</a>
        </h3>
        <p @class(['mt-2 font-medium', 'text-teal-800' => ! $event->isCancelled(), 'text-stone-600 line-through' => $event->isCancelled()])>{{ $event->dateRangeLabel() }}</p>
        <p class="mt-1 text-sm text-stone-700">{{ $event->location->nama_lokasi }}</p>
        <p class="mt-1 text-sm text-stone-600">{{ $event->category->nama_kategori }}</p>
    </div>
</li>
