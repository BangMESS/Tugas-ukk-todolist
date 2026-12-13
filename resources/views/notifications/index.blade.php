{{-- ==========================================================================
     HALAMAN: NOTIFIKASI EMAIL PENGINGAT (Route: GET /notifications -> TaskController@notifications)
     Tips Live Code: Tekan Ctrl+F lalu cari [BAGIAN], [DIV], atau [TOMBOL]
     ========================================================================== --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5f7f6">
    <title>Notifikasi - Olah Waktu</title>
    <style>
        @view-transition {
            navigation: auto;
        }
    </style>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body class="view-transition-page">

    <!-- [DIV] PEMBUNGKUS UTAMA HALAMAN (Sidebar kiri + Konten kanan) -->
    <div class="app-layout">

        {{-- Sidebar Navigasi (file: resources/views/partials/app-sidebar.blade.php) --}}
        @include('partials.app-sidebar')

        <!-- [DIV] AREA KONTEN KANAN (app-main) -->
        <div class="app-main">

            <!-- ==================== [BAGIAN 1] HEADER ATAS (app-topbar) ==================== -->
            <header class="app-topbar" data-ui-label="header-notifikasi">
                <div>
                    <span class="topbar-eyebrow">PENGINGAT EMAIL</span>
                    <h1>Notifikasi</h1>
                </div>

                <span class="topbar-note">{{ auth()->user()->email }}</span>
            </header>
            <!-- ==================== Akhir Header Atas ==================== -->

            <main>
                {{-- Pesan Flash Sukses --}}
                @if (session('success'))
                    <div class="flash-message" role="status">{{ session('success') }}</div>
                @endif

                <!-- ==================== [BAGIAN 2] RINGKASAN & AKSI CEPAT NOTIFIKASI ==================== -->
                <section class="notif-summary-card" data-ui-label="ringkasan-notifikasi">
                    <div class="notif-summary-copy">
                        <p class="eyebrow">NOTIFIKASI EMAIL PENGINGAT</p>
                        <h2>
                            @if ($unreadCount > 0)
                                Ada {{ $unreadCount }} notifikasi email yang belum dibaca
                            @else
                                Semua notifikasi sudah beres!
                            @endif
                        </h2>
                        <p class="notif-summary-desc">
                            Setiap email pengingat yang terkirim ke <strong>{{ auth()->user()->email }}</strong> tercatat di sini.
                            Klik <strong>"Sudah saya baca"</strong> atau selesaikan tugas lewat tombol di email untuk mengurangi jumlah notifikasi.
                        </p>
                    </div>

                    <!-- [DIV] TOMBOL AKSI CEPAT -->
                    <div class="notif-summary-actions">
                        <a class="email-notice-btn is-primary" href="https://mail.google.com" target="_blank" rel="noopener noreferrer">
                            Buka Gmail ↗
                        </a>
                        <button type="button" class="email-notice-btn" data-copy-sender data-sender="{{ $mailSenderAddress }}">
                            Salin {{ $mailSenderAddress }}
                        </button>
                        @if ($unreadCount > 0)
                            <!-- [TOMBOL] Tandai Semua Sudah Dibaca -->
                            <form action="{{ route('notifications.read-all') }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="email-notice-btn">
                                    ✓ Tandai semua dibaca
                                </button>
                            </form>
                        @endif
                    </div>
                    <!-- [/DIV] Akhir Tombol Aksi Cepat -->
                </section>
                <!-- ==================== Akhir Ringkasan Notifikasi ==================== -->

                <!-- ==================== [BAGIAN 3] LAYOUT NOTIFIKASI (Daftar Kiri + Panduan Anti-Spam Kanan) ==================== -->
                <section class="notif-layout" data-ui-label="daftar-notifikasi">

                    <!-- [DIV] PANEL DAFTAR NOTIFIKASI EMAIL -->
                    <div class="list-panel notif-list-panel">
                        <div class="list-heading">
                            <div>
                                <p class="eyebrow">RIWAYAT TERKIRIM KE EMAIL</p>
                                <h2>
                                    Notifikasi masuk
                                    <span class="task-count">{{ count($notifications) }}</span>
                                </h2>
                            </div>
                        </div>

                        <div class="notif-items">
                            @forelse ($notifications as $item)
                                <!-- [KARTU] SATU ITEM NOTIFIKASI -->
                                <article class="notif-item {{ $item['is_unread'] ? 'is-unread' : 'is-read' }}">
                                    <div class="notif-item-body">
                                        <div class="notif-item-top">
                                            @if ($item['is_unread'])
                                                <span class="notif-unread-dot" aria-label="Belum dibaca"></span>
                                            @endif
                                            <span class="email-notice-pill {{ $item['priority'] === 'high' && $item['reminder_type'] === 'overdue' ? 'is-urgent' : '' }}">
                                                {{ $item['type_label'] }}
                                            </span>
                                            <span class="notif-item-time">Terkirim {{ $item['sent_date_label'] }}</span>
                                        </div>

                                        <h3 class="notif-item-title">{{ $item['title'] }}</h3>

                                        @if ($item['description'])
                                            <p class="notif-item-desc">{{ $item['description'] }}</p>
                                        @endif

                                        <p class="notif-item-meta">
                                            Deadline: <strong>{{ $item['deadline_label'] }}</strong>
                                            · Dikirim ke <strong>{{ auth()->user()->email }}</strong>
                                        </p>
                                    </div>

                                    <!-- [DIV] AKSI ITEM NOTIFIKASI -->
                                    <div class="notif-item-actions">
                                        @if ($item['is_completed'])
                                            <span class="notif-status-chip is-done">✓ Tugas selesai</span>
                                        @elseif ($item['is_unread'])
                                            <!-- [TOMBOL] Sudah Saya Baca (PATCH /notifications/{id}/read) -->
                                            <form action="{{ route('notifications.read', $item['id']) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="notif-read-btn">
                                                    ✓ Sudah saya baca
                                                </button>
                                            </form>
                                        @else
                                            <span class="notif-status-chip">Sudah dibaca</span>
                                        @endif

                                        <a class="notif-open-task-link" href="{{ route('tasks.edit', $item['task_id']) }}">
                                            Lihat tugas
                                        </a>
                                    </div>
                                    <!-- [/DIV] Akhir Aksi Item Notifikasi -->
                                </article>
                                <!-- [/KARTU] Akhir Satu Item Notifikasi -->
                            @empty
                                <div class="empty-state">
                                    <span class="empty-icon" aria-hidden="true">✦</span>
                                    <h3>Belum ada notifikasi email</h3>
                                    <p>Saat sistem mengirim email pengingat deadline, riwayatnya otomatis muncul di sini.</p>
                                </div>
                            @endforelse
                        </div>
                    </div>
                    <!-- [/DIV] Akhir Panel Daftar Notifikasi -->

                    <!-- [DIV] PANEL PANDUAN AGAR EMAIL BEBAS SPAM -->
                    <aside class="form-panel notif-guide-panel" data-ui-label="panduan-anti-spam">
                        <div class="panel-heading">
                            <span class="heading-icon" aria-hidden="true">✉</span>
                            <div>
                                <h2>Agar Email Tidak Masuk Spam</h2>
                                <p>Ikuti 4 langkah singkat untuk pengirim {{ $mailSenderAddress }}</p>
                            </div>
                        </div>

                        <ol class="email-spam-steps">
                            <li>
                                Buka Gmail <strong>{{ auth()->user()->email }}</strong>, periksa tab <strong>Utama</strong>. Jika belum terlihat, cek folder <strong>Spam</strong> di menu kiri.
                            </li>
                            <li>
                                Jika email dari <strong>Olah Waktu ({{ $mailSenderAddress }})</strong> ada di Spam, centang pesannya lalu klik <strong>"Bukan spam"</strong> di bagian atas.
                            </li>
                            <li>
                                <strong>Kunci agar masuk Kotak Masuk terus:</strong> klik ikon <strong>Filter</strong> (garis 3 di kanan kotak pencarian Gmail) → isi kolom <strong>Dari</strong> dengan <code>{{ $mailSenderAddress }}</code> → klik <strong>Buat filter</strong> → centang <strong>"Jangan pernah kirim ke Spam"</strong> → klik <strong>Buat filter</strong>.
                            </li>
                            <li>
                                Simpan <code>{{ $mailSenderAddress }}</code> ke <strong>Kontak Google</strong> agar Gmail selalu mengenalinya sebagai pengirim tepercaya.
                            </li>
                        </ol>
                    </aside>
                    <!-- [/DIV] Akhir Panel Panduan Anti-Spam -->

                </section>
                <!-- ==================== Akhir Layout Notifikasi ==================== -->
            </main>

            <footer class="footer">Dibuat dengan niat baik dan satu langkah pada satu waktu.</footer>
        </div>
        <!-- [/DIV] Akhir Area Konten Kanan (app-main) -->

    </div>
    <!-- [/DIV] Akhir Pembungkus Utama (app-layout) -->

</body>
</html>
