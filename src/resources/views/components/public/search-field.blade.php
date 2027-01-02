@props(['value' => null, 'placeholder' => 'Cari event', 'button' => 'primary'])

<div {{ $attributes->class('form-pill flex items-center rounded-full border-2 border-ink bg-white p-1.5') }}>
    <label for="q" class="sr-only">Cari nama atau deskripsi event</label>
    <input id="q" name="q" type="search" value="{{ $value }}" maxlength="100" placeholder="{{ $placeholder }}" class="min-h-11 min-w-0 flex-1 rounded-full bg-transparent pl-3 text-ink sm:px-5">
    <x-button :variant="$button">Cari</x-button>
</div>
