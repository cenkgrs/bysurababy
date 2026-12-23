<nav class="side-tabs" aria-label="Ayar bölümleri">
    @foreach (config('store.groups') as $k => $g)
        <a href="{{ route('admin.settings', $k) }}" class="{{ request()->route('group') === $k ? 'active' : '' }}"><i class="mdi {{ $g['icon'] }}" aria-hidden="true"></i>{{ $g['title'] }}</a>
    @endforeach
    <a href="{{ route('admin.panelUsers') }}" class="{{ request()->routeIs('admin.panelUsers') ? 'active' : '' }}"><i class="mdi mdi-account-key-outline" aria-hidden="true"></i>Panel Kullanıcıları</a>
<script>
    // Telefonda bölümler yan yana kayar; açık olan görünür kalır.
    (() => { const tabs = document.querySelector('.side-tabs'); tabs.scrollLeft = tabs.querySelector('.active').offsetLeft - tabs.offsetLeft - 40; })();
</script>
</nav>
