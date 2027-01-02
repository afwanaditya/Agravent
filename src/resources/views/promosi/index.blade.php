<x-layouts.dashboard title="Promosi Event" heading="Promosi *event*" kicker="Staf Dinas · Event terpublikasi atau yang sudah punya materi promosi">
    <section aria-labelledby="daftar-promosi">
        <h2 id="daftar-promosi" class="mb-4 text-xl font-semibold tracking-[-0.02em]">Materi promosi</h2>

        @if ($events->isEmpty())
            <p class="fade-up rounded-card border-2 border-ink bg-white px-6 py-10 text-center text-body">Belum ada event terpublikasi.</p>
        @else
            <ul class="grid gap-4 xl:grid-cols-2">
                @foreach ($events as $event)
                    <li class="fade-up flex min-w-0 items-start gap-4 rounded-[18px] border-2 border-ink bg-white p-4" style="animation-delay: {{ min($loop->index, 8) * 60 }}ms">
                        <x-photo :src="$event->promotion?->posterUrl()" ratio="76/96" radius="10px" :tone="$loop->even ? 'primary-deep' : 'primary'" class="w-[76px] shrink-0" />
                        <div class="min-w-0 flex-1">
                            <h3><a href="{{ route('event.show', $event) }}" class="focus-ring rounded-sm font-bold wrap-anywhere hover:underline">{{ $event->nama_event }}</a></h3>
                            <p class="mt-0.5 text-sm text-body">{{ $event->shortDateRangeLabel() }}</p>
                            <dl class="mt-2 flex flex-wrap gap-x-5 gap-y-2 text-[13px] [&_dt]:mb-1 [&_dt]:text-body">
                                <div><dt>Promosi</dt><dd><x-badge :status="$event->promotion?->status_publikasi ?? 'belum_dibuat'" /></dd></div>
                                <div><dt>Event</dt><dd><x-badge :status="$event->displayStatus()" /></dd></div>
                            </dl>
                            <div class="mt-1 -mb-2 flex flex-wrap items-center justify-between gap-x-4">
                                <a href="{{ route('promosi.edit', $event) }}" class="focus-ring inline-flex min-h-11 items-center rounded-lg font-semibold text-primary underline decoration-2 underline-offset-4 hover:text-ink">{{ $event->promotion ? 'Edit promosi' : 'Buat promosi' }}<span class="sr-only"> {{ $event->nama_event }}</span></a>
                                @if ($event->promotion)
                                    <p class="text-[13px] text-body">Diperbarui oleh {{ $event->promotion->editor->nama_lengkap }}</p>
                                @endif
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif

        <x-pagination :paginator="$events" />
    </section>
</x-layouts.dashboard>
