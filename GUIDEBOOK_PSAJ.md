# Guidebook Teknis - Olah Waktu

Dokumen ini menjelaskan bagian penting aplikasi untuk presentasi dan tantangan ujian. Dokumen ini tidak membahas detail HTML/CSS dekoratif.

## 1. Tujuan aplikasi

Olah Waktu adalah aplikasi to-do list berfungsi untuk:

- Membuat, membaca, mengubah, menghapus, mencari, dan memfilter tugas.
- Menandai tugas selesai serta menyimpan waktu penyelesaian.
- Menentukan deadline tanggal dan jam.
- Menampilkan tugas pada kalender berdasarkan deadline.
- Menandai tugas terlambat dan menunjukkan progres penyelesaian.
- Membatasi tugas agar hanya pemilik akun yang dapat membukanya.
- Menyinkronkan tampilan jam dengan waktu lokal laptop atau perangkat.

## 2. Teknologi utama

- Laravel 12 untuk routing, controller, autentikasi session, validation, dan database.
- Eloquent untuk operasi tabel melalui model.
- MySQL untuk penyimpanan data.
- Firebase Authentication untuk login Google dan email/password.
- Blade untuk rendering halaman dinamis.
- JavaScript untuk kalender, jam, menu mobile, dan proses login Firebase.
- PHPUnit untuk pengujian fitur.

## 3. Struktur sistem penting

- `routes/web.php`: daftar route dan method HTTP.
- `app/Http/Controllers/TaskController.php`: seluruh operasi CRUD tugas.
- `app/Http/Controllers/Auth/FirebaseSessionController.php`: pembuatan dan pengakhiran sesi.
- `app/Models/Task.php`: relasi, atribut, dan tipe data tugas.
- `app/Models/User.php`: relasi satu user dengan banyak tugas.
- `resources/views/welcome.blade.php`: halaman utama dan daftar tugas.
- `resources/views/calendar/index.blade.php`: halaman kalender.
- `public/js/calendar.js`: logika pembentukan kalender.
- `public/js/local-clock.js`: jam digital dan jarum analog.
- `public/js/firebase-auth.js`: proses login melalui Firebase.
- `database/migrations/`: perubahan struktur database.

## 4. Alur CRUD tugas

### Create: tambah tugas

1. Form mengirim `POST /tasks`.
2. Route memanggil `TaskController::store()`.
3. Controller memvalidasi judul, catatan, deadline, kategori, dan prioritas.
4. `$request->user()->tasks()->create(...)` menyimpan tugas dengan `user_id` pemilik.

Perintah penting:

```php
$request->user()->tasks()->create($this->validatedTask($request));
```

Artinya: buat tugas baru melalui relasi user yang sedang login.

### Read: tampilkan tugas

1. Permintaan `GET /` memanggil `TaskController::index()`.
2. Query membatasi data dengan `$request->user()->tasks()`.
3. Filter pencarian dan status dipakai melalui `when(...)`.
4. Hasil dikirim ke Blade dan ditampilkan pada daftar.

Perintah penting:

```php
$tasks = $request->user()->tasks()->get();
```

Artinya: ambil hanya tugas milik user yang sedang login.

### Update: ubah tugas

1. Pengguna membuka `GET /tasks/{task}/edit`.
2. `edit()` mencari tugas melalui relasi pemilik.
3. Form mengirim `PUT /tasks/{task}`.
4. `update()` menjalankan validasi dan menyimpan perubahan.

Perintah penting:

```php
$task = $request->user()->tasks()->findOrFail($task->getKey());
$task->update($this->validatedTask($request));
```

### Toggle: tanda selesai

1. Tombol centang mengirim `PATCH /tasks/{task}/toggle`.
2. Controller membalik nilai `is_completed`.
3. Jika selesai, `completed_at` diisi waktu saat ini.
4. Jika dibatalkan, `completed_at` dikosongkan.

Perintah penting:

```php
$isCompleted = ! $task->is_completed;
$task->update([
    'is_completed' => $isCompleted,
    'completed_at' => $isCompleted ? now() : null,
]);
```

### Delete: hapus tugas

1. Tombol hapus mengirim `DELETE /tasks/{task}`.
2. Controller mencari tugas milik user.
3. `delete()` menghapus baris pada tabel `tasks`.

Perintah penting:

