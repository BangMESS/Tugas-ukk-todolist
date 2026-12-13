# Todo-list Telkom School

Aplikasi daftar tugas berbasis Laravel 12, PHP, dan MySQL dengan login Firebase. Setiap akun hanya dapat melihat dan mengelola tugas miliknya.

## Fitur

- **Create:** tambah tugas dengan judul, catatan, deadline tanggal dan jam, kategori, serta prioritas.
- **Read:** lihat daftar tugas, tanggal dan jam sekarang, progres, kategori, deadline, serta waktu konfirmasi selesai.
- **Update:** ubah informasi tugas.
- **Delete:** hapus tugas dengan konfirmasi browser.
- Cari berdasarkan judul, catatan, atau kategori; filter semua, belum selesai, terlambat, dan selesai.
- Deadline yang sudah lewat otomatis ditandai merah selama tugas belum dikonfirmasi selesai.
- Tombol centang meminta konfirmasi sebelum menyelesaikan tugas dan menyimpan waktu penyelesaiannya.
- Login Google atau email/password melalui Firebase Authentication; email/password harus diverifikasi.
- Kepemilikan tugas disimpan di MySQL dan setiap permintaan tugas dibatasi ke akun yang sedang login.
- Email pengingat untuk deadline yang tinggal sekitar dua hari dan peringatan harian untuk tugas terlambat.
- Kalender deadline dengan status terlambat/selesai, hari libur 2026, dan jam lokal perangkat.

## Menjalankan project di komputer sendiri

Pastikan PHP, Composer, dan MySQL (misalnya melalui Laragon) tersedia.

1. Clone repository, lalu masuk ke folder project:

   ```sh
   git clone https://github.com/BangMESS/Tugas-ukk-todolist.git
   cd Tugas-ukk-todolist
   ```

2. Salin konfigurasi contoh dan pasang dependency PHP:

   ```powershell
   Copy-Item .env.example .env
   composer install
   ```

3. Pastikan phpMyAdmin memakai server Laragon yang sama dengan `.env` (`localhost:3306`). Dari tab **SQL** di phpMyAdmin, buat database kosong:

   ```sql
   CREATE DATABASE db_todolist
       CHARACTER SET utf8mb4
       COLLATE utf8mb4_unicode_ci;
   ```

4. Atur `.env` sesuai MySQL di komputer tersebut. Minimal, gunakan nilai yang sesuai untuk:

   ```dotenv
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=db_todolist
   DB_USERNAME=root
   DB_PASSWORD=
   ```

   Username dan password setiap komputer bisa berbeda. Jangan mengunggah atau membagikan `.env`. Konfigurasi ini menghubungkan Laravel ke MySQL lokal, bukan membuat database secara otomatis.

5. Isi konfigurasi Firebase Web App di `.env` dengan nilai yang ada di Firebase Console → Project settings → Your apps. `FIREBASE_API_KEY` adalah API key aplikasi web (bukan service-account key atau password):

   ```dotenv
   FIREBASE_PROJECT_ID=web-todolist-32dfb
   FIREBASE_API_KEY=isi_apiKey_dari_Web_App
   FIREBASE_AUTH_DOMAIN=web-todolist-32dfb.firebaseapp.com
   FIREBASE_STORAGE_BUCKET=web-todolist-32dfb.firebasestorage.app
   FIREBASE_MESSAGING_SENDER_ID=309639839244
   FIREBASE_APP_ID=1:309639839244:web:6c383bfb73f299566ff829
   FIREBASE_MEASUREMENT_ID=G-HTHPBW7MW8
   ```

   Di Firebase Console, aktifkan provider **Google** dan **Email/Password**, serta pastikan domain yang dipakai membuka aplikasi tersedia pada Authentication → Settings → Authorized domains. Untuk alamat `http://127.0.0.1:8000`, tambahkan `127.0.0.1`; bila membuka `http://localhost:8000`, pastikan `localhost` tersedia. Batasi API key ke domain/API yang diperlukan di Google Cloud. Jangan pernah mengunduh atau memasukkan private service-account JSON ke browser.

6. Siapkan kunci aplikasi, buat tabel dari migration, lalu jalankan server:

   ```sh
   php artisan key:generate
   php artisan migrate
   php artisan serve
   ```

   Buka URL yang ditampilkan Artisan, biasanya `http://127.0.0.1:8000`.

