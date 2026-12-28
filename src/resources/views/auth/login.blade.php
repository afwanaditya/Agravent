<x-layouts.base title="Masuk ke Agravent" :scripts="['resources/js/login.js']" class="flex flex-col md:grid md:grid-cols-2">
    <x-slot:head><x-initial-animation-state /></x-slot:head>

    <div class="flex flex-col justify-between gap-6 bg-ink px-5 py-6 text-white sm:px-8 md:gap-12 md:p-12 lg:p-16">
        <a href="{{ route('beranda') }}" class="inline-flex min-h-11 items-center self-start text-xl font-bold tracking-[-0.03em]">Agravent</a>

        <div aria-hidden="true" class="hidden max-w-lg grid-cols-4 gap-4 md:grid">
            @foreach (range(1, 8) as $box)
                <span data-animasi="kotak" @class(['aspect-square rounded-[22%]', 'bg-accent' => $box === 6, 'bg-primary' => $box !== 6])></span>
            @endforeach
        </div>

        <p class="max-w-[18ch] text-2xl leading-tight font-bold tracking-[-0.03em] md:text-4xl lg:text-5xl">Satu tempat untuk izin, jadwal, dan dampak event.</p>
    </div>

    <main class="flex flex-1 items-center justify-center px-5 py-12 sm:px-8">
        <div class="w-full max-w-sm">
            <h1 data-animasi="form" class="text-5xl font-bold tracking-[-0.04em]">Masuk</h1>
            <p data-animasi="form" class="mt-3 text-muted">Gunakan email yang terdaftar di Dinas.</p>

            <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5">
                @csrf
                <div data-animasi="form"><x-form-input name="email" label="Email" type="email" :value="old('email')" autocomplete="username" autofocus /></div>
                <div data-animasi="form"><x-form-input name="password" label="Kata sandi" type="password" autocomplete="current-password" /></div>
                <div data-animasi="form"><x-primary-button class="min-h-12 w-full">Masuk</x-primary-button></div>
            </form>

            <p data-animasi="form" class="mt-6 text-sm text-muted">Hanya ingin melihat jadwal event? <a href="{{ route('beranda') }}" class="font-semibold text-primary underline underline-offset-4">Buka kalender publik</a>, tanpa perlu masuk.</p>
        </div>
    </main>
</x-layouts.base>
