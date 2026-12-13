<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use App\Services\FirebaseIdTokenVerifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    public function test_task_list_is_displayed(): void
    {
        $this->createTask(['title' => 'Belajar Laravel']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Belajar Laravel')
            ->assertSee('class="view-transition-page"', false)
            ->assertSee('navigation: auto', false)
            ->assertSee('id="sidebar-menu-toggle"', false)
            ->assertSee('id="sidebar-menu-backdrop"', false)
            ->assertSee('id="sidebar-menu-panel"', false)
            ->assertSee('Total tugas')
            ->assertSee('Ubah')
            ->assertSee('Konfirmasi selesai')
            ->assertDontSee('Simpan perubahan');
    }

    public function test_calendar_displays_only_the_current_users_deadline_tasks(): void
    {
        $this->createTask([
            'title' => 'Tugas kalender saya',
            'deadline_at' => '2026-12-25 15:30:00',
        ]);
        User::factory()->create()->tasks()->create([
            'title' => 'Tugas kalender orang lain',
            'deadline_at' => '2026-12-25 16:00:00',
        ]);

        $this->get(route('calendar.index'))
            ->assertOk()
            ->assertSee('Kalender')
            ->assertSee('Tugas kalender saya')
            ->assertDontSee('Tugas kalender orang lain')
            ->assertSee('2026-12-25')
            ->assertSee('Hari Raya Natal')
            ->assertSee('class="view-transition-page"', false)
            ->assertSee('navigation: auto', false)
            ->assertSee('id="local-clock"', false)
            ->assertSee('class="analog-clock"', false)
            ->assertSee('id="clock-hour-hand"', false)
            ->assertSee('id="clock-minute-hand"', false)
            ->assertSee('id="clock-second-hand"', false);
    }

    public function test_dashboard_congratulates_the_user_for_completed_tasks(): void
    {
        $this->createTask(['title' => 'Tugas selesai pertama', 'is_completed' => true]);
        $this->createTask(['title' => 'Tugas selesai kedua', 'is_completed' => true]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Selamat! Kamu sudah menyelesaikan 2 tugas.')
            ->assertSee('Lihat tugas selesai');
    }

    public function test_dashboard_encourages_the_user_when_no_task_is_completed(): void
    {
        $this->createTask(['title' => 'Tugas yang sedang berjalan']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Perjalanan hebat dimulai dari satu tugas.')
            ->assertDontSee('Selamat! Kamu sudah menyelesaikan');
    }

    public function test_task_can_be_created_with_optional_details(): void
    {
        $deadline = now()->addDay()->startOfMinute();

        $response = $this->post('/tasks', [
            'title' => 'Belajar Laravel',
            'description' => 'Membuat aplikasi daftar tugas',
            'deadline_at' => $deadline->format('Y-m-d\TH:i'),
            'category' => 'Sekolah',
            'priority' => 'high',
        ]);

        $response->assertRedirect('/');
        $this->assertDatabaseHas('tasks', [
            'title' => 'Belajar Laravel',
            'description' => 'Membuat aplikasi daftar tugas',
            'category' => 'Sekolah',
            'priority' => 'high',
            'is_completed' => false,
        ]);
        $this->assertSame($deadline->format('Y-m-d H:i:s'), $this->user->tasks()->firstOrFail()->deadline_at->format('Y-m-d H:i:s'));
    }

    public function test_task_title_is_required(): void
    {
        $this->from('/')
            ->post('/tasks', ['title' => ''])
            ->assertRedirect('/')
            ->assertSessionHasErrors('title');

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_edit_form_loads_the_existing_task_and_uses_the_update_route(): void
    {
        $task = $this->createTask([
            'title' => 'Tugas yang perlu diubah',
            'description' => 'Catatan lama',
            'deadline_at' => '2026-11-20 14:30:00',
            'category' => 'Sekolah',
            'priority' => 'high',
        ]);

        $this->get(route('tasks.edit', $task))
            ->assertOk()
            ->assertSee('Simpan perubahan')
            ->assertSee('value="Tugas yang perlu diubah"', false)
            ->assertSee('Catatan lama')
            ->assertSee('value="2026-11-20T14:30"', false)
            ->assertSee('value="Sekolah"', false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee(route('tasks.update', $task), false)
            ->assertSee('Kembali ke Home');
    }

    public function test_task_can_be_updated_completed_and_deleted(): void
    {
        $task = $this->createTask([
            'title' => 'Tugas lama',
            'deadline_at' => now()->addDay(),
            'category' => 'Sekolah',
            'priority' => 'low',
        ]);

        $this->put("/tasks/{$task->id}", [
            'title' => 'Tugas diperbarui',
            'description' => 'Detail tugas',
            'deadline_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
            'category' => 'Ujian',
            'priority' => 'high',
        ])->assertRedirect('/');
        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Tugas diperbarui',
            'category' => 'Ujian',
            'priority' => 'high',
        ]);

        $this->patch("/tasks/{$task->id}/toggle")->assertRedirect('/');
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'is_completed' => true]);
        $this->assertNotNull($task->fresh()->completed_at);

        $this->patch("/tasks/{$task->id}/toggle")->assertRedirect('/');
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'is_completed' => false, 'completed_at' => null]);

        $this->delete("/tasks/{$task->id}")->assertRedirect('/');
        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    public function test_tasks_can_be_searched_and_filtered_by_status(): void
    {
        $this->createTask(['title' => 'Belajar Laravel']);
        $this->createTask(['title' => 'Belanja buku', 'is_completed' => true]);

        $this->get('/?status=active&q=Laravel')
            ->assertOk()
            ->assertSee('Belajar Laravel')
            ->assertDontSee('Belanja buku');

        $this->get('/?status=completed')
            ->assertOk()
            ->assertSee('Belanja buku')
            ->assertDontSee('Belajar Laravel');
    }

    public function test_overdue_filter_only_shows_unfinished_tasks_past_the_deadline(): void
    {
        $this->createTask([
            'title' => 'Terlambat',
            'deadline_at' => now()->subMinute(),
        ]);
        $this->createTask([
            'title' => 'Belum jatuh tempo',
            'deadline_at' => now()->addDay(),
        ]);
        $this->createTask([
            'title' => 'Selesai tepat waktu',
            'deadline_at' => now()->subDay(),
            'is_completed' => true,
        ]);

        $this->get('/?status=overdue')
            ->assertOk()
            ->assertSee('Terlambat')
            ->assertSee('TERLAMBAT')
            ->assertDontSee('Belum jatuh tempo')
            ->assertDontSee('Selesai tepat waktu');
    }

    public function test_task_deadline_and_priority_are_validated(): void
    {
        $this->from('/')
            ->post('/tasks', [
                'title' => 'Tugas invalid',
                'deadline_at' => 'besok pagi',
                'priority' => 'urgent',
            ])
            ->assertRedirect('/')
            ->assertSessionHasErrors(['deadline_at', 'priority']);

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_task_cannot_be_created_or_rescheduled_to_a_past_deadline(): void
    {
        // Tanggal kemarin ditolak
        $this->from('/')
            ->post('/tasks', [
                'title' => 'Tugas kemarin',
                'deadline_at' => now()->subDay()->format('Y-m-d\TH:i'),
                'priority' => 'medium',
            ])
            ->assertRedirect('/')
            ->assertSessionHasErrors('deadline_at');

        // Jam sebelumnya di hari yang sama juga ditolak
        $this->from('/')
            ->post('/tasks', [
                'title' => 'Tugas 1 menit lalu',
                'deadline_at' => now()->subMinute()->format('Y-m-d\TH:i'),
                'priority' => 'high',
            ])
            ->assertRedirect('/')
            ->assertSessionHasErrors('deadline_at');

        $this->assertDatabaseCount('tasks', 0);

        // Jam saat ini ke depan diizinkan
        $this->post('/tasks', [
            'title' => 'Tugas mulai sekarang',
            'deadline_at' => now()->format('Y-m-d\TH:i'),
            'priority' => 'high',
        ])->assertRedirect('/');

        $this->assertDatabaseCount('tasks', 1);

        // Mengubah deadline tugas yang sudah ada ke waktu lampau baru juga ditolak
        $overdueTask = $this->createTask([
            'title' => 'Tugas lama terlambat',
            'deadline_at' => now()->subHours(2)->startOfMinute(),
        ]);

        $this->from(route('tasks.edit', $overdueTask))
            ->put(route('tasks.update', $overdueTask), [
                'title' => 'Tugas lama terlambat',
                'deadline_at' => now()->subHour()->format('Y-m-d\TH:i'),
                'priority' => 'medium',
            ])
            ->assertSessionHasErrors('deadline_at');

        // Namun jika hanya mengubah judul tanpa mengubah deadline lama, tetap diizinkan
        $this->put(route('tasks.update', $overdueTask), [
            'title' => 'Judul diperbaiki',
            'deadline_at' => $overdueTask->deadline_at->format('Y-m-d\TH:i'),
            'priority' => 'high',
        ])->assertRedirect('/');

        $this->assertDatabaseHas('tasks', [
            'id' => $overdueTask->id,
            'title' => 'Judul diperbaiki',
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->post(route('logout'));

        $this->get('/')
            ->assertRedirect(route('login'));
    }

    public function test_user_cannot_access_another_users_task(): void
    {
        $otherUser = User::factory()->create();
        $task = $otherUser->tasks()->create(['title' => 'Tugas rahasia']);

        $this->get(route('tasks.index'))
            ->assertOk()
            ->assertDontSee('Tugas rahasia');
        $this->get(route('tasks.edit', $task))->assertNotFound();
        $this->put(route('tasks.update', $task), ['title' => 'Diubah', 'priority' => 'low'])->assertNotFound();
        $this->patch(route('tasks.toggle', $task))->assertNotFound();
        $this->delete(route('tasks.destroy', $task))->assertNotFound();

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'title' => 'Tugas rahasia']);
    }

    public function test_firebase_session_login_claims_legacy_tasks(): void
    {
        Task::create(['title' => 'Tugas lama']);
        $this->post(route('logout'));

        $verifier = Mockery::mock(FirebaseIdTokenVerifier::class);
        $verifier->shouldReceive('verify')
            ->twice()
            ->with('valid-token')
            ->andReturn(
                [
                    'sub' => 'firebase-user-123',
                    'email' => 'siswa@example.com',
                    'email_verified' => true,
                    'name' => 'Siswa',
                ],
                [
                    'sub' => 'firebase-user-456',
                    'email' => 'siswa-baru@example.com',
                    'email_verified' => true,
                    'name' => 'Siswa Baru',
                ],
            );
        $this->app->instance(FirebaseIdTokenVerifier::class, $verifier);

        $this->postJson(route('auth.firebase.session'), ['id_token' => 'valid-token'])
            ->assertOk()
            ->assertJsonPath('redirect', route('tasks.index'));

        $user = User::where('firebase_uid', 'firebase-user-123')->firstOrFail();
        $this->assertSame('siswa@example.com', $user->email);
        $this->assertNotNull($user->email_verified_at);
        $this->assertDatabaseHas('tasks', ['title' => 'Tugas lama', 'user_id' => $user->id]);

        $this->post(route('logout'));
        $this->postJson(route('auth.firebase.session'), ['id_token' => 'valid-token'])
            ->assertOk();

        $newUser = User::where('firebase_uid', 'firebase-user-456')->firstOrFail();
        $this->get(route('tasks.index'))
            ->assertOk()
            ->assertDontSee('Tugas lama');

        $this->post(route('tasks.store'), ['title' => 'Tugas akun baru', 'priority' => 'low'])
            ->assertRedirect(route('tasks.index'));
        $this->assertDatabaseHas('tasks', ['title' => 'Tugas akun baru', 'user_id' => $newUser->id]);
    }

    public function test_firebase_session_requires_a_verified_email(): void
    {
        $this->post(route('logout'));

        $verifier = Mockery::mock(FirebaseIdTokenVerifier::class);
        $verifier->shouldReceive('verify')
            ->once()
            ->andReturn([
                'sub' => 'unverified-firebase-user',
                'email' => 'siswa@example.com',
                'email_verified' => false,
            ]);
        $this->app->instance(FirebaseIdTokenVerifier::class, $verifier);

        $this->postJson(route('auth.firebase.session'), ['id_token' => 'valid-token'])
            ->assertForbidden();

        $this->assertDatabaseMissing('users', ['firebase_uid' => 'unverified-firebase-user']);
    }

    private function createTask(array $attributes): Task
    {
        return $this->user->tasks()->create($attributes);
    }
}
