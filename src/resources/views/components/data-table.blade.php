@props(['headers'])

<div class="relative mt-6 overflow-x-auto rounded-md border border-stone-200 bg-white">
    <table class="w-full text-left text-sm">
        <thead class="border-b border-stone-200 whitespace-nowrap text-stone-600">
            <tr>
                @foreach ($headers as $header)
                    <th scope="col" class="px-3 py-3 font-medium">{{ $header }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody class="divide-y divide-stone-200 [&_td]:px-3 [&_td]:py-3">
            {{ $slot }}
        </tbody>
    </table>
</div>
