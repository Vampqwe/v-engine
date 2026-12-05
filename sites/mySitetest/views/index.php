<?php
/** @var \VEngine\System\View\ViewInterface $this */
?>
<div class="layout">
    <?= $this->partial('sidebar-left') ?>

    <main class="main-content">
        <?= $this->partial('stories') ?>
        <?= $this->partial('post-create') ?>
        <?php foreach (range(1, 3) as $_post): ?>
            <?= $this->partial('post') ?>
        <?php endforeach; ?>
    </main>

    <?= $this->partial('sidebar-right') ?>
</div>