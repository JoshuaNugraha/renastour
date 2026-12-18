# Project Rules (Laravel 13)

## 1. Naming & Code Style
- **camelCase wajib** untuk semua variabel lokal, parameter method/fungsi, property class, dan nama method di PHP (contoh: `$tourPackage`, `$totalPrice`, `calculateFinalAmount()`).
- **PascalCase** untuk nama class, interface, trait, dan Enum (contoh: `BookingController`, `BookingService`, `BookingStatus`).
- **UPPER_SNAKE_CASE** untuk konstanta.
- **Pengecualian:** Nama kolom database, migration, nama field input form/request, dan payload JSON tetap menggunakan **snake_case** sesuai skema database/API (contoh: `$request->validated('customer_name')`, `$booking->total_price`).
- Wajib gunakan `declare(strict_types=1);` serta *type hint* lengkap pada parameter dan *return type* di setiap file PHP baru.

## 2. Arsitektur & Struktur Kode
- **Resource Controller Wajib:** Setiap Controller baru wajib dibuat menggunakan Artisan dengan flag `--resource`: `php artisan make:controller NamaController --resource` (misalnya `HomeController`, `TourController`, `TourDetailController`).
- **Form Request Wajib:** Setiap endpoint yang menerima input dari user wajib menggunakan `FormRequest` (`app/Http/Requests/`) untuk validasi dan otorisasi. Dilarang melakukan validasi langsung di dalam Controller menggunakan `$request->validate(...)`.
- **Service Layer Wajib:** Pisahkan *business logic*, transaksi database (`DB::transaction`), kalkulasi kompleks, dan integrasi pihak ketiga ke dalam Service class di `app/Services/` (contoh: `BookingService`). Controller harus tetap tipis (*thin controller*)—hanya menerima `FormRequest`, memanggil Service, lalu mengembalikan Response/View.
- **Enum Wajib:** Gunakan PHP Backed Enum di `app/Enums/` untuk semua nilai status, tipe, peran, atau kategori yang bersifat tetap (contoh: `enum BookingStatus: string`). Dilarang menggunakan *magic string* atau *magic number* untuk status/tipe di Controller, Service, maupun Model.

## 3. Best Practice Laravel 13
- **Struktur Aplikasi:** Ikuti konvensi Laravel 13 (`bootstrap/app.php` untuk middleware/exception/routing, `bootstrap/providers.php` untuk service providers, dan `routes/console.php` untuk scheduled/artisan commands).
- **Eloquent & Query:** Gunakan `casts()` method pada Model (termasuk casting kolom status ke Enum), hindari N+1 query dengan *eager loading* (`with()`), dan utamakan Eloquent/Query Builder dibandingkan query mentah.
- **Keamanan & Konsistensi:** Gunakan `$request->validated()` alih-alih `$request->all()` saat meneruskan data ke Service/Model. Jalankan `./vendor/bin/pint --dirty` setelah mengubah file PHP untuk menjaga konsistensi format kode.
- **Audit & Timestamp Wajib pada Model:** Setiap tabel/model wajib memiliki *timestamps* (`created_at`, `updated_at`) serta kolom audit `create_by` dan `update_by` (foreign key / ID user yang membuat dan memperbarui data, *nullable* jika operasi berasal dari sistem/CLI/seeder tanpa user login). Isi `create_by` saat *creating* dan `update_by` saat *updating* secara konsisten (melalui Model event / observer / Service), dan tetap jaga nama kolom database `create_by` & `update_by` dalam `snake_case` sementara variabel/property PHP di kode tetap memakai `camelCase`.