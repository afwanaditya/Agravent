@php
    $documentTypes = \App\Models\PermitDocument::TYPES;
    $documentStatusLabels = \App\Models\PermitDocument::STATUS_LABELS;
    $permitStatusLabels = \App\Models\PermitApplication::STATUS_LABELS;
    $dateTime = fn ($date): string => \App\Models\Event::shortDate($date->timezone('Asia/Jakarta'), 'j M Y, H.i').' WIB';
    $event = $permit->event;
    $user = auth()->user();
    $canVerify = $user->can('verify', $permit);
    $canResubmit = $user->can('resubmit', $permit);
    $isApproved = $permit->status_izin === \App\Models\PermitApplication::STATUS_APPROVED;
    $back = match (true) {
        $user->hasRole('staf_dinas') => ['Kembali ke antrean', route('verifikasi.index')],
        $user->hasRole('kepala_dinas') => ['Kembali ke antrean', route('persetujuan.index')],
        default => ['Kembali ke daftar pengajuan', route('izin.index')],
    };
    $calendarUrl = fn (string $month): string => route('kalender.index', ['bulan' => $month, 'lokasi' => $event->id_lokasi]);
    $cardClasses = 'fade-up rounded-card border-2 border-ink bg-white p-5 sm:p-6';
    $headingClasses = 'text-xl font-semibold tracking-[-0.02em]';
    $pillClasses = 'inline-flex min-h-11 items-center rounded-full px-5 py-2 text-[15px] leading-5 font-semibold wrap-anywhere';
    $segmentClasses = 'flex min-h-11 cursor-pointer items-center rounded-full px-5 text-[15px] font-semibold peer-focus-visible:outline-3 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-ink motion-safe:transition-colors motion-safe:duration-250';
@endphp

