# Arquitectura

Este proyecto usa **Clean Architecture** para separar reglas de negocio de detalles de framework.

## Capas

### 1. Domain (`src/Domain`)

Contiene el núcleo del negocio:

- Entidades y Value Objects
- Contratos de repositorios/servicios
- Excepciones de dominio

**No depende de Yii ni de infraestructura.**

### 2. Application (`src/Application`)

Contiene casos de uso:

- Orquesta entidades y puertos
- Define DTOs de entrada/salida
- Define puertos de aplicación cuando hace falta

**Depende de Domain, no de Yii.**

### 3. Infrastructure (`src/Infrastructure`)

Implementa detalles técnicos:

- Repositorios concretos (DB, API, archivos)
- Adaptadores de tiempo, cache, mensajería, etc.
- Integraciones con el framework/servicios externos

**Depende de contratos de Domain/Application.**

### 4. Presentation (`src/Presentation`)

Adapta HTTP a casos de uso:

- Controladores Yii delgados
- Mapeo request/response
- Formato de errores/respuestas
- Negociación del formato de respuesta (JSON/XML) y lectura de cuerpos XML

**Depende de Application.**

## Negociación de formato y entrada XML

La selección de formato y la lectura del cuerpo viven en `Presentation` y no tocan Domain ni
Application:

- `ResponseFormat` contiene la regla pura de negociación: sin `Accept` o con `*/*` devuelve
  JSON, XML gana solo si su preferencia (`q`) es estrictamente mayor, y un empate cae siempre
  del lado de JSON. Devuelve “ninguno aceptable” cuando solo hay tipos no soportados.
- `ApiContentNegotiator` aplica esa regla en todos los controladores que heredan de
  `ApiController` y fija el formato de la respuesta. Si no hay formato aceptable, responde
  `406` con el sobre en JSON.
- `HttpErrorHandler` usa la misma regla para los fallos que ocurren antes de ejecutar el
  controlador (404, 405, 500 tempranos) y añade `Vary: Accept`; si la respuesta ya se envió,
  no la reescribe.
- `XmlRequestParser`, registrado en `request.parsers` para `application/xml` y `text/xml`,
  convierte un XML de entrada de campos planos en el mismo array que produce el parser JSON.
  Rechaza XML mal formado, `DOCTYPE`, entidades, campos escalares repetidos y cuerpos de más
  de 1 MiB con una petición inválida (`400`).

La entrada y la salida son independientes: `Content-Type` decide cómo se lee el cuerpo y
`Accept` cómo se escribe la respuesta. El contenido lógico (sobre de éxito, sobre de error,
listas y metadatos) no cambia entre formatos; solo cambia su representación.

```text
Content-Type -> request.parsers -> body params -> controlador -> ApiResponse
                                                          |
Accept -> ResponseFormat -> ApiContentNegotiator/HttpErrorHandler -> JSON | XML (+ 406 en JSON)
```

## Composición (Composition Root)

El wiring se realiza en `config/container.php`. Allí se vinculan interfaces (puertos) con implementaciones concretas.

Esto permite:

- Cambiar infraestructura sin tocar casos de uso.
- Testear casos de uso con dobles de prueba.
- Mantener a Yii como detalle de entrega.

## Convenciones recomendadas

- Un caso de uso por clase (`__invoke()` o método `execute()`).
- Controladores sin lógica de negocio.
- DTOs simples para cruzar límites de capa.
- Excepciones de dominio/aplicación traducidas a HTTP en la capa de presentación.
- No importar clases de Yii dentro de `Domain` ni `Application`.

## Paginación y orden

`yii\data\Pagination` y `yii\data\Sort` son detalles de entrega, así que solo se construyen
en `Presentation` (ver `UserController`):

- `Pagination`/`Sort` leen `page`, `per-page` y `sort`, y aportan `_links`, `_meta` y las
  cabeceras `X-Pagination-*`; `Sort` actúa además de lista blanca de atributos.
- El caso de uso recibe `PageRequest` + `SortCriteria` (DTOs agnósticos) y devuelve
  `PaginatedResult`; `Infrastructure` aplica `limit/offset/orderBy` con esos datos.
- El repositorio vuelve a filtrar los atributos de orden, por si acaso.

```text
request -> Pagination/Sort -> PageRequest/SortCriteria -> ListUsers -> PaginatedResult -> items/_links/_meta
```
