<aside class="filter" id="filters">
    <section>
        <h2>{{ __('Kategori') }}</h2>
        <ul class="filter-links">
            <li><a class="{{ $category ? '' : 'active' }}" href="{{ route('products', $keep) }}">{{ __('Tüm Ürünler') }}</a></li>
            @foreach ($categories as $cat)
                <li>
                    <a class="{{ $category?->id === $cat->id && ! $sub_category ? 'active' : '' }}" href="{{ route('category', ['slug' => $cat->slug] + $keep) }}">{{ $cat->name }} <span>{{ $cat->products_count }}</span></a>
                    @if ($category?->id === $cat->id && $cat->subCategories->isNotEmpty())
                        <ul>
                            @foreach ($cat->subCategories as $sub_cat)
                                <li><a class="{{ $sub_category?->id === $sub_cat->id ? 'active' : '' }}" href="{{ route('products', $keep + ['sub_category' => $sub_cat->id]) }}">{{ $sub_cat->name }}</a></li>
                            @endforeach
                        </ul>
                    @endif
                </li>
            @endforeach
        </ul>
    </section>

    <section>
        <h2>{{ __('Fiyat Aralığı') }}</h2>
        <div class="filter-price">
            <input type="text" inputmode="decimal" name="price-min" class="form-control" aria-label="{{ __('En az fiyat') }}" placeholder="{{ __('En Az') }}" value="{{ $keep['price-min'] ?? '' }}">
            <span aria-hidden="true">-</span>
            <input type="text" inputmode="decimal" name="price-max" class="form-control" aria-label="{{ __('En çok fiyat') }}" placeholder="{{ __('En Çok') }}" value="{{ $keep['price-max'] ?? '' }}">
        </div>
    </section>

    @if (setting('show_gender'))
        <section>
            <h2>{{ __('Cinsiyet') }}</h2>
            <div class="filter-pills">
                @foreach (['' => __('Hepsi')] + \App\Models\Products::genders() as $key => $label)
                    <label><input type="radio" class="auto-submit" name="gender" value="{{ $key }}" @checked(($keep['gender'] ?? '') === (string) $key)><span>{{ $label }}</span></label>
                @endforeach
            </div>
        </section>
    @endif

    <button class="btn primary-button w-100" type="submit">{{ __('Uygula') }}</button>
</aside>
