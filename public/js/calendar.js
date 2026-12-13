/* ==========================================================================
   LOGIKA KALENDER INTERAKTIF (public/js/calendar.js)
   Dipakai di: resources/views/calendar/index.blade.php
   Alur kerja:
   1. Baca data JSON tugas & libur dari tag <script>
   2. Kelompokkan tugas per tanggal ke dalam Map (pencarian O(1))
   3. renderCalendar()    -> gambar sel tanggal + warna status + event klik
   4. renderSelectedDay() -> gambar kartu tugas pada tanggal yang sedang dipilih
   5. Event tombol        -> Prev (‹), Next (›), dan Hari ini
   ========================================================================== */

// [1] AMBIL DATA & ELEMEN DOM
const tasks = JSON.parse(document.querySelector('#calendar-tasks').textContent);
const holidays = JSON.parse(document.querySelector('#calendar-holidays').textContent);
const grid = document.querySelector('#calendar-grid');
const monthTitle = document.querySelector('#calendar-month-title');
const selectedTitle = document.querySelector('#selected-date-title');
const selectedHoliday = document.querySelector('#selected-holiday');
const selectedTasks = document.querySelector('#selected-day-tasks');

// [2] STATE KALENDER (bulan yang ditampilkan & tanggal yang sedang dipilih)
const today = new Date();
const todayKey = toDateKey(today);
let displayedMonth = new Date(today.getFullYear(), today.getMonth(), 1);
let selectedDate = todayKey;

// Formatter bahasa Indonesia
const monthFormatter = new Intl.DateTimeFormat('id-ID', { month: 'long', year: 'numeric' });
const dateFormatter = new Intl.DateTimeFormat('id-ID', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
});
const timeFormatter = new Intl.DateTimeFormat('id-ID', {
    hour: '2-digit',
    minute: '2-digit',
    hour12: false,
});

// Helper ubah objek Date -> string 'YYYY-MM-DD'
function toDateKey(date) {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
}

// [3] KELOMPOKKAN TUGAS PER TANGGAL KE MAP (O(1) lookup, immutable spread)
function createTaskGroups() {
    return tasks.reduce((groups, task) => {
        groups.set(task.date, [...(groups.get(task.date) ?? []), task]);
        return groups;
    }, new Map());
}

const tasksByDate = createTaskGroups();

// [4] TENTUKAN WARNA STATUS HARI: terlambat -> semua selesai -> sebagian selesai -> libur
function getDayState(dateKey, dayTasks) {
    const holidayName = holidays[dateKey] ?? '';

    if (dayTasks.length === 0) {
        return { className: holidayName ? 'is-holiday' : '', holidayName, allCompleted: false };
    }

    const hasOverdueTask = dayTasks.some((task) => !task.isCompleted && new Date(task.deadline) < new Date());
    const completedCount = dayTasks.filter((task) => task.isCompleted).length;

    if (hasOverdueTask) {
        return { className: 'is-overdue-day', holidayName, allCompleted: false };
    }

    if (completedCount === dayTasks.length) {
        return { className: 'is-fully-completed', holidayName, allCompleted: true };
    }

    if (completedCount > 0) {
        return { className: 'is-partially-completed', holidayName, allCompleted: false };
    }

    return { className: holidayName ? 'is-holiday' : '', holidayName, allCompleted: false };
}

