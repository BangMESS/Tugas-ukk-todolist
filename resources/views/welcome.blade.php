{{-- ==========================================================================
     HALAMAN: HOME / DAFTAR TUGAS (Route: GET / -> TaskController@index)
     Tips Live Code: Tekan Ctrl+F lalu cari [BAGIAN], [DIV], atau [TOMBOL]
     ========================================================================== --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5f7f6">
    <title>Olah Waktu</title>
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
            <header class="app-topbar" data-ui-label="header-atas">
                <!-- [DIV] Judul Halaman Kiri -->
                <div>
                    <span class="topbar-eyebrow">RUANG FOKUS KAMU</span>
                    <h1>Home</h1>
                </div>
                <!-- [/DIV] Akhir Judul Halaman Kiri -->

                <span class="topbar-note">{{ auth()->user()->email }}</span>
            </header>
            <!-- ==================== Akhir Header Atas ==================== -->

            <main>

                <!-- ==================== [BAGIAN 2] KARTU SAPAAN & TANGGAL HARI INI ==================== -->
                <section class="intro intro-card" data-ui-label="ruang-fokus-kamu">
                    <!-- [DIV] Teks Sapaan Kiri -->
                    <div class="intro-copy-block">
                        <p class="eyebrow">RUANG FOKUS KAMU</p>
                        <h1>Hari ini mau <span>menyelesaikan</span> apa?</h1>
                        <p class="intro-copy">Atur prioritasmu. Satu tugas selesai adalah satu langkah maju.</p>
                    </div>
                    <!-- [/DIV] Akhir Teks Sapaan Kiri -->

                    <!-- [DIV] Kotak Tanggal Hari Ini (Kanan) -->
                    <div class="today-card" aria-label="Tanggal hari ini">
                        <span class="today-label">HARI INI</span>
                        <strong>{{ now()->format('d') }}</strong>
                        <span>{{ now()->locale('id')->translatedFormat('F Y') }}</span>
                        <span class="today-time">{{ now()->format('H:i') }} WIB</span>
                    </div>
                    <!-- [/DIV] Akhir Kotak Tanggal -->
                </section>
                <!-- ==================== Akhir Kartu Sapaan ==================== -->

                {{-- Pesan Flash Sukses (muncul setelah tambah/ubah/toggle/hapus tugas) --}}
                @if (session('success'))
                    <div class="flash-message" role="status">{{ session('success') }}</div>
                @endif

                <!-- ==================== [BAGIAN 2B] NOTIFIKASI RINGKAS EMAIL PENGINGAT ==================== -->
                @php
                    $homeUnreadCount = $unreadNotificationCount ?? 0;
                    $latestUnread = $latestUnreadNotification ?? null;
                    $latestUnreadId = $latestUnread['id'] ?? 0;
                    $mailSenderAddress = $mailSenderAddress ?? config('mail.from.address', 'untukpsanmail@gmail.com');
                @endphp
                <section
                    id="email-reminder-notice"
                    class="email-notice-compact"
                    data-latest-id="{{ $latestUnreadId }}"
                    data-sender="{{ $mailSenderAddress }}"
                    data-ui-label="notifikasi-ringkas-email"
                    aria-live="polite"
                    @if ($homeUnreadCount <= 0) hidden @endif
                >
                    <span class="email-compact-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/>
                            <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                        </svg>
                    </span>

                    <div class="email-compact-copy">
                        <p class="email-compact-headline" data-compact-headline>
                            Ada <strong>{{ $homeUnreadCount }}</strong> notifikasi email pengingat baru — cek Gmail kamu.
                        </p>
                        <p class="email-compact-sub" data-compact-sub>
                            @if ($latestUnread)
                                Terbaru: "{{ $latestUnread['title'] }}" ({{ $latestUnread['sent_at_label'] }}) · Lihat panduan agar tidak masuk Spam di halaman Notifikasi.
                            @endif
                        </p>
                    </div>

                    <div class="email-compact-actions">
                        <!-- [TOMBOL] Buka Halaman Notifikasi -->
                        <a class="email-compact-link" href="{{ route('notifications.index') }}">
                            Lihat Notifikasi →
                        </a>
                        <!-- [TOMBOL] Tutup Strip Notifikasi -->
                        <button type="button" class="email-compact-close" data-dismiss-notice aria-label="Tutup notifikasi ringkas">
                            ×
                        </button>
                    </div>
                </section>
                <!-- ==================== Akhir Notifikasi Ringkas ==================== -->

                <!-- ==================== [BAGIAN 3] 4 KARTU STATISTIK TUGAS ==================== -->
                <section class="stats" aria-label="Ringkasan tugas" data-ui-label="ringkasan-statistik-tugas">
                    <article class="stat-card" data-ui-label="total-tugas">
                        <span class="stat-label">Total tugas</span>
                        <strong class="stat-value">{{ $totalCount }}</strong>
                        <span class="stat-caption">semua yang sudah kamu catat</span>
                    </article>

                    <article class="stat-card" data-ui-label="tugas-selesai">
                        <span class="stat-label">Selesai</span>
                        <strong class="stat-value">{{ $completedCount }}</strong>
                        <span class="stat-caption">langkah yang sudah dituntaskan</span>
                    </article>

                    <article class="stat-card overdue-stat" data-ui-label="tugas-terlambat">
                        <span class="stat-label">Terlambat</span>
                        <strong class="stat-value">{{ $overdueCount }}</strong>
                        <span class="stat-caption">belum selesai melewati deadline</span>
                    </article>

                    <article class="stat-card progress-card" data-ui-label="progres-tugas">
                        @php($progress = $totalCount > 0 ? (int) round(($completedCount / $totalCount) * 100) : 0)
                        <div class="progress-heading">
                            <span class="stat-label">Progres kamu</span>
                            <strong>{{ $progress }}%</strong>
                        </div>
                        <div class="progress-track" role="progressbar" aria-label="Progres tugas" aria-valuenow="{{ $progress }}" aria-valuemin="0" aria-valuemax="100">
                            <span style="width: {{ $progress }}%"></span>
                        </div>
                        <span class="stat-caption">terus bergerak maju</span>
                    </article>
                </section>
                <!-- ==================== Akhir Kartu Statistik ==================== -->

                <!-- ==================== [BAGIAN 4] BANNER PENCAPAIAN ==================== -->
                <section class="achievement-card {{ $completedCount > 0 ? 'has-achievements' : '' }}" aria-live="polite" data-ui-label="pencapaian">
                    <span class="achievement-icon" aria-hidden="true">{{ $completedCount > 0 ? '✓' : '✦' }}</span>

                    <!-- [DIV] Teks Pencapaian -->
                    <div class="achievement-copy">
                        @if ($completedCount > 0)
                            <h2>Selamat! Kamu sudah menyelesaikan {{ $completedCount }} tugas.</h2>
                            <p>Setiap langkah kecil membawa kamu lebih dekat ke tujuan. Pertahankan progresmu!</p>
                        @else
                            <h2>Perjalanan hebat dimulai dari satu tugas.</h2>
                            <p>Tambahkan tugas pertamamu, lalu kembali ke sini untuk melihat progres dan pencapaianmu.</p>
                        @endif
                    </div>
                    <!-- [/DIV] Akhir Teks Pencapaian -->

                    @if ($completedCount > 0)
                        <!-- [TOMBOL] Link Lihat Tugas Selesai -->
                        <a class="achievement-link" href="{{ route('tasks.index', ['status' => 'completed']) }}">
                            Lihat tugas selesai <span aria-hidden="true">→</span>
                        </a>
                    @endif
                </section>
                <!-- ==================== Akhir Banner Pencapaian ==================== -->

                <!-- ==================== [BAGIAN 5] AREA KERJA (Form Kiri + Daftar Tugas Kanan) ==================== -->
                <section class="workspace" data-ui-label="area-kerja-tugas">

                    <!-- [DIV] PANEL KIRI: FORM TAMBAH TUGAS (form-panel) -->
                    <div class="form-panel" data-ui-label="tugas-baru">
                        <div class="panel-heading">
                            <span class="heading-icon" aria-hidden="true">+</span>
                            <div>
                                <h2>Tugas baru</h2>
                                <p>Apa yang ingin kamu kerjakan?</p>
                            </div>
                        </div>

                        {{-- Isi form & [TOMBOL] Tambah ke daftar ada di: resources/views/tasks/_form.blade.php --}}
                        @include('tasks._form', ['task' => null])
                    </div>
                    <!-- [/DIV] Akhir Panel Form Tambah Tugas -->

                    <!-- [DIV] PANEL KANAN: DAFTAR TUGAS (list-panel) -->
                    <div class="list-panel" data-ui-label="ringkasan-rencana">

                        <!-- [DIV] HEADER DAFTAR TUGAS + FORM PENCARIAN (list-heading) -->
                        <div class="list-heading">
                            <div>
                                <p class="eyebrow">RINGKASAN RENCANA</p>
                                <h2>
                                    {{ ['all' => 'Semua tugas', 'active' => 'Tugas berjalan', 'overdue' => 'Tugas terlambat', 'completed' => 'Tugas selesai'][$status] }}
                                    <span class="task-count">{{ $tasks->count() }}</span>
                                </h2>
                            </div>

                            <!-- [FORM] Kotak Pencarian Tugas -->
                            <form class="search-form" action="{{ route('tasks.index') }}" method="GET" role="search">
                                <input type="hidden" name="status" value="{{ $status }}">
                                <label class="sr-only" for="search">Cari tugas</label>
                                <input id="search" type="search" name="q" value="{{ $search }}" placeholder="Cari tugas...">
                                <!-- [TOMBOL] Cari -->
                                <button type="submit" aria-label="Cari">⌕</button>
                            </form>
                        </div>
                        <!-- [/DIV] Akhir Header Daftar Tugas -->

                        <!-- [NAV] TAB FILTER STATUS (Semua / Berjalan / Terlambat / Selesai) -->
                        <nav class="filter-tabs" aria-label="Filter tugas">
                            @foreach (['all' => 'Semua', 'active' => 'Berjalan', 'overdue' => 'Terlambat', 'completed' => 'Selesai'] as $filter => $label)
                                <!-- [TOMBOL] Tab Filter {{ $label }} -->
                                <a
                                    class="filter-tab {{ $status === $filter ? 'is-active' : '' }}"
                                    href="{{ route('tasks.index', ['status' => $filter, 'q' => $search ?: null]) }}"
                                    @if ($status === $filter) aria-current="page" @endif
                                >{{ $label }}</a>
                            @endforeach
                        </nav>
                        <!-- [/NAV] Akhir Tab Filter -->

                        <!-- [DIV] DAFTAR KARTU TUGAS (task-list) -->
                        <div class="task-list">
                            @forelse ($tasks as $task)
                                @php($isOverdue = ! $task->is_completed && $task->deadline_at?->isPast())

                                <!-- [KARTU] SATU ITEM TUGAS (task-item) -->
                                <article
                                    class="task-item {{ $task->is_completed ? 'is-completed' : '' }} {{ $isOverdue ? 'is-overdue' : '' }}"
                                    data-ui-label="kartu-tugas"
                                >
                                    <!-- [TOMBOL] Checkbox Konfirmasi Selesai (PATCH /tasks/{task}/toggle) -->
                                    <form
                                        class="toggle-form"
                                        action="{{ route('tasks.toggle', $task) }}"
                                        method="POST"
                                        @if (! $task->is_completed) onsubmit="return confirm('Konfirmasi bahwa tugas ini sudah selesai?')" @endif
                                    >
                                        @csrf
                                        @method('PATCH')
                                        <button
                                            class="check-button {{ $task->is_completed ? 'is-checked' : '' }}"
                                            type="submit"
                                            aria-label="{{ $task->is_completed ? 'Batalkan tugas selesai' : 'Konfirmasi tugas selesai' }}: {{ $task->title }}"
                                            title="{{ $task->is_completed ? 'Tandai belum selesai' : 'Konfirmasi selesai' }}"
                                        >{{ $task->is_completed ? '✓' : '' }}</button>
                                    </form>

                                    <!-- [DIV] ISI TEKS TUGAS (Judul, Prioritas, Kategori, Catatan, Deadline) -->
                                    <div class="task-content">
                                        <h3>{{ $task->title }}</h3>

                                        <div class="task-meta">
                                            <span class="priority-badge priority-{{ $task->priority }}">
                                                Prioritas {{ ['low' => 'rendah', 'medium' => 'sedang', 'high' => 'tinggi'][$task->priority] }}
                                            </span>
                                            @if ($task->category)
                                                <span class="category-badge">{{ $task->category }}</span>
                                            @endif
                                        </div>

                                        @if ($task->description)
                                            <p>{{ $task->description }}</p>
                                        @endif

                                        @if ($task->deadline_at)
                                            <span class="due-date {{ $isOverdue ? 'is-overdue' : '' }}">
                                                <span aria-hidden="true">◷</span>
                                                Deadline {{ $task->deadline_at->format('d/m/Y H:i') }}
                                                @if ($isOverdue)
                                                    · TERLAMBAT
                                                @endif
                                            </span>
                                        @endif

                                        @if ($task->completed_at)
                                            <span class="completed-date">Dikonfirmasi selesai {{ $task->completed_at->format('d/m/Y H:i') }}</span>
                                        @endif
                                    </div>
                                    <!-- [/DIV] Akhir Isi Teks Tugas -->

                                    <!-- [DIV] GRUP TOMBOL AKSI TUGAS (Ubah & Hapus) -->
                                    <div class="task-actions">
                                        <!-- [TOMBOL] Ubah Tugas -->
                                        <a class="task-action-link edit-link" href="{{ route('tasks.edit', $task) }}" aria-label="Ubah {{ $task->title }}">
                                            <span aria-hidden="true">✎</span>
                                            <span>Ubah</span>
                                        </a>

                                        <!-- [TOMBOL] Hapus Tugas (DELETE /tasks/{task}) -->
                                        <form action="{{ route('tasks.destroy', $task) }}" method="POST" onsubmit="return confirm('Hapus tugas ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="task-action-link delete-link" type="submit" aria-label="Hapus {{ $task->title }}">
                                                <span aria-hidden="true">×</span>
                                                <span>Hapus</span>
                                            </button>
                                        </form>
                                    </div>
                                    <!-- [/DIV] Akhir Grup Tombol Aksi Tugas -->

                                </article>
                                <!-- [/KARTU] Akhir Satu Item Tugas -->
                            @empty
                                <!-- [DIV] TAMPILAN KOSONG (empty-state) -->
                                <div class="empty-state">
                                    <span class="empty-icon" aria-hidden="true">✦</span>
                                    @if ($search)
                                        <h3>Tugasnya belum ditemukan</h3>
                                        <p>Coba kata kunci lain, atau tambahkan tugas baru.</p>
                                    @elseif ($status === 'completed')
                                        <h3>Belum ada yang selesai</h3>
                                        <p>Tugas yang kamu selesaikan akan muncul di sini.</p>
                                    @elseif ($status === 'active')
                                        <h3>Semua tugas sudah beres!</h3>
                                        <p>Waktunya istirahat sejenak atau buat rencana baru.</p>
                                    @else
                                        <h3>Daftarmu masih kosong</h3>
                                        <p>Mulai dengan menambahkan satu tugas kecil di sebelah kiri.</p>
                                    @endif
                                </div>
                                <!-- [/DIV] Akhir Tampilan Kosong -->
                            @endforelse
                        </div>
                        <!-- [/DIV] Akhir Daftar Kartu Tugas -->

                    </div>
                    <!-- [/DIV] Akhir Panel Daftar Tugas -->

                </section>
                <!-- ==================== Akhir Area Kerja ==================== -->

            </main>

            <footer class="footer">Dibuat dengan niat baik dan satu langkah pada satu waktu.</footer>
        </div>
        <!-- [/DIV] Akhir Area Konten Kanan (app-main) -->

    </div>
    <!-- [/DIV] Akhir Pembungkus Utama (app-layout) -->

</body>
</html>
