<?php
/** @var \VEngine\System\View\ViewInterface $this */
?>
<section class="hero" id="top">
    <div class="hero-copy">
        <p class="eyebrow"><span class="status-dot"></span> PHP 8.2+ · модульный PHP-фреймворк</p>
        <h1>Собирайте сайты.<br><span>Сохраняйте порядок.</span></h1>
        <p class="hero-lead">
            V-engine разделяет ядро, код конкретного сайта и повторно используемые модули.
            Выбирайте обычные PHP-маршруты или отдавайте подготовленные HTML-страницы.
        </p>
        <div class="hero-actions">
            <a class="button button-primary" href="#create">Начать проект <span aria-hidden="true">→</span></a>
            <a class="button button-quiet" href="https://github.com/Vampqwe/v-engine" target="_blank" rel="noopener noreferrer">Исходный код</a>
        </div>
        <div class="hero-note">
            <span class="note-icon" aria-hidden="true">✦</span>
            <span>Один экземпляр приложения обслуживает один выбранный сайт.<br>
                Имя задаётся через <code>APP_SITE</code>, отдельного выбора по домену пока нет.</span>
        </div>
    </div>

    <div class="hero-visual" aria-label="Схема модульной архитектуры">
        <div class="visual-glow"></div>
        <div class="orbit orbit-one"></div>
        <div class="orbit orbit-two"></div>
        <div class="orbit orbit-three"></div>
        <div class="engine-core">
            <span class="core-mark">V</span>
            <span class="core-label">V-ENGINE</span>
            <span class="core-caption">PHP 8.2+</span>
        </div>
        <div class="orbit-tag tag-site"><span class="tag-dot violet"></span>приложение сайта</div>
        <div class="orbit-tag tag-modules"><span class="tag-dot cyan"></span>модули</div>
        <div class="orbit-tag tag-assets"><span class="tag-dot lime"></span>ядро</div>
        <div class="visual-caption">сайт · модули · инфраструктура</div>
    </div>
</section>

<section class="trust-strip" aria-label="Технологии и возможности">
    <div><span class="strip-number">01</span><span>PHP 8.2+<br>и строгие типы</span></div>
    <div><span class="strip-number">02</span><span>PHP-DI<br>и внедрение зависимостей</span></div>
    <div><span class="strip-number">03</span><span>PDO и MySQL<br>с подготовленными запросами</span></div>
    <div><span class="strip-number">04</span><span>PHPUnit<br>и CI для PHP 8.2 / 8.5</span></div>
</section>

<section class="section intro-section" id="structure">
    <div class="section-heading">
        <p class="eyebrow">АРХИТЕКТУРА ПРОЕКТА</p>
        <h2>Своё отдельно.<br>Общее рядом.</h2>
        <p>Код сайта хранится в <code>sites/</code>, общее ядро — в <code>src/</code>, а подключаемые возможности — в <code>modules/</code>. Границы видны прямо в структуре проекта.</p>
    </div>
    <div class="file-card">
        <div class="file-card-top">
            <div class="window-dots"><i></i><i></i><i></i></div>
            <span>СТРУКТУРА ПРОЕКТА</span>
            <span class="file-card-badge">V-engine</span>
        </div>
        <div class="file-tree">
            <div class="tree-line tree-root"><span class="tree-icon folder"></span><strong>sites/Corporate/</strong><span class="tree-hint">приложение сайта</span></div>
            <div class="tree-line indent-1"><span class="tree-icon folder"></span><strong>App/</strong><span class="tree-hint">контроллеры и middleware</span></div>
            <div class="tree-line indent-1"><span class="tree-icon folder"></span><strong>routes/</strong><span class="tree-hint">маршруты сайта</span></div>
            <div class="tree-line indent-1"><span class="tree-icon folder"></span><strong>views/</strong><span class="tree-hint">PHP-шаблоны и layout</span></div>
            <div class="tree-line indent-1"><span class="tree-icon folder"></span><strong>public/</strong><span class="tree-hint">document root</span></div>
            <div class="tree-line indent-2"><span class="tree-icon folder accent"></span><strong>assets/</strong><span class="tree-hint">CSS, JavaScript, изображения</span></div>
            <div class="tree-divider"></div>
            <div class="tree-line tree-shared"><span class="tree-icon cube"></span><strong>modules/</strong><span class="tree-hint">возможности по конфигурации сайта</span></div>
            <div class="tree-line tree-shared"><span class="tree-icon cube"></span><strong>src/</strong><span class="tree-hint">ядро и системные сервисы</span></div>
        </div>
        <div class="file-card-bottom"><span class="check-mark">✓</span> Сайт не смешивается с ядром</div>
    </div>