// [5] RENDER GRID TANGGAL BULANAN (pakai createElement + textContent agar aman dari XSS)
function renderCalendar() {
    grid.querySelectorAll('.calendar-day-cell').forEach((cell) => cell.remove());
    monthTitle.textContent = monthFormatter.format(displayedMonth);

    const year = displayedMonth.getFullYear();
    const month = displayedMonth.getMonth();
    const firstWeekday = (new Date(year, month, 1).getDay() + 6) % 7; // Senin = 0, Minggu = 6
    const daysInMonth = new Date(year, month + 1, 0).getDate();
    const daysInPreviousMonth = new Date(year, month, 0).getDate();
    const totalCells = Math.ceil((firstWeekday + daysInMonth) / 7) * 7;

    for (let index = 0; index < totalCells; index += 1) {
        const dayNumber = index - firstWeekday + 1;
        const isCurrentMonth = dayNumber > 0 && dayNumber <= daysInMonth;
        const actualDay = dayNumber < 1
            ? daysInPreviousMonth + dayNumber
            : dayNumber > daysInMonth
                ? dayNumber - daysInMonth
                : dayNumber;
        const dayDate = new Date(year, month + (dayNumber < 1 ? -1 : dayNumber > daysInMonth ? 1 : 0), actualDay);
        const dateKey = toDateKey(dayDate);
        const dayTasks = tasksByDate.get(dateKey) ?? [];
        const state = getDayState(dateKey, dayTasks);
        const cell = document.createElement('button');

        cell.type = 'button';
        cell.className = `calendar-day-cell ${isCurrentMonth ? '' : 'is-outside-month'} ${state.className} ${dateKey === todayKey ? 'is-today' : ''} ${dateKey === selectedDate ? 'is-selected' : ''}`.trim();
        cell.setAttribute('role', 'gridcell');
        cell.setAttribute('aria-label', `${dateFormatter.format(dayDate)}${dayTasks.length ? `, ${dayTasks.length} tugas` : ''}${state.holidayName ? `, ${state.holidayName}` : ''}${state.allCompleted ? ', semua tugas selesai' : ''}`);
        cell.setAttribute('aria-pressed', String(dateKey === selectedDate));

        const number = document.createElement('span');
        number.className = 'calendar-day-number';
        number.textContent = String(actualDay);
        cell.append(number);

        if (dayTasks.length > 0) {
            const marker = document.createElement('span');
            marker.className = 'calendar-day-marker';
            marker.setAttribute('aria-hidden', 'true');
            marker.textContent = state.allCompleted ? '✓' : String(dayTasks.length);
            cell.append(marker);
        } else if (state.holidayName) {
            const marker = document.createElement('span');
            marker.className = 'calendar-holiday-marker';
            marker.setAttribute('aria-hidden', 'true');
            marker.textContent = '•';
            cell.append(marker);
        }

        // State Management: ubah state selectedDate/displayedMonth -> render() ulang
        cell.addEventListener('click', () => {
            selectedDate = dateKey;
            if (!isCurrentMonth) {
                displayedMonth = new Date(dayDate.getFullYear(), dayDate.getMonth(), 1);
            }
            renderCalendar();
            renderSelectedDay();
        });

        grid.append(cell);
    }
}

// [6] RENDER DAFTAR TUGAS PADA TANGGAL YANG DIPILIH (panel kanan "Agenda Harian")
function renderSelectedDay() {
    const selected = new Date(`${selectedDate}T12:00:00`);
    const dayTasks = tasksByDate.get(selectedDate) ?? [];
    const holidayName = holidays[selectedDate] ?? '';

    selectedTitle.textContent = dateFormatter.format(selected);
    selectedHoliday.textContent = holidayName;
    selectedHoliday.hidden = !holidayName;
    selectedTasks.replaceChildren();

    if (dayTasks.length === 0) {
        const empty = document.createElement('div');
        empty.className = 'calendar-empty-state';
        empty.textContent = holidayName
            ? 'Tidak ada deadline tugas pada hari libur ini.'
            : 'Belum ada tugas dengan deadline pada tanggal ini.';
        selectedTasks.append(empty);

        return;
    }

    dayTasks.forEach((task) => {
        const card = document.createElement('article');
        card.className = `calendar-task-card ${task.isCompleted ? 'is-completed' : ''}`;

        const status = document.createElement('span');
        status.className = `calendar-task-status ${task.isCompleted ? 'is-completed' : ''}`;
        status.setAttribute('aria-label', task.isCompleted ? 'Tugas selesai' : 'Tugas belum selesai');
        status.textContent = task.isCompleted ? '✓' : '•';

        const content = document.createElement('div');
        content.className = 'calendar-task-content';

        const title = document.createElement('h3');
        title.textContent = task.title;

        const deadline = document.createElement('p');
        deadline.textContent = `Deadline ${timeFormatter.format(new Date(task.deadline))}`;

        content.append(title, deadline);

        if (task.category) {
            const category = document.createElement('span');
            category.className = 'calendar-task-category';
            category.textContent = task.category;
            content.append(category);
        }

        const edit = document.createElement('a');
        edit.className = 'calendar-task-edit';
        edit.href = task.editUrl;
        edit.setAttribute('aria-label', `Ubah ${task.title}`);
        edit.textContent = 'Ubah';

        card.append(status, content, edit);
        selectedTasks.append(card);
    });
}

// [7] EVENT TOMBOL NAVIGASI BULAN (Sebelumnya, Berikutnya, Hari ini)
document.querySelector('#calendar-previous').addEventListener('click', () => {
    displayedMonth = new Date(displayedMonth.getFullYear(), displayedMonth.getMonth() - 1, 1);
    renderCalendar();
});

document.querySelector('#calendar-next').addEventListener('click', () => {
    displayedMonth = new Date(displayedMonth.getFullYear(), displayedMonth.getMonth() + 1, 1);
    renderCalendar();
});

document.querySelector('#calendar-today').addEventListener('click', () => {
    displayedMonth = new Date(today.getFullYear(), today.getMonth(), 1);
    selectedDate = todayKey;
    renderCalendar();
    renderSelectedDay();
});

// [8] RENDER AWAL SAAT HALAMAN DIBUKA
renderCalendar();
renderSelectedDay();
