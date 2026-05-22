# Database KOPDOSKAR

File utama:

```text
database/kopdoskar_schema.sql
```

Patch tambahan untuk database yang sudah pernah di-import sebelum fitur foto anggota:

```text
database/alter_members_add_photo.sql
```

Cara import di XAMPP:

1. Jalankan Apache dan MySQL dari XAMPP Control Panel.
2. Buka `http://localhost/phpmyadmin`.
3. Pilih tab `Import`.
4. Pilih file `database/kopdoskar_schema.sql`.
5. Klik `Import`.

Jika database sudah ada dan hanya ingin menambahkan fitur foto anggota, import file `database/alter_members_add_photo.sql`.

Database yang dibuat:

```text
kopdoskar_db
```

## Akun Awal

| Role | Email | Password |
| --- | --- | --- |
| Admin | admin@kopdoskar.local | admin123 |
| Petugas | petugas@kopdoskar.local | petugas123 |
| Anggota | anggota@kopdoskar.local | anggota123 |

Password disimpan menggunakan `password_hash()` PHP dan nanti diverifikasi dengan `password_verify()`.

## Relasi Utama

- `roles` memiliki banyak `users`.
- `members` bisa memiliki satu akun `users` untuk role anggota.
- `members` memiliki banyak `savings`.
- `members` memiliki banyak `loans`.
- `loans` memiliki banyak `loan_installments`.
- `inventory_categories` memiliki banyak `inventory_items`.
- `inventory_items` memiliki banyak `inventory_movements`.
- `product_categories` memiliki banyak `products`.
- `users` memiliki banyak `cart_items` dan `orders`.
- `orders` memiliki banyak `order_items`.
- `users` sebagai kasir memiliki banyak `kasir_transactions`.
- `kasir_transactions` memiliki banyak `kasir_transaction_items`.

## Catatan Desain

- Semua nominal uang memakai `DECIMAL(15,2)`.
- Relasi memakai InnoDB dan foreign key.
- Input login dan transaksi wajib memakai prepared statement di PHP.
- Status memakai `ENUM` agar data lebih konsisten untuk tahap awal PHP Native.
- Kolom kode seperti `member_number`, `transaction_code`, `loan_code`, dan `product_code` dibuat unik agar mudah dipakai untuk pencarian dan struk.
