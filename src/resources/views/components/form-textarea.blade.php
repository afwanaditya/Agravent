@props(['name', 'label', 'value' => null, 'required' => true, 'errorKey' => null])

@php($errorKey ??= $name)

<div>
    <label for="{{ $name }}" class="block text-sm font-medium">{{ $label }}</label>
    <textarea id="{{ $name }}" name="{{ $name }}" @required($required)
        @error($errorKey) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
        {{ $attributes->merge(['rows' => 3])->class([
            'mt-1.5 block w-full rounded-md border bg-white px-3 py-2 outline-none focus:border-teal-700 focus:ring-2 focus:ring-teal-700/30',
            'border-red-600' => $errors->has($errorKey),
            'border-stone-300' => ! $errors->has($errorKey),
        ]) }}>{{ $value }}</textarea>
    @error($errorKey)
        <p id="{{ $name }}-error" class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
    @enderror
</div>
