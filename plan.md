# Rencana Implementasi: Fitur Pencatatan Mutasi Stok Kopi (`plan.md`)

Implementasi dibagi menjadi **5 langkah independen**. Setiap langkah dinyatakan selesai atau gagal secara mandiri dan dicatat dalam **satu commit terpisah** secara berurutan.

## Langkah 1 — Spesifikasi Produk, Bentuk Data, Kontrak API, dan Rencana Kerja
- **Target File**: `PRD.md`, `erd.md`, `openapi.yaml`, `plan.md`
- **Pekerjaan**: Menuliskan batasan masalah, target pengguna, *out of scope*, minimal 3 *acceptance criteria* yang dapat gagal (termasuk aturan bisnis khusus), rancangan ERD beserta constraint database, kontrak OpenAPI lengkap dengan response sukses dan error, serta rencana implementasi 5 langkah.
- **Kriteria Selesai**: Keempat file dokumentasi tersimpan di root repository, valid secara struktur, dan menjadi commit pertama sebelum kode aplikasi maupun test ditulis.

## Langkah 2 — Skema Database (Migration) dan Relasi Model Eloquent
- **Target File**: `backend/database/migrations/2026_11_29_000001_create_stock_movements_table.php`, `backend/app/Models/StockMovement.php`, `backend/app/Models/Coffee.php`
- **Pekerjaan**: Membuat migration tabel `stock_movements` dengan penegakan constraint di level database (`unique` pada `reference_code`, `foreignId` ke `coffees` dan `users`, `nullable` pada `notes`, serta composite index), lalu mendefinisikan model `StockMovement` beserta relasi `hasMany` pada model `Coffee`.
- **Kriteria Selesai**: File migration dan model tersedia, sintaks valid, dan seluruh migration dapat dijalankan tanpa error pada database uji.

## Langkah 3 — Penulisan Feature Test Lebih Dulu (TDD Red Phase)
- **Target File**: `backend/tests/Feature/StockMovementTest.php`
- **Pekerjaan**: Menulis *feature test* otomatis untuk seluruh *acceptance criteria* (AC-1 penolakan stok minus `422`, AC-2 penolakan `reference_code` duplikat `422`, AC-3 penolakan mutasi `out` ke-4 pada hari yang sama `422`, AC-4 penolakan mutasi `out >= 50` tanpa `notes` `422`, serta AC-5 skenario sukses `in`/`out` dan penolakan `401` tanpa token).
- **Kriteria Selesai**: Commit test masuk sebelum kode implementasi controller/route. Saat `php artisan test --filter=StockMovementTest` dijalankan, seluruh test baru berstatus **FAIL (merah)** karena endpoint belum tersedia.

## Langkah 4 — Implementasi Backend API Mutasi Stok (TDD Green Phase)
- **Target File**: `backend/app/Http/Controllers/Api/StockMovementController.php`, `backend/routes/api.php`
- **Pekerjaan**: Mengimplementasikan controller `index` dan `store` pada `/api/coffees/{coffee}/movements` di dalam middleware `auth:sanctum`, memvalidasi input dan seluruh aturan bisnis (AC-1 s.d. AC-4) secara atomik dalam `DB::transaction()` dengan row locking (`lockForUpdate`), lalu memperbarui `coffees.stock`.
- **Kriteria Selesai**: Saat `php artisan test` dijalankan **tanpa mengubah file `StockMovementTest.php`**, seluruh test (termasuk test lama dan seluruh test baru) berstatus **PASS (hijau)**.

## Langkah 5 — Integrasi Frontend Vue dan Verifikasi End-to-End via Docker Compose
- **Target File**: `frontend/src/services/api.js`, `frontend/src/views/CoffeeInventoryView.vue`
- **Pekerjaan**: Menambahkan fungsi API mutasi stok pada `api.js` serta tombol dan modal **Mutasi Stok** pada `CoffeeInventoryView.vue` untuk melihat riwayat mutasi, mencatat mutasi `in`/`out`, dan menampilkan pesan error `422` dari backend.
- **Kriteria Selesai**: Aplikasi di-build ulang dan dijalankan melalui `docker compose up -d --build`, fitur mutasi stok berfungsi penuh dari frontend (`http://localhost:3000`), stok kopi otomatis terbarui, dan validasi aturan bisnis `422` tampil di antarmuka pengguna.