```php
$task = $request->user()->tasks()->findOrFail($task->getKey());
$task->delete();
```

## 5. Database dan tabel

Tabel utama `users` dan `tasks` berhubungan sebagai:

- Satu user memiliki banyak tugas.
- Kolom `tasks.user_id` adalah foreign key ke `users.id`.
- Penghapusan user menghapus tugasnya melalui cascade.

Kolom penting tabel `tasks`:

| Kolom | Fungsi |
|---|---|
| `id` | Identitas tugas |
| `user_id` | Pemilik tugas |
| `title` | Nama tugas |
| `description` | Catatan |
| `deadline_at` | Tanggal dan jam deadline |
| `category` | Kelompok/kategori tugas |
| `priority` | Rendah, sedang, atau tinggi |
| `is_completed` | Status selesai |
| `completed_at` | Waktu tugas dikonfirmasi selesai |

Kolom penting tabel `users`:

| Kolom | Fungsi |
|---|---|
| `firebase_uid` | Identitas unik akun Firebase |
| `name` | Nama tampilan |
| `email` | Email akun |
| `email_verified_at` | Bukti email sudah diverifikasi |

Tabel `task_reminder_logs` mencatat pengingat email agar tidak dikirim berulang.

## 6. Autentikasi Firebase

Alur login:

1. Browser menjalankan Firebase SDK pada halaman login/register.
2. Google atau email/password menghasilkan Firebase ID token.
3. Browser mengirim ID token ke `/auth/firebase/session`.
4. `FirebaseIdTokenVerifier` memeriksa tanda tangan, project, issuer, UID, dan masa berlaku.
5. Laravel mencocokkan atau membuat user berdasarkan Firebase UID.
6. `Auth::login($user)` membuat session Laravel.
7. Request berikutnya mengenali user dari session.

Perintah penting:

```php
$claims = $verifier->verify($validated['id_token']);
Auth::login($user);
$request->session()->regenerate();
```

Artinya: verifikasi token dan regenerasi session agar aman setelah login.

## 7. Hak akses tugas

Setiap akses tugas dimulai dari relasi user:

```php
$request->user()->tasks()->findOrFail($task->getKey());
```

Jika user mencoba membuka tugas milik user lain, Laravel mengembalikan 404. Ini mencegah pembacaan atau perubahan tugas lintas akun.

## 8. Filter dan deadline

Filter terlambat memakai kondisi:

```php
where('is_completed', false)
    ->whereNotNull('deadline_at')
    ->where('deadline_at', '<', now());
```

Artinya: tugas belum selesai dan deadline sudah lewat.

Waktu aplikasi Laravel memakai zona waktu Asia/Jakarta pada `config/app.php`.

## 9. Cara kerja kalender

1. `TaskController::calendar()` mengambil tugas milik user yang memiliki `deadline_at`.
2. Data deadline dikirim sebagai JSON ke Blade.
3. `public/js/calendar.js` mengelompokkan tugas menurut tanggal.
4. JavaScript membuat sel bulan, nama hari, indikator tugas, dan hari libur.
5. Klik tanggal menjalankan `renderSelectedDay()`.
6. Daftar tugas deadline pada tanggal dipilih ditampilkan di panel samping.

Perintah penting pada controller:

```php
$tasks = $request->user()->tasks()
    ->whereNotNull('deadline_at')
    ->orderBy('deadline_at')
    ->get();
```

Artinya: kalender hanya menerima tugas dengan deadline milik user saat ini.

Status kalender:

- Merah muda: hari libur/cuti.
- Abu-abu: ada tugas terlambat.
- Hijau muda: sebagian tugas selesai.
- Hijau tua: semua tugas pada tanggal selesai.

## 10. Cara kerja jam

`public/js/local-clock.js` memakai waktu perangkat browser:

```javascript
const now = new Date();
```

`setInterval(updateClock, 1000)` memperbarui jam setiap satu detik.

Perhitungan jarum analog:

```javascript
hourHand.style.transform = `rotate(${(hours * 30) + (minutes * 0.5)}deg)`;
minuteHand.style.transform = `rotate(${(minutes * 6) + (seconds * 0.1)}deg)`;
secondHand.style.transform = `rotate(${seconds * 6}deg)`;
```

