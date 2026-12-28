@props(['document'])

<p class="text-sm">
    <span class="break-all">{{ $document->nama_file }}</span>
    <span class="text-stone-600">({{ Number::fileSize($document->ukuran_byte) }}, versi {{ $document->versi_unggah }}, {{ $document->uploaded_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB)</span>
    <span class="ml-1 inline-flex gap-3 font-medium text-teal-800">
        <a href="{{ route('dokumen.show', $document) }}" target="_blank" rel="noopener" class="hover:underline">Lihat<span class="sr-only"> {{ $document->nama_file }}</span></a>
        <a href="{{ route('dokumen.download', $document) }}" class="hover:underline">Unduh<span class="sr-only"> {{ $document->nama_file }}</span></a>
    </span>
</p>
