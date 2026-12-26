@props(['name', 'label', 'value' => null, 'type' => 'text', 'multiline' => false])
<div>
    <label for="{{ $name }}" class="admin-label">{{ $label }}</label>
    @if ($multiline)
        <textarea id="{{ $name }}" name="{{ $name }}" {{ $attributes->class(['admin-input']) }} @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>{{ old($name, $value) }}</textarea>
    @else
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $value) }}" {{ $attributes->class(['admin-input']) }} @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>
    @endif
    @error($name)
        <p id="{{ $name }}-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>
    @enderror
</div>
