<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use VEngine\System\File\FileInterface;
use VEngine\System\Logger\Logger;
use VEngine\System\Monitoring\RequestContext;
use VEngine\System\TimeDate\TimeDateInterface;

final class LoggerTest extends TestCase
{
    public function testErrorLevelFiltersInfoAndAddsRequestIdToLogContext(): void
    {
        $context = new RequestContext();
        $context->setRequestId('0123456789abcdef0123456789abcdef');
        $file = $this->createMock(FileInterface::class);
        $file->expects(self::once())
            ->method('write')
            ->with(
                '/logs/system.log',
                self::callback(
                    static fn(string $line): bool
                    => str_contains($line, '[ERROR] failure')
                    && str_contains($line, '"request_id":"0123456789abcdef0123456789abcdef"'),
                ),
                true,
            )
            ->willReturn(true);

        $timeDate = $this->createMock(TimeDateInterface::class);
        $timeDate->method('now')->willReturn('2026-01-01 00:00:00');
        $logger = new Logger('/logs', $file, $timeDate, $context, 'error');

        $logger->info('filtered');
        $logger->error('failure');
    }

    public function testRequestContextRejectsMalformedRequestIds(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new RequestContext())->setRequestId('external-value');
    }

    public function testInvalidUtf8InContextDoesNotDiscardLogEntry(): void
    {
        $file = $this->createMock(FileInterface::class);
        $file->expects(self::once())
            ->method('write')
            ->with(
                '/logs/system.log',
                self::callback(
                    static fn(string $line): bool
                    => str_contains($line, '[ERROR] invalid context')
                        && str_contains($line, '"value":"�1"'),
                ),
                true,
            )
            ->willReturn(true);

        $timeDate = $this->createMock(TimeDateInterface::class);
        $timeDate->method('now')->willReturn('2026-01-01 00:00:00');
        $logger = new Logger('/logs', $file, $timeDate, new RequestContext());

        $logger->error('invalid context', ['value' => "\xB1\x31"]);
    }
}
