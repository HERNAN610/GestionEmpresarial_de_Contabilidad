<?php
declare(strict_types=1);

namespace App\Helpers;

final class Logger
{
    public static function error(string $message): void
    {
        $logDirectory = dirname(__DIR__, 2)
            . DIRECTORY_SEPARATOR . 'storage'
            . DIRECTORY_SEPARATOR . 'logs';

        if (
            !is_dir($logDirectory)
            && !@mkdir($logDirectory, 0775, true)
            && !is_dir($logDirectory)
        ) {
            error_log($message);
            return;
        }

        $logFile = $logDirectory . DIRECTORY_SEPARATOR . 'application.log';
        $entry = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;

        if (@file_put_contents($logFile, $entry, FILE_APPEND | LOCK_EX) === false) {
            error_log($message);
        }
    }
}
