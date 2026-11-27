<?php
declare(strict_types=1);

class Database
{
    private static ?PDO $instance = null;

    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $host = '127.0.0.1';
            $port = '3306';
            $db   = 'layanan_kemahasiswaan';
            $user = 'root';
            $pass = '';

            $dsn = "mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4";
            self::$instance = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            self::$instance->exec("SET time_zone = '+07:00'");
        }

        return self::$instance;
    }

    public static function nextId(string $kodePrefix): string
    {
        $pdo = self::getConnection();
        $prefix = strtoupper($kodePrefix) . '-' . date('ym') . '-';

        $stmt = $pdo->prepare(
            'INSERT INTO CounterId (prefix, urutan) VALUES (:prefix, LAST_INSERT_ID(1))
             ON DUPLICATE KEY UPDATE urutan = LAST_INSERT_ID(urutan + 1)'
        );
        $stmt->execute([':prefix' => $prefix]);

        $urutan = (int) $pdo->lastInsertId();
        return $prefix . str_pad((string) $urutan, 4, '0', STR_PAD_LEFT);
    }
}
