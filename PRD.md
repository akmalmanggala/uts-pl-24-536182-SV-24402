# PRD: Pencatatan Mutasi Stok Kopi (Stock Movements)

## 1. Masalah
Pada aplikasi inventaris *Kopi Nusantara* saat ini, perubahan jumlah stok kopi hanya bisa dilakukan dengan mengedit langsung angka `stock` pada form produk kopi. Cara ini menimbulkan tiga masalah operasional:
1. Tidak ada riwayat (*audit trail*) kapan stok masuk atau keluar, berapa jumlahnya, dan siapa operator yang mencatatnya.
2. Operator gudang dapat secara tidak sengaja memasukkan pengurangan stok melebihi stok yang tersedia atau menginput transaksi pengeluaran yang sama berulang kali dalam sehari.
3. Pengeluaran stok dalam jumlah besar tidak tercatat alasannya, sehingga menyulitkan rekonsiliasi stok bulanan.

## 2. Penggunanya Siapa
- **Operator Gudang / Admin Roastery** yang sudah terautentikasi menggunakan Laravel Sanctum pada aplikasi web *Kopi Nusantara*. Operator ini bertugas mencatat stok masuk (hasil sangrai baru) dan stok keluar (pengiriman pesanan atau sampel) untuk setiap varian kopi.

## 3. Out of Scope
Fitur ini sengaja membatasi cakupan agar tetap fokus dan terukur. Hal berikut **tidak** termasuk dalam implementasi:
- Penghapusan atau pengeditan catatan mutasi stok yang sudah tersimpan (*stock movements* bersifat *append-only* demi integritas audit).
- Manajemen multi-gudang (*multi-warehouse*) atau transfer stok antar cabang.
- Pembuatan laporan PDF/Excel ekspor mutasi stok atau notifikasi email/WhatsApp otomatis.
- Manajemen *role-based access control* (RBAC) selain autentikasi Sanctum yang sudah ada.

## 4. Acceptance Criteria
Semua kriteria berikut harus lulus pengujian otomatis (*feature test*) dan dapat diverifikasi melalui API maupun antarmuka web:

1. **AC-1 — Penolakan Stok Minus (HTTP 422):**
   Permintaan `POST /api/coffees/{coffee}/movements` dengan `type = "out"` dan `quantity` lebih besar daripada nilai `stock` kopi saat ini **harus ditolak** dengan status `422 Unprocessable Entity`, dan nilai `coffees.stock` tidak boleh berubah.
2. **AC-2 — Penolakan Kode Referensi Duplikat (HTTP 422):**
   Permintaan `POST /api/coffees/{coffee}/movements` dengan `reference_code` yang sudah pernah digunakan pada catatan mutasi lain **harus ditolak** dengan status `422 Unprocessable Entity` (keunikan juga ditegakkan di database dengan constraint `UNIQUE`).
3. **AC-3 — Batas Maksimal 3 Mutasi Keluar per Hari per Kopi (Aturan Bisnis Khusus, HTTP 422):**
   Untuk mencegah kesalahan input berulang oleh operator gudang, satu produk kopi hanya diperbolehkan memiliki maksimal **3 kali** mutasi bertipe `out` pada tanggal kalender yang sama. Permintaan mutasi `out` **ke-4** untuk kopi yang sama pada hari yang sama **harus ditolak** dengan status `422 Unprocessable Entity`.
4. **AC-4 — Wajib Catatan Alasan untuk Pengeluaran Besar (Aturan Bisnis Khusus, HTTP 422):**
   Mutasi bertipe `out` dengan `quantity >= 50` unit wajib menyertakan keterangan alasan pada kolom `notes`. Jika `notes` kosong atau `null`, permintaan **harus ditolak** dengan status `422 Unprocessable Entity`.
5. **AC-5 — Sinkronisasi Stok & Riwayat Mutasi (HTTP 201 & 200):**
   Mutasi `in` yang valid mengembalikan `201 Created` dan otomatis menambah `coffees.stock` sebesar `quantity`. Mutasi `out` yang valid mengembalikan `201 Created` dan otomatis mengurangi `coffees.stock` sebesar `quantity`. `GET /api/coffees/{coffee}/movements` mengembalikan daftar riwayat mutasi terbaru (`200 OK`). Seluruh endpoint menolak permintaan tanpa token Sanctum dengan `401 Unauthorized`.
