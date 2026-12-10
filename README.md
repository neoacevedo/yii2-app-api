# yii2-app-api

Plantilla base para servicios web (API) construida desde cero con **Yii Framework 2.2** y **Clean Architecture**.

Este proyecto no usa `yii2-app-basic` ni `yii2-app-advanced`; define una estructura mínima orientada a APIs, con separación explícita de capas y dependencias.

## Requisitos

- PHP >= 8.1
- Composer

## Instalación

```bash
composer install
cp .env.example .env
php -S localhost:8080 -t public
```

Endpoints de ejemplo:

- `GET /health`
- `GET /`
- `POST /auth/register`
- `POST /auth/login`
- `GET /users?page=1&per-page=20&sort=-id`

Usuarios de prueba (datos en `src/Infrastructure/Persistence/Fixture/users.php`):
`admin` / `admin` y `demo` / `demo`. Se sirven desde un repositorio en memoria: el registro
se conserva mientras vive la petición.

Respuesta esperada de `GET /health`:

```json
{
  "success": true,
  "data": {
    "status": "ok",
    "service": "yii2-app-api",
    "timestamp": "2026-01-01T00:00:00+00:00",
    "environment": "local"
  },
  "meta": {
    "request_id": null
  }
}
```

`GET /users` no usa ese sobre: devuelve la colección por defecto de Yii REST
(`items`, `_links`, `_meta`) más las cabeceras `X-Pagination-*`:

```json
{
  "items": [{ "id": 101, "username": "demo" }, { "id": 100, "username": "admin" }],
  "_links": {
    "self": { "href": "http://localhost:8080/users?page=1" },
    "first": { "href": "http://localhost:8080/users?page=1" },
    "last": { "href": "http://localhost:8080/users?page=1" }
  },
  "_meta": { "totalCount": 2, "pageCount": 1, "currentPage": 1, "perPage": 20 }
}
```

Parámetros: `page` (1-based), `per-page` (1–100) y `sort` (`id`, `username`, `-` para
descendente; cualquier otro atributo se ignora). Los errores de `auth` se documentan en
`docs/api-errors.md`.

## Formatos de entrada y salida

La API entrega el mismo contenido lógico en JSON o XML. Las dos decisiones son independientes:
el cuerpo se lee según `Content-Type` y la respuesta se escribe según `Accept`.

- `Content-Type: application/json` (por defecto), `application/xml` o `text/xml` (con
  `charset` opcional) deciden cómo se interpreta el cuerpo.
- `Accept` decide el formato de la respuesta.

Regla de respuesta:

| `Accept` | Respuesta |
| --- | --- |
| Ausente o `*/*` | JSON |
| Solo `application/json` | JSON |
| Solo `application/xml` o `text/xml` | XML |
| XML y JSON con el mismo `q` | JSON |
| XML y JSON con distinto `q` | El de mayor `q` |
| Solo formatos no soportados (por ejemplo, HTML) | `406`, con el sobre en JSON |

Las respuestas negociadas incluyen `Vary: Accept` y un `Content-Type` que declara `charset=UTF-8`
en ambos formatos. El formato de entrada no obliga al de salida: se puede enviar XML y pedir
JSON, o al contrario.

### XML de entrada

El XML de entrada usa campos planos: un único elemento raíz y un hijo directo por campo, con el
nombre del elemento como nombre del campo. Ejemplo de `POST /auth/login`:

```xml
<login>
  <username>admin</username>
  <password>admin</password>
</login>
```

- Los elementos desconocidos se ignoran.
- Los atributos y los espacios de nombres no se interpretan como campos.
- Un campo escalar repetido, un `DOCTYPE`, una entidad o un cuerpo de más de 1 MiB se rechazan
  con `400`.
- Un XML mal formado responde `400` con el sobre de error en el formato negociado.
- Un XML válido con campos ausentes o inválidos recibe las mismas validaciones que su
  equivalente JSON.

### XML de salida

La conversión es directa, sin información de tipo:

- El sobre de éxito y el de error usan el elemento raíz `<response>`.
- Los objetos son elementos anidados cuyos nombres derivan de los campos.
- Las listas son elementos `<item>` repetidos dentro del elemento que las contiene.
- Los valores escalares se expresan como texto; los booleanos, como `true` o `false`; los
  números, en representación decimal.
- Un valor nulo o vacío es un elemento vacío, como `<request_id/>`.
- No se añaden atributos, campos ni tipos que no existan en el contenido lógico.

Ejemplo de `GET /health` con `Accept: application/xml`:

