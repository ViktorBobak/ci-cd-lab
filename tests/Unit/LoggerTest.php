<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Interfaces\LoggerInterface;
use App\Services\ConsoleLogger;
use App\Services\FileLogger;
use PHPUnit\Framework\TestCase;

class LoggerTest extends TestCase
{
    public function test_console_logger_prints_prefixed_message(): void
    {
        $logger = new ConsoleLogger;

        $this->assertInstanceOf(LoggerInterface::class, $logger);
        $this->expectOutputString('[ConsoleLogger] Тестове повідомлення'.PHP_EOL);

        $logger->log('Тестове повідомлення');
    }

    public function test_file_logger_writes_message_to_file_and_echoes_it(): void
    {
        $logFile = sys_get_temp_dir().DIRECTORY_SEPARATOR.'ci_cd_lab4_'.bin2hex(random_bytes(4)).'.log';
        $logger = new FileLogger($logFile);

        $this->expectOutputString('[FileLogger → '.$logFile.'] Тестове повідомлення'.PHP_EOL);

        $logger->log('Тестове повідомлення');

        $this->assertFileExists($logFile);
        $this->assertStringContainsString('Тестове повідомлення', (string) file_get_contents($logFile));

        unlink($logFile);
    }
}