</section>

<section class="section steps-section" id="features">
    <div class="section-heading centered">
        <p class="eyebrow">ЧТО УЖЕ ЕСТЬ В ДВИЖКЕ</p>
        <h2>Практичные основы<br><span class="text-gradient">для своего приложения.</span></h2>
        <p>V-engine даёт инфраструктуру и соглашения, а предметную логику сайта вы проектируете сами.</p>
    </div>
    <div class="steps-grid">
        <article class="step-card">
            <div class="step-number">01 <span> / WEB</span></div>
            <h3>Маршруты и представления</h3>
            <p>Вложенные группы, named routes, middleware, PHP-шаблоны с layout и безопасным выводом.</p>
            <pre><code>Router → Controller
        → View + layout</code></pre>
        </article>
        <article class="step-card">
            <div class="step-number">02 <span> / DATA</span></div>
            <h3>База данных без лишней обвязки</h3>
            <p>MySQL через PDO, placeholders, транзакции и короткие методы для типовых запросов.</p>
            <pre><code>fetchAll()
fetchOne()
fetchColumn()
execute()</code></pre>
        </article>
        <article class="step-card">
            <div class="step-number">03 <span> / OPS</span></div>
            <h3>Инструменты разработки</h3>
            <p>CLI, миграции, файловые или Redis-драйверы, очереди, rate limit и проверка готовности.</p>
            <pre><code>composer test
composer phpstan
composer migrate</code></pre>
        </article>
    </div>
</section>

<section class="section placement-section" id="modules">
    <div class="section-heading">
        <p class="eyebrow">ГДЕ РАЗМЕЩАТЬ КОД</p>
        <h2>Сайт знает своё.<br>Модуль — общее.</h2>
        <p>Модуль подключается конфигурацией сайта и может содержать сервисы, маршруты, представления, миграции и assets.</p>
    </div>
    <div class="placement-grid">
        <article class="placement-card site-card">
            <div class="placement-icon">⌂</div>
            <div class="placement-label">ЛОГИКА ОДНОГО САЙТА</div>
            <h3><code>sites/Store/App/</code></h3>
            <p>Функции, которые принадлежат конкретному сайту и не нужны другим приложениям.</p>
            <ul>
                <li><code>Controllers/</code> — обработчики запросов</li>
                <li><code>Middleware/</code> — правила доступа</li>
                <li><code>views/</code> — шаблоны сайта</li>
            </ul>
            <div class="namespace-chip">Sites\Store\App\...</div>
        </article>
        <article class="placement-card module-card">
            <div class="placement-icon">◇</div>
            <div class="placement-label">ПОВТОРНО ИСПОЛЬЗУЕМЫЙ КОМПОНЕНТ</div>
            <h3><code>modules/</code></h3>
            <p>Изолированная функциональность, подключаемая в <code>config/modules.php</code>.</p>
            <ul>
                <li><code>Admin</code> — панель управления</li>
                <li><code>Queue</code> — обработка заданий</li>
                <li><code>Events</code> — шина событий</li>
            </ul>
            <div class="namespace-chip">Modules\Events\...</div>
        </article>
    </div>
    <div class="decision-note">
        <span class="decision-mark">?</span>
        <p><strong>Не уверены, куда положить код?</strong> Начните с приложения сайта. Выносите компонент в модуль, когда у него появится реальный второй потребитель.</p>
    </div>
</section>

<section class="section example-section" id="create">
    <div class="example-copy">
        <p class="eyebrow">СОЗДАЙТЕ САЙТ ВРУЧНУЮ</p>
        <h2>Папка сайта.<br>Маршрут.<br><span class="text-gradient">Шаблон.</span></h2>
        <p>Автоматического мастера создания сайтов пока нет. Создайте обязательные каталоги, добавьте route registrar и выберите сайт через <code>APP_SITE</code>.</p>
        <a class="text-link" href="https://github.com/Vampqwe/v-engine" target="_blank" rel="noopener noreferrer">Открыть документацию и код <span aria-hidden="true">↗</span></a>
    </div>
    <div class="code-window">
        <div class="code-tabs">
            <span class="code-tab active"><i></i> routes/web.php</span>
            <span class="code-tab"><i></i> HomeController.php</span>
        </div>
        <div class="code-body">
            <div class="code-file-label">sites/Store/routes/web.php</div>
            <pre><code><span class="code-purple">use</span> Sites\Store\App\Controllers\HomeController;
<span class="code-purple">use</span> VEngine\System\Router\RouterInterface;

