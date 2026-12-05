<?php

declare(strict_types=1);

namespace VEngine\System\Session;

interface SessionInterface
{
    public function start(): void;
    public function get(string $key, mixed $default = null): mixed;
    public function set(string $key, mixed $value): void;
    public function has(string $key): bool;
    public function remove(string $key): void;
    public function flash(string $key, mixed $value): void;
    public function getFlash(string $key, mixed $default = null): mixed;
    /**
     * @param list<string> $keys
     * @return array<string, mixed>
     */
    public function getFlashValues(array $keys): array;
    /**
     * @return array<string, mixed>
     */
    public function getAllFlash(): array;
    public function regenerate(bool $deleteOldSession = true): void;
    public function close(): void;
    public function destroy(): void;
}
