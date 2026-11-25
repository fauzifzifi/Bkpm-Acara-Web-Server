<?php
namespace App\Controllers\Api;

use App\Core\JsonResponse;
use App\Core\Logger;
use App\Exceptions\ValidationException;
use App\Models\Mahasiswa;
use App\Services\MahasiswaService;

/**
 * API Data Mahasiswa (JSON) - RESTful (Acara 16).
 *
 *   GET    /api/mahasiswa           -> seluruh data mahasiswa
 *   GET    /api/mahasiswa/{id}      -> satu mahasiswa   (atau ?id=1, kompatibel Acara 15)
 *   POST   /api/mahasiswa           -> tambah mahasiswa (body JSON)
 *   PUT    /api/mahasiswa/{id}      -> ubah mahasiswa   (body JSON)
 *   DELETE /api/mahasiswa/{id}      -> hapus mahasiswa
 *
 * Alur: Request -> API -> Service (validasi) -> Repository -> Database -> Response JSON.
 * Controller ini hanya mengurus HTTP + JSON; logika bisnis tetap di MahasiswaService.
 */
class MahasiswaApiController
{
    private MahasiswaService $service;

    public function __construct(MahasiswaService $service)
    {
        $this->service = $service;
    }

    /**
     * Pintu masuk: memilih aksi berdasarkan HTTP method.
     * $routeId datang dari Router (pola /api/mahasiswa/{id}); kalau kosong,
     * dicoba ambil dari path URI langsung atau dari ?id= (entri lewat skrip/php -S).
     */
    public function handle(?string $routeId = null): void
    {
        try {
            $id = $this->resolveId($routeId);

            switch ($_SERVER['REQUEST_METHOD'] ?? 'GET') {
                case 'GET':
                    if ($id !== null) {
                        $this->show($id);
                    } else {
                        $this->index();
                    }
                    break;

                case 'POST':
                    $this->store();
                    break;

                case 'PUT':
                    $this->update($id);
                    break;

                case 'DELETE':
                    $this->destroy($id);
                    break;

                default:
                    header('Allow: GET, POST, PUT, DELETE');
                    JsonResponse::send(false, 'Method tidak diizinkan', null, 405);
            }
        } catch (\Throwable $e) {
            // Error teknis: detail hanya ke log, klien cukup pesan umum
            Logger::error($e, __METHOD__);
            JsonResponse::send(false, 'Terjadi kesalahan pada server', null, 500);
        }
    }

    /** Ambil id mentah (belum divalidasi angka) dari route, path URI, atau query string. */
    private function resolveId(?string $routeId): ?string
    {
        if ($routeId !== null) {
            return $routeId;
        }

        $path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
        if (preg_match('#/api/mahasiswa/([^/]+)/?$#', $path, $m)) {
            return $m[1];
        }

        return isset($_GET['id']) ? (string) $_GET['id'] : null;
    }

    // GET /api/mahasiswa
    private function index(): void
    {
        $data = array_map([$this, 'present'], $this->service->all());
        JsonResponse::send(true, 'Data berhasil diambil', $data);
    }

    // GET /api/mahasiswa/{id}
    private function show(string $rawId): void
    {
        $mhs = $this->findOrFail($rawId);
        if ($mhs === null) {
            return; // response 400/404 sudah dikirim oleh findOrFail
        }

        JsonResponse::send(true, 'Data berhasil diambil', $this->present($mhs));
    }

    // POST /api/mahasiswa   body: {"nim": "23004", "nama": "Dewi", "email": "dewi@gmail.com"}
    private function store(): void
    {
        $input = $this->decodeJsonBody();
        if ($input === null) {
            JsonResponse::send(false, 'Format JSON tidak valid', null, 400);
            return;
        }

        try {
            $id = $this->service->create($this->withDefaults($input));
            $mhs = $this->service->find($id);
        } catch (ValidationException $e) {
            JsonResponse::send(false, 'Data tidak valid', null, 422, ['errors' => $e->getErrors()]);
            return;
        }

        JsonResponse::send(true, 'Data mahasiswa berhasil ditambahkan', $this->present($mhs), 201);
    }