<span class="code-purple">return</span> <span class="code-blue">static function</span> (RouterInterface $router): <span class="code-blue">void</span> {
    $router-&gt;get(<span class="code-green">'/'</span>,
        [HomeController::<span class="code-yellow">class</span>, <span class="code-green">'index'</span>]
    )-&gt;name(<span class="code-green">'home'</span>);
};</code></pre>
            <div class="code-file-label second-file">APP_SITE=Store · document root: sites/Store/public</div>
            <pre class="small-code"><code>views/
  TemplateManifest.php
  layouts/main.php
  home/index.php
public/assets/</code></pre>
        </div>
    </div>
</section>

<section class="section example-section" id="database">
    <div class="example-copy">
        <p class="eyebrow">РАБОТА С MYSQL</p>
        <h2>Явный SQL.<br><span class="text-gradient">Удобные результаты.</span></h2>
        <p>Методы упрощают типовые операции, но не скрывают SQL. Все значения передавайте через именованные или позиционные placeholders.</p>
        <a class="text-link" href="https://github.com/Vampqwe/v-engine" target="_blank" rel="noopener noreferrer">Смотреть полный пример в README <span aria-hidden="true">↗</span></a>
    </div>
    <div class="code-window">
        <div class="code-tabs">
            <span class="code-tab active"><i></i> DataBaseInterface</span>
            <span class="code-tab"><i></i> параметризованный SQL</span>
        </div>
        <div class="code-body">
            <div class="code-file-label">Внедрите DataBaseInterface в контроллер или сервис</div>
            <pre><code>$user = $db-&gt;fetchOne(
    <span class="code-green">'SELECT id, email FROM users
     WHERE id = :id'</span>,
    [<span class="code-green">'id'</span> =&gt; $userId],
);

$rows = $db-&gt;fetchAll($sql, $params);
$count = $db-&gt;fetchColumn($sql, $params);
$changed = $db-&gt;execute($sql, $params);

$db-&gt;transaction(<span class="code-blue">fn</span> () =&gt;
    $db-&gt;execute($updateSql, $params)
);</code></pre>
        </div>
    </div>
</section>

<section class="section steps-section" id="modes">
    <div class="section-heading centered">
        <p class="eyebrow">ДВА РЕЖИМА РАБОТЫ</p>
        <h2>Выберите способ<br><span class="text-gradient">отдавать страницы.</span></h2>
        <p>Режим задаётся через <code>ENGINE_MODE</code>. Static-режим не загружает PHP-маршруты сайта и модулей.</p>
    </div>
    <div class="steps-grid">
        <article class="step-card">
            <div class="step-number">DEFAULT <span> / PHP</span></div>
            <h3>Динамическое приложение</h3>
            <p>PHP-маршруты, контроллеры, шаблоны, сервисы и выбранные модули.</p>
            <pre><code>ENGINE_MODE=default
APP_SITE=Corporate</code></pre>
        </article>
        <article class="step-card">
            <div class="step-number">STATIC <span> / HTML</span></div>
            <h3>Готовые HTML-страницы</h3>
            <p>Маршруты и алиасы описываются в JSON, страницы хранятся вне web root.</p>
            <pre><code>ENGINE_MODE=static
APP_URL=https://example.com</code></pre>
        </article>
        <article class="step-card">
            <div class="step-number">ADMIN <span> / DEFAULT</span></div>
            <h3>Панель по явному выбору</h3>
            <p>Admin работает только в default-режиме. Это не универсальный конструктор сайтов.</p>
            <pre><code>composer migrate
composer admin:create</code></pre>
        </article>
    </div>
</section>

<section class="section next-section" id="next-steps">
    <div class="next-panel">
        <div class="next-orb"></div>
        <div class="next-content">
            <p class="eyebrow">ПРОВЕРЯЕМОЕ ОСНОВАНИЕ</p>
            <h2>Стройте своё.<br>Проверяйте изменения.</h2>
            <p>В проекте есть PHPUnit, PHPStan, проверка strict types и CI на минимальной и актуальной версиях PHP. Интеграционные тесты используют MySQL и Redis в CI.</p>
            <div class="next-links">
                <a class="button button-primary" href="https://github.com/Vampqwe/v-engine" target="_blank" rel="noopener noreferrer">Перейти на GitHub <span aria-hidden="true">↗</span></a>
                <a class="button button-quiet" href="#top">Наверх ↑</a>
            </div>
        </div>
        <div class="next-checklist">
            <div><span>01</span><strong>Ядро</strong><code>src/</code></div>
            <div><span>02</span><strong>Ваш сайт</strong><code>sites/&lt;Site&gt;/</code></div>
            <div><span>03</span><strong>Модули</strong><code>modules/</code></div>
            <div><span>04</span><strong>Проверки</strong><code>composer test</code></div>
        </div>
    </div>
</section>
