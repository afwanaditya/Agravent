<x-layouts.dashboard title="Ubah Password">
    <div class="max-w-md">
        <form method="POST" action="{{ route('password.update') }}" class="space-y-5">
            @csrf
            @method('PUT')
            <x-form-input name="password_lama" label="Password lama" type="password" autocomplete="current-password" />
            <x-form-input name="password" label="Password baru (minimal 8 karakter)" type="password" minlength="8" autocomplete="new-password" />
            <x-form-input name="password_confirmation" label="Ulangi password baru" type="password" minlength="8" autocomplete="new-password" />
            <x-primary-button>Simpan password</x-primary-button>
        </form>
    </div>
</x-layouts.dashboard>
