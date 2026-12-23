@php($wide = in_array($f['type'], ['textarea', 'code']))
@switch($f['type'])
    @case('bool')
        <div class="col-lg-6 setting-switch">
            <label class="check"><input type="checkbox" name="{{ $field }}" value="1" @checked($errors->any() ? old($field) : setting($field))> {{ $f['label'] }}</label>
            @isset($f['help'])<small class="form-text text-muted">{{ $f['help'] }}</small>@endisset
        </div>
        @break
    @case('image')
        <div class="col-lg-4">
            @if (setting($field))
                <img class="preview" src="{{ upload_url(setting($field)) }}" alt="{{ $f['label'] }}">
                <label class="check"><input type="checkbox" name="{{ $field }}_remove" value="1"> Kaldır</label>
            @endif
            <x-field :name="$field" :label="$f['label']" type="file" :help="$f['help'] ?? null" />
        </div>
        @break
    @case('color')
        <div class="col-lg-2 col-4"><x-field :name="$field" :label="$f['label']" type="color" :value="$value" :help="$f['help'] ?? null" /></div>
        @break
    @case('select')
        <div class="col-lg-4"><x-field :name="$field" :label="$f['label']" :value="$value" :options="\App\Support\Settings::options($f)" :help="$f['help'] ?? null" /></div>
        @break
    @case('icon')
        <div class="col-lg-4"><x-field :name="$field" :label="$f['label']" :value="$value" :options="config('store.icons')" :help="$f['help'] ?? null" /></div>
        @break
    @case('password')
        <div class="col-lg-6">
            <x-field :name="$field" :label="$f['label']" type="password" autocomplete="new-password" :placeholder="setting($field) ? '•••••••• (kayıtlı, değiştirmek için yazın)' : ''" :help="$f['help'] ?? null" />
            @if (setting($field))<label class="check"><input type="checkbox" name="{{ $field }}_remove" value="1"> Kayıtlı değeri sil</label>@endif
        </div>
        @break
    @case('money')
        <div class="col-lg-4"><x-field :name="$field" :label="$f['label']" :value="str_replace('.', ',', $value)" inputmode="decimal" :help="$f['help'] ?? null" /></div>
        @break
    @case('code')
        <div class="col-lg-12"><x-field :name="$field" :label="$f['label']" type="textarea" rows="6" class="form-control text-monospace" :value="$value" :help="$f['help'] ?? null" /></div>
        @break
    @default
        <div class="col-lg-{{ $wide ? 12 : 4 }}"><x-field :name="$field" :label="$f['label']" :type="$f['type']" :rows="$wide ? 2 : null" :value="$value" :help="$f['help'] ?? null" /></div>
@endswitch
