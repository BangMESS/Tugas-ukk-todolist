<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f3f5f4">
    <title>Tugas Selesai - Olah Waktu</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>
    <main class="error-page">
        <section class="error-card" aria-labelledby="completed-title">
            <a class="brand error-brand" href="{{ route('tasks.index') }}" aria-label="Olah Waktu">
                <img class="brand-logo" src="{{ asset('images/Telkom%20Schools%20%E2%80%94%20Logo.jpg') }}" alt="Logo Telkom Schools">
                <span>Olah Waktu</span>
            </a>

            <p class="error-code" style="color: #21865f;">KONFIRMASI EMAIL · TUGAS SELESAI</p>
            <h1 id="completed-title">{{ $alreadyCompleted ? 'Tugas sudah selesai sebelumnya' : 'Tugas ditandai selesai!' }}</h1>
            <p class="error-description">
                <strong>{{ $task->title }}</strong> telah tercatat selesai di Olah Waktu.
                @if ($task->completed_at)
                    <br>Selesai pada {{ $task->completed_at->timezone(config('app.timezone', 'Asia/Jakarta'))->format('d/m/Y, H:i') }} WIB.
                @endif
            </p>
            <a class="primary-button error-home-link" href="{{ route('tasks.index') }}">Buka Olah Waktu <span aria-hidden="true">→</span></a>
        </section>
    </main>
</body>
</html>
