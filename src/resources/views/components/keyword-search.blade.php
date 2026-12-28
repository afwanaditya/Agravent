@props(['value' => null])

<div class="flex gap-2">
    <label for="q" class="sr-only">Cari nama atau deskripsi event</label>
    <input id="q" name="q" type="search" value="{{ $value }}" maxlength="100" placeholder="Cari nama atau deskripsi event"
        class="min-h-12 min-w-0 flex-1 rounded-md border border-stone-300 bg-white px-4 text-stone-900 outline-none placeholder:text-stone-500 focus:border-teal-700 focus:ring-2 focus:ring-teal-500">
    <button type="submit" class="min-h-12 rounded-md bg-amber-300 px-5 font-semibold text-amber-950 hover:bg-amber-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">Cari</button>
</div>
