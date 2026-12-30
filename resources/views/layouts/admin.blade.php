<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="poll-url" content="{{ route('notifications.poll') }}">
    <title>@yield('title', 'Dasbor') · {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>

<body>
    @php
        $nav = trim($__env->yieldContent('nav', 'dashboard'));
        $menu = [
            'dashboard' => ['Dashboard', 'grid', route('dashboard')],
            'visits' => ['Data kunjungan', 'users', route('visits.index')],
            'bookings' => ['Booking kunjungan', 'calendar', route('bookings.index')],
            'documents' => ['Buku dokumen', 'inbox', route('documents.index')],
            'reports' => ['Laporan', 'file', route('reports.index')],
            'assistant' => ['Tanya data', 'search', route('assistant')],
            'settings' => ['Pengaturan', 'settings', route('settings.show', 'profil')],
        ];
        if (auth()->user()->isSuperAdmin()) {
            $menu['branches'] = ['Cabang', 'grid', route('branches.index')];
            $menu['database'] = ['Lihat database', 'file', route('database.index')];
        }
    @endphp
    <a class="skip" href="#isi">Langsung ke isi</a>
    <div class="app">
        <div class="scrim" id="scrim" aria-hidden="true"></div>
        <aside class="sidebar" id="sidebar" aria-label="Menu utama">
            <div class="brand">Dashboard</div>
            <div class="ws-label">WORKSPACE RESEPSIONIS</div>
            <div class="ws"><b>{{ $office['name'] }}</b><span>{{ $office['location'] }}</span></div>
            <div class="menu-label">MENU UTAMA</div>
            <nav class="nav">
                @foreach ($menu as $key => [$label, $icon, $href])
                    <a href="{{ $href }}" title="{{ $label }}" class="{{ $nav === $key ? 'on' : '' }}"
                        @if ($nav === $key) aria-current="page" @endif><x-icon :name="$icon" />
                        <span>{{ $label }}</span></a>
                @endforeach
            </nav>
            <div class="side-bottom">
                <div class="help-card">
                    <b>Ada yang bisa dibantu?</b>
                    <p>Panduan singkat untuk kelola kunjungan Anda.</p>
                    <a href="{{ route('help') }}">Buka pusat bantuan ↗</a>
                </div>
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <button class="logout" type="submit"><x-icon name="logout" /> <span>Keluar akun</span></button>
                </form>
            </div>
        </aside>

        <div class="main">
            <header class="topbar">
                <button type="button" id="nav-toggle" class="nav-toggle" aria-label="Buka menu" aria-controls="sidebar"
                    aria-expanded="false"><x-icon name="menu" :size="22" /></button>
                <div class="crumb"><span class="crumb-ws">Workspace /</span> <b>@yield('crumb', 'Dashboard')</b></div>
                <div class="top-right">
                    <span class="live">Sistem aktif</span>
                    <a id="bell" href="{{ route('notifications.index') }}"
                        class="bell {{ $unread > 0 ? 'has' : '' }}" aria-label="Notifikasi"><x-icon
                            name="bell" /><span class="dot"></span></a>
                    <div class="profile">
                        <button id="profile-btn" type="button" aria-haspopup="true">
                            <span class="avatar"><x-icon name="user" /></span>
                            <div><b>{{ $me->name }}</b><small>{{ $me->roleLabel() }}</small></div>
                            <x-icon name="chevron-down" :size="14" />
                        </button>
                        <div id="profile-menu" class="menu-pop">
                            <a href="{{ route('settings.show', 'profil') }}">Pengaturan</a>
                            <a href="{{ route('notifications.index') }}">Notifikasi</a>
                            <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Keluar
                                    akun</button></form>
                        </div>
                    </div>
                </div>
            </header>

            <main class="content" id="isi">
                @if (session('success'))
                    <div class="alert alert-ok" id="flash-toast" role="status">{{ session('success') }}</div>
                @endif
                @if (session('error'))
                    <div class="alert alert-err" role="alert">{{ session('error') }}</div>
                @endif
                @if (auth()->user()?->isSuperAdmin())
    <form method="get" style="display:flex;justify-content:flex-end;margin-bottom:12px">
        <select name="pindah_cabang" onchange="this.form.submit()" aria-label="Pilih cabang" style="max-width:100%;min-height:44px;font-size:16px;padding:8px;border-radius:8px;background:#fff;color:#111;border:1px solid #999">
            <option value="0">Semua cabang</option>
            @foreach (\App\Models\Branch::orderBy('name')->get() as $branch)
                <option value="{{ $branch->id }}" @selected(session('branch_id') == $branch->id)>{{ $branch->name }}</option>
            @endforeach
        </select>
    </form>
@endif
@yield('content')
            </main>
        </div>
    </div>
    <nav class="bottom-nav" aria-label="Navigasi cepat">
        @foreach (['dashboard' => ['Beranda', 'grid'], 'visits' => ['Kunjungan', 'users']] as $key => [$label, $icon])
            <a href="{{ $menu[$key][2] }}" class="{{ $nav === $key ? 'on' : '' }}"
                @if ($nav === $key) aria-current="page" @endif><x-icon :name="$icon" :size="20" /><span>{{ $label }}</span></a>
        @endforeach
        <a href="{{ route('visits.create') }}" class="add"><x-icon name="plus" :size="20" /><span>Tambah</span></a>
        <a href="{{ $menu['bookings'][2] }}" class="{{ $nav === 'bookings' ? 'on' : '' }}"
            @if ($nav === 'bookings') aria-current="page" @endif><x-icon name="calendar" :size="20" /><span>Booking</span></a>
        <button type="button" data-nav-open aria-controls="sidebar"><x-icon name="menu" :size="20" /><span>Menu</span></button>
    </nav>
    <div id="toast" class="toast" role="status"></div>
    @stack('modals')
    <script src="{{ asset('js/admin.js') }}?v={{ filemtime(public_path('js/admin.js')) }}" defer></script>

</body>

</html>