```xml
<?xml version="1.0" encoding="UTF-8"?>
<response>
  <success>true</success>
  <data>
    <status>ok</status>
    <service>yii2-app-api</service>
    <timestamp>2026-01-01T00:00:00+00:00</timestamp>
    <environment>local</environment>
  </data>
  <meta>
    <request_id/>
  </meta>
</response>
```

Ejemplo del listado de `GET /users` con `Accept: application/xml`:

```xml
<?xml version="1.0" encoding="UTF-8"?>
<response>
  <items>
    <item>
      <id>101</id>
      <username>demo</username>
    </item>
    <item>
      <id>100</id>
      <username>admin</username>
    </item>
  </items>
  <_links>
    <self>
      <href>http://localhost:8080/users?page=1</href>
    </self>
  </_links>
  <_meta>
    <totalCount>2</totalCount>
    <pageCount>1</pageCount>
    <currentPage>1</currentPage>
    <perPage>20</perPage>
  </_meta>
</response>
```

Las cabeceras `X-Pagination-*` se conservan en ambos formatos.

## Estructura (Clean Architecture)

```text
config/                 Configuración de Yii y wiring de dependencias (DI)
public/                 Punto de entrada HTTP (front controller)
src/
  Domain/               Reglas de negocio puras (sin Yii)
    Entity/             Entidades de dominio
    ValueObject/        Value Objects
    Repository/         Contratos (interfaces) de persistencia
    Service/            Puertos/servicios de dominio
    Exception/          Excepciones de dominio

  Application/          Casos de uso y orquestación
    UseCase/            Casos de uso (input -> output)
    DTO/                Objetos de transferencia
    Port/               Puertos hacia infraestructura externa
    Exception/          Excepciones de aplicación

  Infrastructure/       Implementaciones técnicas (Yii, DB, APIs externas)
    Persistence/        Repositorios concretos, adapters de DB
    Service/            Adaptadores de puertos (reloj, mail, etc.)

  Presentation/         Capa de entrega HTTP
    Http/
      Controller/       Controladores Yii (delgados)
      Request/          Validación/mapeo de requests y parser XML de entrada
      Response/         Formato de respuestas API y negociación JSON/XML

runtime/                Logs y archivos temporales
tests/                  Pruebas unitarias/funcionales
```

## Regla de dependencias

Las dependencias apuntan hacia adentro:

- `Presentation` -> `Application` (y DTOs)
- `Infrastructure` -> `Application`/`Domain` (implementa interfaces)
- `Application` -> `Domain`
- `Domain` -> (sin dependencias de framework)

Yii se usa como mecanismo de entrega/infraestructura (HTTP, DI container, bootstrap, consola), no como base de la lógica de negocio.

## Flujo de una request

1. `public/index.php` arranca Yii con `config/web.php`.
2. El `urlManager` enruta la petición al controlador.
3. El controlador (Presentation) recibe la request y ejecuta un caso de uso (Application).
4. El caso de uso depende de contratos del Dominio/Application.
5. La infraestructura provee implementaciones concretas mediante el contenedor DI (`config/container.php`).
6. El controlador devuelve el contenido lógico en el formato de respuesta negociado por `Accept`
   (JSON por defecto).

## Agregar un nuevo endpoint

1. Crear/definir entidades y contratos en `src/Domain` (si aplica).
2. Crear el caso de uso en `src/Application/UseCase/...`.
3. Implementar adapters en `src/Infrastructure/...` (si el caso de uso requiere puertos).
4. Registrar dependencias en `config/container.php`.
5. Crear el controlador en `src/Presentation/Http/Controller/`.
6. Agregar la ruta en `config/web.php`.

## Comandos útiles

```bash
# Servidor local
composer serve

# Consola Yii
php yii

# Tests
composer test
```

## Notas

- La versión objetivo del framework es `yiisoft/yii2: ~2.2.0`.
- La plantilla prioriza claridad arquitectónica sobre cantidad de features.
- Para autenticación, persistencia y validaciones complejas, agregar adaptadores en `Infrastructure` y mantener los casos de uso independientes de Yii.

## Donaciones

Si este proyecto te resulta útil, considera hacer una donación:

<div align="center">

| Ko-fi                                                    | Bitcoin                                                      |
| -------------------------------------------------------- | ------------------------------------------------------------ |
| [![Ko-fi QR](/ko-fi.png)](https://ko-fi.com/neoacevedo) | <img title="" src="/Bitcoin.svg" alt="Bitcoin" width="399"> |
| ☕ [Ko-fi](https://ko-fi.com/neoacevedo)                  | ₿ [Bitcoin](https://www.buda.com/link/neoacevedo)                    |

</div>

## Licencia

Este proyecto está licenciado bajo la Licencia **GPL-3.0+** — consulta el archivo [LICENSE](LICENSE) para más detalles.
