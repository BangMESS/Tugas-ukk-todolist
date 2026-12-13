<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dateTime('deadline_at')->nullable()->after('description');
            $table->string('category', 60)->nullable()->after('deadline_at');
            $table->string('priority', 10)->default('medium')->after('category');
            $table->timestamp('completed_at')->nullable()->after('is_completed');
        });

        DB::table('tasks')
            ->whereNotNull('due_date')
            ->select(['id', 'due_date'])
            ->orderBy('id')
            ->chunkById(100, function ($tasks): void {
                foreach ($tasks as $task) {
                    DB::table('tasks')
                        ->where('id', $task->id)
                        ->update([
                            'deadline_at' => Carbon::parse($task->due_date)
                                ->endOfDay()
                                ->format('Y-m-d H:i:s'),
                        ]);
                }
            });

        DB::table('tasks')
            ->where('is_completed', true)
            ->whereNull('completed_at')
            ->update(['completed_at' => DB::raw('updated_at')]);

        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn('due_date');
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->date('due_date')->nullable()->after('description');
        });

        DB::table('tasks')
            ->whereNotNull('deadline_at')
            ->update(['due_date' => DB::raw('DATE(deadline_at)')]);

        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn(['deadline_at', 'category', 'priority', 'completed_at']);
        });
    }
};
