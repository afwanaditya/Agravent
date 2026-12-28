<x-layouts.dashboard :title="$event->exists ? 'Edit Event' : 'Tambah Draf Event'">
    <form method="POST" action="{{ $event->exists ? route('event.update', $event) : route('event.store') }}" class="max-w-2xl space-y-5">
        @csrf
        @method($event->exists ? 'PUT' : 'POST')

        @if ($event->exists)
            <p class="text-sm text-stone-600">Penyelenggara: <span class="font-medium text-stone-900">{{ $event->organizer->nama_organisasi }}</span></p>
        @elseif (auth()->user()->hasRole('staf_dinas'))
            <x-form-select name="id_penyelenggara" label="Penyelenggara" :options="$organizerOptions" :selected="old('id_penyelenggara')" placeholder="Pilih penyelenggara" />
        @else
            <p class="text-sm text-stone-600">Penyelenggara: <span class="font-medium text-stone-900">{{ auth()->user()->organizer->nama_organisasi }}</span></p>
        @endif

        <x-form-input name="nama_event" label="Nama event" :value="old('nama_event', $event->nama_event)" maxlength="200" />
        <x-form-textarea name="deskripsi" label="Deskripsi" :value="old('deskripsi', $event->deskripsi)" rows="5" maxlength="5000" />

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <x-form-select name="id_kategori" label="Kategori" :options="$categoryOptions" :selected="old('id_kategori', $event->id_kategori)" placeholder="Pilih kategori" />
                @if ($event->exists && ! $event->category->status_aktif)
                    <p class="mt-1.5 text-sm text-stone-600">{{ $event->category->nama_kategori }} sudah nonaktif. Pilih kategori lain.</p>
                @endif
            </div>
            <div>
                <x-form-select name="id_lokasi" label="Lokasi" :options="$locationOptions" :selected="old('id_lokasi', $event->id_lokasi)" placeholder="Pilih lokasi" />
                @if ($event->exists && ! $event->location->status_aktif)
                    <p class="mt-1.5 text-sm text-stone-600">{{ $event->location->nama_lokasi }} sudah nonaktif. Pilih lokasi lain.</p>
                @endif
            </div>
            <x-form-input name="tanggal_mulai" label="Tanggal mulai" type="date" :value="old('tanggal_mulai', $event->tanggal_mulai?->format('Y-m-d'))" />
            <x-form-input name="tanggal_selesai" label="Tanggal selesai" type="date" :value="old('tanggal_selesai', $event->tanggal_selesai?->format('Y-m-d'))" />
            <x-form-input name="waktu_mulai" label="Waktu mulai" type="time" :value="old('waktu_mulai', $event->waktu_mulai)" />
            <x-form-input name="waktu_selesai" label="Waktu selesai" type="time" :value="old('waktu_selesai', $event->waktu_selesai)" />
        </div>

        <x-form-input name="penanggung_jawab" label="Penanggung jawab" :value="old('penanggung_jawab', $event->penanggung_jawab)" maxlength="120" />
        @if ($event->status_event === \App\Models\Event::STATUS_PUBLISHED)
            <x-form-textarea name="alasan_perubahan" label="Alasan perubahan (wajib jika tanggal atau waktu diubah)" :value="old('alasan_perubahan')" :required="false" maxlength="2000" />
            <p class="text-sm text-stone-600">Jika diisi, event diberi label Jadwal Berubah dan alasan ini tampil di portal publik.</p>
        @endif
        <x-form-actions :cancel="$event->exists ? route('event.show', $event) : route('event.index')">{{ $event->exists ? 'Simpan perubahan' : 'Simpan draf' }}</x-form-actions>
    </form>
</x-layouts.dashboard>
