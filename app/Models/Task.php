<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\URL;

class Task extends Model
{
    // PSAJ-MODEL: batasi kolom yang boleh diisi lewat Eloquent mass assignment.
    protected $fillable = [
        'title',
        'description',
        'deadline_at',
        'category',
        'priority',
        'is_completed',
        'completed_at',
    ];

    // PSAJ-MODEL: ubah deadline dan status agar mudah dipakai sebagai tipe PHP.
    protected function casts(): array
    {
        return [
            'deadline_at' => 'datetime',
            'is_completed' => 'boolean',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isHighPriority(): bool
    {
        return $this->priority === 'high';
    }

    public function completeFromEmailUrl(): string
    {
        return URL::temporarySignedRoute(
            'tasks.complete-from-email',
            now()->addDays(7),
            ['task' => $this->id]
        );
    }
}
