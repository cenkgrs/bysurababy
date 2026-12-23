@php($admin = auth('admin')->user())
<div class="topbar">
    <button type="button" class="menu-toggle" aria-label="Menüyü aç"><i class="mdi mdi-menu"></i></button>
    <form class="topbar-search" action="{{ route('admin.reports.sales') }}" role="search">
        <i class="mdi mdi-magnify" aria-hidden="true"></i>
        <input type="search" name="q" placeholder="Sipariş no, müşteri veya telefon ara" aria-label="Sipariş ara">
    </form>
    <a class="topbar-link" href="{{ route('index') }}" target="_blank"><i class="mdi mdi-open-in-new" aria-hidden="true"></i> <span>Siteyi Aç</span></a>
    <details class="user-menu">
        <summary><span class="avatar">{{ mb_strtoupper(mb_substr($admin->name, 0, 1)) }}</span><span class="user-name">{{ $admin->name }}</span><i class="mdi mdi-chevron-down" aria-hidden="true"></i></summary>
        <div>
            <small>{{ $admin->email }}</small>
            <a href="{{ route('admin.panelUsers') }}"><i class="mdi mdi-lock-outline" aria-hidden="true"></i> Şifremi değiştir</a>
            <form method="post" action="{{ route('admin.logout') }}">
                @csrf
                <button type="submit"><i class="mdi mdi-logout" aria-hidden="true"></i> Çıkış Yap</button>
            </form>
        </div>
    </details>
</div>
