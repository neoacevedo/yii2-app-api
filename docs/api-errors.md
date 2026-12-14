# Catálogo de errores de la API

Estado: estable. Forma parte del contrato público de la API.

Todo fallo que alcanza el manejador global de errores responde con este sobre, en el formato
de respuesta negociado con el cliente (JSON por defecto) y con el estado HTTP real de la
excepción:

```json
{
  "success": false,
  "error": {
    "code": "not_found",
    "message": "Not Found",
    "status": 404
  }
}
```

El mismo sobre en XML (petición con `Accept: application/xml`):

```xml
<?xml version="1.0" encoding="UTF-8"?>
<response>
  <success>false</success>
  <error>
    <code>not_found</code>
    <message>Not Found</message>
    <status>404</status>
  </error>
</response>
```

- `status` es el estado HTTP de la respuesta, siempre presente; es `500` cuando el fallo no
  trae estado asociado. Coincide siempre con la cabecera.
- En producción el mensaje es el público de la familia y no se añaden detalles.
- El mensaje público es el texto canónico de estado HTTP de `yii\web\Response::$httpStatuses`
  para el estado de la familia; no se definen textos propios.
- En desarrollo se añade `details` con `type`, `file`, `line` y `trace`, y el mensaje real de
  la excepción.
- `details` se omite cuando no tiene contenido.
- Los 4xx no catalogados conservan su estado y usan la familia `bad_request`.
- Los 5xx y los fallos sin estado usan la familia `server_error`.
- Si la respuesta ya se había enviado, el fallo solo queda en el registro del servidor.

## Formato de respuesta

- Sin `Accept`, con `*/*` o con empate de preferencia entre XML y JSON, la respuesta es JSON.
- Con `Accept: application/xml` o `Accept: text/xml`, la respuesta es XML.
- Con varios formatos aceptados, se sirve el de mayor preferencia (`q`).
- Las respuestas negociadas incluyen `Vary: Accept` para que las cachés no mezclen formatos.
- Si ningún formato aceptado está soportado, se responde `406` con este mismo sobre y el
  código `bad_request`; el cuerpo del `406` se sirve siempre en JSON, porque el cliente ha
  rechazado expresamente los formatos soportados.
- Un cuerpo XML mal formado responde `400` con el sobre en el formato negociado. También son
  `400` un XML con `DOCTYPE` o entidades, un campo escalar repetido y un cuerpo que supera el
  límite de 1 MiB admitido para la entrada.
- El `406` no añade una familia nueva: usa `bad_request` con el estado `406`.

## Familias

| Estado | Código | Significado | Mensaje público |
| --- | --- | --- | --- |
| 400 | `bad_request` | Petición inválida o 4xx no catalogado | `Bad Request` |
| 401 | `unauthorized` | Credenciales ausentes o inválidas | `Unauthorized` |
| 403 | `forbidden` | Acceso denegado | `Forbidden` |
| 404 | `not_found` | Recurso inexistente | `Not Found` |
| 405 | `method_not_allowed` | Método no permitido sobre la ruta | `Method Not Allowed` |
| 415 | `unsupported_media_type` | Formato de contenido no soportado | `Unsupported Media Type` |
| 500 | `server_error` | Fallo inesperado, 5xx o fallo sin estado | `Internal Server Error` |

Cambiar un código, su estado o su mensaje público es un cambio de contrato: exige una nueva
versión de la API.

## Errores deliberados de endpoints

Estos fallos no llegan al manejador global: los resuelve el propio controlador, con el mismo
sobre, con el estado correspondiente y con un código ya publicado en la tabla de familias.

- Entrada inválida en `POST /auth/register` o `POST /auth/login` → `400`, código `bad_request`,
  mensaje `Validation failed.` y `details` con los errores campo a campo.
- Credenciales inválidas en `POST /auth/login` → `401`, código `unauthorized`, mensaje
  `Invalid credentials.` (no revela si el nombre de usuario existe).
- Nombre de usuario ya registrado en `POST /auth/register` → `409`, código `bad_request`
  (regla de 4xx no catalogados), mensaje `Username already registered.`.

Esos tres mensajes forman parte de la contrato de esos endpoints; el catálogo de familias
sigue reservado para los fallos que gestiona el manejador global.
