<?php

namespace App\Console\Commands;

use App\Mail\TaskDeadlineReminder;
use App\Models\Task;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class SendTaskDeadlineReminders extends Command
{
    protected $signature = 'tasks:send-deadline-reminders {--dry-run : Show eligible reminders without sending or recording them}';

    protected $description = 'Send email reminders for upcoming deadlines, 17:50 priority night alerts, and overdue task warnings';

    public function handle(): int
    {
        $timezone = config('app.timezone', 'Asia/Jakarta');
        $now = now()->timezone($timezone);
        $upcomingStart = $now->copy()->addHours(47);
        $upcomingEnd = $now->copy()->addHours(48);
        $sentCount = 0;
        $dryRun = $this->option('dry-run');

        // 1. Pengingat H-2 (47-48 jam sebelum deadline)
        Task::query()
            ->with('user')
            ->where('is_completed', false)
            ->whereBetween('deadline_at', [$upcomingStart, $upcomingEnd])
            ->whereHas('user', fn ($query) => $query->whereNotNull('email_verified_at'))
            ->orderBy('id')
            ->get()
            ->each(function (Task $task) use (&$sentCount, $dryRun): void {
                if ($dryRun) {
                    $this->line("Would send upcoming reminder for task #{$task->id} to {$task->user->email}.");
                    $sentCount++;
                } elseif ($this->sendOnce($task, 'upcoming', $task->deadline_at->format('Y-m-d H:i:s'))) {
                    $sentCount++;
                }
            });

        // 2. Pengingat sore (mulai 17:50 WIB) untuk tugas prioritas tinggi yang deadline-nya malam hari ini (>= 18:00)
        $afternoonTrigger = $now->copy()->setTime(17, 50, 0);
        if ($now->greaterThanOrEqualTo($afternoonTrigger)) {
            $nightStart = $now->copy()->setTime(18, 0, 0);
            $dayEnd = $now->copy()->endOfDay();

            Task::query()
                ->with('user')
                ->where('is_completed', false)
                ->where('priority', 'high')
                ->whereNotNull('deadline_at')
                ->where('deadline_at', '>', $now)
                ->whereBetween('deadline_at', [$nightStart, $dayEnd])
                ->whereHas('user', fn ($query) => $query->whereNotNull('email_verified_at'))
                ->orderBy('id')
                ->get()
                ->each(function (Task $task) use (&$sentCount, $now, $dryRun): void {
                    if ($dryRun) {
                        $this->line("Would send 17:50 priority afternoon reminder for task #{$task->id} to {$task->user->email}.");
                        $sentCount++;
                    } elseif ($this->sendOnce($task, 'afternoon_priority', $now->toDateString())) {
                        $sentCount++;
                    }
                });
        }

        // 3. Peringatan terlambat (untuk priority = 'high' otomatis memakai format PERINGATAN KERAS)
        Task::query()
            ->with('user')
            ->where('is_completed', false)
            ->whereNotNull('deadline_at')
            ->where('deadline_at', '<', $now)
            ->whereHas('user', fn ($query) => $query->whereNotNull('email_verified_at'))
            ->orderBy('id')
            ->get()
            ->each(function (Task $task) use (&$sentCount, $now, $dryRun): void {
                if ($dryRun) {
                    $label = $task->isHighPriority() ? 'HARD priority overdue warning' : 'overdue reminder';
                    $this->line("Would send {$label} for task #{$task->id} to {$task->user->email}.");
                    $sentCount++;
                } elseif ($this->sendOnce($task, 'overdue', $now->toDateString())) {
                    $sentCount++;
                }
            });

        $this->info($dryRun
            ? "Found {$sentCount} task reminder(s); no email sent."
            : "Sent {$sentCount} task reminder(s).");

        return self::SUCCESS;
    }

    private function sendOnce(Task $task, string $type, string $key): bool
    {
        $alreadySent = DB::table('task_reminder_logs')
            ->where('task_id', $task->id)
            ->where('reminder_type', $type)
            ->where('reminder_key', $key)
            ->exists();

        if ($alreadySent) {
            return false;
        }

        Mail::to($task->user->email)->send(new TaskDeadlineReminder($task, $type));

        DB::table('task_reminder_logs')->insert([
            'task_id' => $task->id,
            'reminder_type' => $type,
            'reminder_key' => $key,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return true;
    }
}
