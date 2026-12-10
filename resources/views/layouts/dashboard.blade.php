<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f4f7fb">
    <title>@yield('title', 'Dashboard') — Inventaris SDN Cinagara 02</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="portal-page">
    <div class="portal-shell">
        <aside class="sidebar">
            <a class="brand-lockup sidebar-brand" href="{{ route('dashboard') }}">
                <span class="brand-mark">02</span>
                <span class="brand-name">SDN Cinagara <strong>02</strong></span>
            </a>

            <div class="sidebar-caption">MENU {{ strtoupper($roleLabel) }}</div>
            <nav class="side-nav" aria-label="Navigasi utama">
                <a class="side-link {{ request()->routeIs($role.'.dashboard') ? 'side-link-active' : '' }}" href="{{ route($role.'.dashboard') }}" @if(request()->routeIs($role.'.dashboard')) aria-current="page" @endif>
                    <span class="nav-symbol">⌂</span><span>Dashboard</span>
                </a>
                @foreach ($menu as $item)
                    @if ($role === 'admin' && $item === 'Data pengguna')
                        <a class="side-link {{ request()->routeIs('admin.users.*') ? 'side-link-active' : '' }}" href="{{ route('admin.users.index') }}" @if(request()->routeIs('admin.users.*')) aria-current="page" @endif>
                            <span class="nav-symbol">{{ mb_substr($item, 0, 1) }}</span><span>{{ $item }}</span>
                        </a>
                    @elseif ($item === 'Kategori barang')
                        <a class="side-link {{ request()->routeIs('categories.index', 'admin.categories.*') ? 'side-link-active' : '' }}" href="{{ route('categories.index') }}" @if(request()->routeIs('categories.index', 'admin.categories.*')) aria-current="page" @endif>
                            <span class="nav-symbol">{{ mb_substr($item, 0, 1) }}</span><span>{{ $item }}</span>
                        </a>
                    @elseif ($item === 'Lokasi barang')
                        <a class="side-link {{ request()->routeIs('locations.index', 'admin.locations.*') ? 'side-link-active' : '' }}" href="{{ route('locations.index') }}" @if(request()->routeIs('locations.index', 'admin.locations.*')) aria-current="page" @endif>
                            <span class="nav-symbol">{{ mb_substr($item, 0, 1) }}</span><span>{{ $item }}</span>
                        </a>
                    @elseif (in_array($item, ['Inventaris', 'Data inventaris'], true))
                        <a class="side-link {{ request()->routeIs('items.*', 'admin.items.*') ? 'side-link-active' : '' }}" href="{{ route('items.index') }}" @if(request()->routeIs('items.*', 'admin.items.*')) aria-current="page" @endif>
                            <span class="nav-symbol">{{ mb_substr($item, 0, 1) }}</span><span>{{ $item }}</span>
                        </a>
                    @elseif (in_array($item, ['Peminjaman', 'Ajukan peminjaman', 'Riwayat peminjaman', 'Status peminjaman', 'Monitoring peminjaman'], true))
                        <a class="side-link {{ request()->routeIs('loans.*', 'admin.loans.*') ? 'side-link-active' : '' }}" href="{{ $role === 'guru' && $item === 'Ajukan peminjaman' ? route('loans.create') : route('loans.index') }}" @if(request()->routeIs('loans.*', 'admin.loans.*')) aria-current="page" @endif>
                            <span class="nav-symbol">{{ mb_substr($item, 0, 1) }}</span><span>{{ $item }}</span>
                        </a>
                    @elseif (in_array($item, ['Pengembalian', 'Riwayat pengembalian', 'Monitoring pengembalian'], true))
                        <a class="side-link {{ request()->routeIs('returns.*', 'admin.returns.*') ? 'side-link-active' : '' }}" href="{{ route('returns.index') }}" @if(request()->routeIs('returns.*', 'admin.returns.*')) aria-current="page" @endif>
                            <span class="nav-symbol">{{ mb_substr($item, 0, 1) }}</span><span>{{ $item }}</span>
                        </a>
                    @elseif ($item === 'Laporan')
                        <a class="side-link {{ request()->routeIs('reports.*') ? 'side-link-active' : '' }}" href="{{ route('reports.index') }}" @if(request()->routeIs('reports.*')) aria-current="page" @endif>
                            <span class="nav-symbol">{{ mb_substr($item, 0, 1) }}</span><span>{{ $item }}</span>
                        </a>
                    @else
                        <span class="side-link side-link-disabled" aria-disabled="true" title="Fitur tersedia pada tahap berikutnya">
                            <span class="nav-symbol">{{ mb_substr($item, 0, 1) }}</span><span>{{ $item }}</span>
                        </span>
                    @endif
                @endforeach
                @if (! in_array('Laporan', $menu, true))
                    <a class="side-link {{ request()->routeIs('reports.*') ? 'side-link-active' : '' }}" href="{{ route('reports.index') }}" @if(request()->routeIs('reports.*')) aria-current="page" @endif>
                        <span class="nav-symbol">L</span><span>Laporan</span>
                    </a>
                @endif
            </nav>

            <div class="sidebar-bottom">
                <div class="help-card">
                    <span class="help-icon">i</span>
                    <div><strong>Butuh bantuan?</strong><span>Hubungi administrator sekolah.</span></div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="side-link logout-link" type="submit"><span class="nav-symbol">↪</span><span>Keluar</span></button>
                </form>
            </div>
        </aside>

        <main class="portal-main">
            <header class="topbar">
                <div class="topbar-context"><span class="topbar-kicker">SISTEM INFORMASI INVENTARIS</span><span class="topbar-school">SDN Cinagara 02</span></div>
                <div class="account-dropdown" data-account-dropdown>
                    <button class="account-trigger" type="button" aria-expanded="false" aria-controls="account-dropdown-menu">
                        <span class="avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                        <span class="account-copy"><strong>{{ auth()->user()->name }}</strong><small>{{ $roleLabel }}</small></span>
                        <svg class="account-chevron" viewBox="0 0 20 20" aria-hidden="true"><path d="m5.5 7.5 4.5 4.5 4.5-4.5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>
                    <div class="account-dropdown-menu" id="account-dropdown-menu" hidden>
                        <div class="dropdown-heading">
                            <span class="dropdown-avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                            <span><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->email }}</small></span>
                        </div>
                        <a class="dropdown-item" href="{{ route('profile.show') }}">
                            <span class="dropdown-item-icon" aria-hidden="true">◉</span><span>Profil Pengguna</span>
                        </a>
                        <button class="dropdown-item dropdown-item-disabled" type="button" disabled aria-disabled="true">
                            <span class="dropdown-item-icon" aria-hidden="true">⚙</span><span>Pengaturan Akun<small>Belum tersedia</small></span>
                        </button>
                        <div class="dropdown-divider"></div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="dropdown-item dropdown-logout" type="submit">
                                <span class="dropdown-item-icon" aria-hidden="true">↪</span><span>Keluar</span>
                            </button>
                        </form>
                    </div>
                </div>
            </header>

            <section class="page-content">
                @yield('content')
            </section>
            <footer class="portal-footer">SDN Cinagara 02 <span>•</span> Portal Inventaris</footer>
        </main>
    </div>
</body>
</html>
