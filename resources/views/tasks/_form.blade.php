{{-- ==========================================================================
     PARTIAL: FORM TAMBAH & UBAH TUGAS
     Dipakai di: welcome.blade.php ($task = null) & tasks/edit.blade.php ($task = $task)
     ========================================================================== --}}
<form class="task-form" action="{{ $task ? route('tasks.update', $task) : route('tasks.store') }}" method="POST" data-ui-label="form-tugas">
    @csrf
    @if ($task)
        {{-- Method Spoofing: HTML form hanya mendukung GET/POST, Laravel ubah ke PUT --}}
        @method('PUT')
    @endif

    <!-- [INPUT] Nama Tugas (Wajib diisi) -->
    <label for="title">Nama tugas <span class="required-mark">*</span></label>
    <input
        id="title"
        name="title"
        type="text"
        maxlength="120"
        placeholder="Contoh: Belajar persiapan ujian"
        value="{{ old('title', $task?->title) }}"
        required
        autofocus
    >
    @error('title') <p class="field-error">{{ $message }}</p> @enderror

    <!-- [INPUT] Catatan / Deskripsi (Opsional) -->
    <label for="description">Catatan <span class="optional-mark">(opsional)</span></label>
    <textarea id="description" name="description" rows="3" maxlength="1000" placeholder="Tambahkan detail kecil agar lebih mudah dikerjakan...">{{ old('description', $task?->description) }}</textarea>
    @error('description') <p class="field-error">{{ $message }}</p> @enderror

    <!-- [INPUT] Deadline Tanggal, Jam, & Menit (Terkunci mengikuti waktu perangkat saat ini) -->
    @php
        $timezone = config('app.timezone', 'Asia/Jakarta');
        $nowLocal = now()->timezone($timezone);
        $minDateNow = $nowLocal->format('Y-m-d');
        $existingDeadlineValue = old('deadline_at', $task?->deadline_at?->format('Y-m-d\TH:i'));
        $isExistingPast = $task && $existingDeadlineValue && $existingDeadlineValue < $nowLocal->format('Y-m-d\TH:i');
        $selectedDate = $existingDeadlineValue && str_contains($existingDeadlineValue, 'T') ? explode('T', $existingDeadlineValue)[0] : '';
        $selectedTimeParts = $existingDeadlineValue && str_contains($existingDeadlineValue, 'T') ? explode(':', explode('T', $existingDeadlineValue)[1]) : ['', ''];
        $selectedHour = $selectedTimeParts[0] ?? '';
        $selectedMinute = $selectedTimeParts[1] ?? '';
    @endphp
    <label for="deadline_date">Deadline tanggal &amp; jam <span class="optional-mark">(opsional)</span></label>
    <input
        id="deadline_at"
        name="deadline_at"
        type="hidden"
        value="{{ $existingDeadlineValue }}"
    >
    <div
        class="deadline-picker"
        data-deadline-picker
        data-lock-past="{{ $isExistingPast ? '0' : '1' }}"
        data-existing-value="{{ $existingDeadlineValue }}"
    >
        <div class="deadline-picker-grid">
            <div class="deadline-field deadline-field-date">
                <span class="deadline-sublabel">Tanggal</span>
                <input
                    id="deadline_date"
                    type="date"
                    value="{{ $selectedDate }}"
                    @if (! $isExistingPast) min="{{ $minDateNow }}" @endif
                    aria-label="Tanggal deadline"
                    data-deadline-date
                >
            </div>

            <div class="deadline-field">
                <span class="deadline-sublabel">Jam</span>
                <select id="deadline_hour" aria-label="Jam deadline" data-deadline-hour @disabled($selectedDate === '')>
                    <option value="">--</option>
                    @for ($h = 0; $h < 24; $h++)
                        @php($hh = str_pad((string) $h, 2, '0', STR_PAD_LEFT))
                        <option value="{{ $hh }}" @selected($selectedHour === $hh)>{{ $hh }}</option>
                    @endfor
                </select>
            </div>

            <div class="deadline-field">
                <span class="deadline-sublabel">Menit</span>
                <select id="deadline_minute" aria-label="Menit deadline" data-deadline-minute @disabled($selectedDate === '')>
                    <option value="">--</option>
                    @for ($m = 0; $m < 60; $m++)
                        @php($mm = str_pad((string) $m, 2, '0', STR_PAD_LEFT))
                        <option value="{{ $mm }}" @selected($selectedMinute === $mm)>{{ $mm }}</option>
                    @endfor
                </select>
            </div>
        </div>

        <div class="deadline-picker-footer">
            <p class="field-hint" data-deadline-hint>
                Mengikuti jam perangkat: hari/jam/menit yang sudah lewat terkunci otomatis.
            </p>
            <button
                type="button"
                class="deadline-clear-btn"
                data-deadline-clear
                @if ($selectedDate === '') hidden @endif
            >
                Hapus deadline
            </button>
        </div>
    </div>
    @error('deadline_at') <p class="field-error">{{ $message }}</p> @enderror

    <!-- [INPUT] Kategori Tugas (Opsional) -->
    <label for="category">Kategori <span class="optional-mark">(opsional)</span></label>
    <input id="category" name="category" type="text" maxlength="60" placeholder="Contoh: Sekolah, Pribadi" value="{{ old('category', $task?->category) }}">
    @error('category') <p class="field-error">{{ $message }}</p> @enderror

    <!-- [INPUT] Prioritas (low / medium / high) -->
    <label for="priority">Prioritas</label>
    <select id="priority" name="priority" required>
        @foreach (['low' => 'Rendah', 'medium' => 'Sedang', 'high' => 'Tinggi'] as $value => $label)
            <option value="{{ $value }}" @selected(old('priority', $task?->priority ?? 'medium') === $value)>{{ $label }}</option>
        @endforeach
    </select>
    @error('priority') <p class="field-error">{{ $message }}</p> @enderror

    <!-- [DIV] GRUP TOMBOL SUBMIT & BATAL (form-actions) -->
    <div class="form-actions">
        <!-- [TOMBOL] Submit Form Tugas -->
        <button class="primary-button" type="submit">
            {{ $task ? 'Simpan perubahan' : 'Tambah ke daftar' }}
            <span aria-hidden="true">→</span>
        </button>

        @if ($task)
            <!-- [TOMBOL] Batal dan Kembali ke Home (khusus mode Edit) -->
            <a class="cancel-link" href="{{ route('tasks.index') }}">Batal dan kembali</a>
        @endif
    </div>
    <!-- [/DIV] Akhir Grup Tombol Form -->
</form>
