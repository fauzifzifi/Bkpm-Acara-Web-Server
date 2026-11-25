# API Documentation — SI Akademik (Smart Village)

**Base URL:** `http://localhost/si_akademik/public`  
**Format:** JSON (`Content-Type: application/json`)  
**Autentikasi:** JWT Bearer Token (expire 5 menit)

---

## Ringkasan Endpoint

| Method | URL | Controller::Method | Auth | Keterangan |
|--------|-----|--------------------|------|------------|
| POST | `/register` | AuthController::register() | Tidak | Daftar pengguna baru |
| POST | `/login` | AuthController::login() | Tidak | Login, dapat token |
| GET | `/mahasiswa` | MahasiswaController::index() | Tidak | Ambil semua data mahasiswa |
| GET | `/mahasiswa?id={id}` | MahasiswaController::index() | Tidak | Ambil satu mahasiswa |
| POST | `/mahasiswa` | MahasiswaController::store() | **Ya** | Tambah mahasiswa |
| PUT | `/mahasiswa?id={id}` | MahasiswaController::update() | **Ya** | Update mahasiswa |
| DELETE | `/mahasiswa?id={id}` | MahasiswaController::destroy() | **Ya** | Hapus mahasiswa |

---

## Peta Router

```
Router::dispatch()
├── /register  → AuthController::register()
├── /login     → AuthController::login()
└── /mahasiswa
    ├── GET    → MahasiswaController::index()
    ├── POST   → MahasiswaController::store()   [Auth]
    ├── PUT    → MahasiswaController::update()  [Auth]
    └── DELETE → MahasiswaController::destroy() [Auth]
```

---

## Autentikasi

Endpoint yang membutuhkan autentikasi wajib menyertakan header:

```
Authorization: Bearer <token>
```

Token diperoleh dari response `/login`. Token berlaku selama **5 menit**.  
Jika token tidak ada atau kedaluwarsa, server mengembalikan `401 Unauthorized`.

---

## 1. POST /register

**Controller:** `AuthController::register()`  
**Autentikasi:** Tidak diperlukan

### Headers

```
Content-Type: application/json
```

### Request Body

```json
{
  "username": "fauzi",
  "email": "fauzi@test.com",
  "password": "rahasia123"
}
```

| Field | Tipe | Wajib | Keterangan |
|-------|------|-------|------------|
| username | string | Ya | Unik, maks 50 karakter |
| email | string | Ya | Unik, maks 100 karakter |
| password | string | Ya | Akan di-hash bcrypt |

### Response 201 Created — Sukses

```json
{
  "success": true,
  "message": "Registrasi berhasil",
  "data": {
    "id": 2
  }
}
```

### Response 400 Bad Request — Field kosong

```json
{
  "success": false,
  "message": "Username, email, dan password wajib diisi",
  "data": null
}
```

### Response 409 Conflict — Username/email sudah ada

```json
{
  "success": false,
  "message": "Username atau email sudah terdaftar",
  "data": null
}
```

### Response 405 Method Not Allowed

```json
{
  "success": false,
  "message": "Method tidak diizinkan",
  "data": null
}
```

---

## 2. POST /login

**Controller:** `AuthController::login()`  
**Autentikasi:** Tidak diperlukan

### Headers

```
Content-Type: application/json
```

### Request Body

```json
{
  "username": "fauzi",
  "password": "rahasia123"
}
```

| Field | Tipe | Wajib | Keterangan |
|-------|------|-------|------------|
| username | string | Ya | Username terdaftar |
| password | string | Ya | Password plaintext |

### Response 200 OK — Sukses

```json
{
  "success": true,
  "message": "Login berhasil",
  "data": {
    "token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpZCI6MSwicm9sZSI6InVzZXIiLCJleHAiOjE3MzI1NTEyMDB9.abc123",
    "role": "user"
  }
}
```

### Response 401 Unauthorized — Kredensial salah

```json
{
  "success": false,
  "message": "Username atau password salah",
  "data": null
}
```

---

## 3. GET /mahasiswa

**Controller:** `MahasiswaController::index()`  
**Autentikasi:** Tidak diperlukan

### Ambil Semua Mahasiswa

**URL:** `GET /mahasiswa`

#### Response 200 OK

```json
{
  "success": true,
  "message": "Data berhasil diambil",
  "data": [
    {
      "id": 1,
      "nim": "E41250341",
      "nama": "Fauzi Rafi Updated",
      "prodi": "Teknik Informatika",
      "created_at": "2026-11-25 14:12:49"
    }
  ]
}
```

### Ambil Satu Mahasiswa

**URL:** `GET /mahasiswa?id=1`

#### Response 200 OK — Data ditemukan

