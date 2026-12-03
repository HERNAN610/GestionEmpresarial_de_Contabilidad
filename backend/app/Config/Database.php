<?php
declare(strict_types=1);

namespace App\Config;

use App\Helpers\Env;
use PDO;
use RuntimeException;

final class Database
{
    private static ?PDO $connection = null;

    public static function getConnection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        Env::load(dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . '.env');

        $host = Env::get('DB_HOST', '127.0.0.1');
        $port = filter_var(
            Env::get('DB_PORT', '3306'),
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 65535]]
        );
        $database = Env::get('DB_NAME', 'sistemacontable');

        if ($host === '' || !preg_match('/\A[a-zA-Z0-9._:-]+\z/', $host)) {
            throw new RuntimeException('La configuración de DB_HOST no es válida.');
        }

        if ($port === false) {
            throw new RuntimeException('La configuración de DB_PORT no es válida.');
        }

        if (!preg_match('/\A[a-zA-Z0-9_]+\z/', $database)) {
            throw new RuntimeException('La configuración de DB_NAME no es válida.');
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $host,
            $port,
            $database
        );

        self::$connection = new PDO(
            $dsn,
            Env::get('DB_USER', 'root'),
            Env::get('DB_PASS', ''),
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );

        return self::$connection;
    }
}
