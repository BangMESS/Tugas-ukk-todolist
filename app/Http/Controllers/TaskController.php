<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/*
|--------------------------------------------------------------------------
| CONTROLLER UTAMA TUGAS (CRUD + Filter + Kalender + Konfirmasi Email)
|--------------------------------------------------------------------------
| Penting untuk Live Code:
| - Semua query selalu diawali `$request->user()->tasks()` agar user A tidak
|   bisa melihat/mengubah/menghapus tugas milik user B (isolasi data pemilik).
| - Validasi input terpusat di method `validatedTask()` di bagian paling bawah.
*/
class TaskController extends Controller
{
    // [READ] Menampilkan halaman Home, filter status, pencarian, & statistik tugas
    public function index(Request $request)
    {
        // 1. Validasi parameter query (?q=...&status=...)
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['all', 'active', 'completed', 'overdue'])],
        ]);

        $status = $filters['status'] ?? 'all';
        $search = trim($filters['q'] ?? '');

        // 2. Ambil daftar tugas milik user yang sedang login + filter + urutkan
        $userTasks = $request->user()->tasks();
        $tasks = $userTasks->getQuery()
            ->when($status === 'active', fn ($query) => $query->where('is_completed', false))
            ->when($status === 'completed', fn ($query) => $query->where('is_completed', true))
            ->when($status === 'overdue', fn ($query) => $query
                ->where('is_completed', false)
                ->whereNotNull('deadline_at')
                ->where('deadline_at', '<', now()))
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            }))
            // Urutan: belum selesai dulu -> yang punya deadline dulu -> deadline terdekat -> prioritas tinggi -> terbaru
            ->orderBy('is_completed')
            ->orderByRaw('deadline_at IS NULL')
            ->orderBy('deadline_at')
            ->orderByRaw("CASE priority WHEN 'high' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END")
            ->latest()
            ->get();

        // 3. Kirim data tugas, statistik, & ringkasan notifikasi email ke view resources/views/welcome.blade.php
        $unreadNotifications = $this->notificationsFor($request->user()->id, onlyUnread: true, limit: 3);
        $unreadCount = $this->unreadNotificationCountFor($request->user()->id);

        return view('welcome', [
            'tasks' => $tasks,
            'status' => $status,
            'search' => $search,
            'totalCount' => $request->user()->tasks()->count(),
            'completedCount' => $request->user()->tasks()->where('is_completed', true)->count(),
            'overdueCount' => $request->user()->tasks()->where('is_completed', false)
                ->whereNotNull('deadline_at')
                ->where('deadline_at', '<', now())
                ->count(),
            'unreadNotificationCount' => $unreadCount,
            'latestUnreadNotification' => $unreadNotifications[0] ?? null,
            'mailSenderAddress' => (string) config('mail.from.address', 'untukpsanmail@gmail.com'),
        ]);
    }

    // [NOTIFIKASI] Menampilkan halaman khusus daftar notifikasi email & panduan bebas spam
    public function notifications(Request $request)
    {
        $userId = $request->user()->id;

        return view('notifications.index', [
            'notifications' => $this->notificationsFor($userId, onlyUnread: false, limit: 30),
            'unreadCount' => $this->unreadNotificationCountFor($userId),
            'mailSenderAddress' => (string) config('mail.from.address', 'untukpsanmail@gmail.com'),
        ]);
    }

    // [NOTIFIKASI] Menandai 1 notifikasi sebagai sudah dibaca (mengurangi angka badge -1)
    public function markNotificationRead(Request $request, int $reminder)
    {
        $userTaskIds = $request->user()->tasks()->select('id');

        $updated = DB::table('task_reminder_logs')
            ->where('id', $reminder)
            ->whereIn('task_id', $userTaskIds)
            ->whereNull('read_at')
            ->update([
                'read_at' => now(),
                'updated_at' => now(),
            ]);

        return to_route('notifications.index')->with(
            'success',
            $updated > 0 ? 'Notifikasi ditandai sudah dibaca.' : 'Notifikasi memang sudah dibaca.'
        );
    }

    // [NOTIFIKASI] Menandai semua notifikasi milik user sebagai sudah dibaca
    public function markAllNotificationsRead(Request $request)
    {
        $userTaskIds = $request->user()->tasks()->select('id');

        DB::table('task_reminder_logs')
            ->whereIn('task_id', $userTaskIds)
            ->whereNull('read_at')
            ->update([
                'read_at' => now(),
                'updated_at' => now(),
            ]);

        return to_route('notifications.index')->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }

    // [NOTIFIKASI WEB LIVE] Endpoint JSON untuk memperbarui badge lonceng & strip notifikasi di Home
    public function recentEmailReminders(Request $request)
    {
        $userId = $request->user()->id;
        $unread = $this->notificationsFor($userId, onlyUnread: true, limit: 3);

        return response()->json([
            'sender' => (string) config('mail.from.address', 'untukpsanmail@gmail.com'),
            'recipient' => (string) $request->user()->email,
            'unread_count' => $this->unreadNotificationCountFor($userId),
            'latest_unread' => $unread[0] ?? null,
            'reminders' => $unread,
        ]);
    }

    // [CALENDAR] Mengubah daftar tugas ber-deadline menjadi JSON untuk public/js/calendar.js
    public function calendar(Request $request)
    {
        $tasks = $request->user()->tasks()
            ->whereNotNull('deadline_at')
            ->orderBy('deadline_at')
            ->get(['id', 'title', 'description', 'deadline_at', 'category', 'priority', 'is_completed', 'completed_at'])
            ->map(fn (Task $task): array => [
                'id' => $task->id,
                'title' => $task->title,
                'description' => $task->description,
                'deadline' => $task->deadline_at->toIso8601String(),
                'date' => $task->deadline_at->format('Y-m-d'),
                'category' => $task->category,
                'priority' => $task->priority,
                'isCompleted' => $task->is_completed,
                'completedAt' => $task->completed_at?->toIso8601String(),
                'editUrl' => route('tasks.edit', $task),
            ])
            ->values();

        return view('calendar.index', [
            'calendarTasks' => $tasks,
            'holidays' => config('indonesia_holidays.2026', []),
        ]);
    }

    // [CREATE] Menyimpan tugas baru milik user login
    public function store(Request $request)
    {
        $request->user()->tasks()->create($this->validatedTask($request));

        return to_route('tasks.index')->with('success', 'Tugas berhasil ditambahkan.');
    }

    // [EDIT FORM] Menampilkan halaman ubah tugas (resources/views/tasks/edit.blade.php)
    public function edit(Request $request, Task $task)
    {
        // findOrFail lewat relasi user() memastikan user lain mendapat 404
        $task = $request->user()->tasks()->findOrFail($task->getKey());

        return view('tasks.edit', compact('task'));
    }

    // [UPDATE] Menyimpan perubahan tugas (PUT /tasks/{task})
    public function update(Request $request, Task $task)
    {
        $task = $request->user()->tasks()->findOrFail($task->getKey());
        $task->update($this->validatedTask($request, $task));

        return to_route('tasks.index')->with('success', 'Tugas berhasil diperbarui.');
    }

    // [PATCH STATUS] Toggle centang selesai / belum selesai + catat waktu completed_at
    public function toggle(Request $request, Task $task)
    {
        $task = $request->user()->tasks()->findOrFail($task->getKey());
        $isCompleted = ! $task->is_completed;

        $task->update([
            'is_completed' => $isCompleted,
            'completed_at' => $isCompleted ? now() : null,
        ]);

        // Jika tugas ditandai selesai, notifikasi pengingat terkait otomatis dianggap selesai (-1 di badge)
        if ($isCompleted) {
            $this->markTaskNotificationsRead($task->id);
        }

        return to_route('tasks.index')->with(
            'success',
            $isCompleted ? 'Tugas dikonfirmasi selesai.' : 'Tugas ditandai belum selesai.'
        );
    }

    // [SIGNED EMAIL] Menandai tugas selesai lewat tombol di email pengingat
    public function completeFromEmail(Request $request, Task $task)
    {
        $alreadyCompleted = $task->is_completed;

        if (! $alreadyCompleted) {
            $task->update([
                'is_completed' => true,
                'completed_at' => now(),
            ]);
        }

        // Tugas diselesaikan lewat tombol di email -> notifikasi pengingat otomatis berkurang -1
        $this->markTaskNotificationsRead($task->id);

        if ($request->user() && $request->user()->is($task->user)) {
            return to_route('tasks.index')->with(
                'success',
                $alreadyCompleted
                    ? "Tugas \"{$task->title}\" memang sudah ditandai selesai."
                    : "Mantap! Tugas \"{$task->title}\" berhasil dikonfirmasi selesai lewat email."
            );
        }

        return view('tasks.completed-from-email', [
            'task' => $task,
            'alreadyCompleted' => $alreadyCompleted,
        ]);
    }

    // [DELETE] Menghapus tugas milik user login (DELETE /tasks/{task})
    public function destroy(Request $request, Task $task)
    {
        $task = $request->user()->tasks()->findOrFail($task->getKey());
        $task->delete();

        return to_route('tasks.index')->with('success', 'Tugas berhasil dihapus.');
    }

    // [HELPER NOTIFIKASI] Hitung notifikasi email yang belum dibaca & tugasnya belum selesai
    private function unreadNotificationCountFor(int $userId): int
    {
        return DB::table('task_reminder_logs as l')
            ->join('tasks as t', 't.id', '=', 'l.task_id')
            ->where('t.user_id', $userId)
            ->where('t.is_completed', false)
            ->whereNull('l.read_at')
            ->count();
    }

    // [HELPER NOTIFIKASI] Tandai semua notifikasi milik satu tugas sebagai sudah dibaca (saat tugas selesai)
    private function markTaskNotificationsRead(int $taskId): void
    {
        DB::table('task_reminder_logs')
            ->where('task_id', $taskId)
            ->whereNull('read_at')
            ->update([
                'read_at' => now(),
                'updated_at' => now(),
            ]);
    }

    // [HELPER NOTIFIKASI] Mengambil daftar notifikasi email pengingat milik user login
    private function notificationsFor(int $userId, bool $onlyUnread = false, int $limit = 30): array
    {
        $timezone = config('app.timezone', 'Asia/Jakarta');

        return DB::table('task_reminder_logs as l')
            ->join('tasks as t', 't.id', '=', 'l.task_id')
            ->where('t.user_id', $userId)
            ->when($onlyUnread, fn ($query) => $query
                ->where('t.is_completed', false)
                ->whereNull('l.read_at'))
            ->orderByDesc('l.id')
            ->limit($limit)
            ->get([
                'l.id',
                'l.task_id',
                'l.reminder_type',
                'l.read_at',
                'l.created_at',
                't.title',
                't.description',
                't.priority',
                't.deadline_at',
                't.is_completed',
            ])
            ->map(function (object $row) use ($timezone): array {
                $typeLabel = match (true) {
                    $row->reminder_type === 'overdue' && $row->priority === 'high' => 'Peringatan Keras Deadline',
                    $row->reminder_type === 'overdue' => 'Deadline Terlewat',
                    $row->reminder_type === 'afternoon_priority' => 'Pengingat Sore 17:50',
                    default => 'Pengingat H-2',
                };

                $sentAt = Carbon::parse($row->created_at)->timezone($timezone);
                $deadlineLabel = $row->deadline_at
                    ? Carbon::parse($row->deadline_at)->timezone($timezone)->format('d/m/Y H:i').' WIB'
                    : '-';

                $isCompleted = (bool) $row->is_completed;
                $isUnread = ! $isCompleted && $row->read_at === null;

                return [
                    'id' => (int) $row->id,
                    'task_id' => (int) $row->task_id,
                    'title' => (string) $row->title,
                    'description' => $row->description ? (string) $row->description : null,
                    'priority' => (string) $row->priority,
                    'is_completed' => $isCompleted,
                    'is_unread' => $isUnread,
                    'read_at_label' => $row->read_at
                        ? Carbon::parse($row->read_at)->timezone($timezone)->format('d/m/Y H:i').' WIB'
                        : null,
                    'reminder_type' => (string) $row->reminder_type,
                    'type_label' => $typeLabel,
                    'deadline_label' => $deadlineLabel,
                    'sent_at_label' => $sentAt->format('H:i').' WIB',
                    'sent_date_label' => $sentAt->format('d/m/Y, H:i').' WIB',
                ];
            })
            ->values()
            ->all();
    }

    // [VALIDASI] Aturan validasi bersama untuk store() dan update()
    private function validatedTask(Request $request, ?Task $existingTask = null): array
    {
        $timezone = config('app.timezone', 'Asia/Jakarta');
        $existingDeadline = $existingTask?->deadline_at?->copy()->timezone($timezone)->format('Y-m-d\TH:i');

        return $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'deadline_at' => [
                'nullable',
                'date_format:Y-m-d\TH:i',
                function (string $attribute, mixed $value, \Closure $fail) use ($timezone, $existingDeadline): void {
                    if (! is_string($value) || $value === '') {
                        return;
                    }

                    // Saat mode edit, izinkan menyimpan tanpa mengubah deadline lama yang memang sudah terlewat
                    if ($existingDeadline !== null && $value === $existingDeadline) {
                        return;
                    }

                    try {
                        $picked = Carbon::createFromFormat('Y-m-d\TH:i', $value, $timezone);
                    } catch (\Throwable) {
                        return;
                    }

                    $minAllowed = now()->timezone($timezone)->startOfMinute();

                    if ($picked->lt($minAllowed)) {
                        $fail('Deadline tidak boleh lebih awal dari tanggal dan jam saat ini.');
                    }
                },
            ],
            'category' => ['nullable', 'string', 'max:60'],
            'priority' => ['required', Rule::in(['low', 'medium', 'high'])],
        ]);
    }
}
