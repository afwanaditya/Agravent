@props(['title', 'scripts' => []])

@php
    $user = auth()->user();
    $peran = config("peran.{$user->role->nama_role}");
    $menu = [
        ['label' => 'Dashboard', 'route' => $peran['dashboard']],
        ...$peran['menu'],
    ];
@endphp

<x-layouts.base :title="$title" :scripts="$scripts" class="md:flex">
    <aside class="bg-teal-950 text-teal-50 md:sticky md:top-0 md:flex md:h-screen md:w-64 md:shrink-0 md:flex-col">
        <div class="flex h-16 items-center justify-between px-6">
            <a href="{{ route('dashboard') }}" class="text-lg font-semibold">Agravent</a>
            <button type="button" data-sidebar-toggle aria-controls="sidebar-menu" aria-expanded="false"
                class="rounded-md border border-teal-700 px-3 py-1.5 text-sm hover:bg-teal-900 md:hidden">
                Menu
            </button>
        </div>

        <div id="sidebar-menu" class="hidden px-3 pb-4 md:flex md:min-h-0 md:flex-1 md:flex-col">
            <nav aria-label="Menu utama" class="space-y-1 md:flex-1 md:overflow-y-auto">
                @foreach ($menu as $item)
                    @if ($item['route'])
                        <x-sidebar-link :route="$item['route']">{{ $item['label'] }}</x-sidebar-link>
                    @else
                        <span aria-disabled="true" class="flex items-center justify-between px-3 py-2 text-sm text-teal-300/80">
                            {{ $item['label'] }}
                            <span class="text-xs">Segera</span>
                        </span>
                    @endif
                @endforeach
            </nav>

            <div class="mt-4 space-y-1 border-t border-teal-800 pt-4">
                <x-sidebar-link route="password.edit">Ubah Kata Sandi</x-sidebar-link>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full rounded-md px-3 py-2 text-left text-sm hover:bg-teal-900">Keluar</button>
                </form>
            </div>
        </div>
    </aside>

    <div class="min-w-0 flex-1">
        <header class="flex min-h-16 flex-wrap items-center justify-between gap-x-6 gap-y-1 border-b border-stone-200 bg-white px-6 py-3">
            <h1 class="text-lg font-semibold">{{ $title }}</h1>
            <div class="flex items-center gap-5">
                @if ($user->hasRole(...\App\Models\Notification::ROLES))
                    <x-notification-bell :count="$user->inboxNotifications()->unread()->count()" />
                @endif
                <div class="text-sm md:text-right">
                    <p class="font-medium">{{ $user->nama_lengkap }}</p>
                    <p class="text-stone-600">{{ $peran['label'] }}</p>
                </div>
            </div>
        </header>

        <main class="p-6">
            <x-flash-message />
            {{ $slot }}
        </main>
    </div>
</x-layouts.base>
