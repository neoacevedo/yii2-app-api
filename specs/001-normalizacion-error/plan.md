# Plan 001 — Normalización del sobre de error

Spec: `specs/001-normalizacion-error/spec.md` (aprobada)
Estado: borrador de plan (pendiente de aprobación)

## Enfoque

Sustituir el manejador de errores web por uno propio de la capa de presentación que:

1. Construya el sobre de error del proyecto a partir de cualquier fallo gestionado.
2. Delegue en el framework el estado HTTP, que ya lo deriva de la excepción.
3. Fuerce JSON y respete una respuesta ya enviada (solo registro, sin reescribir).
4. Tome los códigos y mensajes públicos de un catálogo cerrado, publicado y fijado por tests.

El registro completo del fallo ya lo hace el manejador base antes de renderizar y para
**todos** los fallos, incluidas las excepciones HTTP (que extienden de la excepción de
usuario). No se reimplementa el registro: se conserva y se verifica.

## Trazabilidad de requisitos

| Requisito | Dónde se resuelve |
| --- | --- |
| RF-1, RF-13 | Fábrica del sobre (`ErrorResponseFactory`) + `ApiResponse::error()` |
| RF-2, RF-3 | Estado derivado por el framework (`setStatusCodeByException`) y reflejado en `error.status` con la misma regla (500 cuando la excepción no trae estado) + familia de respaldo |
| RF-4, RNF-6 | Catálogo (`ErrorFamily`) + documento público + test de contrato |
| RF-5, RF-6 | Fábrica con parámetro `debug` explícito |
| RF-7 | `ApiResponse::error()` ya omite `details` vacío |
| RF-8 | Forzar formato JSON en el manejador + configuración de respuesta |
| RF-9 a RF-13 | Mapeo de familias 404, 405, 400, 401, 403, 415 |
| RF-14, RF-15 | `renderException`: comprobar `isSent`/`headers_sent()` antes de delegar |
| RF-16 | Registro base (`handleException` → `logException`) conservado |
| RF-17 | No se tocan endpoints ni el sobre de éxito |
| RF-18 | El sobre solo contiene `success`, `error.code`, `error.message`, `error.status` y `details` opcional |
| RNF-1 a RNF-5 | Tests de estructura, producción/desarrollo, JSON forzado y registro |

## Archivos y responsabilidades

### Nuevos

- `src/Presentation/Http/Error/ErrorFamily.php`
  Enumeración del catálogo: cada caso define estado HTTP canónico, código público y mensaje
  público en inglés (coherente con los mensajes actuales de la API). Sin dependencias de Yii.

- `src/Presentation/Http/Error/ErrorResponseFactory.php`
  Traduce `(Throwable, ?int $status, bool $debug)` al array del sobre. El manejador siempre le
  pasa un entero (el de la excepción o 500). Pura: no lee
  constantes globales, ni `Yii::$app`, ni entorno. Delega el formato en `ApiResponse::error()`.

- `src/Presentation/Http/Error/HttpErrorHandler.php`
  Extiende el manejador web del framework. Responsabilidades:
  - `convertExceptionToArray()`: obtiene el estado de la excepción HTTP o, si la excepción no
    trae estado (no es `HttpException`), 500 —el mismo valor que fija el framework en la
    cabecera— y delega en la fábrica con `isDebug()`.
  - `renderException()`: si la respuesta ya se envió, termina sin tocar nada; si no, fuerza
    `Response::FORMAT_JSON` y delega en el padre.
  - `isDebug()`: punto único que lee `YII_DEBUG` (protegido para poder doblarlo en tests).

- `docs/api-errors.md`
  Catálogo público: estado, código, significado y mensaje público por familia. Es parte del
  contrato (RNF-6).

- `tests/bootstrap.php`
  Bootstrap de PHPUnit: autoload + `Yii.php`, define `YII_DEBUG` (por defecto `0`) y
  `YII_ENV=test`. Sin arrancar aplicación.

- `tests/Unit/Presentation/Http/Error/ErrorResponseFactoryTest.php`
  Tabla de estados → familia/código/mensaje; producción vs desarrollo; omisión de `details`;
  estructura exacta del sobre.

- `tests/Feature/Http/ErrorHandlerJsonTest.php` y `tests/Feature/Http/WebErrorHandlerIntegrationTest.php`
  Arrancan una aplicación web mínima con la configuración real, invocan el manejador y
  comprueban estado, cuerpo JSON, `Content-Type`, JSON forzado y respuesta ya enviada.

### Modificados

- `config/web.php`: `errorHandler.class` apunta al manejador propio (se elimina la entrada
  explícita al manejador por defecto).
