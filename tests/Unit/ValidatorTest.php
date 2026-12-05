<?php

declare(strict_types=1);

namespace Tests\Unit;

use PDOStatement;
use PHPUnit\Framework\TestCase;
use VEngine\System\DataBase\DataBaseInterface;
use VEngine\System\Map\Map;
use VEngine\System\Validator\Validator;

final class ValidatorTest extends TestCase
{
    public function testSkipsDatabaseRulesAfterAFieldHasFailedValidation(): void
    {
        $database = $this->createMock(DataBaseInterface::class);
        $database->expects(self::never())->method('query');

        $validator = new Validator(new Map(), $database);

        self::assertFalse($validator->validate(
            ['email' => 'not-an-email'],
            ['email' => 'email|unique:users,email'],
        ));
        self::assertCount(1, $validator->errors()['email']);
    }

    public function testRunsDatabaseRulesForAValidField(): void
    {
        $statement = $this->createMock(PDOStatement::class);
        $statement->method('fetchColumn')->willReturn(0);

        $database = $this->createMock(DataBaseInterface::class);
        $database->expects(self::once())
            ->method('query')
            ->with('SELECT COUNT(*) FROM `users` WHERE `email` = :val', ['val' => 'user@example.test'])
            ->willReturn($statement);

        $validator = new Validator(new Map(), $database);

        self::assertTrue($validator->validate(
            ['email' => 'user@example.test'],
            ['email' => 'email|unique:users,email'],
        ));
    }
}
