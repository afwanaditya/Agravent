<x-layouts.dashboard title="Data Evaluasi">
    <div class="max-w-3xl">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="text-xl font-semibold">{{ $event->nama_event }}</h2>
                <p class="mt-1 text-sm text-stone-600">{{ $event->dateRangeLabel() }}, {{ $event->location->nama_lokasi }}. Penyelenggara: {{ $event->organizer->nama_organisasi }}</p>
                <div class="mt-2"><x-evaluation-status :status="$evaluation->status_validasi" /></div>
            </div>
            @can('fillEvaluation', $event)
                <x-primary-button :href="route('evaluasi.edit', $event)">Edit data evaluasi</x-primary-button>
            @endcan
        </div>

        @if ($evaluation->catatan_validasi)
            <section aria-labelledby="catatan-revisi" class="mt-6 rounded-md border border-amber-300 bg-amber-50 p-4 text-amber-950">
                <h3 id="catatan-revisi" class="font-semibold">{{ $evaluation->isPending() ? 'Catatan revisi sebelumnya' : 'Catatan revisi' }}</h3>
                <p class="mt-1 whitespace-pre-line wrap-break-word">{{ $evaluation->catatan_validasi }}</p>
            </section>
        @endif

        <dl class="mt-6 grid gap-x-8 gap-y-4 border-t border-stone-200 pt-6 text-sm sm:grid-cols-2 [&_dd]:mt-0.5 [&_dt]:text-stone-600">
            @foreach (\App\Models\EventEvaluation::INDICATORS as $name => $indicator)
                <div>
                    <dt>{{ $indicator['label'] }}</dt>
                    <dd @class(['tabular-nums', 'text-base font-semibold' => $evaluation->{$name} !== null, 'text-stone-600 italic' => $evaluation->{$name} === null])>{{ $evaluation->formattedIndicator($name) }}</dd>
                </div>
            @endforeach
        </dl>

        <dl class="mt-6 grid gap-x-8 gap-y-4 border-t border-stone-200 pt-6 text-sm sm:grid-cols-2 [&_dd]:mt-0.5 [&_dd]:wrap-break-word [&_dt]:text-stone-600">
            <div><dt>Sumber data</dt><dd>{{ $evaluation->sumber_data }}</dd></div>
            <div><dt>Periode pengumpulan</dt><dd>{{ $evaluation->periode_pengumpulan }}</dd></div>
            <div><dt>Diisi oleh</dt><dd>{{ $evaluation->submitter->nama_lengkap }}</dd></div>
            @if ($evaluation->validator)
                <div><dt>Divalidasi oleh</dt><dd>{{ $evaluation->validator->nama_lengkap }}, {{ $evaluation->validated_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</dd></div>
            @endif
        </dl>

        @can('validateEvaluation', $event)
            <section aria-labelledby="validasi" class="mt-8 border-t border-stone-200 pt-6">
                <h3 id="validasi" class="font-semibold">Validasi data</h3>
                <form method="POST" action="{{ route('validasi.update', $event) }}" class="mt-4 max-w-xl space-y-5">
                    @csrf
                    @method('PUT')
                    <x-form-textarea name="catatan_validasi" label="Catatan validasi (wajib jika dikembalikan untuk revisi)" :value="old('catatan_validasi')" :required="false" maxlength="2000" />
                    @error('status_validasi')
                        <p class="text-sm text-red-700">{{ $message }}</p>
                    @enderror
                    <div class="flex flex-wrap gap-3">
                        <x-primary-button name="status_validasi" value="tervalidasi" data-confirm="Validasi data ini? Setelah tervalidasi, data tidak dapat diedit lagi.">Validasi</x-primary-button>
                        <button type="submit" name="status_validasi" value="revisi" class="rounded-md border border-stone-300 bg-white px-4 py-2 font-medium hover:bg-stone-100">Kembalikan untuk revisi</button>
                    </div>
                </form>
            </section>
        @endcan

        <a href="{{ route('evaluasi.index') }}" class="mt-8 inline-block text-sm font-medium text-teal-800 hover:underline">Kembali ke daftar evaluasi</a>
    </div>
</x-layouts.dashboard>
