{{-- ==========================================================================
     HALAMAN: MASUK / LOGIN (Route: GET /login -> FirebaseSessionController@showLogin)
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
    <title>Masuk - Olah Waktu</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>

    <!-- [DIV] PEMBUNGKUS HALAMAN LOGIN (page-shell login-page) -->
    <div class="page-shell login-page">

        <!-- ==================== [BAGIAN 1] TOPBAR LOGIN ==================== -->
        <header class="topbar">
            <!-- [TOMBOL] Logo Olah Waktu -->
            <a class="brand" href="{{ route('login') }}" aria-label="Olah Waktu">
                <img class="brand-logo" src="{{ asset('images/Telkom%20Schools%20%E2%80%94%20Logo.jpg') }}" alt="">
                <span>Olah Waktu</span>
            </a>
            <span class="topbar-note">Jadwalmu, tersimpan untuk akunmu.</span>
        </header>
        <!-- ==================== Akhir Topbar Login ==================== -->

        <!-- ==================== [BAGIAN 2] KARTU FORM LOGIN ==================== -->
        <main class="login-main">
            <section class="login-card">

                <!-- [DIV] Judul Kartu Login -->
                <div class="login-heading">
                    <span class="login-icon" aria-hidden="true">✓</span>
                    <p class="eyebrow">RUANG FOKUS KAMU</p>
                    <h1>Selamat datang</h1>
                    <p>Masuk untuk membuka daftar tugas milikmu.</p>
                </div>
                <!-- [/DIV] Akhir Judul Kartu Login -->

                {{-- Kotak pesan error/sukses (diisi otomatis oleh public/js/firebase-auth.js) --}}
                <div id="auth-message" class="auth-message" role="status" aria-live="polite" hidden></div>

                <!-- [TOMBOL] Login dengan Akun Google -->
                <button id="google-login" class="google-button" type="button">
                    <span class="google-g" aria-hidden="true">G</span>
                    Lanjutkan dengan Google
                </button>

                <div class="login-divider"><span>atau dengan email</span></div>

                <!-- [FORM] Login dengan Email & Password -->
                <form id="email-login-form" class="task-form login-form">
                    <label for="email">Email</label>
                    <input id="email" name="email" type="email" autocomplete="email" placeholder="nama@email.com" required>

                    <label for="password">Password</label>
                    <input id="password" name="password" type="password" autocomplete="current-password" minlength="6" placeholder="Minimal 6 karakter" required>

                    <!-- [TOMBOL] Submit Masuk -->
                    <button id="email-login" class="primary-button login-submit" type="submit">Masuk</button>
                </form>

                <!-- [DIV] TAUTAN SEKUNDER (Buat Akun & Lupa Password) -->
                <div class="login-secondary-actions">
                    <!-- [TOMBOL] Link Buat Akun Baru -->
                    <a class="text-action" href="{{ route('register') }}">Buat akun baru</a>
                    <!-- [TOMBOL] Reset / Lupa Password -->
                    <button id="reset-password" class="text-action" type="button">Lupa password?</button>
                </div>
                <!-- [/DIV] Akhir Tautan Sekunder -->

                <p class="login-privacy">
                    Daftar tugas hanya dapat dilihat oleh akun yang membuatnya.
                    Untuk daftar tugas lama, masuk dengan akun Firebase yang kamu pilih sebagai pemilik.
                </p>
            </section>
        </main>
        <!-- ==================== Akhir Kartu Form Login ==================== -->

        <footer class="footer">Olah Waktu · Satu langkah pada satu waktu.</footer>
    </div>
    <!-- [/DIV] Akhir Pembungkus Halaman Login -->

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
