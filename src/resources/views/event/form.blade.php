{{-- Urutan field di sini adalah urutan pengiriman form. --}}
<x-layouts.dashboard :title="$event->exists ? 'Edit Event' : 'Tambah Draf Event'" :heading="$event->exists ? 'Edit *event*' : 'Tambah *event*'"
    :kicker="$event->exists ? $event->nama_event : 'Event baru disimpan sebagai draf'">
    <form method="POST" action="{{ $event->exists ? route('event.update', $event) : route('event.store') }}" class="form-v2 max-w-3xl space-y-6">
        @csrf
        @method($event->exists ? 'PUT' : 'POST')

        <p class="text-[15px] text-body">Kolom bertanda <span class="font-bold text-danger">*</span> wajib diisi.</p>

        <section aria-labelledby="informasi-event" class="fade-up rounded-card border-2 border-ink bg-white p-5 sm:p-6" style="animation-delay: 60ms">
            <h2 id="informasi-event" class="mb-5 text-xl font-semibold tracking-[-0.02em]">Informasi event</h2>
            <div class="space-y-5">
                @if ($event->exists)
                    <p class="text-[15px] text-body">Penyelenggara: <span class="font-semibold text-ink">{{ $event->organizer->nama_organisasi }}</span></p>
                @elseif (auth()->user()->hasRole('staf_dinas'))
                    <x-form-select name="id_penyelenggara" label="Penyelenggara" :options="$organizerOptions" :selected="old('id_penyelenggara')" placeholder="Pilih penyelenggara" />
                @else
                    <p class="text-[15px] text-body">Penyelenggara: <span class="font-semibold text-ink">{{ auth()->user()->organizer->nama_organisasi }}</span></p>
                @endif

                <x-form-input name="nama_event" label="Nama event" :value="old('nama_event', $event->nama_event)" maxlength="200" />
                <x-form-textarea name="deskripsi" label="Deskripsi" :value="old('deskripsi', $event->deskripsi)" rows="5" maxlength="5000" />
                <div>
                    <x-form-select name="id_kategori" label="Kategori" :options="$categoryOptions" :selected="old('id_kategori', $event->id_kategori)" placeholder="Pilih kategori" />
                    @if ($event->exists && ! $event->category->status_aktif)
                        <p class="mt-1.5 text-sm text-body">{{ $event->category->nama_kategori }} sudah nonaktif. Pilih kategori lain.</p>
                    @endif
                </div>
            </div>
        </section>

        <section aria-labelledby="jadwal-lokasi" class="fade-up rounded-card border-2 border-ink bg-white p-5 sm:p-6" style="animation-delay: 120ms">
            <h2 id="jadwal-lokasi" class="mb-5 text-xl font-semibold tracking-[-0.02em]">Jadwal &amp; lokasi</h2>
            <div class="space-y-5">
                <div>
                    <x-form-select name="id_lokasi" label="Lokasi" :options="$locationOptions" :selected="old('id_lokasi', $event->id_lokasi)" placeholder="Pilih lokasi" />
                    @if ($event->exists && ! $event->location->status_aktif)
                        <p class="mt-1.5 text-sm text-body">{{ $event->location->nama_lokasi }} sudah nonaktif. Pilih lokasi lain.</p>
                    @endif
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-form-input name="tanggal_mulai" label="Tanggal mulai" type="date" :value="old('tanggal_mulai', $event->tanggal_mulai?->format('Y-m-d'))" />
                    <x-form-input name="tanggal_selesai" label="Tanggal selesai" type="date" :value="old('tanggal_selesai', $event->tanggal_selesai?->format('Y-m-d'))" />
                    <x-form-input name="waktu_mulai" label="Waktu mulai" type="time" :value="old('waktu_mulai', $event->waktu_mulai)" />
                    <x-form-input name="waktu_selesai" label="Waktu selesai" type="time" :value="old('waktu_selesai', $event->waktu_selesai)" />
                </div>
            </div>
        </section>

        <section aria-labelledby="penanggung-jawab" class="fade-up rounded-card border-2 border-ink bg-white p-5 sm:p-6" style="animation-delay: 180ms">
            <h2 id="penanggung-jawab" class="mb-5 text-xl font-semibold tracking-[-0.02em]">Penanggung jawab</h2>
            <div class="space-y-5">
                <x-form-input name="penanggung_jawab" label="Penanggung jawab" :value="old('penanggung_jawab', $event->penanggung_jawab)" maxlength="120" />
            </div>
        </section>

        @if ($event->status_event === \App\Models\Event::STATUS_PUBLISHED)
            <section aria-labelledby="perubahan-jadwal" class="fade-up rounded-card border-2 border-ink bg-white p-5 sm:p-6" style="animation-delay: 240ms">
                <h2 id="perubahan-jadwal" class="mb-5 text-xl font-semibold tracking-[-0.02em]">Perubahan jadwal</h2>
                <div class="space-y-5">
                    <x-form-textarea name="alasan_perubahan" label="Alasan perubahan (wajib jika tanggal atau waktu diubah)" :value="old('alasan_perubahan')" :required="false" maxlength="2000" />
                    <p class="text-sm text-body">Jika diisi, event diberi label Jadwal berubah dan alasan ini tampil di portal publik.</p>
                </div>
            </section>
        @endif

        <div class="flex flex-wrap gap-3">
            <x-button class="min-h-12">{{ $event->exists ? 'Simpan perubahan' : 'Simpan draf' }}</x-button>
            <x-button variant="secondary" class="min-h-12" :href="$event->exists ? route('event.show', $event) : route('event.index')">Batal</x-button>
        </div>
    </form>
</x-layouts.dashboard>