```json
{
  "success": true,
  "message": "Data berhasil diambil",
  "data": {
    "id": 1,
    "nim": "E41250341",
    "nama": "Fauzi Rafi Updated",
    "prodi": "Teknik Informatika",
    "created_at": "2026-11-25 14:12:49"
  }
}
```

#### Response 404 Not Found

```json
{
  "success": false,
  "message": "Data tidak ditemukan",
  "data": null
}
```

---

## 4. POST /mahasiswa

**Controller:** `MahasiswaController::store()`  
**Autentikasi:** **Diperlukan** (`Authorization: Bearer <token>`)

### Headers

```
Content-Type: application/json
Authorization: Bearer <token>
```

### Request Body

```json
{
  "nim": "E41250342",
  "nama": "Budi Santoso",
  "prodi": "Teknik Informatika"
}
```

| Field | Tipe | Wajib | Keterangan |
|-------|------|-------|------------|
| nim | string | Ya | Harus tepat 9 karakter |
| nama | string | Ya | Maks 100 karakter |
| prodi | string | Ya | Maks 50 karakter |

### Response 201 Created — Sukses

```json
{
  "success": true,
  "message": "Data berhasil ditambahkan",
  "data": {
    "id": 2
  }
}
```

### Response 400 Bad Request — Field kosong

```json
{
  "success": false,
  "message": "Field nim, nama, dan prodi wajib diisi",
  "data": null
}
```

### Response 422 Unprocessable Entity — NIM tidak valid

```json
{
  "success": false,
  "message": "Data tidak valid",
  "data": null,
  "errors": {
    "nim": "Format NIM tidak valid, harus 9 digit"
  }
}
```

### Response 401 Unauthorized — Token tidak ada/kedaluwarsa

```json
{
  "success": false,
  "message": "Token tidak ditemukan",
  "data": null
}
```

---

## 5. PUT /mahasiswa?id={id}

**Controller:** `MahasiswaController::update($id)`  
**Autentikasi:** **Diperlukan** (`Authorization: Bearer <token>`)

### Headers

```
Content-Type: application/json
Authorization: Bearer <token>
```

### URL Parameter

| Parameter | Tipe | Keterangan |
|-----------|------|------------|
| id | integer | ID mahasiswa yang akan diupdate |

### Request Body

```json
{
  "nim": "E41250341",
  "nama": "Fauzi Rafi Updated",
  "prodi": "Teknik Informatika"
}
```

### Response 200 OK — Sukses

```json
{
  "success": true,
  "message": "Data berhasil diperbarui",
  "data": null
}
```

### Response 404 Not Found — ID tidak ditemukan

```json
{
  "success": false,
  "message": "Data tidak ditemukan",
  "data": null
}
```

### Response 400 Bad Request — Field kosong

```json
{
  "success": false,
  "message": "Field nim, nama, dan prodi wajib diisi",
  "data": null
}
```

### Response 422 Unprocessable Entity — NIM tidak valid

```json
{
  "success": false,
  "message": "Data tidak valid",
  "data": null,
  "errors": {
    "nim": "Format NIM tidak valid, harus 9 digit"
  }
}
```

---

## 6. DELETE /mahasiswa?id={id}

**Controller:** `MahasiswaController::destroy($id)`  
**Autentikasi:** **Diperlukan** (`Authorization: Bearer <token>`)

### Headers

```
Authorization: Bearer <token>
```

### URL Parameter

| Parameter | Tipe | Keterangan |
|-----------|------|------------|
| id | integer | ID mahasiswa yang akan dihapus |

### Response 200 OK — Sukses

```json
{
  "success": true,
  "message": "Data berhasil dihapus",
  "data": null
}
```

### Response 404 Not Found — ID tidak ditemukan

```json
{
  "success": false,
  "message": "Data tidak ditemukan",
  "data": null
}
```

---

## Kode Status HTTP

| Kode | Keterangan |
|------|------------|
| 200 | OK — Request berhasil |
| 201 | Created — Data berhasil dibuat |
| 400 | Bad Request — Field wajib tidak lengkap |
| 401 | Unauthorized — Token tidak ada atau tidak valid |
| 404 | Not Found — Data atau endpoint tidak ditemukan |
| 405 | Method Not Allowed — HTTP method salah |
| 409 | Conflict — Data duplikat (username/email sudah ada) |
| 422 | Unprocessable Entity — Validasi gagal |

---

## Format Response Standar

Semua response mengikuti struktur:

```json
{
  "success": true|false,
  "message": "Pesan keterangan",
  "data": null | object | array
}
```

Endpoint validasi gagal (422) menambahkan field `errors`:

```json
{
  "success": false,
  "message": "Data tidak valid",
  "data": null,
  "errors": {
    "field": "Pesan error validasi"
  }
}
```

---

*Dokumentasi ini dibuat untuk Acara 21 — Workshop SI Web Server (TIF330805), Politeknik Negeri Jember.*
