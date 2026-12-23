@props(['name', 'label', 'type' => 'text', 'value' => null, 'help' => null, 'required' => false, 'options' => null, 'keep' => true])
{{-- keep: hata sonrası formdaki değer geri gelir; aynı sayfadaki diğer formlarda kapatılır. --}}
@php($id = $attributes->get('id', 'f-'.str_replace(['[', ']', '.'], '-', $name)))
@php($value = $keep ? old($name, $value) : $value)
<div class="form-group">
    <label for="{{ $id }}">{{ $label }}@if ($required) <span class="text-danger" aria-hidden="true">*</span>@endif</label>
    @if ($options !== null)
        <select id="{{ $id }}" name="{{ $name }}" {{ $attributes->except('id')->merge(['class' => 'form-control']) }} @required($required)>
            {{ $slot }}
            @foreach ($options as $key => $text)
                <option value="{{ $key }}" @selected((string) $value === (string) $key)>{{ $text }}</option>
            @endforeach
        </select>
    @elseif ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" {{ $attributes->except('id')->merge(['class' => 'form-control', 'rows' => 3]) }} @required($required)>{{ $value }}</textarea>
    @elseif ($type === 'file')
        <input id="{{ $id }}" type="file" name="{{ $name }}" accept="image/jpeg,image/png,image/webp,image/gif" {{ $attributes->except('id')->merge(['class' => 'form-control-file']) }} @required($required)>
    @else
        <input id="{{ $id }}" type="{{ $type }}" name="{{ $name }}" value="{{ $type === 'password' ? '' : $value }}" {{ $attributes->except('id')->merge(['class' => 'form-control']) }} @required($required)>
    @endif
    @if ($help)<small class="form-text text-muted">{{ $help }}</small>@endif
</div>
