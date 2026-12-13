/*
|--------------------------------------------------------------------------
| SMART DEADLINE PICKER (TERKUNCI MENGIKUTI WAKTU LOKAL LAPTOP/DEVICE)
|--------------------------------------------------------------------------
| Aturan kunci dinamis berdasarkan new Date() dari perangkat pengguna:
| 1. Tanggal < hari ini                         -> terkunci (input date min = hari ini)
| 2. Tanggal == hari ini                        -> jam < jam sekarang terkunci (disabled)
| 3. Tanggal == hari ini & jam == jam sekarang  -> menit < menit sekarang terkunci (disabled)
| 4. Tanggal == hari ini & jam >= jam + 1       -> menit bebas (00..59 terbuka semua)
| 5. Tanggal >= besok (+1 hari)                 -> jam (00..23) & menit (00..59) bebas semua
| Nilai akhir digabung ke <input type="hidden" id="deadline_at" name="deadline_at">
| dalam format YYYY-MM-DDTHH:mm agar langsung terbaca oleh TaskController.
*/
document.addEventListener('DOMContentLoaded', () => {
    const pickers = document.querySelectorAll('[data-deadline-picker]');
    if (pickers.length === 0) {
        return;
    }

    const pad = (n) => String(n).padStart(2, '0');

    const getDeviceNow = () => {
        const now = new Date();
        return {
            dateStr: `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`,
            hour: now.getHours(),
            minute: now.getMinutes(),
        };
    };

    pickers.forEach((picker) => {
        const hiddenInput = picker.parentElement?.querySelector('#deadline_at')
            || document.getElementById('deadline_at');
        const dateInput = picker.querySelector('[data-deadline-date]');
        const hourSelect = picker.querySelector('[data-deadline-hour]');
        const minuteSelect = picker.querySelector('[data-deadline-minute]');
        const clearBtn = picker.querySelector('[data-deadline-clear]');
        const hintEl = picker.querySelector('[data-deadline-hint]');

        if (!hiddenInput || !dateInput || !hourSelect || !minuteSelect) {
            return;
        }

        // Mode edit tugas lama yang sudah terlambat: tetap tampilkan nilai lama,
        // tetapi begitu user mengubah tanggal/jamnya, kunci waktu perangkat langsung aktif.
        let lockPast = picker.dataset.lockPast !== '0';

        const syncHiddenValue = () => {
            const d = dateInput.value;
            const h = hourSelect.value;
            const m = minuteSelect.value;

            if (!d) {
                hiddenInput.value = '';
                if (clearBtn) {
                    clearBtn.hidden = true;
                }
                return;
            }

            const finalH = h || '00';
            const finalM = m || '00';
            hiddenInput.value = `${d}T${finalH}:${finalM}`;

            if (clearBtn) {
                clearBtn.hidden = false;
            }
        };

        const applyLocks = (autoSnapIfInvalid = true) => {
            const now = getDeviceNow();

            if (lockPast) {
                dateInput.min = now.dateStr;
            }

            const selectedDate = dateInput.value;

            if (!selectedDate) {
                hourSelect.disabled = true;
                minuteSelect.disabled = true;
                hourSelect.value = '';
                minuteSelect.value = '';
                if (hintEl) {
                    hintEl.textContent = `Waktu perangkat: ${pad(now.hour)}:${pad(now.minute)}. Pilih tanggal terlebih dulu.`;
                }
                syncHiddenValue();
                return;
            }

            // Jika user mengetik tanggal sebelum hari ini saat lockPast aktif -> geser ke hari ini
            if (lockPast && selectedDate < now.dateStr) {
                dateInput.value = now.dateStr;
            }

            const effectiveDate = dateInput.value;
            const isToday = effectiveDate === now.dateStr;

            hourSelect.disabled = false;
            minuteSelect.disabled = false;

            // 1. Kunci opsi JAM jika tanggal = hari ini; buka bebas jika >= besok (+1 hari)
            Array.from(hourSelect.options).forEach((opt) => {
                if (opt.value === '') {
                    opt.disabled = true;
                    return;
                }
                const hVal = Number(opt.value);
                opt.disabled = lockPast && isToday && hVal < now.hour;
            });

            // Jika jam belum dipilih atau jadi terkunci (karena pindah ke hari ini / jam berganti)
            const currentHourNum = hourSelect.value === '' ? -1 : Number(hourSelect.value);
            if (autoSnapIfInvalid && (currentHourNum < 0 || (lockPast && isToday && currentHourNum < now.hour))) {
                hourSelect.value = isToday ? pad(now.hour) : '09';
            }

            const selectedHourNum = Number(hourSelect.value || 0);
            const isCurrentHourToday = lockPast && isToday && selectedHourNum === now.hour;

            // 2. Kunci opsi MENIT hanya jika tanggal = hari ini DAN jam = jam sekarang;
            //    Jika jam >= jam sekarang + 1 ATAU tanggal >= besok -> menit 00..59 bebas!
            Array.from(minuteSelect.options).forEach((opt) => {
                if (opt.value === '') {
                    opt.disabled = true;
                    return;
                }
                const mVal = Number(opt.value);
                opt.disabled = isCurrentHourToday && mVal < now.minute;
            });

            const currentMinuteNum = minuteSelect.value === '' ? -1 : Number(minuteSelect.value);
            if (autoSnapIfInvalid && (currentMinuteNum < 0 || (isCurrentHourToday && currentMinuteNum < now.minute))) {
                minuteSelect.value = isCurrentHourToday ? pad(now.minute) : '00';
            }

            if (hintEl) {
                if (!lockPast) {
                    hintEl.textContent = 'Menampilkan deadline lama. Ubah tanggal/jam jika ingin menjadwalkan ulang ke waktu sekarang ke depan.';
                } else if (isCurrentHourToday) {
                    hintEl.textContent = `Hari ini (jam perangkat ${pad(now.hour)}:${pad(now.minute)}) — jam & menit sebelumnya terkunci.`;
                } else if (isToday) {
                    hintEl.textContent = `Hari ini jam ${hourSelect.value}:xx — menit bebas dipilih (00–59).`;
                } else {
                    hintEl.textContent = 'Tanggal mendatang — jam (00–23) & menit (00–59) bebas dipilih.';
                }
            }

            syncHiddenValue();
        };

        dateInput.addEventListener('change', () => {
            lockPast = true;
            applyLocks(true);
        });

        dateInput.addEventListener('focus', () => {
            if (lockPast) {
                dateInput.min = getDeviceNow().dateStr;
            }
        });

        hourSelect.addEventListener('change', () => {
            lockPast = true;
            applyLocks(true);
        });

        minuteSelect.addEventListener('change', () => {
            lockPast = true;
            applyLocks(true);
        });

        if (clearBtn) {
            clearBtn.addEventListener('click', () => {
                lockPast = true;
                dateInput.value = '';
                hourSelect.value = '';
                minuteSelect.value = '';
                applyLocks(true);
            });
        }

        // Sinkronkan sebelum form dikirim (antisipasi kalau user diam beberapa menit sebelum klik Submit)
        const form = picker.closest('form');
        if (form) {
            form.addEventListener('submit', () => {
                if (dateInput.value) {
                    applyLocks(true);
                }
            });
        }

        // Inisialisasi awal & perbarui otomatis setiap 10 detik mengikuti jam laptop/device
        applyLocks(lockPast);
        window.setInterval(() => {
            if (lockPast) {
                applyLocks(true);
            }
        }, 10000);
    });
});
