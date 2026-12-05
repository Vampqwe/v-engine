<?php
/** @var \VEngine\System\View\ViewInterface $this */
$oldEmail = (string) $this->flash('old_email', '');
?>
<div class="admin-login-card">
    <h1>Вход в панель управления</h1>

    <form method="POST" action="<?= $this->route('admin.login.post') ?>">
        <?= $this->csrfField() ?>

        <div class="admin-login-field">
            <label for="email">Email</label>
            <input
                type="email"
                id="email"
                name="email"
                value="<?= $this->escape($oldEmail) ?>"
                required
                autofocus
            >
        </div>

        <div class="admin-login-field">
            <label for="password">Пароль</label>
            <input
                type="password"
                id="password"
                name="password"
                required
            >
        </div>

        <div class="admin-login-field">
            <label for="captcha">Код с картинки</label>
            <div class="captcha-row">
                <img
                    id="admin-captcha-image"
                    src="<?= $this->escape($this->route('captcha.image')) ?>"
                    data-refresh-url="<?= $this->escape($this->route('captcha.image')) ?>"
                    alt="Код проверки"
                >
                <button type="button" id="admin-captcha-refresh" class="captcha-refresh">Новый код</button>
                <input
                    type="text"
                    id="captcha"
                    name="captcha"
                    inputmode="numeric"
                    autocomplete="off"
                    maxlength="6"
                    pattern="[0-9]{6}"
                    required
                >
            </div>
        </div>

        <button type="submit" class="btn btn-primary admin-login-submit">
            Войти
        </button>
    </form>
</div>
<script src="<?= $this->route('admin.assets.js', ['file' => 'admin-login.js']) ?>" defer></script>
