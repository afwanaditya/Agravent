<x-layouts.dashboard title="Kelola Akun">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <form method="GET" action="{{ route('admin.akun.index') }}" class="flex flex-wrap items-end gap-3">
            <div>
                <label for="cari" class="block text-sm font-medium">Nama atau email</label>
                <input id="cari" name="cari" type="search" value="{{ $search }}"
                    class="mt-1.5 w-64 rounded-md border border-stone-300 bg-white px-3 py-2 outline-none focus:border-teal-700 focus:ring-2 focus:ring-teal-700/30">
            </div>
            <div>
                <label for="peran" class="block text-sm font-medium">Peran</label>
                <select id="peran" name="peran"
                    class="mt-1.5 rounded-md border border-stone-300 bg-white px-3 py-2 outline-none focus:border-teal-700 focus:ring-2 focus:ring-teal-700/30">
                    <option value="">Semua peran</option>
                    @foreach (config('peran') as $name => $role)
                        <option value="{{ $name }}" @selected($roleName === $name)>{{ $role['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="rounded-md border border-stone-300 bg-white px-4 py-2 font-medium hover:bg-stone-100">Cari</button>
            @if ($search !== '' || $roleName !== '')
                <a href="{{ route('admin.akun.index') }}" class="py-2 text-sm font-medium text-teal-800 hover:underline">Hapus filter</a>
            @endif
        </form>

        <x-primary-button :href="route('admin.akun.create')">Tambah akun</x-primary-button>
    </div>

    <div class="relative mt-6 overflow-x-auto rounded-md border border-stone-200 bg-white">
        <table class="w-full text-left text-sm whitespace-nowrap">
            <thead class="border-b border-stone-200 text-stone-600">
                <tr>
                    <th scope="col" class="px-3 py-3 font-medium">Nama lengkap</th>
                    <th scope="col" class="px-3 py-3 font-medium">Email</th>
                    <th scope="col" class="px-3 py-3 font-medium">Peran</th>
                    <th scope="col" class="px-3 py-3 font-medium">Instansi</th>
                    <th scope="col" class="px-3 py-3 font-medium">Status</th>
                    <th scope="col" class="px-3 py-3 font-medium">Terakhir login</th>
                    <th scope="col" class="px-3 py-3 font-medium">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-200">
                @forelse ($users as $user)
                    <tr>
                        <td class="min-w-36 px-3 py-3 font-medium whitespace-normal">{{ $user->nama_lengkap }}</td>
                        <td class="px-3 py-3">{{ $user->email }}</td>
                        <td class="px-3 py-3">{{ config("peran.{$user->role->nama_role}.label") }}</td>
                        <td class="min-w-40 px-3 py-3 whitespace-normal">{{ $user->instansi ?? '-' }}</td>
                        <td class="px-3 py-3">
                            <span @class([
                                'rounded px-2 py-0.5 text-xs font-medium',
                                'bg-teal-100 text-teal-900' => $user->status_aktif,
                                'bg-stone-200 text-stone-700' => ! $user->status_aktif,
                            ])>{{ $user->status_aktif ? 'Aktif' : 'Nonaktif' }}</span>
                        </td>
                        <td class="px-3 py-3 tabular-nums">
                            {{ $user->terakhir_login ? $user->terakhir_login->timezone('Asia/Jakarta')->format('d/m/Y H:i').' WIB' : 'Belum pernah' }}
                        </td>
                        <td class="px-3 py-3">
                            <div class="flex gap-3 font-medium">
                                <a href="{{ route('admin.akun.edit', $user) }}" class="text-teal-800 hover:underline">Edit<span class="sr-only"> {{ $user->nama_lengkap }}</span></a>
                                @if (! $user->status_aktif)
                                    <form method="POST" action="{{ route('admin.akun.activate', $user) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="text-teal-800 hover:underline">Aktifkan<span class="sr-only"> {{ $user->nama_lengkap }}</span></button>
                                    </form>
                                @elseif (! $user->is(auth()->user()))
                                    <form method="POST" action="{{ route('admin.akun.deactivate', $user) }}" data-confirm="Nonaktifkan akun {{ $user->nama_lengkap }}? Pemilik akun tidak akan bisa masuk.">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="text-red-700 hover:underline">Nonaktifkan<span class="sr-only"> {{ $user->nama_lengkap }}</span></button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-stone-600">Tidak ada akun yang cocok.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <x-pagination :paginator="$users" />
</x-layouts.dashboard>
