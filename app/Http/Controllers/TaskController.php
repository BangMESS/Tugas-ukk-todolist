<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['all', 'active', 'completed'])],
            'edit' => ['nullable', 'integer', 'exists:tasks,id'],
        ]);

        $status = $filters['status'] ?? 'all';
        $search = trim($filters['q'] ?? '');

        $tasks = Task::query()
            ->when($status === 'active', fn ($query) => $query->where('is_completed', false))
            ->when($status === 'completed', fn ($query) => $query->where('is_completed', true))
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            }))
            ->orderBy('is_completed')
            ->orderByRaw('due_date IS NULL')
            ->orderBy('due_date')
            ->latest()
            ->get();

        return view('welcome', [
            'tasks' => $tasks,
            'status' => $status,
            'search' => $search,
            'editTask' => isset($filters['edit']) ? Task::findOrFail($filters['edit']) : null,
            'totalCount' => Task::count(),
            'completedCount' => Task::where('is_completed', true)->count(),
        ]);
    }

    public function store(Request $request)
    {
        Task::create($this->validatedTask($request));

        return to_route('tasks.index')->with('success', 'Tugas berhasil ditambahkan.');
    }

    public function update(Request $request, Task $task)
    {
        $task->update($this->validatedTask($request));

        return to_route('tasks.index')->with('success', 'Tugas berhasil diperbarui.');
    }

    public function toggle(Task $task)
    {
        $task->update(['is_completed' => ! $task->is_completed]);

        return to_route('tasks.index')->with('success', 'Status tugas berhasil diperbarui.');
    }

    public function destroy(Task $task)
    {
        $task->delete();

        return to_route('tasks.index')->with('success', 'Tugas berhasil dihapus.');
    }

    private function validatedTask(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'due_date' => ['nullable', 'date'],
        ]);
    }
}
