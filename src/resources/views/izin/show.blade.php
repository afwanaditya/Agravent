@php
    $documentTypes = \App\Models\PermitDocument::TYPES;
    $documentStatusLabels = \App\Models\PermitDocument::STATUS_LABELS;
    $permitStatusLabels = \App\Models\PermitApplication::STATUS_LABELS;
@endphp

<x-layouts.dashboard title="Detail Pengajuan Izin">
    <div class="max-w-3xl">
        <h2 class="text-xl font-semibold">{{ $permit->nomor_pengajuan }}</h2>
        <div class="mt-2"><x-permit-status :status="$permit->status_izin" /></div>

        <section aria-labelledby="ringkasan-event" class="mt-6 rounded-md border border-stone-200 bg-white p-4">
            <h3 id="ringkasan-event" class="mb-4 font-semibold">Ringkasan event</h3>
            <x-event-summary :event="$permit->event" linked />
        </section>

        <x-event-conflicts :event="$permit->event" :conflicts="$conflicts" class="mt-4" />

        <dl class="mt-6 grid gap-x-8 gap-y-4 text-sm sm:grid-cols-2 [&_dd]:mt-0.5 [&_dt]:text-stone-600">
            <div><dt>Diajukan</dt><dd>{{ $permit->tanggal_pengajuan->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB oleh {{ $permit->submitter->nama_lengkap }}</dd></div>
            <div><dt>Versi pengajuan</dt><dd>{{ $permit->versi_pengajuan }}</dd></div>
            @if ($permit->verifier)
                <div><dt>Verifikasi terakhir</dt><dd>{{ $permit->tanggal_verifikasi->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB oleh {{ $permit->verifier->nama_lengkap }}</dd></div>
            @endif
        </dl>

        @if ($permit->catatan_verifikasi)
            <section aria-labelledby="catatan-verifikasi" @class([
                'mt-6 rounded-md border p-4',
                'border-amber-500 bg-amber-50 text-amber-950' => $permit->needsRevision(),
                'border-stone-300 bg-white' => ! $permit->needsRevision(),
            ])>
                <h3 id="catatan-verifikasi" class="font-semibold">Catatan verifikasi</h3>
                <p class="mt-1 whitespace-pre-line">{{ $permit->catatan_verifikasi }}</p>
            </section>
        @endif

        @if ($permit->decisionMaker)
            <section aria-labelledby="keputusan" @class([
                'mt-6 rounded-md border p-4',
                'border-teal-300 bg-teal-50 text-teal-950' => $permit->status_izin === \App\Models\PermitApplication::STATUS_APPROVED,
                'border-red-300 bg-red-50 text-red-950' => $permit->status_izin === \App\Models\PermitApplication::STATUS_REJECTED,
            ])>
                <h3 id="keputusan" class="font-semibold">Keputusan: {{ $permitStatusLabels[$permit->status_izin] }}</h3>
                <p class="mt-1 text-sm">{{ $permit->tanggal_keputusan->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB oleh {{ $permit->decisionMaker->nama_lengkap }}</p>
                @if ($permit->alasan_keputusan)
                    <p class="mt-2 whitespace-pre-line">{{ $permit->alasan_keputusan }}</p>
                @endif
            </section>
        @endif

        @php
            $canVerify = auth()->user()->can('verify', $permit);
            $canResubmit = auth()->user()->can('resubmit', $permit);
        @endphp

        <section aria-labelledby="dokumen" class="mt-8 border-t border-stone-200 pt-6">
            <h3 id="dokumen" class="font-semibold">Dokumen persyaratan</h3>
            @if ($canVerify)
                <p class="mt-1 text-sm text-stone-600">Jika semua dokumen valid, pengajuan diteruskan ke Kepala Dinas. Jika ada yang perlu revisi, pengajuan dikembalikan ke penyelenggara.</p>
            @elseif ($canResubmit)
                <p class="mt-1 text-sm text-stone-600">Unggah ulang dokumen yang perlu revisi. Berkas PDF, JPG, atau PNG, maksimal 5 MB.</p>
            @endif

            @if ($canVerify || $canResubmit)
                <form method="POST" enctype="multipart/form-data" action="{{ $canVerify ? route('izin.verify', $permit) : route('izin.resubmit', $permit) }}">
                    @csrf
                    @method($canVerify ? 'PUT' : 'POST')
            @endif

            <ul class="mt-4 divide-y divide-stone-200 rounded-md border border-stone-200 bg-white">
                @foreach ($currentDocuments as $document)
                    @php
                        $needsRevision = $document->status_dokumen === \App\Models\PermitDocument::STATUS_NEEDS_REVISION;
                    @endphp
                    <li class="space-y-3 p-4">
                        <div class="flex flex-wrap items-center gap-3">
                            <h4 class="font-medium">{{ $documentTypes[$document->jenis_dokumen] }}</h4>
                            <span @class([
                                'rounded px-2 py-0.5 text-xs font-medium',
                                'bg-teal-100 text-teal-900' => $document->status_dokumen === 'valid',
                                'bg-amber-100 text-amber-950' => $needsRevision,
                                'bg-stone-200 text-stone-700' => $document->status_dokumen === 'menunggu',
                            ])>{{ $documentStatusLabels[$document->status_dokumen] }}</span>
                        </div>

                        <x-document-links :document="$document" />

                        @if ($document->catatan_revisi)
                            <p class="text-sm whitespace-pre-line"><span class="font-medium">Catatan revisi:</span> {{ $document->catatan_revisi }}</p>
                        @endif

                        @php
                            $olderVersions = $permit->documents->where('jenis_dokumen', $document->jenis_dokumen)->where('versi_unggah', '<', $document->versi_unggah)->sortByDesc('versi_unggah');
                        @endphp
                        @if ($olderVersions->isNotEmpty())
                            <details class="text-sm">
                                <summary class="cursor-pointer font-medium text-stone-700">Versi sebelumnya ({{ $olderVersions->count() }})</summary>
                                <div class="mt-2 space-y-2 border-l border-stone-300 pl-3">
                                    @foreach ($olderVersions as $olderDocument)
                                        <x-document-links :document="$olderDocument" />
                                        @if ($olderDocument->catatan_revisi)
                                            <p class="whitespace-pre-line text-stone-600">Catatan revisi: {{ $olderDocument->catatan_revisi }}</p>
                                        @endif
                                    @endforeach
                                </div>
                            </details>
                        @endif

                        @if ($canVerify)
                            @php
                                $field = "dokumen.{$document->id_dokumen}";
                                $selectedStatus = old("{$field}.status", $document->status_dokumen);
                            @endphp
                            <fieldset class="text-sm">
                                <legend class="sr-only">Hasil pemeriksaan {{ $documentTypes[$document->jenis_dokumen] }}</legend>
                                <div class="flex gap-6">
                                    @foreach (['valid', 'perlu_revisi'] as $status)
                                        <label class="flex items-center gap-2">
                                            <input type="radio" name="dokumen[{{ $document->id_dokumen }}][status]" value="{{ $status }}" required @checked($selectedStatus === $status) class="size-4 accent-teal-800">
                                            {{ $documentStatusLabels[$status] }}
                                        </label>
                                    @endforeach
                                </div>
                                @error("{$field}.status")
                                    <p class="mt-1.5 text-red-700">{{ $message }}</p>
                                @enderror
                            </fieldset>
                            <x-form-textarea name="dokumen[{{ $document->id_dokumen }}][catatan]" :error-key="$field.'.catatan'" label="Catatan dokumen (wajib jika perlu revisi)" :value="old($field.'.catatan')" :required="false" rows="2" maxlength="2000" />
                        @elseif ($canResubmit && $needsRevision)
                            <x-form-file :type="$document->jenis_dokumen" :label="'Berkas baru '.$documentTypes[$document->jenis_dokumen]" />
                        @endif
                    </li>
                @endforeach
            </ul>

            @if ($canVerify)
                <div class="mt-5 space-y-5">
                    <x-form-textarea name="catatan_verifikasi" label="Catatan verifikasi (wajib jika ada dokumen perlu revisi)" :value="old('catatan_verifikasi')" :required="false" maxlength="2000" />
                    <x-primary-button>Simpan verifikasi</x-primary-button>
                </div>
            @elseif ($canResubmit)
                <div class="mt-5 space-y-5">
                    <x-form-textarea name="catatan_perbaikan" label="Catatan perbaikan (opsional)" :value="old('catatan_perbaikan')" :required="false" maxlength="2000" />
                    <x-primary-button>Kirim perbaikan</x-primary-button>
                </div>
            @endif

            @if ($canVerify || $canResubmit)
                </form>
            @endif
        </section>

        @can('decide', $permit)
            <section aria-labelledby="beri-keputusan" class="mt-8 border-t border-stone-200 pt-6">
                <h3 id="beri-keputusan" class="font-semibold">Beri keputusan</h3>
                <form method="POST" action="{{ route('izin.decide', $permit) }}" class="mt-4 space-y-5">
                    @csrf
                    @method('PUT')
                    <x-form-textarea name="alasan_keputusan" label="Alasan keputusan (wajib untuk menolak)" :value="old('alasan_keputusan')" :required="false" maxlength="2000" />
                    @error('keputusan')
                        <p class="text-sm text-red-700">{{ $message }}</p>
                    @enderror
                    <div class="flex flex-wrap gap-3">
                        <x-primary-button name="keputusan" value="disetujui" data-confirm="Setujui pengajuan {{ $permit->nomor_pengajuan }}? Keputusan tidak dapat diubah.">Setujui</x-primary-button>
                        <button type="submit" name="keputusan" value="ditolak" data-confirm="Tolak pengajuan {{ $permit->nomor_pengajuan }}? Keputusan tidak dapat diubah."
                            class="rounded-md border border-red-700 bg-white px-4 py-2 font-medium text-red-700 hover:bg-red-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-700">Tolak</button>
                    </div>
                </form>
            </section>
        @endcan

        <section aria-labelledby="riwayat" class="mt-8 border-t border-stone-200 pt-6">
            <h3 id="riwayat" class="font-semibold">Linimasa status</h3>
            <ol class="mt-4 ml-1.5 border-l border-stone-300 text-sm">
                @foreach ($permit->histories as $history)
                    <li class="relative pb-5 pl-6 last:pb-0">
                        <span aria-hidden="true" class="absolute top-1.5 -left-1.5 size-3 rounded-full border-2 border-teal-800 bg-white"></span>
                        <p class="font-medium">
                            @if ($history->status_sebelum)
                                {{ $permitStatusLabels[$history->status_sebelum] }} menjadi {{ $permitStatusLabels[$history->status_sesudah] }}
                            @else
                                {{ $permitStatusLabels[$history->status_sesudah] }}
                            @endif
                        </p>
                        <p class="text-stone-600">{{ $history->changed_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB oleh {{ $history->changer->nama_lengkap }}</p>
                        @if ($history->catatan)
                            <p class="mt-1 whitespace-pre-line">{{ $history->catatan }}</p>
                        @endif
                    </li>
                @endforeach
            </ol>
        </section>
    </div>
</x-layouts.dashboard>
