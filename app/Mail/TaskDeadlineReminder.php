<?php

namespace App\Mail;

use App\Models\Task;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TaskDeadlineReminder extends Mailable
{
    use Queueable, SerializesModels;

    public string $completeUrl;

    public string $tasksUrl;

    public bool $isHardWarning;

    public bool $isAfternoonPriority;

    public bool $isOverdue;

    public string $overdueSummary;

    public function __construct(
        public Task $task,
        public string $reminderType,
    ) {
        $this->isOverdue = $this->reminderType === 'overdue';
        $this->isAfternoonPriority = $this->reminderType === 'afternoon_priority';
        $this->isHardWarning = $this->isOverdue && $this->task->isHighPriority();
        $this->completeUrl = $this->task->completeFromEmailUrl();
        $this->tasksUrl = route('tasks.index');
        $this->overdueSummary = $this->buildOverdueSummary();
    }

    public function envelope(): Envelope
    {
        $subject = match (true) {
            $this->isAfternoonPriority => "Pengingat Sore Olah Waktu: Tugas prioritas \"{$this->task->title}\" deadline malam ini",
            $this->isHardWarning => "Peringatan Deadline Olah Waktu: Tugas prioritas \"{$this->task->title}\" telah terlewat",
            $this->isOverdue => "Peringatan Olah Waktu: Deadline tugas \"{$this->task->title}\" telah terlewat",
            default => "Pengingat Olah Waktu: Deadline tugas \"{$this->task->title}\" tinggal 2 hari",
        };

        $fromAddress = config('mail.from.address');
        $fromName = config('mail.from.name', 'Olah Waktu');

        return new Envelope(
            subject: $subject,
            replyTo: $fromAddress ? [new Address($fromAddress, $fromName)] : [],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.task-deadline-reminder',
            text: 'emails.task-deadline-reminder-text',
            with: [
                'isOverdue' => $this->isOverdue,
                'isAfternoonPriority' => $this->isAfternoonPriority,
                'isHardWarning' => $this->isHardWarning,
                'completeUrl' => $this->completeUrl,
                'tasksUrl' => $this->tasksUrl,
                'overdueSummary' => $this->overdueSummary,
            ],
        );
    }

    private function buildOverdueSummary(): string
    {
        if (! $this->isOverdue || ! $this->task->deadline_at) {
            return '';
        }

        $timezone = config('app.timezone', 'Asia/Jakarta');
        $now = now()->timezone($timezone);
        $deadline = $this->task->deadline_at->copy()->timezone($timezone);

        if ($now->lessThanOrEqualTo($deadline)) {
            return 'Batas waktu telah tiba';
        }

        $minutes = (int) $deadline->diffInMinutes($now);

        if ($minutes < 60) {
            return $minutes <= 1
                ? 'Baru saja melewati batas waktu'
                : "Terlambat {$minutes} menit dari batas waktu";
        }

        if ($minutes < 1440) {
            $hours = intdiv($minutes, 60);
            $remMinutes = $minutes % 60;

            return $remMinutes > 0
                ? "Terlambat {$hours} jam {$remMinutes} menit"
                : "Terlambat {$hours} jam";
        }

        $days = intdiv($minutes, 1440);

        return "Terlambat {$days} hari dari batas waktu";
    }
}
