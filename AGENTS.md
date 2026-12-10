# AGENTS.md

## Project

- Yii2 2.2 API skeleton (not `yii2-app-basic`/`yii2-app-advanced`) using Clean Architecture; PHP `>=8.1` (see `composer.json`).
- PSR-4: `App\` -> `src/`, `Tests\` -> `tests/`. Architectural intent: `README.md`, `docs/architecture.md`.

## Commands

- Install: `composer install`
- Run locally: `composer serve` (serves `public/` on `localhost:8080`)
- Console entrypoint: `php yii`
- All tests: `composer test` (`phpunit --configuration phpunit.xml.dist`)
- Single test: `vendor/bin/phpunit --configuration phpunit.xml.dist --filter testMethodName` (or pass a test file path)

## Architecture / boundaries

- Layers: `src/Domain` (pure business), `src/Application` (use cases/DTOs/ports), `src/Infrastructure` (adapters), `src/Presentation/Http` (Yii web layer).
- Dependency direction: Presentation -> Application -> Domain; Infrastructure implements Domain/Application ports. **Do not add Yii/framework dependencies to `src/Domain` or `src/Application`.**
- Composition root is `config/container.php` (port bindings + use-case wiring). `config/common.php` loads `params.php` + `container.php`; `config/web.php` and `config/console.php` merge over `common.php`.
- Real wiring example: `config/container.php` binds `App\Domain\Service\Clock` -> `App\Infrastructure\Service\SystemClock` and constructs `GetHealthStatus` with `Yii::$app->params` values.

## HTTP endpoint pattern (follow existing shape)

1. Add/adjust Domain contracts/entities only if needed.
2. Create use case under `src/Application/UseCase/<Area>/` (invokable `__invoke()`), plus a DTO for output.
3. Add Infrastructure adapters for new ports; register bindings in `config/container.php`.
4. Add controller in `src/Presentation/Http/Controller/` extending `ApiController`; inject dependencies via constructor (Yii container resolves them).
5. Register route wiring in `config/web.php`: add `controllerMap` entry and `urlManager.rules` entry.
6. Return JSON envelopes via `App\Presentation\Http\Response\ApiResponse::success()` / `::error()`; controllers return arrays (global JSON response is configured).

**Point of extension: serializer de colecciones.**
- `ApiController::$serializer` configura la serialización de colecciones con claves `collectionEnvelope` (nombre de la clave que envuelve la colección, default `'items'`, sobreescribible por el hijo ej. `'data'`), `fieldsParam` (nombre del query param `fields`, default `'fields'`), y `expandParam` (nombre del query param `expand`, default `'expand'`).
- `ApiSerializer` en `src/Presentation/Http/Response/` gestiona la serialización: envelope configurable, `_links`, `_meta`, cabeceras `X-Pagination-*`, y parámetros `fields`/`expand` con semántica compatible con `yii\rest\Serializer` (separador coma, `trim`, vacío ignorado; `expand` anidado con punto `a.b`). La whitelist de `fields`/`extraFields` también vive en Presentation, no en Domain/Application.
- Los controladores hijos pueden sobrescribir `$serializer` para cambiar el envelope o las whitelists.
- Global error messages come from `yii\web\Response::$httpStatuses` through
  `App\Presentation\Http\Error\ErrorFamily::publicMessage()`; do not hardcode new texts. Changing
  a family code, status or public message is a contract change: update `docs/api-errors.md` and
  its contract test.

## Testing / runtime quirks

- PHPUnit 10 (`phpunit.xml.dist`) bootstraps `vendor/autoload.php` only (no Yii application bootstrap). Unit tests go in `tests/Unit`; feature tests in `tests/Feature` (currently minimal).
- Unit-test use cases by stubbing Domain ports directly (see `tests/Unit/Application/UseCase/Health/GetHealthStatusTest.php`).
- Entrypoints (`public/index.php`, `yii`) load `.env` with phpdotenv `safeLoad()`. They read `YII_DEBUG`/`YII_ENV`; app params read `APP_NAME`/`APP_ENV` (`config/params.php`). For local setup copy `.env.example` -> `.env`.
- Web API defaults: JSON request parsing enabled, CSRF disabled, pretty URLs enabled, and `runtime/` is used for logs/cache (`runtime/logs/app.log`).

## Memoria

- Al empezar, lee `MEMORY.md` para conocer el estado del proyecto y las decisiones tomadas.
- Al terminar una tarea, actualízalo: estado actual, decisiones importantes (con su porqué) y errores a evitar.
- Mantenlo breve (máximo ~50 líneas): resume o elimina lo que ya no aporte.
- Si algo se convierte en una regla permanente, propón moverlo a `AGENTS.md` en lugar de dejarlo en la memoria.
- No guardes nunca datos sensibles (claves, tokens, datos personales).
