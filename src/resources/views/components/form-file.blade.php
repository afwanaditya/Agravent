@props(['type', 'label', 'required' => true, 'name' => null, 'errorKey' => null, 'accept' => '.pdf,.jpg,.jpeg,.png'])

@php($name ??= "dokumen[{$type}]")
@php($errorKey ??= "dokumen.{$type}")

<div>
    <label for="{{ $type }}" class="block text-sm font-medium">{{ $label }}</label>
    <input id="{{ $type }}" name="{{ $name }}" type="file" accept="{{ $accept }}" @required($required)
        @error($errorKey) aria-invalid="true" aria-describedby="{{ $type }}-error" @enderror
        @class([
            'mt-1.5 block w-full rounded-md border bg-white text-sm outline-none file:mr-3 file:border-0 file:bg-stone-100 file:px-3 file:py-2.5 file:font-medium focus:border-teal-700 focus:ring-2 focus:ring-teal-700/30',
            'border-red-600' => $errors->has($errorKey),
            'border-stone-300' => ! $errors->has($errorKey),
        ])>
    @error($errorKey)
        <p id="{{ $type }}-error" class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
    @enderror
</div>
