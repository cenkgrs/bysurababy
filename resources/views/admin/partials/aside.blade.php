<aside class="aside">
    <a class="aside-brand" href="{{ route('admin.index') }}">
        <span class="avatar">{{ mb_strtoupper(mb_substr(setting('store_name'), 0, 1)) }}</span>
        <span>{{ setting('store_name') }}<small>Yönetim Paneli</small></span>
    </a>
    <nav aria-label="Panel menüsü">
        @foreach (\App\Support\PanelMenu::items() as $label => $items)
            @if ($label)<p>{{ $label }}</p>@endif
            <ul>
                @foreach ($items as [$text, $icon, $url, $match, $count])
                    @php($active = request()->routeIs($match))
                    <li>
                        <a href="{{ $url }}" class="{{ $active ? 'active' : '' }}" @if ($active) aria-current="page" @endif>
                            <i class="mdi {{ $icon }}" aria-hidden="true"></i>{{ $text }}
                            @if ($count)<b>{{ $count }}<span class="sr-only"> bekleyen</span></b>@endif
                        </a>
                    </li>
                @endforeach
            </ul>
        @endforeach
    </nav>
</aside>
<script>
    // Menü sayfa değişince kaldığı yerde durur; açık sayfa görünmüyorsa ona kayar. Çizimden önce çalıştığı için zıplamaz.
    (() => {
        const nav = document.querySelector('.aside nav'), active = nav.querySelector('.active');
        try { nav.scrollTop = sessionStorage.getItem('panel-menu') || 0; } catch (e) { /* gizli sekme */ }
        if (active) {
            const box = nav.getBoundingClientRect(), item = active.getBoundingClientRect();
            if (item.top < box.top || item.bottom > box.bottom) nav.scrollTop += item.top - box.top - box.height / 2;
        }
        addEventListener('pagehide', () => { try { sessionStorage.setItem('panel-menu', nav.scrollTop); } catch (e) { /* gizli sekme */ } });
    })();
</script>
