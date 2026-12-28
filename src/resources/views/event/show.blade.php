<x-layouts.dashboard title="Detail Event">
    <div class="max-w-3xl">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="text-xl font-semibold">{{ $event->nama_event }}</h2>
                <div class="mt-2"><x-status-badge :active="$event->status_event === 'terpublikasi'">{{ \App\Models\Event::STATUS_LABELS[$event->status_event] }}</x-status-badge></div>
            </div>
            @can('update', $event)
                <x-primary-button :href="route('event.edit', $event)">Edit event</x-primary-button>
            @endcan
        </div>

        @if ($editDeniedReason)
            <p class="mt-6 rounded-md border border-stone-300 bg-white p-4 text-sm">{{ $editDeniedReason }}</p>
        @endif

        @if ($event->catatan_kelengkapan && $event->isEditableByOrganizer())
            <section aria-labelledby="catatan-revisi" class="mt-6 rounded-md border border-stone-300 bg-white p-4">
                <h3 id="catatan-revisi" class="font-semibold">{{ $event->status_event === \App\Models\Event::STATUS_REVISION ? 'Catatan revisi' : 'Catatan revisi sebelumnya' }}</h3>
                <p class="mt-1 whitespace-pre-line">{{ $event->catatan_kelengkapan }}</p>
                @can('resubmit', $event)
                    <p class="mt-3 text-sm text-stone-600">{{ $editDeniedReason ? 'Ajukan ulang setelah event sesuai dengan catatan.' : 'Perbaiki event sesuai catatan, lalu ajukan ulang untuk diperiksa staf dinas.' }}</p>
                    <form method="POST" action="{{ route('event.resubmit', $event) }}" class="mt-3" data-confirm="Ajukan ulang event ini? Pastikan perbaikan sudah disimpan.">
                        @csrf
                        @method('PATCH')
                        <x-primary-button>Ajukan ulang</x-primary-button>
                    </form>
                @endcan
            </section>
        @endif

        <x-event-conflicts :event="$event" :conflicts="$conflicts" class="mt-6" />

        <p class="mt-6 whitespace-pre-line">{{ $event->deskripsi }}</p>

        <dl class="mt-6 grid gap-x-8 gap-y-4 border-t border-stone-200 pt-6 text-sm sm:grid-cols-2 [&_dd]:mt-0.5 [&_dt]:text-stone-600">
            <div><dt>Penyelenggara</dt><dd>{{ $event->organizer->nama_organisasi }}</dd></div>
            <div><dt>Penanggung jawab</dt><dd>{{ $event->penanggung_jawab }}</dd></div>
            <div><dt>Kategori</dt><dd>{{ $event->category->nama_kategori }}</dd></div>
            <div><dt>Lokasi</dt><dd>{{ $event->location->nama_lokasi }}, {{ $event->location->kecamatan }}</dd></div>
            <div><dt>Tanggal</dt><dd>{{ $event->tanggal_mulai->format('d/m/Y') }} s.d. {{ $event->tanggal_selesai->format('d/m/Y') }}</dd></div>
            <div><dt>Waktu</dt><dd>{{ $event->waktu_mulai }} s.d. {{ $event->waktu_selesai }} WIB</dd></div>
            <div><dt>Dibuat oleh</dt><dd>{{ $event->creator->nama_lengkap }}</dd></div>
            @if ($event->alasan_perubahan)
                <div class="sm:col-span-2"><dt>Alasan perubahan terakhir</dt><dd class="whitespace-pre-line">{{ $event->alasan_perubahan }}</dd></div>
            @endif
        </dl>

        @if (auth()->user()->hasRole('staf_dinas'))
            <section aria-labelledby="materi-promosi" class="mt-8 border-t border-stone-200 pt-6">
                <h3 id="materi-promosi" class="font-semibold">Materi promosi</h3>
                <p class="mt-1 text-sm text-stone-600">
                    @if ($event->promotion)
                        Status promosi: {{ \App\Models\EventPromotion::STATUS_LABELS[$event->promotion->status_publikasi] }}.
                    @else
                        Materi promosi belum dibuat.
                    @endif
                </p>
                <div class="mt-3 flex flex-wrap gap-x-5 gap-y-2 text-sm font-medium text-teal-800">
                    <a href="{{ route('promosi.edit', $event) }}" class="hover:underline">{{ $event->promotion ? 'Edit materi promosi' : 'Buat materi promosi' }}</a>
                    @if ($event->isPubliclyVisible())
                        <a href="{{ route('portal.event', $event) }}" class="hover:underline">Lihat di portal publik</a>
                    @endif
                </div>
            </section>
        @endif

        @if (auth()->user()->can('viewEvaluation', $event) && ($event->evaluation || auth()->user()->can('fillEvaluation', $event)))
            <section aria-labelledby="evaluasi" class="mt-8 border-t border-stone-200 pt-6">
                <h3 id="evaluasi" class="font-semibold">Evaluasi</h3>
                @if ($event->evaluation)
                    <div class="mt-2"><x-evaluation-status :status="$event->evaluation->status_validasi" /></div>
                    <a href="{{ route('evaluasi.show', $event) }}" class="mt-3 inline-block text-sm font-medium text-teal-800 hover:underline">Lihat data evaluasi</a>
                @else
                    <p class="mt-1 text-sm text-stone-600">Event sudah terlaksana. Data evaluasi belum diisi.</p>
                    <a href="{{ route('evaluasi.edit', $event) }}" class="mt-3 inline-block text-sm font-medium text-teal-800 hover:underline">Isi data evaluasi</a>
                @endif
            </section>
        @endif

        @can('changeStatus', $event)
            @php($statusOptions = \Illuminate\Support\Arr::only(\App\Models\Event::STATUS_LABELS, array_diff(\App\Models\Event::CURATION_STATUSES, [$event->status_event])))
            <section aria-labelledby="ubah-status" class="mt-8 border-t border-stone-200 pt-6">
                <h3 id="ubah-status" class="font-semibold">Ubah status</h3>
                <form method="POST" action="{{ route('event.status.update', $event) }}" class="mt-4 max-w-md space-y-5">
                    @csrf
                    @method('PATCH')
                    <x-form-select name="status_event" label="Status baru" :options="$statusOptions" :selected="old('status_event')" placeholder="Pilih status" />
                    <div data-visible-for-status="revisi">
                        <x-form-textarea name="catatan_kelengkapan" label="Catatan revisi untuk penyelenggara" :value="old('catatan_kelengkapan')" :required="false" maxlength="2000" />
                    </div>
                    <div data-visible-for-status="dibatalkan">
                        <x-form-textarea name="alasan_perubahan" label="Alasan pembatalan (tampil di portal publik)" :value="old('alasan_perubahan')" :required="false" maxlength="2000" />
                    </div>
                    <x-primary-button>Ubah status</x-primary-button>
                </form>
            </section>
        @endcan

        @if (auth()->user()->hasRole('kepala_dinas'))
            <a href="{{ route('kalender.index', ['bulan' => $event->tanggal_mulai->format('Y-m')]) }}" class="mt-8 inline-block text-sm font-medium text-teal-800 hover:underline">Kembali ke kalender</a>
        @else
            <a href="{{ route('event.index') }}" class="mt-8 inline-block text-sm font-medium text-teal-800 hover:underline">Kembali ke daftar event</a>
        @endif
    </div>
</x-layouts.dashboard>
