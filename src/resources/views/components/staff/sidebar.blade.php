{{--
    Menu diambil dari config/peran.php. "badges" berisi jumlah per nama route, misalnya
    ['verifikasi.index' => 4]. "role" dan "active" hanya perlu diisi di luar halaman staf.
    Di bawah 1024px sidebar menjadi drawer yang dibuka oleh x-staff.menu-button (lihat app.js).
--}}
@props(['role' => null, 'active' => null, 'badges' => []])

@php
    $user = auth()->user();
    $peran = config('peran.'.($role ?? $user->role->nama_role));
    $groups = collect([['label' => 'Beranda', 'route' => $peran['dashboard'], 'grup' => null], ...$peran['menu']])->groupBy('grup');
    $isActive = fn (array $item): bool => $active !== null
        ? $active === $item['route']
        : request()->routeIs(Str::replaceEnd('.index', '.*', $item['route']), ...($item['aktif'] ?? []));
    $itemClasses = 'flex w-full items-center justify-between gap-3 rounded-[10px] px-3 py-[11px] text-left text-[15px] leading-[22px] motion-safe:transition-colors';
    $stateClasses = fn (bool $isActive): string => $isActive ? 'bg-accent font-bold text-ink' : 'hover:bg-primary-deep hover:text-white';
    $passwordItem = ['route' => 'password.edit'];
@endphp

<aside id="sidebar" aria-label="Navigasi" {{ $attributes->class([
    'group flex flex-col bg-ink text-on-ink lg:sticky lg:top-0 lg:h-screen lg:w-65 lg:shrink-0',
    'max-lg:data-drawer:invisible max-lg:data-drawer:fixed max-lg:data-drawer:inset-y-0 max-lg:data-drawer:left-0 max-lg:data-drawer:z-40 max-lg:data-drawer:w-70 max-lg:data-drawer:max-w-[85vw] max-lg:data-drawer:-translate-x-full',
    'max-lg:data-[drawer=terbuka]:visible max-lg:data-[drawer=terbuka]:translate-x-0 motion-safe:max-lg:data-[drawer=tertutup]:transition-[translate,visibility] motion-safe:max-lg:data-[drawer=terbuka]:transition-[translate] motion-safe:max-lg:data-drawer:duration-300',
]) }}>
    {{-- Tanpa JavaScript atribut ini tidak ada, sehingga menu tampil biasa di atas konten. --}}
    <script>document.currentScript.parentElement.dataset.drawer = 'tertutup';</script>

    <div class="flex items-center justify-between gap-4 px-6 pt-4 pb-2">
        <a href="{{ route('dashboard') }}" class="flex min-h-11 items-center rounded-lg">
            <img src="{{ asset('logo-agravent-putih.png') }}" alt="Agravent, ke dashboard" width="2358" height="580" class="h-9 w-auto">
        </a>
        <button type="button" data-drawer-close aria-label="Tutup menu" class="-mr-2 hidden size-11 shrink-0 cursor-pointer items-center justify-center rounded-full hover:bg-primary-deep hover:text-white max-lg:group-data-drawer:flex">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="size-6"><path d="m6 6 12 12M18 6 6 18" /></svg>
        </button>
    </div>

    <nav aria-label="Menu utama" class="min-h-0 flex-1 space-y-2 overflow-y-auto px-4 py-1 [scrollbar-color:var(--color-on-ink-muted)_transparent] [scrollbar-width:thin]">
        @foreach ($groups as $group => $items)
            <div @if ($group !== '') role="group" aria-label="{{ $group }}" @endif>
                @if ($group !== '')
                    <p aria-hidden="true" class="px-3 pb-1 text-xs font-semibold tracking-[0.1em] text-on-ink-muted uppercase">{{ $group }}</p>
                @endif
                @foreach ($items as $item)
                    @if ($item['route'])
                        @php($count = $badges[$item['route']] ?? 0)
                        <a href="{{ route($item['route']) }}" @if ($isActive($item)) aria-current="page" @endif class="{{ $itemClasses }} {{ $stateClasses($isActive($item)) }}">
                            {{ $item['label'] }}
                            @if ($count > 0)
                                <span @class([
                                    'min-w-6 rounded-full px-1.5 text-center text-xs leading-[22px] font-bold tabular-nums',
                                    'bg-ink text-accent' => $isActive($item),
                                    'bg-accent text-ink' => ! $isActive($item),
                                ])>{{ $count > 99 ? '99+' : $count }}<span class="sr-only"> menunggu</span></span>
                            @endif
                        </a>
                    @else
                        <span aria-disabled="true" class="flex items-center justify-between px-3 py-[11px] text-[15px] leading-[22px] text-on-ink-muted">
                            {{ $item['label'] }}
                            <span class="text-xs">Segera</span>
                        </span>
                    @endif
                @endforeach
            </div>
        @endforeach
    </nav>

    <div class="mx-4 mt-2 border-t border-white/15 pt-3 pb-2">
        <div class="px-3 pb-1 text-sm">
            <p class="font-semibold wrap-break-word text-white">{{ $user?->nama_lengkap ?? 'Nama pengguna' }}</p>
            <p class="text-on-ink-muted">{{ $peran['label'] }}</p>
        </div>
        <a href="{{ route('password.edit') }}" @if ($isActive($passwordItem)) aria-current="page" @endif class="{{ $itemClasses }} {{ $stateClasses($isActive($passwordItem)) }}">Ubah kata sandi</a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="{{ $itemClasses }} {{ $stateClasses(false) }} cursor-pointer">Keluar</button>
        </form>
    </div>
</aside>
<div data-drawer-backdrop hidden class="fixed inset-0 z-30 bg-ink/60 lg:hidden"></div>
