<?php
class MahasiswaController
{
    private Mahasiswa $model;

    public function __construct()
    {
        $this->model = new Mahasiswa();
    }

    public function index(): void
    {
        $id = $_GET['id'] ?? null;
        if ($id) {
            $data = $this->model->find((int) $id);
            if (!$data)
                Response::json(404, false, 'Data tidak ditemukan');
            Response::json(200, true, 'Data berhasil diambil', $data);
        }
        Response::json(200, true, 'Data berhasil diambil', $this->model->getAll());
    }

    public function store(): void
    {
        Auth::requireAdmin();

        // Ambil field teks — bisa dari JSON atau multipart
        $isJson = str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json');
        if ($isJson) {
            $data = json_decode(file_get_contents('php://input'), true) ?? [];
        } else {
            $data = $_POST;
        }

        if (empty($data['nim']) || empty($data['nama']) || empty($data['prodi'])) {
            Response::json(400, false, 'Field nim, nama, dan prodi wajib diisi');
        }
        if (strlen((string) $data['nim']) !== 9) {
            Response::json(422, false, 'Data tidak valid', null, ['nim' => 'Format NIM tidak valid, harus 9 digit']);
        }

        // Proses upload foto
        if (!empty($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $data['foto'] = $this->prosesUploadFoto($_FILES['foto']);
        }

        try {
            $id = $this->model->create($data);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                Response::json(422, false, 'Data tidak valid', null, ['nim' => 'NIM sudah terdaftar']);
            }
            Response::json(500, false, 'Terjadi kesalahan pada server');
        }
        Response::json(201, true, 'Data berhasil ditambahkan', ['id' => $id]);
    }

    public function update($id): void
    {
        Auth::requireAdmin();

        if (!$id || !($existing = $this->model->find((int) $id))) {
            Response::json(404, false, 'Data tidak ditemukan');
        }

        $isJson = str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json');
        if ($isJson) {
            $data = json_decode(file_get_contents('php://input'), true) ?? [];
        } else {
            $data = $_POST;
        }

        if (empty($data['nim']) || empty($data['nama']) || empty($data['prodi'])) {
            Response::json(400, false, 'Field nim, nama, dan prodi wajib diisi');
        }
        if (strlen((string) $data['nim']) !== 9) {
            Response::json(422, false, 'Data tidak valid', null, ['nim' => 'Format NIM tidak valid, harus 9 digit']);
        }

        // Proses upload foto baru + hapus foto lama
        if (!empty($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            // Hapus foto lama jika ada (Tugas Mandiri no.1)
            if (!empty($existing['foto'])) {
                $fotoLama = __DIR__ . '/../../public/uploads/' . $existing['foto'];
                if (file_exists($fotoLama)) {
                    unlink($fotoLama);
                }
            }
            $data['foto'] = $this->prosesUploadFoto($_FILES['foto']);
        } else {
            // Pertahankan foto lama jika tidak ada upload baru
            $data['foto'] = $existing['foto'] ?? null;
        }

        try {
            $this->model->update((int) $id, $data);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                Response::json(422, false, 'Data tidak valid', null, ['nim' => 'NIM sudah terdaftar']);
            }
            Response::json(500, false, 'Terjadi kesalahan pada server');
        }
        Response::json(200, true, 'Data berhasil diperbarui');
    }

    public function destroy($id): void
    {
        Auth::requireAdmin();

        if (!$id || !$this->model->find((int) $id)) {
            Response::json(404, false, 'Data tidak ditemukan');
        }

        $this->model->delete((int) $id);
        Response::json(200, true, 'Data berhasil dihapus');
    }

    private function prosesUploadFoto(array $file): string
    {
        $ekstensi = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!in_array($ekstensi, ['jpg', 'jpeg', 'png']) || !exif_imagetype($file['tmp_name'])) {
            Response::json(422, false, 'Berkas harus berupa gambar JPG/PNG yang valid');
        }
        if ($file['size'] > 2 * 1024 * 1024) {
            Response::json(422, false, 'Ukuran berkas maksimal 2MB');
        }

        $namaBaru = uniqid('foto_', true) . '.' . $ekstensi;
        move_uploaded_file($file['tmp_name'], __DIR__ . '/../../public/uploads/' . $namaBaru);
        return $namaBaru;
    }
}