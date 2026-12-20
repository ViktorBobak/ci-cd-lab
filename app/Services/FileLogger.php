<?php

declare(strict_types=1);

namespace App\Services;

use App\Interfaces\LoggerInterface;

final class FileLogger implements LoggerInterface
{
    public function __construct(
        private readonly string $logFile = __DIR__.'/../../storage/logs/app.log',
    ) {
        $directory = dirname($this->logFile);

        if (! is_dir($directory)) {
            mkdir($directory, 0775, true);
        }
    }

    public function log(string $message): void
    {
        $entry = sprintf('[%s] %s%s', date('Y-m-d H:i:s'), $message, PHP_EOL);
        file_put_contents($this->logFile, $entry, FILE_APPEND | LOCK_EX);

        echo '[FileLogger → '.$this->logFile.'] '.$message.PHP_EOL;
    }
}
