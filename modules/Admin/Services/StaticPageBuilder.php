<?php

declare(strict_types=1);

namespace Modules\Admin\Services;

use JsonException;

final class StaticPageBuilder
{
    private const MARKER = '<!-- VENGINE_BUILDER_V1:';

    /**
     * @return list<array<string, string>>|null
     */
    public function blocksFromHtml(string $html): ?array
    {
        if (preg_match('/\A<!-- VENGINE_BUILDER_V1:([A-Za-z0-9+\/=]+) -->\r?\n/', $html, $matches) !== 1) {
            return null;
        }

        $json = base64_decode($matches[1], true);
        if (!is_string($json)) {
            return null;
        }

        try {
            $blocks = json_decode($json, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }

        return is_array($blocks) && array_is_list($blocks) ? $this->normalizeBlocks($blocks) : null;
    }

    /**
     * @param array<mixed> $blocks
     */
    public function render(array $blocks): string
    {
        $blocks = $this->normalizeBlocks($blocks);
        try {
            $encoded = base64_encode(json_encode($blocks, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
        } catch (JsonException $exception) {
            throw new StaticPageException('Не удалось сериализовать блоки страницы', 0, $exception);
        }

        $html = self::MARKER . $encoded . " -->\n";
        $html .= <<<'HTML'
            <style>
            .vengine-page{max-width:1120px;margin:0 auto;padding:32px 20px;font:16px/1.6 system-ui,sans-serif;color:#20242b}
            .vengine-page section{margin:0 0 28px}
            .vengine-page .vengine-hero{padding:clamp(36px,8vw,100px) 28px;background:#eef1f7;border-radius:16px}
            .vengine-page h1,.vengine-page h2{line-height:1.2}
            .vengine-page h1{font-size:clamp(32px,6vw,58px);margin:0 0 16px}
            .vengine-page h2{font-size:clamp(24px,4vw,36px);margin:0 0 12px}
            .vengine-page p{margin:0 0 12px}
            .vengine-page img{display:block;max-width:100%;height:auto;border-radius:12px}
            .vengine-page .vengine-button{display:inline-block;padding:11px 18px;border-radius:8px;background:#315bd6;color:#fff;text-decoration:none}
            </style>
            <main class="vengine-page">
            HTML;

        foreach ($blocks as $block) {
            $html .= match ($block['type']) {
                'hero' => $this->renderHero($block),
                'text' => $this->renderText($block),
                'image' => $this->renderImage($block),
                'button' => $this->renderButton($block),
                default => throw new StaticPageException('Невозможно отобразить неизвестный блок'),
            };
        }

        return $html . "</main>\n";
    }

    /**
     * @return list<array<string, string>>
     */
    private function normalizeBlocks(array $blocks): array
    {
        if (!array_is_list($blocks) || count($blocks) > 100) {
            throw new StaticPageException('Список блоков должен содержать не более 100 элементов');
        }

        $normalized = [];
        foreach ($blocks as $block) {
            if (!is_array($block) || !is_string($block['type'] ?? null)) {
                throw new StaticPageException('Некорректный блок страницы');
            }
            $type = $block['type'];
            $fields = match ($type) {
                'hero', 'text' => ['title', 'text'],
                'image' => ['src', 'alt'],
                'button' => ['label', 'href'],
                default => throw new StaticPageException("Неизвестный тип блока: {$type}"),
            };

            $item = ['type' => $type];
            foreach ($fields as $field) {
                $value = $block[$field] ?? '';
                if (!is_string($value) || strlen($value) > 20_000) {
                    throw new StaticPageException("Некорректное или слишком длинное поле блока: {$field}");
                }
                if ($type === 'image' && $field === 'src') {
                    $this->validateImageSource($value);
                }
                if ($type === 'button' && $field === 'href') {
                    $this->validateLink($value);
                }
                $item[$field] = $value;
            }
            $normalized[] = $item;
        }

        return $normalized;
    }

    /**
     * @param array<string, string> $block
     */
    private function renderHero(array $block): string
    {
        return '<section class="vengine-hero"><h1>' . $this->escape($block['title'])
            . '</h1><p>' . $this->paragraphs($block['text']) . "</p></section>\n";
    }

    /**
     * @param array<string, string> $block
     */
    private function renderText(array $block): string
    {
        $heading = $block['title'] !== '' ? '<h2>' . $this->escape($block['title']) . '</h2>' : '';
        return '<section class="vengine-text">' . $heading . '<p>'
            . $this->paragraphs($block['text']) . "</p></section>\n";
    }

    /**
     * @param array<string, string> $block
     */
    private function renderImage(array $block): string
    {
        return '<section class="vengine-image"><img src="' . $this->escape($block['src'])
            . '" alt="' . $this->escape($block['alt']) . "\"></section>\n";
    }

    /**
     * @param array<string, string> $block
     */
    private function renderButton(array $block): string
    {
        return '<section class="vengine-link"><a class="vengine-button" href="' . $this->escape($block['href'])
            . '">' . $this->escape($block['label']) . "</a></section>\n";
    }

    private function paragraphs(string $text): string
    {
        return nl2br($this->escape($text), false);
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function validateImageSource(string $source): void
    {
        if (
            $source !== ''
            && (
                !str_starts_with($source, '/assets/')
                || str_starts_with($source, '//')
                || str_contains($source, '..')
                || preg_match('/[\x00-\x20]/', $source) === 1
            )
        ) {
            throw new StaticPageException('Изображения builder должны использовать путь внутри /assets/');
        }
    }

    private function validateLink(string $href): void
    {
        if (
            $href !== ''
            && (
                preg_match('/\A(?:\/(?!\/)|https:\/\/|mailto:)[^\x00-\x20]*\z/i', $href) !== 1
                || str_contains($href, '\\')
            )
        ) {
            throw new StaticPageException('Ссылка должна быть локальным путём, HTTPS URL или mailto');
        }
    }
}