- `phpunit.xml.dist`: `bootstrap="tests/bootstrap.php"`.
- `MEMORY.md`: estado de la fase y decisiones.
- `specs/001-normalizacion-error/spec.md`: enmienda puntual de RF-2, RF-18 y de la definición
  de "Sobre de error" para reconocer `error.status` como campo del sobre; el resto del texto
  queda intacto y sigue aprobado.

### Sin cambios (fuera de alcance)

- `config/console.php`, `yii`, `src/Presentation/Http/Controller/*`,
  `src/Presentation/Http/Response/ApiResponse.php`, endpoints y sobre de éxito.

## Funciones puras

La fábrica no tiene estado ni lee ambiente: recibe todo lo variable como parámetro.

- `familyFor(?int $status): ErrorFamily`
- `build(Throwable $error, ?int $status, bool $debug): array`

`debug` se pasa explícito en lugar de leer `YII_DEBUG` dentro de la fábrica; el manejador es
el único que consulta la constante. Así ambos modos se prueban en un mismo proceso.

## Algoritmo (pseudocódigo)

```
familia(status):
    si status es nulo            -> SERVER_ERROR
    si status == 400             -> BAD_REQUEST
    si status == 401             -> UNAUTHORIZED
    si status == 403             -> FORBIDDEN
    si status == 404             -> NOT_FOUND
    si status == 405             -> METHOD_NOT_ALLOWED
    si status == 415             -> UNSUPPORTED_MEDIA_TYPE
    si 500 <= status <= 599      -> SERVER_ERROR
    si 400 <= status <= 499      -> BAD_REQUEST   // familia de respaldo, estado real intacto
    en otro caso                 -> SERVER_ERROR

sobre(error, status, debug):
    f = familia(status)
    mensaje = si debug entonces error.mensaje si no f.mensajePublico
    detalles = {}
    si debug:
        detalles.tipo  = clase(error)
        detalles.archivo = archivo(error)
        detalles.linea = linea(error)
        detalles.traza = lineas de la traza
    devolver ApiResponse.error(mensaje, f.codigo, status, detalles)

convertirExcepcionAArray(error):
    status = si error es HttpException entonces error.statusCode si no 500
    devolver sobre(error, status, isDebug())

renderizar(error):
    respuesta = Yii::$app.respuesta
    si respuesta.isSent o headers_sent(): terminar   // ya registrado por el manejador base
    respuesta.formato = JSON
    padre.renderizar(error)                          // fija estado real y envía
```

Notas del algoritmo:

- El estado de la cabecera no se fija a mano: el padre usa `setStatusCodeByException` (HTTP
  conserva su estado; el resto cae en 500). El sobre repite ese mismo valor en `error.status`
  aplicando la misma regla en `convertExceptionToArray`, de modo que cabecera y cuerpo nunca
  divergen.
- El registro ocurre antes de renderizar en el manejador base, incluso si la respuesta ya se
  envió, por lo que el camino de “solo registrar” no pierde información.
- La traza en desarrollo se envía como lista de líneas, no como texto incrustado en el
  mensaje, para que el sobre conserve su forma.

## Interfaz (contrato)

Respuesta de error en producción:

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

En desarrollo se añade `details`:

```json
{
  "success": false,
  "error": {
    "code": "server_error",
    "message": "Division by zero",
    "status": 500,
    "details": {
      "type": "DivisionByZeroError",
      "file": "/ruta/al/fichero.php",
      "line": 42,
      "trace": ["#0 ...", "#1 ..."]
    }
  }
}
```

Catálogo inicial (público y estable):

| Estado | Código | Mensaje público |
| --- | --- | --- |
| 400 | `bad_request` | `Bad Request` |
| 401 | `unauthorized` | `Unauthorized` |
| 403 | `forbidden` | `Forbidden` |
| 404 | `not_found` | `Not Found` |
| 405 | `method_not_allowed` | `Method Not Allowed` |
| 415 | `unsupported_media_type` | `Unsupported Media Type` |
| 500–599 / sin estado | `server_error` | `Internal Server Error` |

Los mensajes públicos son los textos canónicos de estado HTTP de
`yii\web\Response::$httpStatuses`, consultados por `ErrorFamily::publicMessage()`; no se
definen textos propios.

Respuesta correcta y errores deliberados de endpoints: sin cambios.

## Decisiones y alternativas descartadas

1. **Heredar del manejador del framework en vez de escribirlo desde cero.**
   Ventaja: conserva el registro, el estado por excepción y el ciclo de vida del framework.
   Descartado: un manejador completo propio, que obligaría a replicar registro, salida y
   apagado, con más superficie de error y doble registro.

