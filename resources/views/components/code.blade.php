@props(['asset'])
<span {{ $attributes->class('code') }} data-type="{{ $asset->type->value }}">{{ $asset->code }}</span>
