<x-layouts.dashboard title="Notifikasi">
    <div class="max-w-3xl">
        @if (auth()->user()->inboxNotifications()->unread()->exists())
            <form method="POST" action="{{ route('notifikasi.read-all') }}" class="mb-4">
                @csrf
                @method('PATCH')
                <button type="submit" class="rounded-md border border-stone-300 bg-white px-4 py-2 text-sm font-medium hover:bg-stone-100">Tandai semua sudah dibaca</button>
            </form>
        @endif

        @if ($notifications->isEmpty())
            <p class="text-stone-600">Belum ada notifikasi.</p>
        @else
            <ul class="divide-y divide-stone-200 rounded-md border border-stone-200 bg-white">
                @foreach ($notifications as $notification)
                    <li>
                        <form method="POST" action="{{ route('notifikasi.open', $notification) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" @class(['block w-full cursor-pointer p-4 text-left hover:bg-stone-50', 'bg-teal-50' => ! $notification->sudah_dibaca])>
                                <span class="flex flex-wrap items-center justify-between gap-x-4">
                                    <span @class(['font-semibold' => ! $notification->sudah_dibaca])>
                                        {{ $notification->judul }}
                                        @unless ($notification->sudah_dibaca)
                                            <span class="ml-1 rounded bg-teal-800 px-1.5 py-0.5 text-xs font-medium text-white">Baru</span>
                                        @endunless
                                    </span>
                                    <span class="text-sm text-stone-600 tabular-nums">{{ $notification->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</span>
                                </span>
                                <span class="mt-1 block text-sm whitespace-pre-line text-stone-700">{{ $notification->pesan }}</span>
                            </button>
                        </form>
                    </li>
                @endforeach
            </ul>
            <x-pagination :paginator="$notifications" />
        @endif
    </div>
</x-layouts.dashboard>
