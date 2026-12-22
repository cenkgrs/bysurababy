<form action="{{ route('products') }}" method="get">
    @if (is_string(request('q')) && request('q') !== '')
        <input type="hidden" name="q" value="{{ request('q') }}">
    @endif

    <div class="filter">
        <div class="row">
            <h5 class="color-primary filter-toggle" role="button">{{ __('Filtreler') }} <i class="fa fa-chevron-down d-lg-none"></i></h5>

            <div class="col-lg-12 filter-body">

                <div class="filter-category">
                    <h6>{{ __('Kategori') }}</h6>
                    <div class="row mt1">
                        <div class="col-lg-12">
                            <ul>
                                {{-- Kategori seçiliyken yalnızca o kategori ve alt kategorileri listelenir. --}}
                                @foreach ($category ? [$category] : $categories as $cat)
                                    <li>
                                        <label>{{ $cat->name }}
                                            <input type="checkbox" class="category-checkbox" name="category" value="{{ $cat->id }}" @checked($category?->id === $cat->id)>
                                        </label>
                                        <ul>
                                            @foreach ($cat->subCategories as $sub_cat)
                                                <li>
                                                    <label>{{ $sub_cat->name }}
                                                        <input type="checkbox" class="sub-category-checkbox" name="sub_category" value="{{ $sub_cat->id }}" @checked($sub_category?->id === $sub_cat->id)>
                                                    </label>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="filter-price">
                    <h6>{{ __("Fiyat Aralığı") }}</h6>
                    <div class="row mt1">
                        <div class="col-lg-6 col-6">
                            <input type="text" inputmode="decimal" name="price-min" class="form-control" aria-label="{{ __('En az fiyat') }}" placeholder="{{ __("En Az") }}" value="{{ is_string(request('price-min')) ? request('price-min') : '' }}">
                        </div>
                        <div class="col-lg-6 col-6">
                            <input type="text" inputmode="decimal" name="price-max" class="form-control" aria-label="{{ __('En çok fiyat') }}" placeholder="{{ __("En Çok") }}" value="{{ is_string(request('price-max')) ? request('price-max') : '' }}">
                        </div>
                    </div>
                </div>

                @if (setting('show_gender'))
                    <div class="filter-gender">
                        <h6>{{ __('Cinsiyet') }}</h6>
                        <div class="row mt1">
                            <div class="col-lg-12">
                                <ul>
                                    @foreach (\App\Models\Products::genders() as $key => $label)
                                        <li>
                                            <label>{{ $label }}
                                                <input type="checkbox" class="gender-checkbox" name="gender" value="{{ $key }}" @checked(request('gender') === $key)>
                                            </label>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>
                @endif

                <div class="filter-price mb-3">
                    <h6>{{ __('Sıralama') }}</h6>
                    <select name="sort" class="form-control mt1" aria-label="{{ __('Sıralama') }}">
                        @foreach ($sorts as $key => $label)
                            <option value="{{ $key }}" @selected(request('sort') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <button class="btn primary-button" type="submit">{{ __("Uygula") }}</button>
                @if (request()->query())
                    <a class="btn secondary-button w-100 mt-2" href="{{ route('products') }}">{{ __('Temizle') }}</a>
                @endif

            </div>
        </div>
    </div>

</form>
