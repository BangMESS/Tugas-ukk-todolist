<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f3f5f4">
    <title>404 - Halaman tidak ditemukan | Olah Waktu</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>
    <main class="error-page">
        <section class="error-card" aria-labelledby="error-title">
            <a class="brand error-brand" href="{{ route('login') }}" aria-label="Olah Waktu">
                <img class="brand-logo" src="{{ asset('images/Telkom%20Schools%20%E2%80%94%20Logo.jpg') }}" alt="Logo Telkom Schools">
                <span>Olah Waktu</span>
            </a>

            <p class="error-code">ERROR 404 · NOT FOUND</p>
            <h1 id="error-title">Halaman tidak ditemukan</h1>
            <p class="error-description">Path yang kamu buka tidak ditemukan atau mungkin sudah dipindahkan.</p>
            <a class="primary-button error-home-link" href="{{ route('login') }}">Kembali ke halaman masuk <span aria-hidden="true">→</span></a>
        </section>
    </main>
</body>
</html>
