<x-layouts.dashboard title="Ajukan Izin">
    @if ($events->isEmpty())
        <p class="text-stone-600">Tidak ada event yang bisa diajukan. Semua event aktif Anda sudah memiliki pengajuan izin, atau Anda belum membuat event.</p>
        <a href="{{ route('event.create') }}" class="mt-4 inline-block text-sm font-medium text-teal-800 hover:underline">Tambah draf event</a>
    @else
        <form method="POST" action="{{ route('izin.store') }}" enctype="multipart/form-data" class="max-w-md space-y-5">
            @csrf
            <x-form-select name="id_event" label="Event" :options="$events->pluck('nama_event', 'id_event')" :selected="old('id_event')" placeholder="Pilih event" />
            @foreach ($events as $event)
                <section data-event-summary="{{ $event->id_event }}" aria-label="Ringkasan event" @if ((string) old('id_event') !== (string) $event->id_event) hidden @endif
                    class="rounded-md border border-stone-200 bg-white p-4">
                    <x-event-summary :event="$event" />
                </section>
            @endforeach
            <p class="text-sm text-stone-600">Unggah berkas PDF, JPG, atau PNG, maksimal 5 MB per berkas.</p>
            @foreach (\App\Models\PermitDocument::TYPES as $type => $label)
                @php($isOptional = in_array($type, \App\Models\PermitDocument::OPTIONAL_TYPES, true))
                <x-form-file :type="$type" :label="$isOptional ? $label.' (opsional)' : $label" :required="! $isOptional" />
            @endforeach
            <x-form-actions :cancel="route('izin.index')">Kirim pengajuan</x-form-actions>
        </form>
    @endif
</x-layouts.dashboard>