### Mengaktifkan pengiriman email pengingat

Email belum dikirim dengan konfigurasi bawaan `MAIL_MAILER=log`; mode tersebut hanya menulis pesan ke log lokal. Untuk pengiriman sungguhan, atur SMTP di `.env` (contoh Gmail):

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=tls
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=alamat-email-pengirim@gmail.com
MAIL_PASSWORD=app-password-email
MAIL_FROM_ADDRESS=alamat-email-pengirim@gmail.com
MAIL_FROM_NAME="${APP_NAME}"
```

Gunakan App Password yang dibuat di akun email dan simpan hanya di `.env` lokal. Jangan kirim password atau App Password lewat chat dan jangan commit `.env`. Setelah konfigurasi SMTP siap, jalankan scheduler Laravel agar memeriksa tugas setiap menit:

```powershell
php artisan schedule:work
```

Biarkan proses tersebut tetap berjalan saat ingin menerima pengingat. Untuk menguji sekali secara manual gunakan `php artisan tasks:send-deadline-reminders`; akun penerima harus sudah memverifikasi emailnya di Firebase. Pengingat awal dikirim saat deadline berada 47–48 jam ke depan; untuk tugas yang belum selesai dan sudah terlambat, email dikirim sekali per hari. Scheduler yang tidak berjalan berarti email tidak diperiksa/dikirim.

Tidak perlu menunggu dua hari untuk mencoba:

1. Buat tugas percobaan dengan deadline sekitar **47 jam 30 menit dari sekarang** untuk menguji pengingat deadline dekat, atau deadline **di masa lalu** untuk menguji peringatan terlambat.
2. Jalankan `php artisan tasks:send-deadline-reminders --dry-run` untuk memastikan tugas terdeteksi tanpa mengirim email atau mencatat pengingat.
3. Jalankan `php artisan tasks:send-deadline-reminders` untuk benar-benar mengirim pengingat. Dengan `MAIL_MAILER=log`, email hanya dicatat di `storage/logs/laravel.log`; dengan SMTP, email benar-benar dikirim dan pengingat dicatat agar tidak berulang.

Hapus tugas percobaan setelah selesai. Pengingat terlambat yang sungguhan hanya dikirim sekali per hari untuk setiap tugas.

Untuk mengecek status migration gunakan `php artisan migrate:status`. Migration hanya menambahkan/mengubah struktur tabel dan tidak menghapus data. **Jangan gunakan `php artisan migrate:fresh` pada database yang berisi data penting**, karena perintah itu menghapus semua tabel lalu membuatnya kembali.

## Bentuk tabel

Migration membangun tabel secara bertahap:

1. `2026_11_10_045653_create_tasks_table.php` membuat tabel awal beserta kolom `id` dan timestamp.
2. `2026_11_10_060000_add_task_fields_to_tasks_table.php` menambahkan judul, catatan, tanggal deadline awal, dan status selesai.
3. `2026_11_11_000001_enhance_tasks_table.php` menambahkan deadline tanggal+jam, kategori, prioritas, dan waktu selesai. Tanggal dari format lama dipertahankan sebagai deadline pukul 23:59, kemudian kolom tanggal lama dihapus.
4. `2026_11_13_000001_add_task_deadline_index.php` menambahkan index gabungan status/deadline agar pencarian tugas terlambat tetap efisien.
5. `2026_11_13_000002_add_firebase_identity_to_users_table.php` menambahkan Firebase UID unik ke `users` dan relasi pemilik tugas (`tasks.user_id`).
6. `2026_11_13_000003_create_task_reminder_logs_table.php` mencatat pengingat yang sudah dikirim agar scheduler tidak mengulang email setiap menit.

Kolom akhir:

| Kolom | Kegunaan |
|---|---|
| `id` | ID unik untuk setiap tugas |
| `user_id` | ID akun pemilik; foreign key ke `users.id` |
| `title` | Judul wajib, maksimal 120 karakter |
| `description` | Catatan tambahan, opsional |
| `deadline_at` | Tanggal dan jam deadline, opsional |
| `category` | Kategori tugas, opsional |
| `priority` | `low`, `medium`, atau `high` |
| `is_completed` | Status selesai atau belum selesai |
| `completed_at` | Waktu tugas dikonfirmasi selesai |
| `created_at`, `updated_at` | Waktu data dibuat dan terakhir diubah |

Database `db_todolist` harus dibuat terlebih dahulu; Laravel migration membuat tabel-tabelnya, bukan database MySQL-nya. Setelah migration berhasil, klik tombol **Refresh** di phpMyAdmin. Database dan tabel akan terlihat jika phpMyAdmin terhubung ke MySQL host/port yang sama dengan `.env`.

### Login dan keamanan akun

- Halaman `/login` menggunakan Firebase Web SDK untuk Google Popup atau email/password; halaman `/register` khusus untuk membuat akun email/password baru. Akun email/password harus mengklik tautan verifikasi yang dikirim Firebase sebelum login.
- Browser mengirim Firebase ID token ke Laravel. `FirebaseIdTokenVerifier` memeriksa tanda tangan token dengan signing keys Google dan memvalidasi project, issuer, masa berlaku, serta UID; Laravel kemudian membuat session sendiri.
- Tugas yang dibuat sebelum login masih memiliki `user_id = null`. Hanya akun Firebase pertama yang masuk yang mengklaim tugas-tugas lama tersebut. Akun Firebase berikutnya tidak mewarisi tugas tanpa pemilik; tugas baru disimpan hanya pada akun yang sedang login.
- Karena klaim tugas lama otomatis diberikan kepada akun pertama, gunakan fitur ini hanya pada komputer/situs privat yang kamu kendalikan. Sebelum situs dibuka untuk umum atau dipasang di hosting, tambahkan kebijakan pemilik/allowlist terlebih dahulu.
- `FIREBASE_API_KEY` di `.env` merupakan konfigurasi client Firebase dan tetap harus dibatasi pada domain yang diizinkan. Jangan memasukkan kredensial email, password, App Password, atau service-account key ke repository.

### Kalender tugas

Menu samping **Kalender** membuka `/calendar`. Pilih tanggal atau pindah bulan untuk melihat deadline milik akun aktif. Tanggal dengan semua tugas selesai ditandai hijau tua dan centang; tanggal dengan sebagian tugas selesai berwarna hijau muda; tanggal dengan tugas lewat deadline yang belum selesai berwarna abu-abu; hari libur/cuti bersama berwarna merah. Jika status tugas dan hari libur bertepatan, status tugas ditampilkan. Daftar hari libur/cuti bersama 2026 berada di `config/indonesia_holidays.php` dan perlu diperbarui setiap tahun. Jam serta tanggal pada panel samping mengikuti waktu lokal browser/perangkat, bukan zona waktu server.

### Jika database tidak terlihat di phpMyAdmin

1. Buka `http://localhost/phpmyadmin/` dan login ke server MySQL Laragon pada port `3306`. Konfigurasi phpMyAdmin Laragon di project ini memakai `localhost:3306`, sama dengan `127.0.0.1:3306` di `.env`.
2. Gunakan username dan password MySQL lokal dari `.env` (jangan kirim nilainya melalui chat).
3. Tekan **Refresh** pada panel kiri. Database yang harus dipilih adalah `db_todolist`; tabel `tasks` dibuat oleh `php artisan migrate`.
4. Verifikasi koneksi dari terminal dengan `php artisan db:show --database=mysql` dan `php artisan db:table tasks --database=mysql`. Jika kedua perintah menampilkan `db_todolist`, tapi phpMyAdmin tidak, pastikan phpMyAdmin login ke server/akun MySQL yang sama—jangan membuat database kedua di server berbeda.

