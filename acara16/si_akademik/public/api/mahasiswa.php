<?php
/**
 *   GET    /api/mahasiswa.php            -> seluruh data mahasiswa
 *   GET    /api/mahasiswa.php?id=1       -> satu mahasiswa
 *   POST   /api/mahasiswa.php            -> tambah mahasiswa (body JSON)
 *   PUT    /api/mahasiswa.php?id=1       -> ubah mahasiswa (body JSON)
 *   DELETE /api/mahasiswa.php?id=1       -> hapus mahasiswa
 *
 * Alamat yang sama juga tersedia lewat router sebagai /api/mahasiswa dan
 * /api/mahasiswa/{id} (GET/PUT/DELETE).
 */
require_once __DIR__ . '/../../app/autoload.php';
require_once __DIR__ . '/../../app/Core/helpers.php';

App\Core\ErrorHandler::register();

// Controller dibuat lewat Container (dependency: Service -> Repository -> PDO)
App\Core\Container::make(App\Controllers\Api\MahasiswaApiController::class)->handle();
