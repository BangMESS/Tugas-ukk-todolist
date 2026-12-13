<?php

namespace Tests\Feature;

use App\Mail\TaskDeadlineReminder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class TaskDeadlineReminderTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_it_sends_one_reminder_when_a_deadline_is_47_to_48_hours_away(): void
    {
        Mail::fake();
        $user = $this->verifiedUser();
        $task = $user->tasks()->create([
            'title' => 'Ujian praktik',
            'deadline_at' => now()->addHours(47)->addMinutes(30),
        ]);

        $this->artisan('tasks:send-deadline-reminders')->assertExitCode(0);
        $this->artisan('tasks:send-deadline-reminders')->assertExitCode(0);

        Mail::assertSent(TaskDeadlineReminder::class, function (TaskDeadlineReminder $mail) use ($task, $user): bool {
            return $mail->task->is($task)
                && $mail->reminderType === 'upcoming'
                && $mail->hasTo($user->email);
        });
        Mail::assertSentCount(1);
        $this->assertDatabaseCount('task_reminder_logs', 1);
    }

    public function test_it_sends_overdue_reminders_once_per_local_day(): void
    {
        Mail::fake();
        $user = $this->verifiedUser();
        $user->tasks()->create([
            'title' => 'Tugas terlambat',
            'deadline_at' => now()->subMinute(),
        ]);

        $this->artisan('tasks:send-deadline-reminders')->assertExitCode(0);
        $this->artisan('tasks:send-deadline-reminders')->assertExitCode(0);
        Mail::assertSentCount(1);

        $this->travel(1)->days();
        $this->artisan('tasks:send-deadline-reminders')->assertExitCode(0);

        Mail::assertSentCount(2);
        $this->assertDatabaseCount('task_reminder_logs', 2);
    }

    public function test_it_sends_afternoon_1750_reminder_once_for_high_priority_task_due_tonight(): void
    {
        Mail::fake();
        $user = $this->verifiedUser();

        Carbon::setTestNow(Carbon::create(2026, 11, 22, 10, 0, 0, 'Asia/Jakarta'));

        $priorityNightTask = $user->tasks()->create([
            'title' => 'Presentasi malam prioritas',
            'priority' => 'high',
            'deadline_at' => Carbon::create(2026, 11, 22, 20, 30, 0, 'Asia/Jakarta'),
        ]);

        // Tugas prioritas sedang malam ini -> tidak dapat notif sore khusus prioritas tinggi
        $user->tasks()->create([
            'title' => 'Tugas biasa malam',
            'priority' => 'medium',
            'deadline_at' => Carbon::create(2026, 11, 22, 20, 30, 0, 'Asia/Jakarta'),
        ]);

        // Sebelum 17:50 WIB -> belum dikirim
        Carbon::setTestNow(Carbon::create(2026, 11, 22, 17, 49, 0, 'Asia/Jakarta'));
        $this->artisan('tasks:send-deadline-reminders')->assertExitCode(0);
        Mail::assertNothingSent();

        // Tepat 17:50 WIB -> terkirim sekali
        Carbon::setTestNow(Carbon::create(2026, 11, 22, 17, 50, 0, 'Asia/Jakarta'));
        $this->artisan('tasks:send-deadline-reminders')->assertExitCode(0);
        $this->artisan('tasks:send-deadline-reminders')->assertExitCode(0);

        Mail::assertSentCount(1);
        Mail::assertSent(TaskDeadlineReminder::class, function (TaskDeadlineReminder $mail) use ($priorityNightTask, $user): bool {
            $mail->assertSeeInHtml('Sudah sore! Apakah tugas prioritas ini sudah selesai?');
            $mail->assertSeeInHtml('Ya, Tandai Sudah Selesai');

            return $mail->task->is($priorityNightTask)
                && $mail->reminderType === 'afternoon_priority'
                && $mail->hasTo($user->email);
        });
    }

    public function test_high_priority_overdue_task_receives_hard_warning_email(): void
    {
        Mail::fake();
        $user = $this->verifiedUser();

        Carbon::setTestNow(Carbon::create(2026, 11, 22, 21, 5, 0, 'Asia/Jakarta'));

        $task = $user->tasks()->create([
            'title' => 'Kumpulkan laporan penting',
            'priority' => 'high',
            'deadline_at' => Carbon::create(2026, 11, 22, 21, 0, 0, 'Asia/Jakarta'),
        ]);

        $this->artisan('tasks:send-deadline-reminders')->assertExitCode(0);

        Mail::assertSent(TaskDeadlineReminder::class, function (TaskDeadlineReminder $mail) use ($task, $user): bool {
            $mail->assertSeeInHtml('PERINGATAN KERAS');
            $mail->assertSeeInHtml('Jangan Ulangi Kesalahan Ini Lagi!');

            return $mail->task->is($task)
                && $mail->isHardWarning === true
                && $mail->hasTo($user->email);
        });
    }

    public function test_signed_email_completion_link_marks_task_completed_and_rejects_unsigned(): void
    {
        $user = $this->verifiedUser();
        $task = $user->tasks()->create([
            'title' => 'Tugas via email',
            'priority' => 'high',
            'deadline_at' => now()->addHours(2),
        ]);

        $this->get("/tasks/{$task->id}/complete-from-email")
            ->assertForbidden();

        $this->get($task->completeFromEmailUrl())
            ->assertOk()
            ->assertSee('Tugas ditandai selesai!');

        $task->refresh();
        $this->assertTrue($task->is_completed);
        $this->assertNotNull($task->completed_at);
    }

    public function test_dry_run_shows_matching_reminders_without_sending_or_recording_them(): void
    {
        Mail::fake();
        $user = $this->verifiedUser();
        $user->tasks()->create([
            'title' => 'Segera dikumpulkan',
            'deadline_at' => now()->addHours(47)->addMinutes(30),
        ]);
        $user->tasks()->create([
            'title' => 'Sudah terlambat',
            'deadline_at' => now()->subMinute(),
        ]);

        $this->artisan('tasks:send-deadline-reminders', ['--dry-run' => true])
            ->expectsOutputToContain('Found 2 task reminder(s); no email sent.')
            ->assertExitCode(0);

        Mail::assertNothingSent();
        $this->assertDatabaseCount('task_reminder_logs', 0);
    }

    public function test_it_does_not_send_reminders_for_completed_tasks(): void
    {
        Mail::fake();
        $user = $this->verifiedUser();
        $user->tasks()->create([
            'title' => 'Tugas selesai',
            'deadline_at' => now()->subDay(),
            'is_completed' => true,
        ]);

        $this->artisan('tasks:send-deadline-reminders')->assertExitCode(0);

        Mail::assertNothingSent();
        $this->assertDatabaseCount('task_reminder_logs', 0);
    }

    public function test_notifications_badge_counts_unread_emails_and_decrements_on_read_or_email_completion(): void
    {
        Mail::fake();
        $user = $this->verifiedUser();

        $task1 = $user->tasks()->create([
            'title' => 'Demo UKK tugas pertama',
            'priority' => 'high',
            'deadline_at' => now()->subMinutes(5),
        ]);
        $task2 = $user->tasks()->create([
            'title' => 'Demo UKK tugas kedua',
            'priority' => 'high',
            'deadline_at' => now()->subMinutes(2),
        ]);

        $this->artisan('tasks:send-deadline-reminders')->assertExitCode(0);

        Mail::assertSentCount(2);
        Mail::assertSent(TaskDeadlineReminder::class, function (TaskDeadlineReminder $mail) use ($task1): bool {
            if ($mail->task->is($task1)) {
                $mail->assertSeeInText('Demo UKK tugas pertama');

                return true;
            }

            return false;
        });

        // Home menampilkan strip ringkas + angka badge 2 di navbar
        $this->actingAs($user)
            ->get(route('tasks.index'))
            ->assertOk()
            ->assertSee('Lihat Notifikasi')
            ->assertSee('2 notifikasi belum dibaca', false);

        // Endpoint JSON mengembalikan unread_count = 2
        $json = $this->actingAs($user)
            ->getJson(route('reminders.recent'))
            ->assertOk()
            ->assertJsonPath('unread_count', 2)
            ->json();

        $firstReminderId = $json['reminders'][0]['id'];

        // Halaman Notifikasi menampilkan kedua item & panduan anti-spam
        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Demo UKK tugas pertama')
            ->assertSee('Demo UKK tugas kedua')
            ->assertSee('Sudah saya baca')
            ->assertSee('Jangan pernah kirim ke Spam');

        // Klik "Sudah saya baca" pada 1 notifikasi -> jumlah badge berkurang -1 (jadi 1)
        $this->actingAs($user)
            ->patch(route('notifications.read', $firstReminderId))
            ->assertRedirect(route('notifications.index'));

        $this->actingAs($user)
            ->getJson(route('reminders.recent'))
            ->assertOk()
            ->assertJsonPath('unread_count', 1);

        // Selesaikan tugas yang tersisa lewat link email -> jumlah badge berkurang -1 lagi (jadi 0)
        $remainingTask = $json['reminders'][0]['task_id'] === $task1->id ? $task2 : $task1;
        $this->get($remainingTask->completeFromEmailUrl())
            ->assertRedirect(route('tasks.index'));

        $this->actingAs($user)
            ->getJson(route('reminders.recent'))
            ->assertOk()
            ->assertJsonPath('unread_count', 0);
    }

    private function verifiedUser(): User
    {
        return User::factory()->create(['email_verified_at' => now()]);
    }
}
