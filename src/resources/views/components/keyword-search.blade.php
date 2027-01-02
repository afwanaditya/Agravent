@props(['value' => null])

<div class="grid gap-3 sm:grid-cols-[1fr_auto]">
    <div>
        <label for="q" class="sr-only">Cari nama atau deskripsi event</label>
        <input id="q" name="q" type="search" value="{{ $value }}" maxlength="100" placeholder="Cari nama atau deskripsi event"
            class="min-h-13 w-full rounded-control border border-field bg-white px-4 text-ink">
    </div>
    <button type="submit" class="min-h-13 rounded-control bg-accent px-8 font-semibold text-ink transition-colors hover:bg-cream">Cari</button>
</div>
