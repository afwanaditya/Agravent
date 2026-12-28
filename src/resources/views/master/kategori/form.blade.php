<x-layouts.dashboard :title="$kategori->exists ? 'Edit Kategori' : 'Tambah Kategori'">
    <form method="POST" action="{{ $kategori->exists ? route('staf_dinas.kategori.update', $kategori) : route('staf_dinas.kategori.store') }}" class="max-w-md space-y-5">
        @csrf
        @method($kategori->exists ? 'PUT' : 'POST')
        <x-form-input name="nama_kategori" label="Nama kategori" :value="old('nama_kategori', $kategori->nama_kategori)" maxlength="80" />
        <x-form-textarea name="deskripsi" label="Deskripsi (opsional)" :value="old('deskripsi', $kategori->deskripsi)" :required="false" maxlength="2000" />
        <x-form-actions :cancel="route('staf_dinas.kategori.index')">Simpan kategori</x-form-actions>
    </form>
</x-layouts.dashboard>
