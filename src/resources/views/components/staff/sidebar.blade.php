{{--
    Menu diambil dari config/peran.php. "badges" berisi jumlah per nama route, misalnya
    ['verifikasi.index' => 4]. "role" dan "active" hanya perlu diisi di luar halaman staf.
--}}
@props(['role' => null, 'active' => null, 'badges' => []])

@php
    $peran = config('peran.'.($role ?? auth()->user()->role->nama_role));
    $groupOrder = ['Event', 'Perizinan', 'Evaluasi & laporan', 'Data master', 'Sistem', 'Bantuan'];
    $groups = collect($peran['menu'])
        ->groupBy('grup')
        ->sortBy(fn ($items, $group) => array_search($group, $groupOrder, true))
        ->prepend([['label' => 'Dashboard', 'route' => $peran['dashboard']]], 'Ringkasan');
    $isActive = fn (string $route): bool => $active !== null
        ? $active === $route
        : request()->routeIs(Str::replaceEnd('.index', '.*', $route));
    $itemClasses = 'focus-ring flex min-h-11 w-full items-center justify-between gap-3 rounded-full px-4 py-2 text-left text-[15px] transition-colors duration-200';
@endphp

<aside {{ $attributes->class('bg-ink text-on-ink md:sticky md:top-0 md:flex md:h-screen md:w-65 md:shrink-0 md:flex-col') }}>
    <div class="flex items-center justify-between gap-4 px-6 py-4 md:py-4">
        <a href="{{ route('dashboard') }}" class="flex min-h-11 items-center rounded-lg">
            <img src="{{ asset('logo-agravent-putih.png') }}" alt="Agravent, ke dashboard" width="2358" height="580" class="h-9 w-auto">
        </a>
        <button type="button" hidden data-sidebar-toggle aria-controls="sidebar-menu" aria-expanded="false"
            class="min-h-11 rounded-full border-2 border-on-ink px-5 text-sm font-semibold text-white md:hidden">Menu</button>
    </div>

    <div id="sidebar-menu" class="px-4 pb-4 md:flex md:min-h-0 md:flex-1 md:flex-col">
        <nav aria-label="Menu utama" class="space-y-3 [scrollbar-color:var(--color-on-ink-muted)_transparent] [scrollbar-width:thin] md:-mx-2 md:flex-1 md:overflow-y-auto md:px-2 md:pb-1">
            @foreach ($groups as $group => $items)
                <div role="group" aria-label="{{ $group }}">
                    <p aria-hidden="true" class="px-4 text-xs font-semibold tracking-[0.12em] text-on-ink-muted uppercase">{{ $group }}</p>
                    @foreach ($items as $item)
                        @if ($item['route'])
                            @php($count = $badges[$item['route']] ?? 0)
                            <a href="{{ route($item['route']) }}" @if ($isActive($item['route'])) aria-current="page" @endif
                                @class([
                                    $itemClasses,
                                    'bg-accent font-bold text-ink' => $isActive($item['route']),
                                    'hover:bg-white/10 hover:text-white' => ! $isActive($item['route']),
                                ])>
                                {{ $item['label'] }}
                                @if ($count > 0)
                                    <span @class([
                                        'min-w-6 rounded-full px-1.5 text-center text-xs leading-6 font-bold tabular-nums',
                                        'bg-ink text-accent' => $isActive($item['route']),
                                        'bg-accent text-ink' => ! $isActive($item['route']),
                                    ])>{{ $count > 99 ? '99+' : $count }}</span>
                                @endif
                            </a>
                        @else
                            <span aria-disabled="true" class="flex min-h-11 items-center justify-between px-4 text-[15px] text-on-ink-muted">
                                {{ $item['label'] }}
                                <span class="text-xs">Segera</span>
                            </span>
                        @endif
                    @endforeach
                </div>
            @endforeach
        </nav>

        <div class="mt-3 border-t border-white/15 pt-3">
            <a href="{{ route('password.edit') }}" @if ($isActive('password.edit')) aria-current="page" @endif
                @class([
                    $itemClasses,
                    'bg-accent font-bold text-ink' => $isActive('password.edit'),
                    'hover:bg-white/10 hover:text-white' => ! $isActive('password.edit'),
                ])>Ubah Kata Sandi</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="{{ $itemClasses }} cursor-pointer hover:bg-white/10 hover:text-white">Keluar</button>
            </form>
        </div>
    </div>

    {{-- Di layar sempit menu dilipat lewat JavaScript, sehingga tetap terbuka bila JavaScript mati. --}}
    <script>
        document.getElementById('sidebar-menu').classList.add('hidden');
        document.querySelector('[data-sidebar-toggle]').hidden = false;
    </script>
</aside>
