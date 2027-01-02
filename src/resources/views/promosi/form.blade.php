@php($maxPixels = \App\Models\EventPromotion::POSTER_MAX_SOURCE_PIXELS)

<x-layouts.dashboard :title="$promotion->exists ? 'Edit Materi Promosi' : 'Buat Materi Promosi'" :heading="$promotion->exists ? 'Edit *promosi*' : 'Buat *promosi*'"
    :back="['Kembali ke promosi event', route('promosi.index')]" kicker="Staf Dinas · Materi promosi untuk portal publik">
    <div class="fade-up max-w-5xl rounded-card border-2 border-ink bg-white p-5 sm:p-7">
        <x-title as="h2" :text="$event->titleText()" class="text-[26px]! leading-8! tracking-[-0.02em]! wrap-anywhere" />
        <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-2 text-[15px] text-body">
            <span>{{ $event->shortDateRangeLabel() }}</span>
            <span class="inline-flex items-center gap-2">Status event: <x-badge :status="$event->displayStatus()" /></span>
            @if ($promotion->tanggal_publikasi)
                <span>Pertama tayang {{ \App\Models\Event::shortDate($promotion->tanggal_publikasi->timezone('Asia/Jakarta'), 'j M Y, H.i') }} WIB</span>
            @endif
        </div>

        <form method="POST" action="{{ route('promosi.update', $event) }}" enctype="multipart/form-data" class="mt-6">
            @csrf
            @method('PUT')

            <div class="grid items-start gap-x-8 gap-y-6 md:grid-cols-[220px_minmax(0,1fr)]">
                <div class="w-[220px] max-w-full">
                    <x-photo :src="$promotion->posterUrl()" alt="Poster saat ini" ratio="4/5" radius="14px" fit="contain" tone="primary-deep" :lazy="false" />
                    <p class="mt-3 text-sm text-body">{{ $promotion->poster_path ? 'Poster saat ini.' : 'Belum ada poster.' }} Format JPG, PNG, atau WebP dengan rasio bebas, maksimal 5 MB dan {{ $maxPixels }} x {{ $maxPixels }} piksel.</p>
                </div>

                <div class="form-v2 min-w-0 space-y-5">
                    <x-form-input name="judul_promosi" label="Judul promosi" :value="old('judul_promosi', $promotion->judul_promosi ?? $event->nama_event)" maxlength="200" />
                    <x-form-textarea name="deskripsi_publik" label="Deskripsi publik" :value="old('deskripsi_publik', $promotion->deskripsi_publik ?? $event->deskripsi)" rows="6" maxlength="5000" />
                    <x-form-textarea name="info_pelaksanaan" label="Info pelaksanaan (tiket, akses, parkir, dan lainnya)" :value="old('info_pelaksanaan', $promotion->info_pelaksanaan)" rows="4" maxlength="5000" />
                    <x-form-file type="poster" name="poster" error-key="poster" accept=".jpg,.jpeg,.png,.webp" :required="false" :label="$promotion->poster_path ? 'Ganti poster' : 'Poster'" />
                    <div>
                        <x-form-select name="status_publikasi" label="Status publikasi" :options="\App\Models\EventPromotion::STATUS_LABELS" :selected="old('status_publikasi', $promotion->status_publikasi)" />
                        @if ($event->status_event !== \App\Models\Event::STATUS_PUBLISHED)
                            <p class="mt-1.5 text-sm text-body">Promosi baru dapat ditayangkan setelah event terpublikasi.</p>
                        @endif
                    </div>
                </div>
            </div>

            <div class="mt-7 flex flex-wrap items-center justify-end gap-3 border-t border-line-strong pt-5">
                <a href="{{ route('event.show', $event) }}" class="focus-ring mr-auto inline-flex min-h-11 items-center rounded-lg font-semibold text-primary underline decoration-2 underline-offset-4 hover:text-ink">Batal</a>
                @if ($event->isPubliclyVisible())
                    <x-button variant="secondary" :href="route('portal.event', $event)" class="min-h-12">Lihat di portal</x-button>
                @endif
                <x-button class="min-h-12">Simpan promosi</x-button>
            </div>
        </form>
    </div>
</x-layouts.dashboard>
