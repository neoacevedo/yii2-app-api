# Memoria del proyecto

## Estado actual

- Suite: `composer test` → 155 tests, 782 assertions, en verde (2026-12-10).
- Spec `specs/001-normalizacion-error/`: aprobada y **validada RF por RF** (18/18 cubiertos), con
  enmienda 2026-12-09 (RF-2, RF-18 y definición) que reconoce `error.status`. Hueco abierto:
  ningún test registra fallos con `YII_DEBUG=true` (criterio "en todos los entornos").
- Ejemplo de `example.md` implementado: registro, login e index paginado (variante 9).
- Spec `specs/002-xmlparser/`: aprobada (2026-12-09); T1–T9 completadas y huecos de validación
  cerrados con tests. Cobertura RF/RNF completa; pendiente de confirmación formal del usuario
  (no marcada como implementada).
- Se implementó un serializer propio en `Presentation` para colecciones/recursos, configurable por controlador (estilo Yii2), sin romper la arquitectura limpia. `ApiController::$serializer` (sobreescribible: `collectionEnvelope`, `fieldsParam`, `expandParam`), `ApiSerializer` en `src/Presentation/Http/Response/`. Whitelists de `fields`/`extraFields` en Presentation. Sin cambios en `ErrorFamily` ni `docs/api-errors.md`.

## Sobre de error (spec 001)

- Sobre: `success=false` + `error.code`, `error.message`, `error.status` y `details` opcional;
  `error.status` es siempre el estado de la cabecera.
- El 500 se aplica en `HttpErrorHandler::convertExceptionToArray()` (`HttpException → su estado;
  resto → 500`), imitando a `setStatusCodeByException`; `ApiResponse::error()` solo refleja.
- `details` en desarrollo: exactamente `type`, `file`, `line`, `trace` (nunca `status`).
- `AuthController::failure()` pasa el `$status` ya calculado; con `$family->httpStatus()` el 409
  saldría como 400 (familia `bad_request`).

## Auth / usuarios

- Domain: `Entity/User`, `Repository/UserRepository` (`findByUsername`, `save`, `findPaginated`),
  `Service/PasswordHasher`, excepciones `UserAlreadyExistsException` / `InvalidCredentialsException`.
- Application: use cases `RegisterUser`, `LoginUser`, `ListUsers`; DTOs `PageRequest`,
  `PaginatedResult`, `SortCriteria`, `AuthResultDTO`, `UserListItemDTO`; puerto `TokenIssuer`.
- Datos: fixture `Fixture/users.php` (admin/admin, demo/demo, `100-token`/`101-token`) servido por
  `InMemoryUserRepository`: sin BD, el registro dura la petición. `NativePasswordHasher` y
  `RandomTokenIssuer` en `Infrastructure/Security`.
- `GET /users`: `UserController` crea `yii\data\Pagination` + `Sort` **solo en Presentation**, los
  traduce a `PageRequest`/`SortCriteria` y serializa como `yii\rest\Serializer` (`items`, `_links`,
  `_meta` + `X-Pagination-*`); whitelist `id`, `username` (default `id` desc).
- `Pagination` con `validatePage=false`: el total solo existe dentro del caso de uso, así que la
  página se lee antes de consultar y no se recorta después (diferencia con Yii).
- Contrato: `GET /users` da el shape Yii REST a nivel superior (decisión explícita, no el sobre
  `success/data`). Errores deliberados: 400 `bad_request` con `details`, 401 `unauthorized`, 409
  `bad_request` (4xx no catalogados), documentados en `docs/api-errors.md`.

## Spec 002 (XML)

- Alcance: cuerpo XML de entrada (campos planos) y respuestas XML; JSON sigue por defecto.
- Entrada por `Content-Type` y salida por `Accept`, independientes. Empate XML/JSON → JSON;
  sin `Accept` o `*/*` → JSON; solo formatos no soportados → `406` con sobre en JSON.
- XML mal formado, con `DOCTYPE`/`ENTITY`, repetido o sobredimensionado → `400`.
- Yii2 no trae parser XML de entrada: hay que implementarlo e implementar
  `RequestParserInterface`; el formateador XML de salida sí viene en el core.
