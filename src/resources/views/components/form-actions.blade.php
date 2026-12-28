@props(['cancel'])

<div class="flex items-center gap-5">
    <x-primary-button>{{ $slot }}</x-primary-button>
    <a href="{{ $cancel }}" class="text-sm font-medium text-stone-700 hover:underline">Batal</a>
</div>
