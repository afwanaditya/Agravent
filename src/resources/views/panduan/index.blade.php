<x-layouts.dashboard title="Panduan">
    @if ($guides->isEmpty())
        <p class="text-stone-600">Belum ada panduan untuk peran Anda.</p>
    @else
        <x-guide-list :guides="$guides" route="panduan.show" shows-audience class="max-w-3xl" />
    @endif
</x-layouts.dashboard>
