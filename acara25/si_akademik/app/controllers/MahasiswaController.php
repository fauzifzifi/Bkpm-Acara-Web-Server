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

        $data = json_decode(file_get_contents('php://input'), true);

        if (empty($data['nim']) || empty($data['nama']) || empty($data['prodi'])) {
            Response::json(400, false, 'Field nim, nama, dan prodi wajib diisi');
        }
        if (strlen((string) $data['nim']) !== 9) {
            Response::json(422, false, 'Data tidak valid', null, ['nim' => 'Format NIM tidak valid, harus 9 digit']);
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

        if (!$id || !$this->model->find((int) $id)) {
            Response::json(404, false, 'Data tidak ditemukan');
        }

        $data = json_decode(file_get_contents('php://input'), true);

        if (empty($data['nim']) || empty($data['nama']) || empty($data['prodi'])) {
            Response::json(400, false, 'Field nim, nama, dan prodi wajib diisi');
        }
        if (strlen((string) $data['nim']) !== 9) {
            Response::json(422, false, 'Data tidak valid', null, ['nim' => 'Format NIM tidak valid, harus 9 digit']);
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
}