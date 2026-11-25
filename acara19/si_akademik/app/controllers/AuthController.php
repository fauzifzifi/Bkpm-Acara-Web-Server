<?php
class AuthController
{
    private User $model;

    public function __construct()
    {
        $this->model = new User();
    }

    public function register(): void
    {
        $data = json_decode(file_get_contents('php://input'), true);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::json(405, false, 'Method tidak diizinkan');
        }

        if (empty($data['username']) || empty($data['email']) || empty($data['password'])) {
            Response::json(400, false, 'Username, email, dan password wajib diisi');
        }

        $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);

        try {
            $id = $this->model->create($data);
        } catch (InvalidArgumentException $e) {
            Response::json(422, false, $e->getMessage());
        } catch (PDOException $e) {
            Response::json(409, false, 'Username atau email sudah terdaftar');
        }

        Response::json(201, true, 'Registrasi berhasil', ['id' => $id]);
    }
}
