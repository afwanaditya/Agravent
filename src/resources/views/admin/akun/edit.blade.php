<x-layouts.dashboard title="Edit Akun">
    <div class="max-w-md">
        <form method="POST" action="{{ route('admin.akun.update', $user) }}" class="space-y-5">
            @csrf
            @method('PUT')
            @include('admin.akun.fields')

            <div class="flex items-center gap-5">
                <x-primary-button>Simpan perubahan</x-primary-button>
                <a href="{{ route('admin.akun.index') }}" class="text-sm font-medium text-stone-700 hover:underline">Batal</a>
            </div>
        </form>

        @unless ($isOwnAccount)
            <section aria-labelledby="reset-password" class="mt-10 border-t border-stone-200 pt-8">
                <h2 id="reset-password" class="font-semibold">Reset kata sandi</h2>
                <p class="mt-1 text-sm text-stone-600">Pemilik akun akan keluar dari semua perangkat dan harus masuk dengan kata sandi baru.</p>

                <form method="POST" action="{{ route('admin.akun.reset-password', $user) }}" class="mt-5 space-y-5">
                    @csrf
                    @method('PUT')
                    <x-form-input name="password" label="Kata sandi baru (minimal 8 karakter)" type="password" minlength="8" autocomplete="new-password" />
                    <x-form-input name="password_confirmation" label="Ulangi kata sandi baru" type="password" minlength="8" autocomplete="new-password" />
                    <x-primary-button>Reset kata sandi</x-primary-button>
                </form>
            </section>
        @endunless
    </div>
</x-layouts.dashboard>
