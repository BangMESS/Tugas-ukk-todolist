{{-- ==========================================================================
     HALAMAN: UBAH TUGAS (Route: GET /tasks/{task}/edit -> TaskController@edit)
     Tips Live Code: Tekan Ctrl+F lalu cari [BAGIAN], [DIV], atau [TOMBOL]
     ========================================================================== --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f3f5f4">
    <title>Ubah tugas - Olah Waktu</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>

    <!-- [DIV] PEMBUNGKUS UTAMA HALAMAN (app-layout) -->
    <div class="app-layout">

        {{-- Sidebar Navigasi (file: resources/views/partials/app-sidebar.blade.php) --}}
        @include('partials.app-sidebar')

        <!-- [MAIN] AREA KONTEN KANAN (app-main) -->
        <main class="app-main">

            <!-- ==================== [BAGIAN 1] HEADER ATAS (app-topbar) ==================== -->
            <header class="app-topbar">
                <div>
                    <span class="topbar-eyebrow">PENGELOLAAN TUGAS</span>
                    <h1>Ubah tugas</h1>
                </div>

                <!-- [TOMBOL] Kembali ke Home -->
                <a class="back-link" href="{{ route('tasks.index') }}">
                    <span aria-hidden="true">←</span>
                    Kembali ke Home
                </a>
            </header>
            <!-- ==================== Akhir Header Atas ==================== -->

            <!-- [DIV] PEMBUNGKUS KONTEN EDIT (edit-main) -->
            <div class="edit-main">

                <!-- ==================== [BAGIAN 2] JUDUL HALAMAN EDIT ==================== -->
                <section class="edit-intro">
                    <p class="eyebrow">PERBARUI RENCANAMU</p>
                    <h1>Ubah <span>detail tugas</span></h1>
                    <p>Periksa kembali informasinya, lalu simpan perubahan.</p>
                </section>
                <!-- ==================== Akhir Judul Edit ==================== -->

                @if ($errors->any())
                    <div class="validation-summary" role="alert">
                        <strong>Perubahan belum disimpan.</strong>
                        <span>Periksa kembali kolom yang ditandai di bawah.</span>
                    </div>
                @endif

                <!-- ==================== [BAGIAN 3] LAYOUT EDIT (Info Kiri + Form Kanan) ==================== -->
                <div class="edit-layout">

                    <!-- [ASIDE] PANEL KIRI: RINGKASAN TUGAS YANG SEDANG DIEDIT -->
                    <aside class="edit-context">
                        <div class="context-icon" aria-hidden="true">✎</div>
                        <p class="eyebrow">SEDANG DIEDIT</p>
                        <h2>{{ $task->title }}</h2>
                        <p class="context-copy">Perubahan hanya akan diterapkan setelah kamu menekan tombol simpan.</p>

                        <div class="context-divider"></div>

                        <span class="context-label">STATUS SAAT INI</span>
                        <span class="status-pill {{ $task->is_completed ? 'status-done' : 'status-active' }}">
                            {{ $task->is_completed ? 'Selesai' : 'Belum selesai' }}
                        </span>

                        @if ($task->deadline_at)
                            <span class="context-label context-deadline-label">DEADLINE SAAT INI</span>
                            <span class="context-deadline">{{ $task->deadline_at->format('d/m/Y') }}</span>
                            <span class="context-time">{{ $task->deadline_at->format('H:i') }} WIB</span>
                        @endif
                    </aside>
                    <!-- [/ASIDE] Akhir Ringkasan Tugas -->

                    <!-- [SECTION] PANEL KANAN: FORM UBAH TUGAS -->
                    <section class="form-panel edit-form-panel" aria-labelledby="edit-form-title">
                        <div class="panel-heading">
                            <span class="heading-icon" aria-hidden="true">↗</span>
                            <div>
                                <h2 id="edit-form-title">Informasi tugas</h2>
                                <p>Perbarui kolom yang ingin kamu ubah.</p>
                            </div>
                        </div>

                        {{-- Isi form & [TOMBOL] Simpan perubahan / Batal ada di: resources/views/tasks/_form.blade.php --}}
                        @include('tasks._form', ['task' => $task])
                    </section>
                    <!-- [/SECTION] Akhir Form Ubah Tugas -->

                </div>
                <!-- ==================== Akhir Layout Edit ==================== -->

            </div>
            <!-- [/DIV] Akhir Pembungkus Konten Edit -->

            <footer class="footer">Pastikan perubahan sudah sesuai sebelum disimpan.</footer>
        </main>
        <!-- [/MAIN] Akhir Area Konten Kanan -->

    </div>
    <!-- [/DIV] Akhir Pembungkus Utama -->

</body>
</html>
