@props(['name', 'label', 'hint' => null, 'type' => 'text', 'value' => null, 'optional' => false])
@php($describedBy = collect([$hint ? "$name-hint" : null, $errors->has($name) ? "$name-error" : null])->filter()->join(' '))
<div class="field">
    <label for="{{ $name }}" class="block font-semibold">{{ $label }} @if ($optional)<span class="font-normal text-muted">(boleh kosong)</span>@endif</label>
    @if ($slot->isNotEmpty())
        {{ $slot }}
    @else
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
            @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            @error($name) aria-invalid="true" @enderror
            {{ $attributes->class('input') }}>
    @endif
    @if ($hint)<p id="{{ $name }}-hint" class="hint">{{ $hint }}</p>@endif
    @error($name)<p id="{{ $name }}-error" class="error">{{ $message }}</p>@enderror
</div>
