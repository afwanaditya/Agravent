<x-layouts.dashboard :title="$evaluation->exists ? 'Edit Data Evaluasi' : 'Isi Data Evaluasi'">
    <div class="max-w-2xl">
        <h2 class="text-xl font-semibold">{{ $event->nama_event }}</h2>
        <p class="mt-1 text-sm text-stone-600">{{ $event->dateRangeLabel() }}, {{ $event->location->nama_lokasi }}</p>

        @if ($evaluation->catatan_validasi)
            <section aria-labelledby="catatan-revisi" class="mt-6 rounded-md border border-amber-300 bg-amber-50 p-4 text-amber-950">
                <h3 id="catatan-revisi" class="font-semibold">Catatan revisi</h3>
                <p class="mt-1 whitespace-pre-line wrap-break-word">{{ $evaluation->catatan_validasi }}</p>
            </section>
        @endif

        <p class="mt-6 text-sm text-stone-700">Kosongkan indikator yang datanya belum ada. Kolom kosong dicatat sebagai "Belum Tersedia". Isi 0 hanya jika nilainya memang nol.</p>

        <form method="POST" action="{{ route('evaluasi.update', $event) }}" class="mt-5 space-y-5">
            @csrf
            @method('PUT')

            <div class="grid gap-5 sm:grid-cols-2">
                @foreach (\App\Models\EventEvaluation::INDICATORS as $name => $indicator)
                    <div @class(['sm:col-span-2' => $name === 'total_pengunjung'])>
                        <x-form-input :name="$name" :label="$indicator['label'].' ('.$indicator['unit'].')'" type="number" :required="false"
                            :value="old($name, $evaluation->{$name})" :min="$indicator['min']" :max="$indicator['max']"
                            :step="$indicator['decimals'] === 0 ? '1' : '0.01'" :inputmode="$indicator['decimals'] === 0 ? 'numeric' : 'decimal'" class="read-only:bg-stone-100" />
                        @if ($name === 'total_pengunjung')
                            <p class="mt-1.5 text-sm text-stone-600">Dihitung otomatis jika pengunjung domestik dan mancanegara diisi. Jika tidak, boleh diisi manual.</p>
                        @endif
                    </div>
                @endforeach
            </div>

            <x-form-input name="sumber_data" label="Sumber data (wajib)" :value="old('sumber_data', $evaluation->sumber_data)" maxlength="150" placeholder="Contoh: survei pengunjung" />
            <x-form-input name="periode_pengumpulan" label="Periode pengumpulan (wajib)" :value="old('periode_pengumpulan', $evaluation->periode_pengumpulan)" maxlength="80" placeholder="Contoh: 1-3 November 2026" />

            @error('aksi')
                <p class="text-sm text-red-700">{{ $message }}</p>
            @enderror
            <div class="flex flex-wrap items-center gap-3">
                <button type="submit" name="aksi" value="draf" class="rounded-md border border-stone-300 bg-white px-4 py-2 font-medium hover:bg-stone-100">Simpan Draf</button>
                <x-primary-button name="aksi" value="kirim" data-confirm="Kirim data evaluasi? Data tidak dapat diedit selama menunggu validasi.">Kirim untuk Validasi</x-primary-button>
                <a href="{{ $evaluation->exists ? route('evaluasi.show', $event) : route('evaluasi.index') }}" class="px-2 text-sm font-medium text-stone-700 hover:underline">Batal</a>
            </div>
        </form>
    </div>
</x-layouts.dashboard>
