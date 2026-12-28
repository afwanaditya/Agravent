<x-layouts.base title="Masuk" class="flex items-center justify-center p-6">
    <main class="w-full max-w-sm">
        <h1 class="text-2xl font-semibold">Masuk ke Agravent</h1>

        <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5">
            @csrf
            <x-form-input name="email" label="Email" type="email" :value="old('email')" autocomplete="username" autofocus />
            <x-form-input name="password" label="Password" type="password" autocomplete="current-password" />
            <x-primary-button class="w-full">Masuk</x-primary-button>
        </form>
    </main>
</x-layouts.base>
