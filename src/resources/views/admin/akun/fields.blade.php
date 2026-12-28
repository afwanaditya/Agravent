@php($selectedRole = (string) old('id_role', $user?->id_role))

<x-form-input name="nama_lengkap" label="Nama lengkap" :value="old('nama_lengkap', $user?->nama_lengkap)" maxlength="120" autocomplete="off" />
<x-form-input name="email" label="Email" type="email" :value="old('email', $user?->email)" maxlength="120" autocomplete="off" />

<div>
    <label for="id_role" class="block text-sm font-medium">Peran</label>
    <select id="id_role" name="id_role" required
        @error('id_role') aria-invalid="true" aria-describedby="id_role-error" @enderror
        @class([
            'mt-1.5 block w-full rounded-md border bg-white px-3 py-2 outline-none focus:border-teal-700 focus:ring-2 focus:ring-teal-700/30',
            'border-red-600' => $errors->has('id_role'),
            'border-stone-300' => ! $errors->has('id_role'),
        ])>
        @unless ($user)
            <option value="">Pilih peran</option>
        @endunless
        @foreach ($roles as $role)
            <option value="{{ $role->id_role }}" @selected($selectedRole === (string) $role->id_role)>{{ config("peran.{$role->nama_role}.label") }}</option>
        @endforeach
    </select>
    @error('id_role')
        <p id="id_role-error" class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
    @enderror
</div>

<x-form-input name="instansi" label="Instansi (opsional)" :value="old('instansi', $user?->instansi)" :required="false" maxlength="120" autocomplete="off" />
<x-form-input name="no_telepon" label="No. telepon (opsional)" type="tel" :value="old('no_telepon', $user?->no_telepon)" :required="false" maxlength="25" autocomplete="off" />
