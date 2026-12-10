<?php
declare(strict_types=1);

namespace App\Core;

/** Simple file logger (storage/logs/app-YYYY-MM-DD.log). */
final class Logger
{
    public static function error(string $message): void
    {
        self::write('ERROR', $message);
    }

    public static function info(string $message): void
    {
        self::write('INFO', $message);
    }

    private static function write(string $level, string $message): void
    {
        $file = BASE_DIR . '/storage/logs/app-' . date('Y-m-d') . '.log';
        @file_put_contents($file, '[' . date('Y-m-d H:i:s') . "] $level: $message\n", FILE_APPEND | LOCK_EX);
    }
}
