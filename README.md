# Rencana — aplikasi daftar tugas

Aplikasi daftar tugas sederhana berbasis Laravel. Fitur yang tersedia:

- Menambah, mengubah, dan menghapus tugas.
- Menandai tugas selesai atau belum selesai.
- Menambahkan catatan dan batas waktu opsional.
- Mencari tugas dan memfilter tugas berdasarkan status.
- Melihat jumlah tugas dan progres penyelesaian.

## Menjalankan aplikasi setelah clone

1. Pastikan PHP, Composer, dan MySQL tersedia di komputer.
2. Salin `.env.example` menjadi `.env`, lalu pasang dependency PHP:

   ```sh
   Copy-Item .env.example .env
   composer install
   ```

3. Buat database kosong melalui phpMyAdmin, lalu atur `.env` agar `DB_CONNECTION=mysql` dan nilai `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, serta `DB_PASSWORD` cocok dengan MySQL lokal.
4. Dari folder project, jalankan:

   ```sh
   php artisan key:generate
   php artisan migrate
   php artisan serve
   ```

5. Buka alamat lokal yang ditampilkan Artisan di browser. Tampilan menggunakan CSS lokal, jadi tidak memerlukan proses build frontend.

Jangan membagikan atau memasukkan file `.env` ke Git. Setiap komputer harus menggunakan kredensial database lokalnya sendiri.

## Menjalankan tes

```sh
php artisan test
```

Tes menggunakan SQLite in-memory dan tidak mengubah database MySQL lokal.
