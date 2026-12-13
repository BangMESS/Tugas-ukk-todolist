{{-- ==========================================================================
     HALAMAN: KALENDER DEADLINE (Route: GET /calendar -> TaskController@calendar)
     Logika JS ada di: public/js/calendar.js
     Tips Live Code: Tekan Ctrl+F lalu cari [BAGIAN], [DIV], atau [TOMBOL]
     ========================================================================== --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5f7f6">
    <title>Kalender - Olah Waktu</title>
    <style>
        @view-transition {
            navigation: auto;
        }
    </style>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body class="view-transition-page">

    <!-- [DIV] PEMBUNGKUS UTAMA HALAMAN (Sidebar kiri + Konten Kalender kanan) -->
    <div class="app-layout">

        {{-- Sidebar Navigasi (file: resources/views/partials/app-sidebar.blade.php) --}}
        @include('partials.app-sidebar')

        <!-- [MAIN] AREA KONTEN KALENDER (app-main calendar-main) -->
        <main class="app-main calendar-main">

            <!-- ==================== [BAGIAN 1] HEADER ATAS (app-topbar) ==================== -->
            <header class="app-topbar">
                <div>
                    <span class="topbar-eyebrow">RUANG FOKUS KAMU</span>
                    <h1>Kalender</h1>
                </div>
                <span class="topbar-note">Deadline dan progres tugasmu</span>
            </header>
            <!-- ==================== Akhir Header Atas ==================== -->

            <!-- ==================== [BAGIAN 2] BANNER INTRO KALENDER & TOMBOL TAMBAH TUGAS ==================== -->
            <section class="calendar-intro" data-ui-label="atur-waktumu">
                <!-- [DIV] Teks Intro Kalender -->
                <div>
                    <p class="eyebrow">ATUR WAKTUMU</p>
                    <h2>Rencanakan <span>langkah berikutnya.</span></h2>
                    <p>Pilih tanggal untuk melihat tugas yang harus dikumpulkan.</p>
                </div>
                <!-- [/DIV] Akhir Teks Intro Kalender -->

                <!-- [TOMBOL] Tambah Tugas (mengarah ke halaman Home) -->
                <a class="calendar-home-link" href="{{ route('tasks.index') }}">
                    <span aria-hidden="true">＋</span>
                    Tambah tugas
                </a>
            </section>
            <!-- ==================== Akhir Banner Intro Kalender ==================== -->

            <!-- ==================== [BAGIAN 3] AREA KALENDER (Grid Kiri + Agenda Harian Kanan) ==================== -->
            <section class="calendar-layout" aria-label="Kalender tugas dan detail deadline" data-ui-label="area-kalender">

                <!-- [DIV] PANEL KIRI: KALENDER BULANAN (calendar-panel) -->
                <div class="calendar-panel" data-ui-label="panel-kalender">

                    <!-- [DIV] TOOLBAR BULAN & TOMBOL NAVIGASI KALENDER (calendar-toolbar) -->
                    <div class="calendar-toolbar" data-ui-label="toolbar-kalender">
                        <div>
                            <p class="eyebrow">JADWAL DEADLINE</p>
                            <h2 id="calendar-month-title">Kalender tugas</h2>
                        </div>

                        <!-- [DIV] GRUP TOMBOL KONTROL KALENDER (Hari ini, Prev, Next) -->
                        <div class="calendar-controls">
                            <!-- [TOMBOL] Lompat ke Hari Ini -->
                            <button id="calendar-today" class="calendar-today-button" type="button">Hari ini</button>
                            <!-- [TOMBOL] Bulan Sebelumnya -->
                            <button id="calendar-previous" class="calendar-nav-button" type="button" aria-label="Bulan sebelumnya">‹</button>
                            <!-- [TOMBOL] Bulan Berikutnya -->
                            <button id="calendar-next" class="calendar-nav-button" type="button" aria-label="Bulan berikutnya">›</button>
                        </div>
                        <!-- [/DIV] Akhir Grup Tombol Kontrol Kalender -->
                    </div>
                    <!-- [/DIV] Akhir Toolbar Kalender -->

                    <!-- [DIV] GRID 7 HARI (Sen–Min + sel tanggal dirender oleh calendar.js) -->
                    <div class="calendar-grid" id="calendar-grid" role="grid" aria-labelledby="calendar-month-title" data-ui-label="grid-tanggal">
                        <div class="calendar-weekday" role="columnheader">Sen</div>
                        <div class="calendar-weekday" role="columnheader">Sel</div>
                        <div class="calendar-weekday" role="columnheader">Rab</div>
                        <div class="calendar-weekday" role="columnheader">Kam</div>
                        <div class="calendar-weekday" role="columnheader">Jum</div>
                        <div class="calendar-weekday" role="columnheader">Sab</div>
                        <div class="calendar-weekday" role="columnheader">Min</div>
                    </div>
                    <!-- [/DIV] Akhir Grid Kalender -->

                    <!-- [DIV] LEGENDA ARTI WARNA KALENDER -->
                    <div class="calendar-legend" aria-label="Arti warna kalender">
                        <span><i class="legend-swatch holiday-swatch"></i>Libur/cuti bersama 2026</span>
                        <span><i class="legend-swatch overdue-swatch"></i>Terlambat</span>
                        <span><i class="legend-swatch partial-swatch"></i>Sebagian selesai</span>
                        <span><i class="legend-swatch completed-swatch"></i>Semua selesai</span>
                    </div>
                    <!-- [/DIV] Akhir Legenda Warna -->

                </div>
                <!-- [/DIV] Akhir Panel Kalender Bulanan -->

                <!-- [ASIDE] PANEL KANAN: AGENDA HARIAN (isi dirender oleh calendar.js) -->
                <aside class="calendar-day-panel" aria-live="polite" data-ui-label="agenda-harian">
                    <p class="eyebrow">AGENDA HARIAN</p>
                    <h2 id="selected-date-title">Pilih tanggal</h2>
                    <p id="selected-holiday" class="selected-holiday" hidden></p>
                    <div id="selected-day-tasks" class="selected-day-tasks"></div>
                </aside>
                <!-- [/ASIDE] Akhir Panel Agenda Harian -->

            </section>
            <!-- ==================== Akhir Area Kalender ==================== -->

            <footer class="footer">Waktu pada panel kiri mengikuti pengaturan waktu perangkatmu.</footer>
        </main>
        <!-- [/MAIN] Akhir Area Konten Kalender -->

    </div>
    <!-- [/DIV] Akhir Pembungkus Utama -->

    {{-- Data JSON dari Controller untuk dibaca oleh public/js/calendar.js --}}
    <script id="calendar-tasks" type="application/json">@json($calendarTasks)</script>
    <script id="calendar-holidays" type="application/json">@json($holidays)</script>
    <script src="{{ asset('js/calendar.js') }}?v={{ filemtime(public_path('js/calendar.js')) }}" defer></script>
</body>
</html>