## Penjelasan alur kode untuk ujian

### 1. Route menerima permintaan

`routes/web.php` menghubungkan URL dan HTTP method ke controller. Route daftar dan CRUD berada di middleware `auth`; tamu diarahkan ke `/login`:

- `GET /login` menampilkan halaman login.
- `POST /auth/firebase/session` memverifikasi ID token lalu membuat session Laravel.
- `GET /` menampilkan daftar milik pengguna yang sedang login.
- `POST /tasks` menyimpan tugas baru.
- `PUT /tasks/{task}` mengubah tugas.
- `PATCH /tasks/{task}/toggle` mengonfirmasi selesai atau mengembalikan status menjadi belum selesai.
- `DELETE /tasks/{task}` menghapus tugas.

Route menggunakan nama seperti `tasks.store`; Blade memanggil nama itu lewat `route(...)` agar URL tidak ditulis berulang-ulang. Form ubah punya halaman sendiri di `GET /tasks/{task}/edit` (`tasks.edit`), sedangkan form tambah tetap berada di halaman utama. Kedua form menggunakan partial `resources/views/tasks/_form.blade.php` agar aturan dan field input konsisten.

### 2. Controller menjalankan aturan aplikasi

`app/Http/Controllers/Auth/FirebaseSessionController.php` memverifikasi sesi Firebase, mencocokkan UID dengan akun Laravel, dan mengakhiri session saat logout. `app/Http/Controllers/TaskController.php` menangani proses CRUD:

