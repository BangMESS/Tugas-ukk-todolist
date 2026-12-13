<?php

use App\Http\Controllers\Auth\FirebaseSessionController;
use App\Http\Controllers\TaskController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| PETA ROUTE APLIKASI "OLAH WAKTU"
|--------------------------------------------------------------------------
| 1. Guest (belum login)  : GET /login, GET /register, POST /auth/firebase/session
| 2. Signed Email Link    : GET /tasks/{task}/complete-from-email (middleware: signed)
| 3. Auth (sudah login)   : CRUD Tugas + Kalender + Logout
|    - GET    /                  -> tampilkan daftar tugas (TaskController@index)
|    - GET    /calendar          -> tampilkan kalender deadline (TaskController@calendar)
|    - POST   /tasks             -> simpan tugas baru (TaskController@store)
|    - GET    /tasks/{task}/edit -> buka form ubah tugas (TaskController@edit)
|    - PUT    /tasks/{task}      -> update seluruh data tugas (TaskController@update)
|    - PATCH  /tasks/{task}/toggle -> ubah status selesai/belum (TaskController@toggle)
|    - DELETE /tasks/{task}      -> hapus tugas (TaskController@destroy)
*/

// [1] ROUTE TAMU (hanya bisa diakses sebelum login)
Route::middleware('guest')->group(function () {
    Route::get('/login', [FirebaseSessionController::class, 'showLogin'])->name('login');
    Route::get('/register', [FirebaseSessionController::class, 'showRegister'])->name('register');
    Route::post('/auth/firebase/session', [FirebaseSessionController::class, 'create'])
        ->middleware('throttle:10,1') // batasi maks 10 percobaan/menit agar aman dari brute-force
        ->name('auth.firebase.session');
});

// [2] ROUTE SIGNED LINK EMAIL (menandai tugas selesai langsung dari Gmail)
Route::get('/tasks/{task}/complete-from-email', [TaskController::class, 'completeFromEmail'])
    ->middleware('signed') // wajib tanda tangan kriptografi valid (URL::temporarySignedRoute)
    ->name('tasks.complete-from-email');

// [3] ROUTE USER LOGIN (wajib punya sesi login valid)
Route::middleware('auth')->group(function () {
    Route::post('/logout', [FirebaseSessionController::class, 'destroy'])->name('logout');

    // Halaman utama, kalender, notifikasi, & polling notifikasi live
    Route::get('/', [TaskController::class, 'index'])->name('tasks.index');
    Route::get('/calendar', [TaskController::class, 'calendar'])->name('calendar.index');
    Route::get('/notifications', [TaskController::class, 'notifications'])->name('notifications.index');
    Route::patch('/notifications/read-all', [TaskController::class, 'markAllNotificationsRead'])->name('notifications.read-all');
    Route::patch('/notifications/{reminder}/read', [TaskController::class, 'markNotificationRead'])->name('notifications.read');
    Route::get('/reminders/recent', [TaskController::class, 'recentEmailReminders'])->name('reminders.recent');

    // CRUD & aksi tugas
    Route::post('/tasks', [TaskController::class, 'store'])->name('tasks.store');
    Route::get('/tasks/{task}/edit', [TaskController::class, 'edit'])->name('tasks.edit');
    Route::put('/tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
    Route::patch('/tasks/{task}/toggle', [TaskController::class, 'toggle'])->name('tasks.toggle');
    Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');
});