2. **Fábrica pura separada del componente.**
   Ventaja: todo el mapeo se prueba sin arrancar la aplicación ni manipular constantes.
   Descartado: lógica dentro de `convertExceptionToArray`, que acopla los tests a `YII_DEBUG`
   y al contenedor.

3. **Estado HTTP delegado al framework.**
   Ventaja: una sola fuente de verdad (`setStatusCodeByException`), menos código y menos
   divergencias.
   Descartado: fijar el estado manualmente en el manejador; duplicaría la regla y podría
   desincronizarse de las excepciones HTTP.

4. **Familias explícitas y familia de respaldo para 4xx no catalogados.**
   Ventaja: conserva el estado real sin inventar códigos nuevos y mantiene el catálogo
   cerrado.
   Descartado: responder 400 a cualquier 4xx (perdería el estado real) y crear un código por
   cada estado posible (catálogo inestable).

5. **Detalle de desarrollo con tipo, archivo, línea y traza.**
   Ventaja: diagnóstico completo y verificable.
   Descartado: incluir la excepción anterior encadenada y los datos de la petición; añaden
   ruido y riesgo de fuga sin aportar al contrato.

6. **Detección de “respuesta ya enviada” con `isSent` y `headers_sent()`.**
   Ventaja: cubre tanto el envío por la respuesta del framework como salidas tempranas.
   Descartado: confiar solo en `isSent`, que el propio manejador base reinicia a `false`
   antes de reescribir la respuesta.

7. **Mensajes públicos en inglés.**
   Ventaja: coherencia con los mensajes actuales de la API y con el catálogo existente.
   Descartado: traducir o internacionalizar en esta versión (fuera de alcance).

8. **Logging sin cambios.**
   Ventaja: el manejador base ya registra todas las excepciones con traza antes de renderizar.
   Descartado: registrar de nuevo en el manejador propio, que produciría entradas duplicadas.

## Estrategia de tests

Comando: `composer test` (PHPUnit 10). Tests nuevos con el estilo existente (clases
`final`, `self::assert*`).

1. **Unitarios de fábrica** (`tests/Unit/Presentation/Http/Error/ErrorResponseFactoryTest.php`)
   - Tabla completa estado → código y mensaje público.
   - 400/401/403/404/405/415/500/599/estado nulo; 409 y 418 como 4xx de respaldo.
   - Producción: mensaje público, sin `details`, sin mensaje real.
   - Desarrollo: mensaje real y `details` con tipo, archivo, línea y traza.
   - Estructura exacta: `success=false`, `error.code`, `error.message`, `error.status`, sin
     `data` ni campos extra; `details` ausente cuando está vacío.
   - Contrato del catálogo: el conjunto de códigos del enum coincide exactamente con la tabla
     publicada en `docs/api-errors.md` (test de contrato; cualquier cambio rompe).
2. **Unitarios de excepción → estado** en el manejador
   - 404, 405, 401, 403, 415 y 400 conservan estado; `RuntimeException` produce 500.
   - `isDebug()` doblado para probar el camino de desarrollo sin depender de la constante.
3. **Feature del manejador** (`ErrorHandlerJsonTest` + `WebErrorHandlerIntegrationTest`)
   - Arranca una aplicación web mínima con `config/web.php` y respuesta limpia por test.
   - Cuerpo y estado para 404, 405 y 500; `Content-Type` JSON.
   - Con `Accept: text/html` y respuesta en formato HTML, sigue devolviendo el sobre JSON.
   - Respuesta ya enviada: se marca `isSent`, se preestablecen cuerpo y datos; tras renderizar
     no cambian y no se emite salida.
   - Registro: doble del manejador que captura `logException` al invocar `handleException`
     (con salida descartada y sin `exit` en entorno de test) y comprueba que se registran
     tanto una excepción HTTP como una inesperada.
4. **No regresión**
   - `HealthController` sigue devolviendo el sobre de éxito.
   - El test unitario existente de `GetHealthStatus` sigue en verde.

Riesgos y mitigación:

- `Response::send()` en CLI: ejecutar bajo buffer de salida y limpiar en `tearDown`.
- Recrear `Yii::$app` por test: hacerlo en `setUp`/`tearDown` y no depurar entre tests.
- Doble registro: no añadir logging propio; el test verifica el base.

## Orden de implementación

1. Catálogo + fábrica + tests unitarios.
2. Manejador + registro en configuración + tests unitarios de excepción.
3. Bootstrap de tests + feature tests del manejador y no regresión.
4. Documento público del catálogo + test de contrato.
5. Actualizar `MEMORY.md`; la spec pasa a `implementada` solo al validar.

Cada paso se implementa con tests primero y se detiene para revisión; las tareas detalladas
irán en `tasks.md` tras aprobar este plan.
