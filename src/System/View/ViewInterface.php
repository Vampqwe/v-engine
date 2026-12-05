<?php

declare(strict_types=1);

namespace VEngine\System\View;

interface ViewInterface
{
    public function render(string $template, array $data = [], ?string $layout = 'main-layout'): string;
    public function share(string $key, mixed $value): void;

    /**
     * @return list<string> Names accepted by render(), including module templates.
     */
    public function availableTemplates(): array;

    // Вспомогательные методы для использования внутри шаблонов ($this->...)
    public function escape(mixed $value): string;
    public function csrfField(): string;
    public function route(string $name, array $params = []): string;
    public function flash(string $key, mixed $default = null): mixed;
    public function old(string $field, mixed $default = ''): string;
    public function error(string $field): ?string;
    public function partial(string $template, array $data = []): string;
    public function reset(): void;
}
