@php
    $menu = [
        'Genel' => [
            ['Özet', 'mdi-view-dashboard-outline', route('admin.index'), 'admin.index'],
            ['Analitik', 'mdi-chart-line', route('admin.analytics'), 'admin.analytics'],
        ],
        'Satış' => [
            ['Siparişler', 'mdi-cart-outline', route('admin.reports.sales'), 'admin.reports.*'],
            ['İadeler', 'mdi-keyboard-return', route('admin.returns'), 'admin.returns'],
            ['Kargo Firmaları', 'mdi-truck-outline', route('admin.carriers'), 'admin.carriers'],
        ],
        'Ürünler' => [
            ['Ürünler', 'mdi-table', route('admin.products'), ['admin.products', 'admin.products.edit']],
            ['Ürün Ekle', 'mdi-square-edit-outline', route('admin.products.addProduct'), 'admin.products.addProduct'],
            ['Kategoriler', 'mdi-shape-outline', route('admin.mainCategories'), 'admin.mainCategories'],
            ['Alt Kategoriler', 'mdi-file-tree', route('admin.subCategories'), 'admin.subCategories'],
        ],
        'İçerik' => [
            ['Bannerlar', 'mdi-image-multiple-outline', route('admin.banners'), 'admin.banners'],
            ['Blog', 'mdi-text-box-multiple', route('admin.blogs'), 'admin.blogs*'],
            ['Sayfalar', 'mdi-file-document-outline', route('admin.seo.texts'), 'admin.seo.*'],
        ],
        'Müşteriler' => [
            ['Üyeler', 'mdi-account', route('admin.users'), 'admin.users'],
            ['Değerlendirmeler', 'mdi-star-outline', route('admin.reviews'), 'admin.reviews'],
            ['Mesajlar', 'mdi-email-outline', route('admin.messages'), 'admin.messages'],
        ],
        'Ayarlar' => collect(config('store.groups'))->map(fn ($g, $key) => [$g['title'], $g['icon'], route('admin.settings', $key), $key])->values()
            ->push(['Panel Kullanıcıları', 'mdi-account-key-outline', route('admin.panelUsers'), 'admin.panelUsers'])->all(),
    ];
@endphp
<aside class="aside is-placed-left is-expanded">
    <div class="aside-tools">
        <div class="font-black text-truncate">{{ setting('store_name') }}</div>
    </div>
    <nav class="menu is-menu-main" aria-label="Panel menüsü">
        @foreach ($menu as $label => $items)
            <p class="menu-label">{{ $label }}</p>
            <ul class="menu-list">
                @foreach ($items as [$text, $icon, $url, $match])
                    <li class="{{ request()->routeIs($match) || (request()->routeIs('admin.settings') && request()->route('group') === $match) ? 'active' : '' }}">
                        <a href="{{ $url }}">
                            <span class="icon"><i class="mdi {{ $icon }}"></i></span>
                            <span class="menu-item-label">{{ $text }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endforeach

        <ul class="menu-list mt-3 mb-5">
            <li>
                <a href="{{ route('index') }}" target="_blank">
                    <span class="icon"><i class="mdi mdi-open-in-new"></i></span>
                    <span class="menu-item-label">Siteyi Aç</span>
                </a>
            </li>
            <li>
                <form method="post" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="menu-button">
                        <span class="icon"><i class="mdi mdi-logout"></i></span>
                        <span class="menu-item-label">Çıkış Yap</span>
                    </button>
                </form>
            </li>
        </ul>
    </nav>
</aside>
