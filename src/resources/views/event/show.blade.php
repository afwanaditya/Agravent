@php
    $user = auth()->user();
    $cardClasses = 'fade-up rounded-card border-2 border-ink bg-white p-5 sm:p-6';
    $headingClasses = 'text-xl font-semibold tracking-[-0.02em]';
    $linkClasses = 'focus-ring inline-flex min-h-11 items-center rounded-lg font-semibold text-primary underline decoration-2 underline-offset-4 hover:text-ink';
    $reasonTitle = match (true) {
        $event->isCancelled() => 'Alasan pembatalan',
        $event->hasChangedSchedule() => 'Alasan perubahan jadwal',
        default => 'Alasan perubahan terakhir',
    };
@endphp

<x-layouts.dashboard title="Detail Event" :heading="$event->nama_event" :emphasis="false" :kicker="'Detail event · '.$event->organizer->nama_organisasi">
    @can('update', $event)
        <x-slot:actions>
            <x-button :href="route('event.edit', $event)" class="min-h-12">Edit event</x-button>
        </x-slot:actions>
    @endcan

    <div class="max-w-4xl space-y-6">
        <x-badge :status="$event->displayStatus()" class="fade-up" />

        @if ($editDeniedReason)
            <p class="{{ $cardClasses }} text-[15px]">{{ $editDeniedReason }}</p>
        @endif

        @if ($event->catatan_kelengkapan && $event->isEditableByOrganizer())
            <section aria-labelledby="catatan-revisi" class="fade-up rounded-card border-2 border-ink bg-warning-soft p-5 sm:p-6">
                <h2 id="catatan-revisi" class="{{ $headingClasses }}">{{ $event->status_event === \App\Models\Event::STATUS_REVISION ? 'Catatan revisi' : 'Catatan revisi sebelumnya' }}</h2>
                <p class="mt-2 wrap-anywhere whitespace-pre-line">{{ $event->catatan_kelengkapan }}</p>
                @can('resubmit', $event)
                    <p class="mt-3 text-[15px] text-body">{{ $editDeniedReason ? 'Ajukan ulang setelah event sesuai dengan catatan.' : 'Perbaiki event sesuai catatan, lalu ajukan ulang untuk diperiksa staf dinas.' }}</p>
                    <form method="POST" action="{{ route('event.resubmit', $event) }}" class="mt-4" data-confirm="Ajukan ulang event ini? Pastikan perbaikan sudah disimpan.">
                        @csrf
                        @method('PATCH')
                        <x-button>Ajukan ulang</x-button>
                    </form>
                @endcan
            </section>
        @endif

        @if ($event->alasan_perubahan)
            <section aria-labelledby="alasan-perubahan" @class(['fade-up rounded-card border-2 p-5 sm:p-6', 'border-danger bg-danger-soft' => $event->isCancelled(), 'border-ink bg-warning-soft' => ! $event->isCancelled()])>
                <h2 id="alasan-perubahan" @class([$headingClasses, 'text-danger-text' => $event->isCancelled()])>{{ $reasonTitle }}</h2>
                <p class="mt-2 wrap-anywhere whitespace-pre-line">{{ $event->alasan_perubahan }}</p>
            </section>
        @endif

        <x-event-conflicts :event="$event" :conflicts="$conflicts" class="fade-up" />

        <section aria-labelledby="informasi" class="{{ $cardClasses }}" style="animation-delay: 60ms">
            <h2 id="informasi" class="{{ $headingClasses }}">Informasi event</h2>
            <p class="mt-3 wrap-anywhere whitespace-pre-line">{{ $event->deskripsi }}</p>
            <dl class="mt-5 divide-y divide-line border-t border-line text-[15px] [&_dd]:font-semibold [&_dd]:wrap-anywhere [&_dt]:text-body [&>div]:grid [&>div]:gap-x-6 [&>div]:py-3 sm:[&>div]:grid-cols-[180px_minmax(0,1fr)]">
                <div><dt>Penyelenggara</dt><dd>{{ $event->organizer->nama_organisasi }}</dd></div>
                <div><dt>Penanggung jawab</dt><dd>{{ $event->penanggung_jawab }}</dd></div>
                <div><dt>Kategori</dt><dd>{{ $event->category->nama_kategori }}</dd></div>
                <div><dt>Lokasi</dt><dd>{{ $event->location->nama_lokasi }}, {{ $event->location->kecamatan }}</dd></div>
                <div><dt>Tanggal</dt><dd>{{ $event->shortDateRangeLabel() }}</dd></div>
                <div><dt>Waktu</dt><dd>{{ $event->waktu_mulai }} sampai {{ $event->waktu_selesai }} WIB</dd></div>
                <div><dt>Dibuat oleh</dt><dd>{{ $event->creator->nama_lengkap }}</dd></div>
            </dl>
        </section>

        @if ($user->hasRole('staf_dinas'))
            <section aria-labelledby="materi-promosi" class="{{ $cardClasses }}" style="animation-delay: 120ms">
                <h2 id="materi-promosi" class="{{ $headingClasses }}">Materi promosi</h2>
                @if ($event->promotion)
                    <x-badge :status="$event->promotion->status_publikasi" class="mt-3" />
                @else
                    <p class="mt-2 text-[15px] text-body">Materi promosi belum dibuat.</p>
                @endif
                <div class="mt-2 -mb-2.5 flex flex-wrap gap-x-6">
                    <a href="{{ route('promosi.edit', $event) }}" class="{{ $linkClasses }}">{{ $event->promotion ? 'Edit materi promosi' : 'Buat materi promosi' }}</a>
                    @if ($event->isPubliclyVisible())
                        <a href="{{ route('portal.event', $event) }}" class="{{ $linkClasses }}">Lihat di portal publik</a>
                    @endif
                </div>
            </section>
        @endif

        @if ($user->can('viewEvaluation', $event) && ($event->evaluation || $user->can('fillEvaluation', $event)))
            <section aria-labelledby="evaluasi" class="{{ $cardClasses }}" style="animation-delay: 180ms">
                <h2 id="evaluasi" class="{{ $headingClasses }}">Evaluasi</h2>
                @if ($event->evaluation)
                    <x-evaluation-status :status="$event->evaluation->status_validasi" class="mt-3" />
                    <a href="{{ route('evaluasi.show', $event) }}" class="{{ $linkClasses }} mt-2 -mb-2.5 flex! w-fit">Lihat data evaluasi</a>
                @else
                    <p class="mt-2 text-[15px] text-body">Event sudah terlaksana. Data evaluasi belum diisi.</p>
                    <a href="{{ route('evaluasi.edit', $event) }}" class="{{ $linkClasses }} mt-2 -mb-2.5">Isi data evaluasi</a>
                @endif
            </section>
        @endif

        @can('changeStatus', $event)
            @php($statusOptions = \Illuminate\Support\Arr::only(\App\Models\Event::STATUS_LABELS, array_diff(\App\Models\Event::CURATION_STATUSES, [$event->status_event])))
            <section aria-labelledby="ubah-status" class="{{ $cardClasses }}" style="animation-delay: 240ms">
                <h2 id="ubah-status" class="{{ $headingClasses }}">Ubah status</h2>
                <form method="POST" action="{{ route('event.status.update', $event) }}" class="form-v2 mt-4 max-w-md space-y-5">
                    @csrf
                    @method('PATCH')
                    <x-form-select name="status_event" label="Status baru" :options="$statusOptions" :selected="old('status_event')" placeholder="Pilih status" />
                    <div data-visible-for-status="revisi">
                        <x-form-textarea name="catatan_kelengkapan" label="Catatan revisi untuk penyelenggara" :value="old('catatan_kelengkapan')" :required="false" maxlength="2000" />
                    </div>
                    <div data-visible-for-status="dibatalkan">
                        <x-form-textarea name="alasan_perubahan" label="Alasan pembatalan (tampil di portal publik)" :value="old('alasan_perubahan')" :required="false" maxlength="2000" />
                    </div>
                    <x-button class="min-h-12 data-confirm:border-danger data-confirm:bg-danger data-confirm:text-white data-confirm:hover:border-danger-text data-confirm:hover:bg-danger-text"
                        :data-confirm-dibatalkan="'Batalkan event '.$event->nama_event.'? Status dan alasannya akan tampil di portal publik.'">Ubah status</x-button>
                </form>
            </section>
        @endcan

        @if ($user->hasRole('kepala_dinas'))
            <a href="{{ route('kalender.index', ['bulan' => $event->tanggal_mulai->format('Y-m')]) }}" class="{{ $linkClasses }}">Kembali ke kalender</a>
        @else
            <a href="{{ route('event.index') }}" class="{{ $linkClasses }}">Kembali ke daftar event</a>
        @endif
    </div>
</x-layouts.dashboard>
