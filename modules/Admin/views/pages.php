<?php
/** @var \VEngine\System\View\ViewInterface $this */
/** @var array<string, mixed>|null $adminUser */
/** @var array<string, mixed> $pageData */
/** @var bool $newPage */
$selectedRoute = $pageData['selectedRoute'];
$builderBlocks = $pageData['builderBlocks'] ?? [];
$builderJson = json_encode(
    $builderBlocks,
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR,
);
?>
<section class="admin-welcome">
    <div>
        <p class="admin-eyebrow">STATIC MODE · УПРАВЛЕНИЕ САЙТОМ</p>
        <h1>Статические страницы</h1>
        <p>Редактирование файлов в <code>pages/</code> и URL-маршрутов из <code>routes.json</code>.</p>
    </div>
    <a class="btn btn-primary" href="<?= $this->route('admin.pages') ?>?new=1">Добавить страницу</a>
</section>

<section class="page-manager">
    <aside class="admin-panel page-list-panel">
        <div class="panel-heading">
            <div>
                <p class="admin-eyebrow">URL → HTML-ФАЙЛ</p>
                <h2>Маршруты сайта</h2>
            </div>
        </div>
        <div class="managed-routes">
            <?php foreach ($pageData['routes'] as $route => $file): ?>
                <a class="managed-route <?= $route === $selectedRoute && !$newPage ? 'is-selected' : '' ?>"
                   href="<?= $this->route('admin.pages') ?>?route=<?= $this->escape(rawurlencode($route)) ?>">
                    <strong><?= $this->escape($route) ?></strong>
                    <small><?= $this->escape($file) ?></small>
                </a>
            <?php endforeach; ?>
        </div>
        <div class="page-files">
            <p class="list-caption">HTML-ФАЙЛЫ В PAGES/</p>
            <?php foreach ($pageData['files'] as $file): ?>
                <div class="page-file" draggable="true" data-page-file="<?= $this->escape($file) ?>">
                    <span class="drag-grip" aria-hidden="true">⠿</span>
                    <code><?= $this->escape($file) ?></code>
                </div>
            <?php endforeach; ?>
        </div>
        <p class="page-manager-note">Перетащите файл на поле выбора в редакторе, чтобы привязать его к URL.</p>
    </aside>

    <section class="admin-panel page-editor-panel">
        <div class="panel-heading">
            <div>
                <p class="admin-eyebrow"><?= $newPage ? 'НОВАЯ СТРАНИЦА' : 'РЕДАКТОР' ?></p>
                <h2><?= $newPage ? 'Создать маршрут и страницу' : 'Редактировать страницу' ?></h2>
            </div>
            <span class="state-pill status-ok">HTML static</span>
        </div>

        <form method="POST" action="<?= $this->route('admin.pages.save') ?>" class="page-editor-form" id="static-page-form">
            <?= $this->csrfField() ?>
            <input type="hidden" name="original_route" value="<?= $this->escape($newPage ? '' : $selectedRoute) ?>">
            <input type="hidden" name="mode" id="page-edit-mode" value="source">
            <input type="hidden" name="blocks" id="page-builder-data" value="">

            <div class="page-fields">
                <label>
                    <span>URL-маршрут</span>
                    <input type="text" name="route" required placeholder="/about" value="<?= $this->escape($newPage ? '' : $selectedRoute) ?>">
                </label>
                <label>
                    <span>Файл страницы</span>
                    <select name="file" id="page-file-select">
                        <?php foreach ($pageData['files'] as $file): ?>
                            <option value="<?= $this->escape($file) ?>" <?= $file === $pageData['selectedFile'] ? 'selected' : '' ?>>
                                <?= $this->escape($file) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    <span>Или создать/использовать другой .html файл</span>
                    <input type="text" name="new_file" placeholder="например: services/new-page.html">
                </label>
            </div>

            <?php if (!$newPage && $selectedRoute !== ''): ?>
                <div class="page-aliases">
                    <strong>Алиасы:</strong>
                    <?php
                    $aliases = array_keys(array_filter(
                        $pageData['aliases'],
                        static fn(string $target): bool => $target === $selectedRoute,
                    ));
                ?>
                    <?= $aliases === [] ? 'нет' : $this->escape(implode(', ', $aliases)) ?>
                </div>
            <?php endif; ?>

            <div class="editor-tabs" role="tablist">
                <button type="button" class="editor-tab is-active" data-editor-tab="source">HTML-код</button>
                <button type="button" class="editor-tab" data-editor-tab="builder">Визуальный редактор</button>
            </div>

            <section class="editor-pane is-active" data-editor-pane="source">
                <label class="editor-label" for="page-html-source">Исходный HTML</label>
                <textarea id="page-html-source" name="content" class="html-source" spellcheck="false"><?= $this->escape($pageData['content']) ?></textarea>
                <p class="page-manager-note">Сохранение HTML-кода отключает builder-режим для этой страницы.</p>
            </section>

            <section class="editor-pane" data-editor-pane="builder" hidden>
                <p class="page-manager-note">Перетаскивайте блоки за маркер ⠿. Сохранение записывает HTML в выбранный файл. Текст экранируется; изображения разрешены только из /assets/.</p>
                <?php if ($pageData['builderBlocks'] === null && !$newPage): ?>
                    <div class="builder-legacy-note">Эта страница содержит произвольный HTML. Builder не преобразует его автоматически; при сохранении через builder содержимое будет заменено блоками ниже.</div>
                <?php endif; ?>
                <div class="builder-workspace">
                    <div>
                        <div class="builder-toolbar">
                            <button type="button" class="btn" data-add-block="hero">+ Hero</button>
                            <button type="button" class="btn" data-add-block="text">+ Текст</button>
                            <button type="button" class="btn" data-add-block="image">+ Изображение</button>
                            <button type="button" class="btn" data-add-block="button">+ Кнопка</button>
                        </div>
                        <div id="builder-blocks" class="builder-blocks"></div>
                    </div>
                    <div class="builder-preview-wrap">
                        <p class="list-caption">ПРЕДПРОСМОТР</p>
                        <div id="builder-preview" class="builder-preview"></div>
                    </div>
                </div>
            </section>

            <div class="page-save-actions">
                <button type="submit" class="btn" data-save-mode="source">Сохранить HTML</button>
                <button type="submit" class="btn btn-primary" data-save-mode="builder">Сохранить из builder</button>
            </div>
            <p class="page-manager-note">После добавления или изменения URL обновите SEO-файлы командой <code>composer seo:generate</code> на сервере.</p>
        </form>

        <script type="application/json" id="builder-initial-data"><?= $builderJson ?></script>
        <script src="<?= $this->route('admin.assets.js', ['file' => 'admin-pages.js']) ?>" defer></script>
    </section>
</section>
