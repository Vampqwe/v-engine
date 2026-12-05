<?php
/** @var \VEngine\System\View\ViewInterface $this */
/** @var string $content */
/** @var string|null $title */
/** @var string|null $description */
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<title><?= $this->escape($title ?? 'V-engine — создавайте сайты по-своему') ?></title>
<meta name="description" content="<?= $this->escape($description ?? '') ?>">
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="dark">

<?= $this->partial('header') ?>
<?= $this->partial('subnav') ?>

<?php $notice = $this->flash('notice'); ?>
<?php if (is_string($notice) && $notice !== ''): ?>
    <div class="notice"><?= $this->escape($notice) ?></div>
<?php endif; ?>

<?= $content ?>
<?= $this->partial('footer') ?>
</body>
</html>