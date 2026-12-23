{{-- Ortak form alanı: name (dizi adı olabilir), label, type, value, required, autocomplete --}}
@php($dot = str_replace(['[', ']'], ['.', ''], $name))
<label class="w-100 font-small"> {{ $label }}
    <input class="form-control @error($dot) is-invalid @enderror" type="{{ $type ?? 'text' }}" name="{{ $name }}" value="{{ old($dot, $value ?? '') }}" autocomplete="{{ $autocomplete ?? 'on' }}" @if ($required ?? true) data-required required @endif maxlength="{{ $max ?? 50 }}">
</label>
