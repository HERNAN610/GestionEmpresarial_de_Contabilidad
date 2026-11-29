<?php
declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    protected function success(array $data, string $message, int $status = 200): void
    {
        Response::success($data, $message, $status);
    }

    protected function error(string $message, int $status): void
    {
        Response::error($message, $status);
    }
}
