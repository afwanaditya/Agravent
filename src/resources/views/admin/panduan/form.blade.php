<x-layouts.dashboard :title="$guide->exists ? 'Edit Panduan' : 'Tambah Panduan'">
    <form method="POST" action="{{ $guide->exists ? route('admin.panduan.update', $guide) : route('admin.panduan.store') }}" enctype="multipart/form-data" class="max-w-md space-y-5">
        @csrf
        @if ($guide->exists)
            @method('PUT')
        @endif

        <x-form-input name="judul_panduan" label="Judul panduan" :value="old('judul_panduan', $guide->judul_panduan)" maxlength="150" />
        <x-form-select name="sasaran" label="Peran sasaran" :options="$audienceOptions" :selected="old('sasaran', $guide->exists ? ($guide->id_role ?? 'publik') : null)" placeholder="Pilih peran sasaran" />
        <x-form-input name="versi" label="Versi (misalnya 1.0)" :value="old('versi', $guide->versi)" maxlength="20" />
        <x-form-file type="berkas" name="berkas" error-key="berkas" accept=".pdf" :required="! $guide->exists"
            :label="$guide->exists ? 'Ganti berkas (PDF, maksimal 10 MB)' : 'Berkas (PDF, maksimal 10 MB)'" />

        <x-form-actions :cancel="route('admin.panduan.index')">Simpan panduan</x-form-actions>
    </form>
</x-layouts.dashboard>
