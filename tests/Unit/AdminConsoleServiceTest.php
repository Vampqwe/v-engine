<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use VEngine\System\Console\ArrayInput;
use VEngine\System\Console\Command;
use VEngine\System\Console\ConsoleApplication;
use VEngine\System\Console\InputInterface;
use VEngine\System\Console\OutputInterface;
use Modules\Admin\Services\AdminConsoleService;

final class AdminConsoleServiceTest extends TestCase
{
    public function testOnlyAllowlistedBoundedCommandsAreExposed(): void
    {
        $application = new ConsoleApplication();
        $application->register(new AdminConsoleTestCommand('cache:clear'));
        $application->register(new AdminConsoleTestCommand('cache:gc'));
        $application->register(new AdminConsoleTestCommand('cache:failover-replay'));
        $application->register(new AdminConsoleTestCommand('assets:publish'));
        $application->register(new AdminConsoleTestCommand('seo:generate'));
        $application->register(new AdminConsoleTestCommand('rate-limit:gc'));
        $application->register(new AdminConsoleTestCommand('admin:create'));
        $service = new AdminConsoleService($application);

        self::assertSame(
            [
                'cache:clear',
                'cache:gc',
                'cache:failover-replay',
                'assets:publish',
                'seo:generate',
                'rate-limit:gc',
            ],
            array_column($service->commands(), 'name'),
        );
        self::assertSame(
            ['exitCode' => 0, 'output' => 'limit=none' . PHP_EOL],
            $service->execute('cache:clear'),
        );
        self::assertSame(
            ['exitCode' => 0, 'output' => 'limit=200' . PHP_EOL],
            $service->execute('cache:gc'),
        );
        self::assertSame(
            ['exitCode' => 0, 'output' => 'limit=none,non-blocking=true' . PHP_EOL],
            $service->execute('rate-limit:gc'),
        );
        self::assertSame(
            ['exitCode' => 0, 'output' => 'limit=none' . PHP_EOL],
            $service->execute('cache:failover-replay'),
        );
        self::assertSame(
            ['exitCode' => 0, 'output' => 'limit=none' . PHP_EOL],
            $service->execute('assets:publish'),
        );
        self::assertSame(
            ['exitCode' => 0, 'output' => 'limit=none' . PHP_EOL],
            $service->execute('seo:generate'),
        );
    }

    public function testRejectsCommandsNotEnabledForTheWebInterface(): void
    {
        $application = new ConsoleApplication();
        $application->register(new AdminConsoleTestCommand('admin:create'));
        $service = new AdminConsoleService($application);

        $this->expectException(\InvalidArgumentException::class);
        $service->execute('admin:create');
    }
}

final class AdminConsoleTestCommand extends Command
{
    public function __construct(string $name)
    {
        parent::__construct(
            $name,
            'Test command.',
            options: [
                'limit' => ['value' => true],
                'non-blocking' => [],
            ],
        );
    }

    public function handle(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln(
            'limit=' . ($input->option('limit') ?? 'none')
            . ($input->option('non-blocking') === true ? ',non-blocking=true' : ''),
        );
        return 0;
    }
}
