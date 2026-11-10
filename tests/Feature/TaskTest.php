<?php

namespace Tests\Feature;

use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_task_list_is_displayed(): void
    {
        Task::create(['title' => 'Belajar Laravel']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Belajar Laravel')
            ->assertSee('Total tugas');
    }

    public function test_task_can_be_created_with_optional_details(): void
    {
        $response = $this->post('/tasks', [
            'title' => 'Belajar Laravel',
            'description' => 'Membuat aplikasi daftar tugas',
            'due_date' => '2026-11-15',
        ]);

        $response->assertRedirect('/');
        $this->assertDatabaseHas('tasks', [
            'title' => 'Belajar Laravel',
            'description' => 'Membuat aplikasi daftar tugas',
            'is_completed' => false,
        ]);
        $this->assertSame('2026-11-15', Task::firstOrFail()->due_date->toDateString());
    }

    public function test_task_title_is_required(): void
    {
        $this->from('/')
            ->post('/tasks', ['title' => ''])
            ->assertRedirect('/')
            ->assertSessionHasErrors('title');

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_task_can_be_updated_completed_and_deleted(): void
    {
        $task = Task::create(['title' => 'Tugas lama']);

        $this->put("/tasks/{$task->id}", [
            'title' => 'Tugas diperbarui',
            'description' => 'Detail tugas',
        ])->assertRedirect('/');
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'title' => 'Tugas diperbarui']);

        $this->patch("/tasks/{$task->id}/toggle")->assertRedirect('/');
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'is_completed' => true]);

        $this->delete("/tasks/{$task->id}")->assertRedirect('/');
        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    public function test_tasks_can_be_searched_and_filtered_by_status(): void
    {
        Task::create(['title' => 'Belajar Laravel']);
        Task::create(['title' => 'Belanja buku', 'is_completed' => true]);

        $this->get('/?status=active&q=Laravel')
            ->assertOk()
            ->assertSee('Belajar Laravel')
            ->assertDontSee('Belanja buku');

        $this->get('/?status=completed')
            ->assertOk()
            ->assertSee('Belanja buku')
            ->assertDontSee('Belajar Laravel');
    }
}
