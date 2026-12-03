<?php
declare(strict_types=1);

namespace App\Core;

final class Response
{
    public static function success(array $data, string $message, int $status = 200): void
    {
        self::json(
            ['success' => true, 'message' => $message, 'data' => $data],
            $status
        );
    }

    public static function error(string $message, int $status): void
    {
        self::json(
            ['success' => false, 'message' => $message, 'data' => null],
            $status
        );
    }

    private static function json(array $payload, int $status): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');

        $json = json_encode(
            $payload,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
        );

        if ($json === false) {
            http_response_code(500);
            echo '{"success":false,"message":"No se pudo generar la respuesta.","data":null}';
            exit;
        }

        echo $json;
        exit;
    }
}
