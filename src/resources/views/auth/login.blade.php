@php
    $posters = $collageEvents->map(fn ($event) => $event->promotion->posterUrl())->pad(2, null);
    $fields = [
        ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'autocomplete' => 'username', 'value' => old('email')],
        ['name' => 'password', 'label' => 'Kata sandi', 'type' => 'password', 'autocomplete' => 'current-password', 'value' => null],
    ];
    $focusedField = $errors->has('password') && ! $errors->has('email') ? 'password' : 'email';
@endphp

<x-layouts.base title="Masuk ke Agravent" :scripts="['resources/js/login.js']" class="flex flex-col lg:grid lg:grid-cols-[1.1fr_1fr]">
    <x-slot:head><x-initial-animation-state /></x-slot:head>

    <div class="flex flex-col gap-5 overflow-hidden bg-ink px-5 py-5 sm:px-8 lg:min-h-[760px] lg:justify-between lg:gap-10 lg:p-12 xl:px-16">
        <a href="{{ route('beranda') }}" class="focus-ring inline-flex min-h-11 items-center self-start rounded-lg">
            <img src="{{ asset('logo-agravent-putih.png') }}" alt="Agravent, ke beranda" width="2358" height="580" class="h-9 w-auto">
        </a>

        <div aria-hidden="true" class="relative mx-auto hidden h-[360px] w-full max-w-[460px] lg:block">
            <div data-animasi="kolase" class="absolute top-0 left-0 w-[232px]">
                <x-photo :src="$posters[0]" ratio="4/5" rotate="-5" :lazy="false" />
            </div>
            <div data-animasi="kolase" class="absolute right-[6%] bottom-0 w-[232px]">
                <x-photo :src="$posters[1]" ratio="4/5" rotate="4" tone="primary-deep" :lazy="false" class="border-6 border-ink" />
            </div>
            <div data-animasi="kolase" class="absolute right-0 -top-2">
                <x-sticker text="Dinas · Penyelenggara · Admin" :size="120" />
            </div>
        </div>

        <x-title as="p" variant="public" dark :text="['Izin, jadwal,', 'dan *dampak*', 'di satu tempat.']" size="text-[clamp(2rem,9.5vw,3rem)] leading-[0.92] tracking-[-0.05em] lg:text-[clamp(48px,5.4vw,84px)]" />
    </div>

    <main class="flex flex-1 items-center justify-center px-5 py-12 sm:px-8">
        <div class="w-full max-w-[420px]">
            <x-title variant="public" :text="['Selamat', '*datang*']" size="text-[64px] leading-[0.9] tracking-[-0.05em]" />
            <p data-animasi="form" class="mt-4 text-lg text-body">Masuk dengan email yang terdaftar di Dinas.</p>

            @if ($errors->any())
                <div id="pesan-error" role="alert" class="mt-6 flex gap-3 rounded-2xl bg-danger-soft px-5 py-4 font-medium text-danger-text">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="mt-0.5 size-5 shrink-0"><circle cx="12" cy="12" r="9" /><path d="M12 7.5v5M12 16.25v.25" /></svg>
                    <div>
                        @foreach ($errors->all() as $message)
                            <p>{{ $message }}</p>
                        @endforeach
                    </div>
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5">
                @csrf
                @foreach ($fields as $field)
                    <div data-animasi="form">
                        <label for="{{ $field['name'] }}" class="block font-bold">{{ $field['label'] }}</label>
                        <input id="{{ $field['name'] }}" name="{{ $field['name'] }}" type="{{ $field['type'] }}" value="{{ $field['value'] }}" autocomplete="{{ $field['autocomplete'] }}" required
                            @if ($field['name'] === $focusedField) autofocus @endif
                            @error($field['name']) aria-invalid="true" aria-describedby="pesan-error" @enderror
                            @class([
                                'focus-ring mt-2 block h-14 w-full rounded-full border-2 bg-white px-6',
                                'border-danger' => $errors->has($field['name']),
                                'border-ink' => ! $errors->has($field['name']),
                            ])>
                    </div>
                @endforeach
                <div data-animasi="form" class="pt-2">
                    <x-button class="h-[58px] w-full text-lg">
                        Masuk
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="size-5 text-accent"><path d="M5 12h14M13 6l6 6-6 6" /></svg>
                    </x-button>
                </div>
            </form>

            <div data-animasi="form" class="mt-8 space-y-1 border-t border-line-strong pt-6 text-body">
                <p>Penyelenggara baru? Hubungi Dinas Pariwisata untuk dibuatkan akun.</p>
                <p>Hanya ingin melihat jadwal? <a href="{{ route('beranda') }}" class="focus-ring inline-flex min-h-11 items-center rounded-sm font-semibold text-primary underline underline-offset-4 hover:decoration-2">Buka kalender publik</a></p>
            </div>
        </div>
    </main>
</x-layouts.base>
