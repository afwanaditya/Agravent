@props(['title', 'scripts' => [], 'head' => null])

<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title }} - Agravent</title>

        {{ $head }}
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js', ...$scripts])
    </head>
    <body {{ $attributes->class('min-h-screen bg-stone-50 font-sans text-stone-900 antialiased') }}>
        {{ $slot }}
    </body>
</html>
