<x-layouts.dashboard :title="$lokasi->exists ? 'Edit Lokasi' : 'Tambah Lokasi'">
    <form method="POST" action="{{ $lokasi->exists ? route('staf_dinas.lokasi.update', $lokasi) : route('staf_dinas.lokasi.store') }}" class="max-w-md space-y-5">
        @csrf
        @method($lokasi->exists ? 'PUT' : 'POST')
        <x-form-input name="nama_lokasi" label="Nama lokasi" :value="old('nama_lokasi', $lokasi->nama_lokasi)" maxlength="150" />
        <x-form-textarea name="alamat" label="Alamat" :value="old('alamat', $lokasi->alamat)" maxlength="1000" />
        <x-form-input name="kecamatan" label="Kecamatan" :value="old('kecamatan', $lokasi->kecamatan)" maxlength="80" />
        <x-form-input name="kapasitas" label="Kapasitas orang (opsional)" type="number" min="1" max="1000000" :value="old('kapasitas', $lokasi->kapasitas)" :required="false" />
        <x-form-actions :cancel="route('staf_dinas.lokasi.index')">Simpan lokasi</x-form-actions>
    </form>
</x-layouts.dashboard>
