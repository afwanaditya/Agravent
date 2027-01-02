@props(['document'])

@php($linkClasses = 'focus-ring inline-flex min-h-11 items-center rounded-lg font-semibold text-primary underline decoration-2 underline-offset-4 hover:text-ink')

<div class="text-sm">
    <p class="wrap-anywhere text-body">{{ $document->nama_file }} ({{ Number::fileSize($document->ukuran_byte) }}, versi {{ $document->versi_unggah }}, {{ \App\Models\Event::shortDate($document->uploaded_at->timezone('Asia/Jakarta'), 'j M Y, H.i') }} WIB)</p>
    <p class="-mb-2 flex gap-5">
        <a href="{{ route('dokumen.show', $document) }}" target="_blank" rel="noopener" class="{{ $linkClasses }}">Lihat<span class="sr-only"> {{ $document->nama_file }}</span></a>
        <a href="{{ route('dokumen.download', $document) }}" class="{{ $linkClasses }}">Unduh<span class="sr-only"> {{ $document->nama_file }}</span></a>
    </p>
</div>
