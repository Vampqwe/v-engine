<?php

declare(strict_types=1);

/** @var \VEngine\System\View\ViewInterface $this */
/** @var array<string, mixed> $sites */
/** @var array $current_site */
/** @var int $site_count */
?>

<section class="revision-page">
    <div class="revision-heading">
        <h1><?= $this->escape($title ?? 'Ревизия сайтов') ?></h1>
        <p class="text-muted">Информация о сайтах и их модулях</p>
    </section>
    <div class="admin-panel revision-panel">
        <div class="revision-table-wrap">
            <table class="revision-table">
                <thead>
                    <tr>
                        <th>Название сайта</th>
                        <th>Статус</th>
                        <th>Режим</th>
                        <th>Модули</th>
                        <th>Маршруты</th>
                        <th>Шаблоны</th>
                        <th>Страницы</th>
                        <th>Файлы public</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sites as $siteName => $siteInfo): ?>
                        <tr>
                            <td>
                                <strong><?= $this->escape($siteName) ?></strong>
                            </td>
                            <td>
                                <span class="revision-status <?= $siteInfo['active'] ? 'is-active' : 'is-inactive' ?>">
                                    <?= $siteInfo['active'] ? 'Активно' : 'Неактивно' ?>
                                </span>
                            </td>
                            <td><span class="revision-mode"><?= $this->escape($siteInfo['engine_mode'] ?? 'N/A') ?></span></td>
                            <td><?= $this->escape($siteInfo['module_count'] ?? 0) ?></td>
                            <td><?= $this->escape($siteInfo['route_file_count'] ?? 0) ?></td>
                            <td><?= $this->escape($siteInfo['template_count'] ?? 0) ?></td>
                            <td><?= $this->escape($siteInfo['page_count'] ?? 0) ?></td>
                            <td><?= $this->escape(count($siteInfo['public_files'] ?? [])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <h2 class="revision-subtitle">Текущий сайт</h2>
        <div class="revision-current">
            <div>
                <strong>Название:</strong> <?= $this->escape($current_site['name'] ?? 'N/A') ?>
            </div>
            <div>
                <strong>Режим:</strong> <?= $this->escape($current_site['engine_mode'] ?? 'N/A') ?>
            </div>
        </div>

        <div class="revision-modules">
            <strong>Модули текущего сайта:</strong>
            <ul>
                <?php foreach ($current_site['modules'] ?? [] as $module): ?>
                    <li><?= $this->escape($module) ?></li>
                <?php endforeach; ?>
                <?php if (empty($current_site['modules'] ?? true)): ?>
                    <li class="text-muted">Модули не найдены</li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</div>