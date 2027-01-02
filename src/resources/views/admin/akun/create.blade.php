<x-layouts.dashboard title="Tambah Akun">
    <form method="POST" action="{{ route('admin.akun.store') }}" class="max-w-md space-y-5">
        @csrf
        @include('admin.akun.fields', ['user' => null])

        <x-form-input name="password" label="Kata sandi awal (minimal 8 karakter)" type="password" minlength="8" autocomplete="new-password" />
        <x-form-input name="password_confirmation" label="Ulangi kata sandi awal" type="password" minlength="8" autocomplete="new-password" />

        <div>
            <input type="hidden" name="status_aktif" value="0">
            <label class="flex items-center gap-2 text-sm font-medium">
                <input type="checkbox" name="status_aktif" value="1" @checked(old('status_aktif', '1') === '1') class="size-4 accent-teal-800">
                Akun aktif
            </label>
            @error('status_aktif')
                <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex items-center gap-5">
            <x-primary-button>Tambah akun</x-primary-button>
            <a href="{{ route('admin.akun.index') }}" class="text-sm font-medium text-stone-700 hover:underline">Batal</a>
        </div>
    </form>
</x-layouts.dashboard>
