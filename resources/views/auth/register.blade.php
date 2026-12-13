{{-- ==========================================================================
     HALAMAN: BUAT AKUN / REGISTER (Route: GET /register -> FirebaseSessionController@showRegister)
     Logika JS ada di: public/js/firebase-auth.js
     Tips Live Code: Tekan Ctrl+F lalu cari [BAGIAN], [DIV], atau [TOMBOL]
     ========================================================================== --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f3f5f4">
    <title>Buat akun - Olah Waktu</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>

    <!-- [DIV] PEMBUNGKUS HALAMAN REGISTER (page-shell login-page) -->
    <div class="page-shell login-page">

        <!-- ==================== [BAGIAN 1] TOPBAR REGISTER ==================== -->
        <header class="topbar">
            <!-- [TOMBOL] Logo Olah Waktu -->
            <a class="brand" href="{{ route('login') }}" aria-label="Olah Waktu">
                <img class="brand-logo" src="{{ asset('images/Telkom%20Schools%20%E2%80%94%20Logo.jpg') }}" alt="">
                <span>Olah Waktu</span>
            </a>
            <!-- [TOMBOL] Link Sudah Punya Akun? Masuk -->
            <a class="text-action" href="{{ route('login') }}">Sudah punya akun? Masuk</a>
        </header>
        <!-- ==================== Akhir Topbar Register ==================== -->

        <!-- ==================== [BAGIAN 2] KARTU FORM REGISTER ==================== -->
        <main class="login-main">
            <section class="login-card">

                <!-- [DIV] Judul Kartu Register -->
                <div class="login-heading">
                    <span class="login-icon" aria-hidden="true">+</span>
                    <p class="eyebrow">MULAI ATUR RENCANAMU</p>
                    <h1>Buat akun baru</h1>
                    <p>Daftar dengan email untuk menyimpan tugas-tugasmu secara pribadi.</p>
                </div>
                <!-- [/DIV] Akhir Judul Kartu Register -->

                <div id="auth-message" class="auth-message" role="status" aria-live="polite" hidden></div>

                <!-- [TOMBOL] Link Kembali ke Halaman Masuk (muncul setelah daftar sukses) -->
                <a id="register-success-link" class="register-success-link" href="{{ route('login') }}" hidden>
                    Kembali ke halaman masuk
                </a>

                <!-- [FORM] Pendaftaran Akun Baru -->
                <form id="register-form" class="task-form login-form">
                    <label for="name">Nama</label>
                    <input id="name" name="name" type="text" autocomplete="name" maxlength="100" placeholder="Nama kamu" required>

                    <label for="email">Email</label>
                    <input id="email" name="email" type="email" autocomplete="email" placeholder="nama@email.com" required>

                    <label for="password">Password</label>
                    <input id="password" name="password" type="password" autocomplete="new-password" minlength="6" placeholder="Minimal 6 karakter" required>

                    <label for="password_confirmation">Konfirmasi password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="6" placeholder="Ketik ulang password" required>

                    <!-- [TOMBOL] Submit Buat Akun -->
                    <button class="primary-button login-submit" type="submit">Buat akun</button>
                </form>

                <p class="login-privacy">
                    Setelah mendaftar, buka email verifikasi yang dikirim Firebase sebelum masuk.
                </p>
            </section>
        </main>
        <!-- ==================== Akhir Kartu Form Register ==================== -->

        <footer class="footer">Olah Waktu · Satu langkah pada satu waktu.</footer>
    </div>
    <!-- [/DIV] Akhir Pembungkus Halaman Register -->

    <script id="firebase-config" type="application/json">@json(config('firebase.web'))</script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelector('#firebase-auth-script').addEventListener('error', () => {
                const message = document.querySelector('#auth-message');
                message.textContent = 'Skrip Firebase gagal dimuat. Periksa koneksi internet atau blokir browser terhadap gstatic.com, lalu muat ulang halaman.';
                message.hidden = false;
                message.classList.add('is-error');
            });
        });
    </script>
    <script id="firebase-auth-script" type="module" src="{{ asset('js/firebase-auth.js') }}?v={{ filemtime(public_path('js/firebase-auth.js')) }}"></script>
</body>
</html>
