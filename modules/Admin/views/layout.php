<?php
/** @var \VEngine\System\View\ViewInterface $this */
/** @var string $content */
/** @var string|null $title */
/** @var array<string, mixed>|null $adminUser */
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $this->escape($title ?? 'Admin | V-engine') ?></title>
    <link rel="stylesheet" href="<?= $this->route('admin.assets.css', ['file' => 'admin.css']) ?>">
</head>
<body class="admin-body">
    <header class="topbar">
        <a href="<?= $this->route('admin.dashboard') ?>" class="brand">V-engine <span>Admin</span></a>
        <div class="nav-actions">
            <a href="<?= $this->route('admin.dashboard') ?>">Обзор</a>
            <a href="<?= $this->route('admin.pages') ?>">Страницы</a>
            <a href="<?= $this->route('admin.revision') ?>">Ревизия</a>
            <a href="<?= $this->route('admin.cli') ?>">CLI</a>
            <a href="/">На сайт</a>
            <?php if (!empty($adminUser)): ?>
                <span class="admin-user-email"><?= $this->escape($adminUser['email'] ?? '') ?></span>
                <form method="POST" action="<?= $this->route('admin.logout') ?>" class="admin-logout-form">
                    <?= $this->csrfField() ?>
                    <button type="submit" class="btn">Выйти</button>
                </form>
            <?php endif; ?>
        </div>
    </header>

    <main class="container">
        <?php if ($error = $this->flash('error')): ?>
            <div class="alert alert-error"><?= $this->escape($error) ?></div>
        <?php endif; ?>

        <?php if ($success = $this->flash('success')): ?>
            <div class="alert alert-success"><?= $this->escape($success) ?></div>
        <?php endif; ?>

        <?= $content ?>
    </main>
</body>
</html>
