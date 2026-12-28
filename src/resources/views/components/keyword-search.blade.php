@props(['value' => null, 'categoryOptions' => null])

<div @class(['grid gap-3', 'sm:grid-cols-[1fr_auto]' => ! $categoryOptions, 'md:grid-cols-[1fr_15rem_auto]' => $categoryOptions])>
    <div>
        <label for="q" class="sr-only">Cari nama atau deskripsi event</label>
        <input id="q" name="q" type="search" value="{{ $value }}" maxlength="100" placeholder="Cari nama atau deskripsi event"
            class="min-h-13 w-full rounded-control border border-field bg-white px-4 text-ink">
    </div>
    @if ($categoryOptions)
        <div>
            <label for="kategori" class="sr-only">Kategori</label>
            <select id="kategori" name="kategori" class="min-h-13 w-full rounded-control border border-field bg-white px-4 text-ink">
                <option value="">Semua kategori</option>
                @foreach ($categoryOptions as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </select>
        </div>
    @endif
    <button type="submit" class="min-h-13 rounded-control bg-accent px-8 font-semibold text-ink transition-colors hover:bg-cream">Cari</button>
</div>
