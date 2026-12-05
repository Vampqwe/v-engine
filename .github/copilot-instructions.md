# Project instructions

## Repository overview

- This is a modular PHP 8.2+ framework using PSR-4 autoloading and PHP-DI with interface-based dependency injection.
- Keep the framework core isolated:
  - `src/` contains framework contracts and implementations under `VEngine\`.
  - `app/` contains shared application controllers and middleware under `App\`.
  - `modules/` contains optional modules under `Modules\<Module>\`.
  - `sites/<Site>/` contains site-specific application code under `Sites\<Site>\`.
  - `config/` contains engine configuration and core DI bindings.
- Read `README.md` before changing installation, environment, routing, static mode, security, caching, queue, or migration behavior.

## PHP conventions

- Every PHP file in `app/`, `config/`, `modules/`, `sites/`, `src/`, and `tests/` must start with `declare(strict_types=1);`, except view templates under a `views/` directory.
- Use the existing PSR-4 namespaces and final classes where the surrounding pattern uses them.
- Use existing `*Interface` contracts and PHP-DI bindings; add an implementation and bind it in the relevant `config/dependency-rules.php` or module `config/dependency-rules.php` instead of using concrete dependencies in constructors.
- Preserve service, middleware, controller, and exception isolation. Module-specific exceptions should derive from `VEngine\System\Exception\BaseException` through the existing module pattern.
- Type public and private method signatures, constructor properties, and returned collections; do not introduce `mixed` or `array` return types unless the local API requires them.
- Follow the repository's PER-CS style (`@PER-CS`) and keep imports, alignment, and naming consistent with nearby code.

## Architecture and behavior

- Register HTTP routes in the appropriate `sites/<Site>/routes/*.php` or `modules/<Module>/routes.php` callback. Load module routes only for modules enabled in `sites/<Site>/config/modules.php`.
- Add middleware to route definitions, use named routes for redirects, and return `ResponseInterface` implementations.
- Shared controller helpers belong in `app/Controllers/AbstractController.php`; use `Response::html()`, `json()`, or `redirectToRoute()` instead of duplicating response handling.
- In static mode (`ENGINE_MODE=static`), route only from `<Site>/routes.json` and `<Site>/route_aliases.json`. Keep page files inside `<Site>/pages/` and prevent traversal or symlink escapes.
- Preserve site and Redis namespaces: cache, sessions, rate limits, queues, and storage must remain isolated by `APP_SITE`.
- Do not change CSRF, authentication, session fixation, security headers, request IDs, or API token handling without tests and explicit regression coverage.
- Secrets belong in `.env`; never add credentials or real connection strings to source files or tests.

## Module authoring rules

- Prefer framework classes and interfaces from `VEngine\` when the framework already provides the needed capability; depend on its interface contract rather than a concrete implementation.
- Keep each module as self-contained as practical. Do not move module-specific behavior into the framework core or shared `app/` layer solely for that module.
- A module may define its own classes and interfaces for contracts and behavior that are specific to that module. Keep these under `modules/<Module>/` and the `Modules\<Module>\` namespace.
- Keep module assets in `modules/<Module>/public/assets/` and load them from that module's own asset area. Do not require copying module CSS, JavaScript, or images into `sites/<Site>/public/`; expose assets through module routes/controllers with safe path validation.
- Define module-specific dependency bindings in `modules/<Module>/config/dependency-rules.php`. The module owns its construction and wiring; use framework interfaces for framework services and module interfaces for module-specific services.
- Register module routes, DI bindings, and console commands in the module's existing entry points (`routes.php`, `config/dependency-rules.php`, and `console.php`). A site enables optional modules through `sites/<Site>/config/modules.php`.

## Dependencies and configuration

- Run `composer install` to restore dependencies; use Composer scripts for project operations.
- Use `$_ENV`/`$_SERVER` configuration through the existing `ConfigInterface` patterns when adding runtime settings.
- Validate environment values and reject invalid values instead of silently falling back, especially for `APP_SITE`, `ENGINE_MODE`, `APP_ENV`, and absolute URLs.
- Clear and rebuild compiled DI caches in production after changing DI bindings or constructor signatures.

## Tests and validation

- Add or update PHPUnit coverage for behavior changes. Place unit tests in `tests/Unit/` and integration coverage in `tests/Integration/`.
- Reuse existing test setup and class names; restore environment variables and created temporary resources in `tearDown()` or `finally`.
- Run the smallest relevant test first:
  - `composer test -- tests/Unit/<AffectedTest>.php`
  - `composer test -- tests/Unit tests/Integration`
- After PHP changes, run:
  - `composer cs:check`
  - `composer strict:check`
  - `composer phpstan`
- Run `composer test` for the full suite when the change crosses multiple subsystems or the focused tests pass.
- Do not treat a passing style check as a substitute for focused PHPUnit coverage.

## Migrations and generated files

- SQL migrations belong in `modules/<Module>/database/migrations/` and use `YYYYMMDDHHMMSS_description.sql` filenames with one SQL statement per file.
- Read README migration guidance before editing migration history or schema. MySQL DDL can implicitly commit and migrations are not guaranteed to be atomic.
- Do not manually edit vendor files, compiled DI caches, PHPUnit caches, `.env`, `log/*.log`, or other ignored runtime output.
