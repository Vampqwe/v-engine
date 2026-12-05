<?php

declare(strict_types=1);

namespace VEngine\System\Router;

use VEngine\System\Http\HttpException;

final class MethodNotAllowedException extends HttpException
{
    /**
     * @param list<string> $allowedMethods
     */
    public function __construct(
        private readonly array $allowedMethods,
        string $message = 'Метод запроса не поддерживается',
    ) {
        parent::__construct($message, 405);
    }

    /**
     * @return list<string>
     */
    public function allowedMethods(): array
    {
        return $this->allowedMethods;
    }
}