- Jarum jam bergerak 30 derajat per jam.
- Jarum menit bergerak 6 derajat per menit.
- Jarum detik bergerak 6 derajat per detik.
- Tanggal ditampilkan dengan `Intl.DateTimeFormat('id-ID')`.

## 11. Penanda komponen untuk perubahan UI

Beberapa kotak div memiliki atribut seperti:

```html
data-ui-label="total-tugas"
```

Untuk mengubah tampilan, cari `data-ui-label` pada Blade atau cari nama class komponen di CSS. Atribut tersebut tidak mengubah tampilan dan berfungsi sebagai penanda area.

Daftar penanda utama:

| Penanda | Area |
|---|---|
| `ruang-fokus-kamu` | Bagian pembuka halaman |
| `total-tugas` | Kartu jumlah seluruh tugas |
| `tugas-selesai` | Kartu jumlah tugas selesai |
| `tugas-terlambat` | Kartu tugas melewati deadline |
| `progres-tugas` | Bar dan persentase progres |
| `pencapaian` | Pesan pencapaian |
| `tugas-baru` | Form tambah tugas |
| `ringkasan-rencana` | Daftar tugas, pencarian, dan filter |
| `atur-waktumu` | Bagian intro kalender |
| `panel-kalender` | Grid kalender |
| `agenda-harian` | Detail agenda tanggal |
| `navbar-sidebar` | Sidebar desktop dan header mobile |
| `jam-dinding-digital` | Jam analog dan digital |
| `form-tugas` | Form tambah atau ubah tugas |
| `kartu-tugas` | Satu kotak tugas pada daftar |
| `toolbar-kalender` | Navigasi bulan dan tombol hari ini |
| `grid-tanggal` | Sel tanggal pada kalender |

Contoh pola pencarian di CSS:

```css
data-ui-label tidak selalu perlu digunakan sebagai selector.
Gunakan class asli, misalnya `.stat-card`, `.progress-card`, `.calendar-panel`, atau `.sidebar-clock`.
```

## 12. Tantangan yang bisa dijawab

### Tantangan: ubah warna kartu statistik

Cari `.stat-card`, ubah nilai `background`, `border`, atau `box-shadow`.

### Tantangan: ubah ukuran judul

Cari `.intro h1`, `.calendar-intro h2`, atau `.login-heading h1`.

### Tantangan: ubah urutan filter tugas

Ubah array filter atau query pada `TaskController::index()`.

### Tantangan: tambah prioritas baru

Tambahkan aturan pada:

- Validasi `Rule::in(...)`.
- Mapping warna dan label pada Blade.
- OPSIONAL: constraint/database bila diperlukan.

### Tantangan: tambah tugas baru

Form menggunakan `POST /tasks`; controller menjalankan `store()`; model menyimpan ke tabel `tasks`.

### Tantangan: ubah tampilan deadline terlambat

Cek query status terlambat pada controller dan class `.is-overdue` pada halaman.

### Tantangan: tampilkan agenda pada tanggal lain

Pilih sel tanggal pada kalender; JavaScript mencari array `tasksByDate` sesuai `dateKey` lalu menjalankan `renderSelectedDay()`.

## 13. Perintah penting terminal

```bash
php artisan serve
php artisan migrate
php artisan migrate:status
php artisan test
php artisan schedule:work
php artisan tasks:send-deadline-reminders --dry-run
```

Penjelasan:

- `serve`: menjalankan server lokal.
- `migrate`: menjalankan migration dan membuat struktur tabel.
- `migrate:status`: menunjukkan migration sudah atau belum dijalankan.
- `test`: menjalankan seluruh PHPUnit test.
- `schedule:work`: menjalankan scheduler pengingat deadline.
- `--dry-run`: mengecek pengingat tanpa mengirim email.

## 14. Perintah presentasi singkat

> Aplikasi ini menggunakan Laravel sebagai backend. Route menerima permintaan, controller memvalidasi dan menjalankan aturan bisnis, model Eloquent berkomunikasi dengan MySQL, dan Blade menampilkan hasil. Setiap tugas terhubung dengan user melalui `user_id`, sehingga akun hanya dapat mengakses tugas miliknya. Kalender mengambil deadline milik user aktif lalu dikelompokkan oleh JavaScript berdasarkan tanggal. Jam memakai waktu lokal browser. Login melalui Firebase menghasilkan ID token, lalu Laravel memverifikasi token tersebut dan membuat session aplikasi.
