@props(['name', 'label', 'required' => true])

<div>
    <label for="{{ $name }}" class="block text-sm font-medium">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" @required($required)
        @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
        {{ $attributes->class([
            'mt-1.5 block min-h-11 w-full rounded-control border bg-white px-3.5 py-2 focus:border-primary',
            'border-danger' => $errors->has($name),
            'border-field' => ! $errors->has($name),
        ]) }}>
    @error($name)
        <p id="{{ $name }}-error" class="mt-1.5 text-sm font-medium text-danger">{{ $message }}</p>
    @enderror
</div>