- Implementado en T2–T7: `ResponseFormat`, `ApiContentNegotiator`, `XmlRequestParser`, registro
  en `config/web.php` y negociación en `HttpErrorHandler`. Documentado en T8 (`docs/api-errors.md`,
  `README.md`, `docs/architecture.md`) con test de contrato de documentación.
- Cierre T9: 155 tests / 782 assertions en verde; los tests de regresión JSON (19) siguen igual;
  `src/Domain` y `src/Application` sin imports de Yii. La regresión se apoya en las suites
  `ContentNegotiationTest`, `XmlInputTest`, `XmlOutputTest`, `ErrorHandlerFormatTest`,
  `ErrorHandlerXmlDetailTest` y `ApiFormatDocumentationTest`.
- Validación RF/RNF: `XmlOutputTest` compara el árbol XML con el payload lógico (campos, valores,
  raíz `response`, sin atributos ni campos extra) y comprueba cabeceras CORS/paginación;
  `ErrorHandlerXmlDetailTest` cubre `details` técnicos en desarrollo y su ausencia en producción;
  `ContentNegotiationTest` cubre éxito de auth; `XmlRequestParserTest` cubre anidamiento excesivo.

## Errores a evitar

- No cambiar `ErrorFamily` ni `docs/api-errors.md` sin actualizar su test de contrato.
- `ApiResponse::error($message, $code, $status, $details)`: el orden importa; pasar `$details`
  en tercera posición revienta con `TypeError`.
- El handler global solo gestiona fallos no deliberados; los previstos se responden en el
  controlador.
- `yii\filters\Cors` no tiene `exposedHeaders`: va en `cors['Access-Control-Expose-Headers']` y
  al reescribir `cors` hay que mantener los valores por defecto.
- En `urlManager`, la ruta específica (`GET users`) va antes del comodín `GET`.
- No añadir el `406` a la tabla de familias de `docs/api-errors.md`: el test de contrato exige
  exactamente una fila por familia; se documenta en prosa como `bad_request`.
- Las tablas Markdown necesitan la fila separadora `| --- | … |` tras la cabecera; sin ella no se
  renderizan (pasó en Familias) y el test de contrato no lo detecta: solo lee las filas `\d{3}`.
- No volver al `ContentNegotiator` de Yii para la respuesta: ante empate respeta el orden del
  `Accept`, y la spec exige JSON. Toda negociación pasa por `ResponseFormat::select()`.
- El parser XML no debe habilitar `LIBXML_NOENT` ni eliminar `LIBXML_NONET`; `DOCTYPE`/`ENTITY`
  se rechazan antes de parsear.

## Notas

- `AGENTS.md` sigue siendo la fuente de reglas permanentes; mover aquí solo lo temporal.
- `docs/constitution.md` (aprobado 2026-12-10): 6 principios innegociables (stack mínimo,
  spec→código, lógica≠interfaz, tests sin dependencias nuevas, datos del usuario, idioma
  en-código-inglés / docs-español). Formaliza reglas que ya estaban en AGENTS.md/MEMORY.

## Serializador de colecciones en Presentation

- `ApiController::$serializer` propiedad sobreescribible con claves `collectionEnvelope`, `fieldsParam`, `expandParam`.
- `ApiSerializer` en `src/Presentation/Http/Response/`: serializa `PaginatedResult` + `Pagination` con envelope configurable, `_links`, `_meta` y cabeceras `X-Pagination-*.` Soporta `fields` y `expand` por query param (parseo compatible con Yii: separado por comas, `trim`, vacío ignorado); `expand` anidado con punto (`a.b`); lo no permitido se ignora (sin error).
- Whitelists de `fields`/`extraFields` definidas en Presentation (por controlador), no en Domain/Application. Los controladores pueden overridear `$serializer` (ej. `collectionEnvelope => 'data'`).
- Default sin cambios: `GET /users` responde igual que hoy (JSON y XML), incluyendo `items`, `_links`, `_meta` y `X-Pagination-*`.
- Sin cambios en `ErrorFamily`, `docs/api-errors.md` ni contrato de errores.