    // PUT /api/mahasiswa/{id}   body: {"nim": "23001", "nama": "Budi Santoso", "email": "..."}
    private function update(?string $rawId): void
    {
        if ($rawId === null) {
            JsonResponse::send(false, 'ID mahasiswa wajib disertakan di URL', null, 400);
            return;
        }

        $existing = $this->findOrFail($rawId);
        if ($existing === null) {
            return;
        }

        $input = $this->decodeJsonBody();
        if ($input === null) {
            JsonResponse::send(false, 'Format JSON tidak valid', null, 400);
            return;
        }

        // Field yang tidak dikirim mempertahankan nilai lama (semantik PUT replace,
        // tetapi contoh body di modul hanya berisi nim/nama/email).
        $input += [
            'prodi_id' => $existing->getProdiId(),
            'angkatan' => $existing->getAngkatan(),
            'status' => $existing->getStatus(),
        ];

        try {
            $this->service->update((int) $rawId, $input);
            $mhs = $this->service->find((int) $rawId);
        } catch (ValidationException $e) {
            JsonResponse::send(false, 'Data tidak valid', null, 422, ['errors' => $e->getErrors()]);
            return;
        }

        JsonResponse::send(true, 'Data mahasiswa berhasil diubah', $this->present($mhs));
    }

    // DELETE /api/mahasiswa/{id}
    private function destroy(?string $rawId): void
    {
        if ($rawId === null) {
            JsonResponse::send(false, 'ID mahasiswa wajib disertakan di URL', null, 400);
            return;
        }

        $existing = $this->findOrFail($rawId);
        if ($existing === null) {
            return;
        }

        $this->service->delete((int) $rawId);
        JsonResponse::send(true, 'Data mahasiswa berhasil dihapus');
    }

    /**
     * Validasi id angka + ambil datanya. Mengirim response 400/404 sendiri bila gagal,
     * lalu mengembalikan null supaya caller cukup `return` tanpa kirim response lagi.
     */
    private function findOrFail(string $rawId): ?Mahasiswa
    {
        if (!ctype_digit($rawId) || (int) $rawId < 1) {
            JsonResponse::send(false, 'Parameter id tidak valid', null, 400);
            return null;
        }

        $mhs = $this->service->find((int) $rawId);
        if ($mhs === null) {
            JsonResponse::send(false, 'Data mahasiswa tidak ditemukan', null, 404);
            return null;
        }

        return $mhs;
    }

    /** Body JSON (POST/PUT) -> array asosiatif, atau null bila bukan objek JSON yang valid. */
    private function decodeJsonBody(): ?array
    {
        $input = json_decode((string) file_get_contents('php://input'), true);

        // Harus berupa objek JSON ({...}), bukan teks biasa, angka, atau array ([...])
        $isObject = is_array($input) && ($input === [] || array_keys($input) !== range(0, count($input) - 1));
        if (!$isObject) {
            return null;
        }
        foreach ($input as $value) {
            if (!is_scalar($value) && $value !== null) {
                return null;
            }
        }

        return $input;
    }

    /**
     * Contoh body di modul hanya berisi nim, nama, email, sedangkan tabel mahasiswa
     * juga mewajibkan prodi_id dan angkatan. Field yang tidak dikirim diisi nilai bawaan:
     *   - angkatan : dari 2 digit pertama NIM (23004 -> 2023)
     *   - status   : aktif
     *   - prodi_id : prodi dengan kode config 'api_default_prodi' (bila ada)
     * Klien selalu boleh mengirim ketiganya sendiri.
     */
    private function withDefaults(array $input): array
    {
        $nim = trim((string) ($input['nim'] ?? ''));

        if (!isset($input['angkatan']) && preg_match('/^\d{2}/', $nim)) {
            $input['angkatan'] = (int) ('20' . substr($nim, 0, 2));
        }
        if (!isset($input['status'])) {
            $input['status'] = 'aktif';
        }
        if (!isset($input['prodi_id'])) {
            $kode = (require __DIR__ . '/../../../config/app.php')['api_default_prodi'] ?? null;
            foreach ($this->service->prodiOptions() as $prodi) {
                if ($kode !== null && $prodi['kode'] === $kode) {
                    $input['prodi_id'] = $prodi['id'];
                    break;
                }
            }
        }

        return $input;
    }

    /** Objek Mahasiswa -> array untuk JSON. */
    private function present(Mahasiswa $m): array
    {
        return [
            'id' => $m->getId(),
            'nim' => $m->getNim(),
            'nama' => $m->getNama(),
            'email' => $m->getEmail(),
            'prodi' => $m->getProdiNama(),
            'angkatan' => $m->getAngkatan(),
            'status' => $m->getStatus(),
        ];
    }
}