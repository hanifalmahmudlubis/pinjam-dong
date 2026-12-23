@props(['name', 'label', 'hint' => null, 'checked' => false])
<label class="flex min-h-11 items-start gap-3 py-1.5">
    {{-- Kotak yang tidak dicentang tidak dikirim peramban; penanda ini membedakannya dari formulir baru. --}}
    <input type="hidden" name="{{ $name }}" value="0">
    <input type="checkbox" name="{{ $name }}" value="1" @checked(old($name, $checked)) class="mt-0.5 size-5 accent-brand">
    <span><span class="font-semibold">{{ $label }}</span>@if ($hint)<span class="hint block">{{ $hint }}</span>@endif</span>
</label>
