/*
|--------------------------------------------------------------------------
| SINKRONISASI NOTIFIKASI LIVE (BADGE LONCENG NAVBAR + STRIP RINGKAS HOME)
|--------------------------------------------------------------------------
| - Memeriksa GET /reminders/recent tiap 15 detik secara otomatis.
| - Mengupdate angka badge pada ikon lonceng Notifikasi di sidebar secara live.
| - Menampilkan strip notifikasi ringkas di Home saat ada email baru masuk.
| - Menangani tombol salin alamat pengirim (untukpsanmail@gmail.com).
*/
document.addEventListener('DOMContentLoaded', () => {
    const navLink = document.querySelector('[data-notif-nav]');
    const badge = document.querySelector('[data-notif-badge]');
    const compactNotice = document.getElementById('email-reminder-notice');
    const storageKey = 'olahWaktuDismissedReminderLogId';

    const getDismissedId = () => {
        try {
            return Number(window.localStorage.getItem(storageKey) || 0);
        } catch {
            return 0;
        }
    };

    const setDismissedId = (id) => {
        try {
            window.localStorage.setItem(storageKey, String(id));
        } catch {
            // Abaikan jika localStorage dibatasi browser
        }
    };

    // Tombol salin alamat pengirim (dipakai di halaman Notifikasi / Home)
    document.querySelectorAll('[data-copy-sender]').forEach((button) => {
        button.addEventListener('click', async () => {
            const sender = button.dataset.sender
                || compactNotice?.dataset.sender
                || 'untukpsanmail@gmail.com';
            const originalText = button.textContent;

            try {
                await navigator.clipboard.writeText(sender);
                button.textContent = '✓ Alamat tersalin';
            } catch {
                button.textContent = sender;
            }

            window.setTimeout(() => {
                button.textContent = originalText;
            }, 2200);
        });
    });

    let latestUnreadId = Number(compactNotice?.dataset.latestId || 0);

    if (compactNotice) {
        const dismissButton = compactNotice.querySelector('[data-dismiss-notice]');
        if (dismissButton) {
            dismissButton.addEventListener('click', () => {
                if (latestUnreadId > 0) {
                    setDismissedId(latestUnreadId);
                }
                compactNotice.hidden = true;
            });
        }

        if (latestUnreadId <= 0 || latestUnreadId <= getDismissedId()) {
            compactNotice.hidden = true;
        }
    }

    const updateBadge = (count) => {
        if (!badge) {
            return;
        }

        const safeCount = Math.max(0, Number(count || 0));
        badge.textContent = safeCount > 99 ? '99+' : String(safeCount);
        badge.setAttribute('aria-label', `${safeCount} notifikasi belum dibaca`);
        badge.hidden = safeCount <= 0;
    };

    const updateCompactNotice = (count, latestUnread) => {
        if (!compactNotice) {
            return;
        }

        const safeCount = Math.max(0, Number(count || 0));
        const newestId = Number(latestUnread?.id || 0);

        if (safeCount <= 0 || newestId <= 0) {
            latestUnreadId = 0;
            compactNotice.dataset.latestId = '0';
            compactNotice.hidden = true;
            return;
        }

        const headline = compactNotice.querySelector('[data-compact-headline]');
        const sub = compactNotice.querySelector('[data-compact-sub]');

        if (headline) {
            headline.textContent = '';
            headline.append('Ada ');
            const strong = document.createElement('strong');
            strong.textContent = String(safeCount);
            headline.appendChild(strong);
            headline.append(' notifikasi email pengingat baru — cek Gmail kamu.');
        }

        if (sub && latestUnread) {
            sub.textContent = `Terbaru: "${latestUnread.title}" (${latestUnread.sent_at_label}) · Lihat panduan agar tidak masuk Spam di halaman Notifikasi.`;
        }

        const isBrandNew = newestId > latestUnreadId;
        latestUnreadId = newestId;
        compactNotice.dataset.latestId = String(newestId);

        if (newestId > getDismissedId()) {
            compactNotice.hidden = false;
            if (isBrandNew) {
                compactNotice.classList.remove('is-fresh');
                void compactNotice.offsetWidth;
                compactNotice.classList.add('is-fresh');
            }
        }
    };

    const endpoint = navLink?.dataset.endpoint;
    if (!endpoint) {
        return;
    }

    const poll = async () => {
        if (document.hidden) {
            return;
        }

        try {
            const response = await fetch(endpoint, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                return;
            }

            const payload = await response.json();
            updateBadge(payload.unread_count);
            updateCompactNotice(payload.unread_count, payload.latest_unread);
        } catch {
            // Abaikan error jaringan sementara
        }
    };

    window.setInterval(poll, 15000);
});
