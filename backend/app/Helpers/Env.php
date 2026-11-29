<?php
declare(strict_types=1);

namespace App\Helpers;

use RuntimeException;

final class Env
{
    public static function load(string $filePath): void
    {
        if (!is_file($filePath)) {
            return;
        }

        if (!is_readable($filePath)) {
            throw new RuntimeException('No se pudo leer el archivo de configuración del backend.');
        }

        $lines = file($filePath, FILE_IGNORE_NEW_LINES);
        if ($lines === false) {
            throw new RuntimeException('No se pudo leer el archivo de configuración del backend.');
        }

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
                continue;
            }

            [$name, $value] = explode('=', $line, 2);
            $name = trim($name);
            $value = trim($value);

            if (!preg_match('/\A[A-Za-z_][A-Za-z0-9_]*\z/', $name)) {
                continue;
            }

            if (
                strlen($value) >= 2
                && (
                    ($value[0] === '"' && substr($value, -1) === '"')
                    || ($value[0] === "'" && substr($value, -1) === "'")
                )
            ) {
                $value = substr($value, 1, -1);
            }

            if (getenv($name) === false) {
                putenv($name . '=' . $value);
            }

            $_ENV[$name] = getenv($name);
        }
    }

    public static function get(string $name, string $default = ''): string
    {
        $value = getenv($name);
        return $value === false ? $default : $value;
    }
}
