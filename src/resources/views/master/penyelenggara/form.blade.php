<x-layouts.dashboard :title="$penyelenggara->exists ? 'Edit Penyelenggara' : 'Tambah Penyelenggara'">
    <form method="POST" action="{{ $penyelenggara->exists ? route('staf_dinas.penyelenggara.update', $penyelenggara) : route('staf_dinas.penyelenggara.store') }}" class="max-w-md space-y-5">
        @csrf
        @method($penyelenggara->exists ? 'PUT' : 'POST')
        <x-form-input name="nama_organisasi" label="Nama organisasi" :value="old('nama_organisasi', $penyelenggara->nama_organisasi)" maxlength="150" />
        <x-form-input name="jenis_penyelenggara" label="Jenis penyelenggara, misalnya Komunitas" :value="old('jenis_penyelenggara', $penyelenggara->jenis_penyelenggara)" maxlength="50" />
        <x-form-input name="nama_pic" label="Nama PIC" :value="old('nama_pic', $penyelenggara->nama_pic)" maxlength="120" />
        <x-form-input name="kontak_pic" label="Kontak PIC" :value="old('kontak_pic', $penyelenggara->kontak_pic)" maxlength="30" />
        <x-form-textarea name="alamat" label="Alamat (opsional)" :value="old('alamat', $penyelenggara->alamat)" :required="false" maxlength="1000" />
        <div>
            <x-form-select name="id_user" label="Akun pemilik" :options="$ownerOptions" :selected="old('id_user', $penyelenggara->id_user)" placeholder="Pilih akun" />
            <p class="mt-1.5 text-sm text-stone-600">Hanya akun berperan penyelenggara yang belum memiliki organisasi.</p>
        </div>
        <x-form-select name="status_verifikasi" label="Status verifikasi" :options="\App\Models\Organizer::STATUS_LABELS" :selected="old('status_verifikasi', $penyelenggara->status_verifikasi)" />
        <x-form-actions :cancel="route('staf_dinas.penyelenggara.index')">Simpan penyelenggara</x-form-actions>
    </form>
</x-layouts.dashboard>
