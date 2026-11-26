<?php
// Mode aplikasi: 'development' (JSON_PRETTY_PRINT aktif) atau 'production' (nonaktif).
if (!defined('APP_ENV')) {
    define('APP_ENV', 'production'); // acara 30: production nonaktifkan JSON_PRETTY_PRINT
}

class Database
{
    private static ?PDO $connection = null;

    public static function getConnection(): PDO
    {
        if (self::$connection === null) {
            $host = 'localhost'; // di cPanel AnymHost tetap 'localhost', MySQL satu server sama PHP
            $db = 'gpatnepx_fauzibkpm';       // contoh: namacpanel_dbworkshop
            $charset = 'utf8mb4';
            $dsn = "mysql:host=$host;dbname=$db;charset=$charset";
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ];
            try {
                self::$connection = new PDO($dsn, 'gpatnepx_fauzibkpm', 'fauzibkpm22334456', $options);
            } catch (PDOException $e) {
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => 'Koneksi database gagal']);
                exit;
            }
        }
        return self::$connection;
    }
}
