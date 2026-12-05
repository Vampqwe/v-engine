<?php

declare(strict_types=1);

namespace Modules\Captcha;

interface CaptchaInterface
{
    /**
     * Генерирует новый код капчи и сохраняет его в сессии.
     *
     * @return string Сгенерированный код
     */
    public function generate(): string;

    /**
     * Проверяет введённый пользователем код.
     * Капча одноразовая: после проверки код удаляется из сессии.
     *
     * @param string $input Код, введённый пользователем
     * @return bool true если код верный и не истёк
     */
    public function verify(string $input): bool;

    /**
     * Возвращает URL для получения изображения капчи.
     */
    public function getImageUrl(): string;

    /**
     * Форсирует генерацию нового кода (обновление капчи без перезагрузки страницы).
     */
    public function refresh(): void;

    /**
     * Возвращает текущий код из сессии (для отладки/разработки).
     */
    public function getCode(): ?string;
}
