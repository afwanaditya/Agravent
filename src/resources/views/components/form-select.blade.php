@props(['name', 'label', 'options', 'selected' => null, 'placeholder' => null, 'required' => true])

<div>
    <label for="{{ $name }}" class="block text-sm font-medium">{{ $label }}</label>
    <select id="{{ $name }}" name="{{ $name }}" @required($required)
        @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
        {{ $attributes->class([
            'mt-1.5 block w-full rounded-md border bg-white px-3 py-2 outline-none focus:border-teal-700 focus:ring-2 focus:ring-teal-700/30',
            'border-red-600' => $errors->has($name),
            'border-stone-300' => ! $errors->has($name),
        ]) }}>
        @if ($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $value => $text)
            <option value="{{ $value }}" @selected((string) $selected === (string) $value)>{{ $text }}</option>
        @endforeach
    </select>
    @error($name)
        <p id="{{ $name }}-error" class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
    @enderror
</div>
