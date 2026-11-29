# ERD: Fitur Pencatatan Mutasi Stok Kopi (`stock_movements`)

## 1. Diagram Relasi Entitas

```mermaid
erDiagram
    users ||--o{ stock_movements : "mencatat (user_id)"
    coffees ||--o{ stock_movements : "memiliki riwayat (coffee_id)"

    users {
        bigint id PK
        string name
        string email UK
        string password
        timestamp created_at
        timestamp updated_at
    }

    coffees {
        bigint id PK
        string name
        string sku UK
        string origin
        string process
        string roast_level
        unsignedInteger price
        unsignedInteger stock
        string flavor_notes "nullable"
        timestamp created_at
        timestamp updated_at
    }

    stock_movements {
        bigint id PK
        bigint coffee_id FK "NOT NULL, ON DELETE CASCADE"
        bigint user_id FK "NOT NULL, ON DELETE RESTRICT"
        string reference_code UK "VARCHAR(50), NOT NULL"
        enum type "in | out, NOT NULL"
        unsignedInteger quantity "NOT NULL"
        string notes "VARCHAR(255), NULLABLE"
        timestamp created_at
        timestamp updated_at
    }
```

## 2. Spesifikasi Tabel Baru: `stock_movements`

| Kolom | Tipe Data | Constraint Database | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PRIMARY KEY`, `AUTO_INCREMENT` | Identitas unik catatan mutasi stok. |
| `coffee_id` | `BIGINT UNSIGNED` | `NOT NULL`, `FOREIGN KEY -> coffees(id) ON DELETE CASCADE` | Menghubungkan mutasi ke varian kopi terkait. |
| `user_id` | `BIGINT UNSIGNED` | `NOT NULL`, `FOREIGN KEY -> users(id) ON DELETE RESTRICT` | Operator/admin yang mencatat mutasi stok. |
| `reference_code` | `VARCHAR(50)` | `NOT NULL`, `UNIQUE` | Kode referensi dokumen/batch mutasi (mis. `MOV-2026-001`), tidak boleh duplikat. |
| `type` | `VARCHAR(10)` | `NOT NULL` | Jenis mutasi stok: `in` (masuk) atau `out` (keluar). |
| `quantity` | `INT UNSIGNED` | `NOT NULL` | Jumlah bungkus kopi yang masuk atau keluar (minimal 1, non-negatif). |
| `notes` | `VARCHAR(255)` | `NULLABLE` | Catatan opsional; wajib diisi melalui aturan aplikasi jika `type = out` dan `quantity >= 50`. |
| `created_at` | `TIMESTAMP` | `NULLABLE` | Waktu pencatatan mutasi (digunakan juga untuk evaluasi batas 3 mutasi `out` per hari). |
| `updated_at` | `TIMESTAMP` | `NULLABLE` | Waktu pembaruan record. |

## 3. Indeks & Penegakan Integritas di Database
1. **Primary Key (`id`)**: Menjamin setiap baris mutasi teridentifikasi unik.
2. **Unique Constraint (`reference_code`)**: Ditegakkan langsung di level database (`$table->string('reference_code', 50)->unique()`) agar tidak mungkin ada dua mutasi dengan kode referensi sama bahkan dalam kondisi *race condition*.
3. **Foreign Key (`coffee_id`, `user_id`)**: Menjamin setiap catatan mutasi selalu merujuk ke kopi dan pengguna yang valid di database.
4. **Composite Index (`coffee_id`, `type`, `created_at`)**: Mempercepat query pengecekan batas maksimal 3 mutasi `out` per kopi pada tanggal hari yang sama.