<x-layouts.dashboard title="Detail Pengajuan Izin" :heading="$event->titleText()" :back="$back"
    :kicker="$permit->nomor_pengajuan.' · Versi '.$permit->versi_pengajuan.' · Diajukan '.\App\Models\Event::shortDate($permit->tanggal_pengajuan->timezone('Asia/Jakarta'))"
    :subtitle="$event->organizer->nama_organisasi.' · '.$event->location->nama_lokasi.' · '.\App\Models\Event::shortDateRange($event->tanggal_mulai, $event->tanggal_selesai, 'F')">
    <x-slot:actions>
        <div class="flex flex-wrap items-center gap-2 lg:max-w-72 lg:flex-col lg:items-end">
            <x-permit-status :status="$permit->status_izin" />
            @if ($conflicts->isNotEmpty())
                <a href="{{ $calendarUrl($conflictMonth) }}" data-pill-bentrok class="focus-ring {{ $pillClasses }} bg-danger-soft text-danger-text underline underline-offset-4">Bentrok dengan {{ $conflicts->first()->nama_event }}{{ $conflicts->count() > 1 ? ' dan '.($conflicts->count() - 1).' lainnya' : '' }}</a>
            @elseif ($seesConflicts && ! $event->isCompleted())
                <span data-pill-bentrok class="{{ $pillClasses }} bg-success-soft text-primary">Tidak ada bentrok jadwal</span>
            @endif
        </div>
    </x-slot:actions>

    <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1.9fr)_minmax(0,1fr)]">
        <div class="min-w-0 space-y-6">
            @if ($permit->catatan_verifikasi)
                <section aria-labelledby="judul-catatan-verifikasi" @class(['fade-up rounded-card border-2 border-ink p-5 sm:p-6', 'bg-warning-soft' => $permit->needsRevision(), 'bg-white' => ! $permit->needsRevision()])>
                    <h2 id="judul-catatan-verifikasi" class="{{ $headingClasses }}">Catatan verifikasi</h2>
                    @if ($permit->verifier)
                        <p class="mt-1 text-sm text-body">{{ $dateTime($permit->tanggal_verifikasi) }} oleh {{ $permit->verifier->nama_lengkap }}</p>
                    @endif
                    <p class="mt-2 wrap-anywhere whitespace-pre-line">{{ $permit->catatan_verifikasi }}</p>
                </section>
            @endif

            @if ($permit->decisionMaker)
                <section aria-labelledby="keputusan" @class(['fade-up rounded-card border-2 p-5 sm:p-6', 'border-primary bg-success-soft' => $isApproved, 'border-danger bg-danger-soft' => ! $isApproved])>
                    <h2 id="keputusan" @class([$headingClasses, 'text-danger-text' => ! $isApproved])>Keputusan: {{ $permitStatusLabels[$permit->status_izin] }}</h2>
                    <p class="mt-1 text-sm">{{ $dateTime($permit->tanggal_keputusan) }} oleh {{ $permit->decisionMaker->nama_lengkap }}</p>
                    @if ($permit->alasan_keputusan)
                        <p class="mt-2 wrap-anywhere whitespace-pre-line">{{ $permit->alasan_keputusan }}</p>
                    @endif
                </section>
            @endif

            <x-event-conflicts :event="$event" :conflicts="$conflicts" class="fade-up" />

            <section aria-labelledby="dokumen" class="{{ $cardClasses }}" style="animation-delay: 60ms">
                <h2 id="dokumen" class="{{ $headingClasses }}">{{ $canVerify ? 'Periksa setiap berkas' : 'Berkas persyaratan' }}</h2>
                @if ($canResubmit)
                    <p class="mt-1 text-[15px] text-body">Unggah ulang berkas yang perlu revisi. Berkas PDF, JPG, atau PNG, maksimal 5 MB.</p>
                @endif

                @if ($canVerify || $canResubmit)
                    <form method="POST" enctype="multipart/form-data" action="{{ $canVerify ? route('izin.verify', $permit) : route('izin.resubmit', $permit) }}" class="group/periksa">
                        @csrf
                        @method($canVerify ? 'PUT' : 'POST')
                @endif

                <ul class="mt-4 divide-y divide-line border-y border-line">
                    @foreach ($currentDocuments as $document)
                        @php
                            $needsRevision = $document->status_dokumen === \App\Models\PermitDocument::STATUS_NEEDS_REVISION;
                            $olderVersions = $permit->documents->where('jenis_dokumen', $document->jenis_dokumen)->where('versi_unggah', '<', $document->versi_unggah)->sortByDesc('versi_unggah');
                            $field = "dokumen.{$document->id_dokumen}";
                            $selectedStatus = old("{$field}.status", $document->status_dokumen);
                        @endphp
                        <li class="space-y-3 py-5">
                            <div class="flex flex-wrap items-start gap-x-4 gap-y-3">
                                <span class="flex size-11 shrink-0 items-center justify-center rounded-[12px] bg-cream text-primary">
                                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-5"><path d="M14 3H6v18h12V7zM14 3v4h4M9 12h6M9 16h6" /></svg>
                                </span>
                                <div class="min-w-0 flex-1 basis-44">
                                    <h3 class="font-bold">{{ $documentTypes[$document->jenis_dokumen] }}</h3>
                                    <x-document-links :document="$document" />
                                </div>
                                @if ($canVerify)
                                    <fieldset class="max-sm:w-full">
                                        <legend class="sr-only">Hasil pemeriksaan {{ $documentTypes[$document->jenis_dokumen] }}</legend>
                                        <div class="flex w-fit rounded-full border-2 border-ink bg-white">
                                            @foreach (['valid' => 'peer-checked:bg-primary peer-checked:text-white', 'perlu_revisi' => 'peer-checked:bg-accent'] as $status => $activeClasses)
                                                <label class="relative">
                                                    <input type="radio" name="dokumen[{{ $document->id_dokumen }}][status]" value="{{ $status }}" required @checked($selectedStatus === $status) @if ($status === \App\Models\PermitDocument::STATUS_NEEDS_REVISION) data-perlu-revisi @endif
                                                        @error("{$field}.status") aria-describedby="status-{{ $document->id_dokumen }}-error" @enderror class="peer absolute inset-0 opacity-0">
                                                    <span class="{{ $segmentClasses }} {{ $activeClasses }}">{{ $documentStatusLabels[$status] }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </fieldset>
                                @else
                                    <x-badge :status="$document->status_dokumen" />
                                @endif
                            </div>

                            @error("{$field}.status")
                                <p id="status-{{ $document->id_dokumen }}-error" class="text-sm font-semibold text-danger">{{ $message }}</p>
                            @enderror

                            @if ($document->catatan_revisi)
                                <p class="text-[15px] wrap-anywhere whitespace-pre-line"><span class="font-bold">Catatan revisi:</span> {{ $document->catatan_revisi }}</p>
                            @endif

                            @if ($olderVersions->isNotEmpty())
                                <details class="text-[15px]">
                                    <summary class="focus-ring w-fit cursor-pointer rounded-lg py-2.5 font-semibold text-primary">Versi sebelumnya ({{ $olderVersions->count() }})</summary>
                                    <div class="mt-1 space-y-3 border-l-2 border-line-strong pl-4">
                                        @foreach ($olderVersions as $olderDocument)
                                            <x-document-links :document="$olderDocument" />
                                            @if ($olderDocument->catatan_revisi)
                                                <p class="wrap-anywhere whitespace-pre-line text-body">Catatan revisi: {{ $olderDocument->catatan_revisi }}</p>
                                            @endif
                                        @endforeach
                                    </div>
                                </details>
                            @endif

                            @if ($canVerify)
                                <div class="form-v2">
                                    <x-form-textarea name="dokumen[{{ $document->id_dokumen }}][catatan]" :error-key="$field.'.catatan'" label="Catatan berkas (wajib jika perlu revisi)" :value="old($field.'.catatan')" :required="false" rows="2" maxlength="2000" />
                                </div>
                            @elseif ($canResubmit && $needsRevision)
                                <div class="form-v2">
                                    <x-form-file :type="$document->jenis_dokumen" :label="'Berkas baru '.$documentTypes[$document->jenis_dokumen]" />
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>

                @if ($canVerify)
                    <div class="form-v2 mt-5 space-y-5">
                        <x-form-textarea name="catatan_verifikasi" label="Catatan verifikasi untuk penyelenggara (wajib jika ada berkas perlu revisi)" :value="old('catatan_verifikasi')" :required="false" maxlength="2000" />
                        <p class="text-[15px] text-body">Jika semua berkas valid, pengajuan diteruskan ke Kepala Dinas. Jika ada yang perlu revisi, pengajuan dikembalikan ke penyelenggara.</p>
                        {{-- Kuning selama ada berkas yang dinilai perlu revisi. --}}
                        <x-button variant="success" class="min-h-12 max-sm:w-full group-has-[[data-perlu-revisi]:checked]/periksa:border-accent group-has-[[data-perlu-revisi]:checked]/periksa:bg-accent group-has-[[data-perlu-revisi]:checked]/periksa:text-ink">Simpan verifikasi</x-button>
                    </div>
                @elseif ($canResubmit)
                    <div class="form-v2 mt-5 space-y-5">
                        <x-form-textarea name="catatan_perbaikan" label="Catatan perbaikan (opsional)" :value="old('catatan_perbaikan')" :required="false" maxlength="2000" />
                        <x-button class="min-h-12 max-sm:w-full">Kirim perbaikan</x-button>
                    </div>
                @endif

                @if ($canVerify || $canResubmit)
                    </form>
                @endif
            </section>

            @can('decide', $permit)
                <section aria-labelledby="beri-keputusan" class="{{ $cardClasses }}" style="animation-delay: 120ms">
                    <h2 id="beri-keputusan" class="{{ $headingClasses }}">Beri keputusan</h2>
                    <form method="POST" action="{{ route('izin.decide', $permit) }}" class="form-v2 mt-4 space-y-5">
                        @csrf
                        @method('PUT')
                        <x-form-textarea name="alasan_keputusan" label="Alasan keputusan (wajib untuk menolak)" :value="old('alasan_keputusan')" :required="false" maxlength="2000" />
                        @error('keputusan')
                            <p class="text-sm font-semibold text-danger">{{ $message }}</p>
                        @enderror
                        <div class="flex flex-wrap gap-3">
                            <x-button variant="success" name="keputusan" value="disetujui" class="min-h-12" data-confirm="Setujui pengajuan {{ $permit->nomor_pengajuan }}? Keputusan tidak dapat diubah.">Setujui</x-button>
                            <x-button variant="danger" name="keputusan" value="ditolak" class="min-h-12" data-confirm="Tolak pengajuan {{ $permit->nomor_pengajuan }}? Keputusan tidak dapat diubah.">Tolak</x-button>
                        </div>
                    </form>
                </section>
            @endcan
        </div>

        <div class="min-w-0 space-y-6">
            <section aria-labelledby="riwayat" class="{{ $cardClasses }}" style="animation-delay: 120ms">
                <h2 id="riwayat" class="{{ $headingClasses }}">Riwayat</h2>
                <ol class="mt-4 space-y-5 text-[15px]">
                    @foreach ($timeline as $step)
                        <li class="relative pl-7">
                            <span aria-hidden="true" class="absolute top-1.5 left-0 size-3 rounded-full bg-primary"></span>
                            <p class="font-bold">{{ $step['title'] }}</p>
                            <p class="text-sm text-body">{{ $dateTime($step['at']) }}@if ($step['by']) oleh {{ $step['by'] }}@endif</p>
                            @if ($step['note'])
                                <p class="mt-1 wrap-anywhere whitespace-pre-line">{{ $step['note'] }}</p>
                            @endif
                        </li>
                    @endforeach
                    @foreach ($nextSteps as $step)
                        <li class="relative pl-7">
                            <span aria-hidden="true" @class(['absolute top-1.5 left-0 size-3 rounded-full border-2', 'border-primary' => $loop->first, 'border-field' => ! $loop->first])></span>
                            <p @class(['font-bold', 'text-muted' => ! $loop->first])>{{ $step }}</p>
                            <p @class(['text-sm', 'text-body' => $loop->first, 'text-muted' => ! $loop->first])>{{ $loop->first ? 'Sedang berjalan' : 'Belum dimulai' }}</p>
                        </li>
                    @endforeach
                </ol>
            </section>

            @if ($seesConflicts)
                <section aria-labelledby="kalender-lokasi" class="fade-up rounded-card bg-ink p-5 text-cream sm:p-6" style="animation-delay: 180ms">
                    <h2 id="kalender-lokasi" class="{{ $headingClasses }}">Kalender lokasi</h2>
                    <p class="mt-2 text-[15px] wrap-anywhere text-on-ink">
                        @if ($conflicts->isNotEmpty())
                            {{ $event->location->nama_lokasi }} juga dijadwalkan untuk {{ $conflicts->count() }} event lain yang bentrok dengan jadwal {{ $event->shortDateRangeLabel() }}.
                        @elseif ($event->isCompleted())
                            Event ini sudah selesai pada {{ \App\Models\Event::shortDate($event->tanggal_selesai) }}.
                        @else
                            Tidak ada event lain di {{ $event->location->nama_lokasi }} yang bentrok dengan jadwal {{ $event->shortDateRangeLabel() }}.
                        @endif
                    </p>
                    <a href="{{ $calendarUrl($event->tanggal_mulai->format('Y-m')) }}" class="mt-1 -mb-2.5 inline-flex min-h-11 items-center rounded-lg font-semibold text-accent underline decoration-2 underline-offset-4 hover:text-white">Buka kalender</a>
                </section>
            @endif

            <section aria-labelledby="ringkasan-event" class="{{ $cardClasses }}" style="animation-delay: 240ms">
                <h2 id="ringkasan-event" class="{{ $headingClasses }}">Ringkasan event</h2>
                <x-event-summary :event="$event" linked class="mt-4 xl:grid-cols-1" />
            </section>
        </div>
    </div>
</x-layouts.dashboard>
