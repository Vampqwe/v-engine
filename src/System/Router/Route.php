<?php

declare(strict_types=1);

namespace VEngine\System\Router;

final class Route
{
    private ?string $name = null;
    private array $middlewares = [];
    private string $regex = '';
    private array $paramNames = [];

    /**
     * @param callable|array $handler
     */
    public function __construct(
        private readonly string $method,
        private readonly string $pattern,
        private readonly mixed $handler,
        array $middlewares = [],
        private readonly ?\Closure $onNamedCallback = null,
        bool $skipCompile = false,
    ) {
        $this->middlewares = $middlewares;
        if (!$skipCompile) {
            $this->compilePattern();
        }
    }

    public function name(string $name): self
    {
        $this->name = $name;
        if ($this->onNamedCallback !== null) {
            ($this->onNamedCallback)($name, $this);
        }
        return $this;
    }

    public function middleware(string|array $middleware): self
    {
        $items = is_array($middleware) ? $middleware : [$middleware];
        $this->middlewares = array_merge($this->middlewares, $items);
        return $this;
    }

    public function matches(string $method, string $uri, array &$params = []): bool
    {
        if ($this->method !== $method) {
            return false;
        }

        return $this->matchesPath($uri, $params);
    }

    public function matchesPath(string $uri, array &$params = []): bool
    {
        if (!preg_match($this->regex, $uri, $matches)) {
            return false;
        }

        $params = [];
        foreach ($this->paramNames as $name) {
            if (isset($matches[$name])) {
                $params[$name] = rawurldecode($matches[$name]);
            }
        }

        return true;
    }

    public function buildUri(array $params = []): string
    {
        $uri = preg_replace_callback('/\{([a-zA-Z_][a-zA-Z0-9_]*)(?::[^}]+)?\}/', function (array $m) use ($params): string {
            $key = $m[1];
            if (!array_key_exists($key, $params)) {
                throw new RouterException("Отсутствует обязательный параметр '{$key}' для маршрута '{$this->name}'");
            }
            return rawurlencode((string) $params[$key]);
        }, $this->pattern);

        return $uri ?? $this->pattern;
    }

    public function getHandler(): mixed
    {
        return $this->handler;
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function getMiddlewares(): array
    {
        return $this->middlewares;
    }

    /**
     * Экспортирует скомпилированное состояние маршрута для кэша.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'method'      => $this->method,
            'pattern'     => $this->pattern,
            'handler'     => $this->handler,
            'middlewares' => $this->middlewares,
            'name'        => $this->name,
            'regex'       => $this->regex,
            'paramNames'  => $this->paramNames,
        ];
    }

    /**
     * Восстанавливает маршрут из кэша без повторной компиляции regex.
     *
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $route = new self(
            (string) $data['method'],
            (string) $data['pattern'],
            $data['handler'],
            (array) ($data['middlewares'] ?? []),
            null,
            true,
        );
        $route->name = $data['name'] ?? null;
        $route->regex = (string) $data['regex'];
        $route->paramNames = (array) ($data['paramNames'] ?? []);

        return $route;
    }

    private function compilePattern(): void
    {
        $matches = [];
        preg_match_all('/\{([a-zA-Z_][a-zA-Z0-9_]*)(?::([^}]+))?\}/', $this->pattern, $matches, PREG_OFFSET_CAPTURE);

        $regex = '';
        $offset = 0;
        foreach ($matches[0] as $index => $match) {
            [$placeholder, $placeholderOffset] = $match;
            $regex .= preg_quote(substr($this->pattern, $offset, $placeholderOffset - $offset), '#');

            $name = $matches[1][$index][0];
            $constraint = $matches[2][$index][1] === -1
                ? '[^/]+'
                : $matches[2][$index][0];
            $constraint = str_replace('#', '\#', $constraint);
            $this->paramNames[] = $name;
            $regex .= "(?P<{$name}>{$constraint})";
            $offset = $placeholderOffset + strlen($placeholder);
        }

        $regex .= preg_quote(substr($this->pattern, $offset), '#');
        $this->regex = '#^' . $regex . '$#u';
    }
}
