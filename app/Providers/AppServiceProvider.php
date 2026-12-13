<?php

namespace App\Providers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Bagikan jumlah notifikasi email yang belum dibaca & tugasnya belum selesai ke sidebar di semua halaman
        View::composer('partials.app-sidebar', function ($view): void {
            $userId = Auth::id();
            $unreadCount = 0;

            if ($userId) {
                $unreadCount = DB::table('task_reminder_logs as l')
                    ->join('tasks as t', 't.id', '=', 'l.task_id')
                    ->where('t.user_id', $userId)
                    ->where('t.is_completed', false)
                    ->whereNull('l.read_at')
                    ->count();
            }

            $view->with('unreadNotificationCount', $unreadCount);
        });
    }
}
