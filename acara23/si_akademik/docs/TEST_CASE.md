# Test Case — Manual Blackbox Testing (Acara 23)

Ruang lingkup: `/register`, `/login`, `/mahasiswa` (GET, POST, PUT, DELETE).
Metode: Equivalence Partitioning, eksekusi manual via Postman.

| ID | Skenario | Data Uji | Hasil Diharapkan | Hasil Aktual | Status |
|----|----------|----------|-------------------|--------------|--------|
| TC01 | NIM valid dan lengkap (`MahasiswaController::store`) | `nim=220100123, nama, prodi` terisi, header `Authorization: Bearer <token>` | 201 Created | | |
| TC02 | NIM kosong (partisi tidak valid) | `nim=""` | 400 Bad Request | | |
| TC03 | NIM duplikat (partisi tidak valid) | `nim` sama dengan data lain yang sudah ada | 422 Unprocessable Entity | | |
| TC04 | Login kredensial benar (`AuthController::login`) | `username` & `password` benar | 200 OK, token diterima | | |
| TC05 | Login kredensial salah | `password` salah | 401 Unauthorized | | |
| TC06 | Akses store tanpa token (`Auth::requireAuth`) | request `POST /mahasiswa` tanpa header `Authorization` | 401 Unauthorized | | |
| TC07 | Update data valid dengan token (`MahasiswaController::update`) | `id` ada, `nim/nama/prodi` lengkap, token valid | 200 OK | | |
| TC08 | Update ID tidak ditemukan | `id=99999` | 404 Not Found | | |
| TC09 | Update tanpa token | request `PUT /mahasiswa?id=1` tanpa header `Authorization` | 401 Unauthorized | | |
| TC10 | Update NIM kosong (partisi tidak valid) | `nim=""` | 400 Bad Request | | |
| TC11 | Update NIM duplikat milik mahasiswa lain (partisi tidak valid) | `nim` dipakai data lain | 422 Unprocessable Entity | | |
| TC12 | Destroy ID valid dengan token (`MahasiswaController::destroy`) | `id` ada, token valid | 200 OK | | |
| TC13 | Destroy ID tidak ditemukan | `id=99999` | 404 Not Found | | |
| TC14 | Destroy tanpa token | request `DELETE /mahasiswa?id=1` tanpa header `Authorization` | 401 Unauthorized | | |

TC01–TC06 dari prosedur wajib. TC07–TC14 tambahan Tugas Praktik Mandiri (8 test case, minimal 5 diminta), cakup `update` dan `destroy`.

Kolom **Hasil Aktual** dan **Status** diisi manual sesudah eksekusi di Postman.

## Bug ditemukan saat perancangan TC03 / TC11

Kode awal (Acara 17–20) tidak menolak NIM duplikat: tabel `mahasiswa` tidak punya unique key di `nim`, dan `MahasiswaController::store()` / `update()` tidak menangkap `PDOException`. Hasil aktual sebelum perbaikan: **201/200 (Fail)**, bukan 422.

Perbaikan (sudah diterapkan, lihat retest di bawah):

1. `docs/migration_unique_nim.sql` — tambah unique key `nim` di tabel `mahasiswa`.
2. `app/models/Mahasiswa.php` — `create()` tak lagi menelan `PDOException`, dibiarkan menjalar ke controller.
3. `app/controllers/MahasiswaController.php` — `store()` dan `update()` tangkap `PDOException`, cek `$e->getCode() === '23000'` (kode SQLSTATE untuk duplicate-entry), balas 422 kalau duplikat, 500 kalau error lain.

## Retest TC03 / TC11 (setelah perbaikan)

1. Jalankan `docs/migration_unique_nim.sql` di `db_workshop` lewat phpMyAdmin/HeidiSQL.
2. Ulangi TC03: POST `/mahasiswa` dengan `nim` yang sudah ada di tabel. Diharapkan 422, body `errors.nim = "NIM sudah terdaftar"`.
3. Ulangi TC11: PUT `/mahasiswa?id=<id lain>` dengan `nim` milik data lain. Diharapkan 422 juga.
4. Catat hasil aktual baru di tabel atas, ubah Status jadi Pass.