- `index()` memvalidasi kata pencarian dan filter, mengambil tugas lewat relasi akun yang login, lalu mengirim data ke view.
- `store()` memvalidasi input dan membuat record melalui relasi akun tersebut.
- `edit()`, `update()`, `toggle()`, dan `destroy()` mencari tugas di dalam relasi pemilik. Tugas milik akun lain menghasilkan 404.
- `toggle()` mengubah `is_completed`. Saat selesai, `completed_at` diisi waktu sekarang; saat dibatalkan, nilainya dikosongkan.
- `destroy()` menghapus record.

Aturan validasi mencegah judul kosong, deadline dengan format salah, kategori terlalu panjang, dan prioritas di luar pilihan yang diizinkan. Laravel mengembalikan pesan validasi ke form jika input salah.

### 3. Model menjadi penghubung ke tabel

`app/Models/Task.php` adalah model Eloquent untuk tabel `tasks`; `app/Models/User.php` menghubungkan satu akun dengan banyak tugas melalui `tasks()`. `$fillable` membatasi kolom yang boleh diisi dari input aplikasi. `casts()` mengubah kolom tanggal dan boolean ke tipe PHP yang sesuai.

Contoh `$user->tasks()->create([...])` membuat tugas milik akun; relasi yang sama membatasi pembacaan dan perubahan agar pengguna tidak dapat mengakses tugas akun lain.

### 4. View merender halaman

`resources/views/welcome.blade.php` menampilkan form dan daftar tugas. Blade memakai `{{ ... }}` untuk menampilkan nilai yang di-escape, `@foreach` untuk daftar, `@error` untuk pesan validasi, serta `@csrf` untuk melindungi form dari permintaan lintas situs. CSS responsif ada di `public/css/app.css`.

Browser menampilkan dialog konfirmasi ketika tombol centang ditekan. Jika pengguna setuju, form mengirim `PATCH`; controller menyimpan status dan waktu konfirmasi. Dialog ini membantu mencegah salah klik, sedangkan perubahan status sebenarnya tetap dilakukan dan divalidasi di server.

### 5. Cara kerja deadline terlambat

Waktu aplikasi diatur ke `Asia/Jakarta`. Controller membandingkan `deadline_at` dengan waktu saat halaman diminta. Tugas masuk filter **Terlambat** jika deadline sudah lewat **dan** `is_completed` masih `false`. View menandai baris dan teks deadline dengan warna merah. Ini dihitung setiap kali halaman dimuat, jadi tidak membutuhkan cron job.

Menyimpan deadline sebagai satu kolom `DATETIME` memungkinkan tanggal dan jam dibandingkan sekaligus. Nilai form HTML `datetime-local` divalidasi di controller sebelum disimpan.

### Urutan singkat saat presentasi

> “Route menerima request dan memanggil controller. Controller memvalidasi data, lalu memakai model Eloquent untuk membaca atau mengubah tabel MySQL. Hasilnya dikirim ke Blade untuk dirender. Deadline disimpan sebagai datetime; jika sudah lewat dan tugas belum selesai, controller memasukkannya ke filter terlambat dan view menandainya merah. Saat saya konfirmasi, aplikasi menyimpan status selesai beserta waktu konfirmasinya.”

## Guidebook PSAJ

Penjelasan route, CRUD, database, autentikasi, kalender, jam, penanda komponen, tantangan, dan perintah terminal tersedia di [GUIDEBOOK_PSAJ.md](GUIDEBOOK_PSAJ.md).

## Tes

Tes menggunakan SQLite in-memory agar tidak mengubah database MySQL lokal:

```sh
php artisan test
```
