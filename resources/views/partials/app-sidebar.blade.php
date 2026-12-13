{{-- ==========================================================================
     PARTIAL: SIDEBAR & NAVBAR MOBILE (Dipakai di Home, Kalender, Ubah Tugas)
     Tips Live Code: Tekan Ctrl+F lalu cari [TOMBOL] atau [DIV]
     ========================================================================== --}}
<aside class="app-sidebar" data-ui-label="navbar-sidebar">

    <!-- [TOMBOL] Hamburger Menu (khusus tampilan mobile <= 820px) -->
    <button
        id="sidebar-menu-toggle"
        class="sidebar-menu-toggle"
        type="button"
        aria-label="Buka menu navigasi"
        aria-controls="sidebar-menu-panel"
        aria-expanded="false"
    >
        <span class="menu-toggle-lines" aria-hidden="true">
            <span></span>
            <span></span>
            <span></span>
        </span>
    </button>

    <!-- [TOMBOL] Logo & Nama Aplikasi (kembali ke Home) -->
    <a class="brand sidebar-brand" href="{{ route('tasks.index') }}" aria-label="Olah Waktu, beranda" data-ui-label="logo-olah-waktu">
        <img class="brand-logo" src="{{ asset('images/Telkom%20Schools%20%E2%80%94%20Logo.jpg') }}" alt="">
        <span>Olah Waktu</span>
    </a>

    <!-- [TOMBOL] Backdrop gelap untuk menutup menu mobile -->
    <button
        id="sidebar-menu-backdrop"
        class="sidebar-menu-backdrop"
        type="button"
        aria-label="Tutup menu navigasi"
        tabindex="-1"
    ></button>

    <!-- [DIV] PANEL ISI SIDEBAR (Jam + Menu Navigasi + Akun) -->
    <div id="sidebar-menu-panel" class="sidebar-menu-panel" data-ui-label="panel-navbar-mobile">

        <!-- [DIV] KOTAK JAM ANALOG & DIGITAL (diupdate oleh public/js/local-clock.js) -->
        <div class="sidebar-clock" role="group" aria-label="Waktu lokal perangkat" data-ui-label="jam-dinding-digital">
            <span class="sidebar-clock-label">WAKTU DI PERANGKATMU</span>
            <div class="analog-clock" role="img" aria-label="Jam analog waktu lokal perangkat">
                <span class="clock-number clock-number-12">12</span>
                <span class="clock-number clock-number-3">3</span>
                <span class="clock-number clock-number-6">6</span>
                <span class="clock-number clock-number-9">9</span>
                <span id="clock-hour-hand" class="clock-hand clock-hand-hour"></span>
                <span id="clock-minute-hand" class="clock-hand clock-hand-minute"></span>
                <span id="clock-second-hand" class="clock-hand clock-hand-second"></span>
                <span class="clock-center"></span>
            </div>
            <time id="local-clock" class="sidebar-clock-time">--:--:--</time>
            <time id="local-date" class="sidebar-clock-date">Memuat tanggal...</time>
        </div>
        <!-- [/DIV] Akhir Kotak Jam -->

        <!-- [NAV] MENU NAVIGASI UTAMA (Home & Kalender) -->
        <nav class="sidebar-nav" aria-label="Navigasi utama">
            <span class="sidebar-section-label">MENU</span>

            <!-- [TOMBOL] Link Menu Home -->
            <a
                class="sidebar-link {{ request()->routeIs('tasks.*') ? 'is-active' : '' }}"
                href="{{ route('tasks.index') }}"
                @if (request()->routeIs('tasks.*')) aria-current="page" @endif
            >
                <span class="sidebar-link-icon" aria-hidden="true">⌂</span>
                <span>Home</span>
            </a>

            <!-- [TOMBOL] Link Menu Kalender -->
            <a
                class="sidebar-link {{ request()->routeIs('calendar.*') ? 'is-active' : '' }}"
                href="{{ route('calendar.index') }}"
                @if (request()->routeIs('calendar.*')) aria-current="page" @endif
            >
                <span class="sidebar-link-icon" aria-hidden="true">▦</span>
                <span>Kalender</span>
            </a>

            <!-- [TOMBOL] Link Menu Notifikasi (Lonceng + Badge Angka Belum Dibaca) -->
            @php($sidebarUnreadCount = $unreadNotificationCount ?? 0)
            <a
                class="sidebar-link sidebar-link-notif {{ request()->routeIs('notifications.*') ? 'is-active' : '' }}"
                href="{{ route('notifications.index') }}"
                data-notif-nav
                data-endpoint="{{ route('reminders.recent') }}"
                @if (request()->routeIs('notifications.*')) aria-current="page" @endif
            >
                <span class="sidebar-link-icon sidebar-bell-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/>
                        <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                    </svg>
                </span>
                <span>Notifikasi</span>
                <span
                    class="sidebar-notif-badge"
                    data-notif-badge
                    aria-label="{{ $sidebarUnreadCount }} notifikasi belum dibaca"
                    @if ($sidebarUnreadCount <= 0) hidden @endif
                >{{ $sidebarUnreadCount }}</span>
            </a>
        </nav>
        <!-- [/NAV] Akhir Menu Navigasi -->

        <!-- [DIV] KOTAK AKUN AKTIF & TOMBOL KELUAR -->
        <div class="sidebar-account">
            <span class="sidebar-user-label">AKUN AKTIF</span>
            <span class="sidebar-user-email">{{ auth()->user()->email }}</span>

            <!-- [TOMBOL] Form & Tombol Keluar (POST /logout) -->
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button class="sidebar-logout" type="submit">
                    <span aria-hidden="true">↪</span>
                    Keluar
                </button>
            </form>
        </div>
        <!-- [/DIV] Akhir Kotak Akun Aktif -->

    </div>
    <!-- [/DIV] Akhir Panel Isi Sidebar -->

</aside>

<script src="{{ asset('js/local-clock.js') }}?v={{ filemtime(public_path('js/local-clock.js')) }}" defer></script>
<script src="{{ asset('js/sidebar-menu.js') }}?v={{ filemtime(public_path('js/sidebar-menu.js')) }}" defer></script>
<script src="{{ asset('js/email-reminder-notice.js') }}?v={{ filemtime(public_path('js/email-reminder-notice.js')) }}" defer></script>
<script src="{{ asset('js/deadline-picker.js') }}?v={{ filemtime(public_path('js/deadline-picker.js')) }}" defer></script>
