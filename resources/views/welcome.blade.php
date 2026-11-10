<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5f7f6">
    <title>Rencana - Daftar Tugas</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <div class="page-shell">
        <header class="topbar">
            <a class="brand" href="{{ route('tasks.index') }}" aria-label="Rencana, beranda">
                <span class="brand-mark" aria-hidden="true">r.</span>
                <span>rencana<span class="brand-period">.</span></span>
            </a>
            <span class="topbar-note">Satu langkah kecil setiap hari.</span>
        </header>

        <main>
            <section class="intro">
                <p class="eyebrow">RUANG FOKUS KAMU</p>
                <h1>Hari ini mau <span>menyelesaikan</span> apa?</h1>
                <p class="intro-copy">Tulis rencanamu, kerjakan satu per satu, dan rayakan progresmu.</p>
            </section>

            @if (session('success'))
                <div class="flash-message" role="status">{{ session('success') }}</div>
            @endif

            <section class="stats" aria-label="Ringkasan tugas">
                <article class="stat-card">
                    <span class="stat-label">Total tugas</span>
                    <strong class="stat-value">{{ $totalCount }}</strong>
                    <span class="stat-caption">semua yang sudah kamu catat</span>
                </article>
                <article class="stat-card">
                    <span class="stat-label">Selesai</span>
                    <strong class="stat-value">{{ $completedCount }}</strong>
                    <span class="stat-caption">langkah yang sudah dituntaskan</span>
                </article>
                <article class="stat-card progress-card">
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

            <section class="workspace">
                <div class="form-panel">
                    <div class="panel-heading">
                        <span class="heading-icon" aria-hidden="true">{{ $editTask ? '↗' : '+' }}</span>
                        <div>
                            <h2>{{ $editTask ? 'Ubah tugas' : 'Tugas baru' }}</h2>
                            <p>{{ $editTask ? 'Perbarui detail rencanamu.' : 'Apa yang ingin kamu kerjakan?' }}</p>
                        </div>
                    </div>

                    <form class="task-form" action="{{ $editTask ? route('tasks.update', $editTask) : route('tasks.store') }}" method="POST">
                        @csrf
                        @if ($editTask)
                            @method('PUT')
                        @endif

                        <label for="title">Nama tugas <span class="required-mark">*</span></label>
                        <input
                            id="title"
                            name="title"
                            type="text"
                            maxlength="120"
                            placeholder="Contoh: Belajar persiapan ujian"
                            value="{{ old('title', $editTask?->title) }}"
                            required
                            autofocus
                        >
                        @error('title') <p class="field-error">{{ $message }}</p> @enderror

                        <label for="description">Catatan <span class="optional-mark">(opsional)</span></label>
                        <textarea id="description" name="description" rows="3" maxlength="1000" placeholder="Tambahkan detail kecil agar lebih mudah dikerjakan...">{{ old('description', $editTask?->description) }}</textarea>
                        @error('description') <p class="field-error">{{ $message }}</p> @enderror

                        <label for="due_date">Batas waktu <span class="optional-mark">(opsional)</span></label>
                        <input id="due_date" name="due_date" type="date" value="{{ old('due_date', $editTask?->due_date?->format('Y-m-d')) }}">
                        @error('due_date') <p class="field-error">{{ $message }}</p> @enderror

                        <button class="primary-button" type="submit">
                            {{ $editTask ? 'Simpan perubahan' : 'Tambah ke daftar' }}
                            <span aria-hidden="true">→</span>
                        </button>
                        @if ($editTask)
                            <a class="cancel-link" href="{{ route('tasks.index', ['status' => $status, 'q' => $search ?: null]) }}">Batal mengubah</a>
                        @endif
                    </form>
                </div>

                <div class="list-panel">
                    <div class="list-heading">
                        <div>
                            <p class="eyebrow">DAFTAR HARI INI</p>
                            <h2>Daftar tugas <span class="task-count">{{ $tasks->count() }}</span></h2>
                        </div>
                        <form class="search-form" action="{{ route('tasks.index') }}" method="GET" role="search">
                            <input type="hidden" name="status" value="{{ $status }}">
                            <label class="sr-only" for="search">Cari tugas</label>
                            <input id="search" type="search" name="q" value="{{ $search }}" placeholder="Cari tugas...">
                            <button type="submit" aria-label="Cari">⌕</button>
                        </form>
                    </div>

                    <nav class="filter-tabs" aria-label="Filter tugas">
                        @foreach (['all' => 'Semua', 'active' => 'Berjalan', 'completed' => 'Selesai'] as $filter => $label)
                            <a
                                class="filter-tab {{ $status === $filter ? 'is-active' : '' }}"
                                href="{{ route('tasks.index', ['status' => $filter, 'q' => $search ?: null]) }}"
                                @if ($status === $filter) aria-current="page" @endif
                            >{{ $label }}</a>
                        @endforeach
                    </nav>

                    <div class="task-list">
                        @forelse ($tasks as $task)
                            <article class="task-item {{ $task->is_completed ? 'is-completed' : '' }}">
                                <form class="toggle-form" action="{{ route('tasks.toggle', $task) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button
                                        class="check-button {{ $task->is_completed ? 'is-checked' : '' }}"
                                        type="submit"
                                        aria-label="{{ $task->is_completed ? 'Tandai belum selesai' : 'Tandai selesai' }}: {{ $task->title }}"
                                        title="{{ $task->is_completed ? 'Tandai belum selesai' : 'Tandai selesai' }}"
                                    >{{ $task->is_completed ? '✓' : '' }}</button>
                                </form>
                                <div class="task-content">
                                    <h3>{{ $task->title }}</h3>
                                    @if ($task->description)
                                        <p>{{ $task->description }}</p>
                                    @endif
                                    @if ($task->due_date)
                                        <span class="due-date {{ ! $task->is_completed && $task->due_date->isPast() && ! $task->due_date->isToday() ? 'is-overdue' : '' }}">
                                            <span aria-hidden="true">◷</span>
                                            {{ $task->due_date->format('d/m/Y') }}
                                            @if (! $task->is_completed && $task->due_date->isPast() && ! $task->due_date->isToday())
                                                · Terlewat
                                            @endif
                                        </span>
                                    @endif
                                </div>
                                <div class="task-actions">
                                    <a class="icon-button" href="{{ route('tasks.index', ['edit' => $task->id, 'status' => $status, 'q' => $search ?: null]) }}" aria-label="Ubah {{ $task->title }}" title="Ubah tugas">✎</a>
                                    <form action="{{ route('tasks.destroy', $task) }}" method="POST" onsubmit="return confirm('Hapus tugas ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="icon-button delete-button" type="submit" aria-label="Hapus {{ $task->title }}" title="Hapus tugas">×</button>
                                    </form>
                                </div>
                            </article>
                        @empty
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
                        @endforelse
                    </div>
                </div>
            </section>
        </main>

        <footer class="footer">Dibuat dengan niat baik dan satu langkah pada satu waktu.</footer>
    </div>
</body>
</html>
