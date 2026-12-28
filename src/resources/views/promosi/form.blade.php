<x-layouts.dashboard :title="$promotion->exists ? 'Edit Materi Promosi' : 'Buat Materi Promosi'">
    <div class="max-w-2xl">
        <h2 class="text-xl font-semibold">{{ $event->nama_event }}</h2>
        <p class="mt-1 text-sm text-stone-600">
            {{ $event->dateRangeLabel() }}. Status event: {{ \App\Models\Event::STATUS_LABELS[$event->status_event] }}.
            @if ($promotion->tanggal_publikasi)
                Pertama tayang {{ $promotion->tanggal_publikasi->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB.
            @endif
        </p>
        @if ($event->isPubliclyVisible())
            <a href="{{ route('portal.event', $event) }}" class="mt-2 inline-block text-sm font-medium text-teal-800 hover:underline">Lihat di portal publik</a>
        @endif

        <form method="POST" action="{{ route('promosi.update', $event) }}" enctype="multipart/form-data" class="mt-6 space-y-5">
            @csrf
            @method('PUT')

            <x-form-input name="judul_promosi" label="Judul promosi" :value="old('judul_promosi', $promotion->judul_promosi ?? $event->nama_event)" maxlength="200" />
            <x-form-textarea name="deskripsi_publik" label="Deskripsi publik" :value="old('deskripsi_publik', $promotion->deskripsi_publik ?? $event->deskripsi)" rows="6" maxlength="5000" />
            <x-form-textarea name="info_pelaksanaan" label="Info pelaksanaan (tiket, akses, parkir, dan lainnya)" :value="old('info_pelaksanaan', $promotion->info_pelaksanaan)" rows="4" maxlength="5000" />

            <div class="space-y-3">
                @if ($promotion->poster_path)
                    <img src="{{ $promotion->posterUrl() }}" alt="Poster saat ini" class="max-h-64 rounded-md border border-stone-200">
                @endif
                <x-form-file type="poster" name="poster" error-key="poster" accept=".jpg,.jpeg,.png,.webp" :required="false"
                    :label="$promotion->poster_path ? 'Ganti poster (JPG, PNG, atau WebP, maksimal 5 MB)' : 'Poster (JPG, PNG, atau WebP, maksimal 5 MB)'" />
            </div>

            <div>
                <x-form-select name="status_publikasi" label="Status publikasi" :options="\App\Models\EventPromotion::STATUS_LABELS" :selected="old('status_publikasi', $promotion->status_publikasi)" />
                @if ($event->status_event !== \App\Models\Event::STATUS_PUBLISHED)
                    <p class="mt-1.5 text-sm text-stone-600">Promosi baru dapat ditayangkan setelah event terpublikasi.</p>
                @endif
            </div>

            <x-form-actions :cancel="route('event.show', $event)">Simpan promosi</x-form-actions>
        </form>
    </div>
</x-layouts.dashboard>
