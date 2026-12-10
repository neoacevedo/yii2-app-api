# Plan 002 — Soporte de XML en peticiones y respuestas

Spec: `specs/002-xmlparser/spec.md` (aprobada)
Estado: borrador de plan (pendiente de aprobación)

## Enfoque

Todo el cambio vive en la capa **Presentation**; no toca Domain ni Application. Se apoya en
piezas que el framework ya trae y solo añade lo que falta:

1. **Entrada**: un parser propio de XML registrado para `application/xml` y `text/xml`, que
   interpreta campos planos y convierte cualquier fallo de lectura en una petición inválida.
2. **Salida**: negociación de formato por `Accept` con JSON por defecto, usando el formateador
   XML que ya incluye el framework para serializar el contenido lógico.
3. **Una sola regla de negociación**, compartida por el filtro de los controladores y por el
   manejador global de errores, para que un 404 o un 500 temprano también respeten `Accept`
   y para que el empate entre XML y JSON siempre caiga del lado de JSON.
4. **Contrato**: actualizar la documentación pública, el catálogo de errores y la enmienda de
   la spec 001 que hoy obliga a responder los fallos siempre en JSON.

La entrada y la salida son independientes: `Content-Type` decide cómo se lee el cuerpo y
`Accept` decide cómo se escribe la respuesta.

## Trazabilidad de requisitos

| Requisito | Dónde se resuelve |
| --- | --- |
| RF-1, RF-2, RF-3 | Parser XML + registro en `request.parsers` + endpoints que ya leen `getBodyParams()` |
| RF-4 | Registro del parser para `application/xml` y `text/xml` |
| RF-5 | Parser: XML mal formado → `BadRequestHttpException` → manejador global (400) |
| RF-6 | Sin cambios: los `Request` models y sus validaciones ya se aplican al array resultante |
| RF-7 | Sin cambios: `Model::load()` solo asigna atributos conocidos; el parser devuelve todos |
| RF-8 | `Content-Type` en `Request::$parsers` y `Accept` en el negociador; sin acoplamiento |
| RF-9 | `JsonParser` intacto + tests de regresión de entrada JSON |
| RF-10 a RF-17 | Negociador de respuesta (`ResponseFormat` + `ApiContentNegotiator`) |
| RF-18 a RF-25 | Formateador XML del framework sobre el mismo array de `ApiResponse` / serializador |
| RF-26 | Sin cambios: cabeceras de paginación y CORS ya se fijan antes de serializar |
| RF-27 | Sin cambios en `ApiResponse`, `ErrorResponseFactory` ni serialización de `GET /users` |
| RF-28 | El filtro vive en `ApiController`, base de todos los endpoints |
| RF-29 | `HttpErrorHandler::renderException()` usa la misma regla de negociación |
| RF-30 | `ErrorResponseFactory` ya decide el detalle por entorno; el formateador solo lo representa |
| RF-31 | Guarda existente `isSent` / `headers_sent()` intacta |
| RNF-1 | `ResponseFormat::select()` determinista |
| RNF-2, RNF-3 | Tests de equivalencia JSON/XML y de XML bien formado |
| RNF-4 | Sin cambios: el detalle expuesto sigue saliendo de `ErrorResponseFactory` |
| RNF-5 | Tests de regresión del contrato JSON (respuestas y cuerpos) |
| RNF-6 | El negociador solo lee `Accept`; no lee cuerpo ni ruta |
| RNF-7 | Parser: rechazo de `DOCTYPE`/`ENTITY` + `LIBXML_NONET` |
| RNF-8 | Parser: límite explícito de tamaño antes de parsear |
| RNF-9 | Suites unitarias y de integración por endpoint y por caso de formato |
| RNF-10 | Nombres derivados de los campos + documentación del contrato de salida |

## Archivos y responsabilidades

### Nuevos

- `src/Presentation/Http/Response/ResponseFormat.php`
  Regla pura de negociación. Conoce los tipos soportados y devuelve `json`, `xml` o `null`
  (ninguno aceptable). No lee `Yii::$app`, ni cabeceras, ni entorno.

- `src/Presentation/Http/Response/ApiContentNegotiator.php`
  Filtro de acción que sustituye al negociador genérico del framework. Aplica
  `ResponseFormat::select()`, fija el formato de la respuesta y lanza
  `NotAcceptableHttpException` cuando no hay ningún formato aceptable. Conserva el
  `Vary: Accept` que añade el padre.

- `src/Presentation/Http/Request/XmlRequestParser.php`
  Implementa `yii\web\RequestParserInterface`. Convierte el cuerpo XML en un array de campos
  planos, rechaza XML mal formado, documentos con `DOCTYPE`/`ENTITY`, cuerpos sobredimensionados
  y campos escalares repetidos. Los atributos, espacios de nombres y anidamientos no se
  interpretan como campos.

- `tests/Unit/Presentation/Http/Response/ResponseFormatTest.php`
  Tabla de casos de `Accept` (vacío, `*/*`, XML, JSON, empate, `q`, `q=0`, no soportado,
  XML + no soportado).

- `tests/Unit/Presentation/Http/Request/XmlRequestParserTest.php`
  XML válido, cuerpo vacío, mal formado, repetido, desconocido, atributos, espacios de nombres,
  anidamiento, `DOCTYPE`/`ENTITY` y límite de tamaño.

- `tests/Feature/Http/ContentNegotiationTest.php`
  Aplicación real con `config/web.php`: JSON por defecto, XML por `Accept`, empate, `q`,
  `406` en JSON, `Vary: Accept`, errores 404/405/500 en XML, listado paginado en XML,
  cabeceras de paginación y escapado de caracteres especiales.

- `tests/Feature/Http/XmlInputTest.php`
  Registro y login con cuerpo XML, `text/xml`, charset, XML mal formado, campos ausentes,
  elementos desconocidos, campo repetido, entidades y combinaciones entrada/salida.

### Modificados

- `config/web.php`
  - `request.parsers`: añadir `application/xml` y `text/xml` → `XmlRequestParser`.
  - Mantener `response.format = FORMAT_JSON` como valor por defecto.
  - Sin cambios en rutas, CORS, error handler ni contenedor.

- `src/Presentation/Http/Controller/ApiController.php`
  - Sustituir `ContentNegotiator` por `ApiContentNegotiator`.
  - Declarar los formatos soportados: `application/json` → `FORMAT_JSON`,
    `application/xml` y `text/xml` → `FORMAT_XML`.
  - Mantener las cabeceras CORS y `Access-Control-Expose-Headers` sin cambios.

- `src/Presentation/Http/Error/HttpErrorHandler.php`
  - `renderException()`: elegir el formato con `ResponseFormat::select()` en vez de forzar JSON.
  - Si no hay formato aceptable, usar JSON (cuerpo del `406`).
  - Añadir `Vary: Accept` si no está ya presente.
  - Mantener la guarda de respuesta ya enviada.

- `docs/api-errors.md`
  - Cambiar “en JSON” por “en el formato de respuesta negociado (JSON por defecto)”.
  - Documentar el `406` (cuerpo siempre en JSON) y el `400` por XML mal formado.
  - Añadir un ejemplo del sobre en XML.
  - **No** añadir una fila nueva a la tabla de familias: el test de contrato exige una fila
    por familia y el `406` no es una familia nueva (usa `bad_request` con estado 406).

- `README.md`
  - Sección de formatos: `Accept`, `Content-Type`, JSON por defecto, `406`, ejemplos de
    petición XML y de respuesta XML.
  - Documentar la forma del XML: raíz común, listas con elementos repetidos, valores como
    texto y elementos vacíos.

- `docs/architecture.md`
  - Actualizar el flujo de una request y la descripción de Presentation para mencionar la
    negociación de formato y el parser XML.

- `specs/001-normalizacion-error/spec.md`
  - Enmienda (primera tarea): RF-8, RNF-4, el caso límite del cliente que pide HTML y el
    criterio de finalización que exige JSON, para que el formato de los fallos siga la
    preferencia del cliente y el `406` se sirva en JSON.

- `MEMORY.md`
  - Estado de la fase, decisiones (empate → JSON, `406` en JSON, límite de tamaño) y errores
    a evitar.

### Sin cambios (fuera de alcance)

- `src/Domain/**`, `src/Application/**`, `src/Infrastructure/**`.
- `src/Presentation/Http/Response/ApiResponse.php`.
- `src/Presentation/Http/Error/ErrorResponseFactory.php` y `ErrorFamily.php`.
- `src/Presentation/Http/Controller/{Auth,Health,User}Controller.php`.
- `src/Presentation/Http/Request/{Login,Register}Request.php`.
- Casos de uso, DTOs, fixtures y repositorio en memoria.
- `public/index.php`, `yii`, `config/console.php`, `config/container.php`.

## Funciones puras

No hay dependencia temporal: no aplica el parámetro “hoy”. Las piezas puras son:

- `ResponseFormat::select(array $acceptableTypes, string $default = 'json'): ?string`
  Entrada: el mapa `tipo => ['q' => float, ...]` que devuelve el framework. Salida: `json`,
  `xml` o `null`. Sin estado y sin acceso al entorno.

- `XmlRequestParser::flatten(SimpleXMLElement $root): array<string, string>`
  Convierte los hijos directos del raíz en campos. El parseo del texto a árbol sí usa libxml,
  pero la conversión a campos queda aislada y es determinista.

## Algoritmo (pseudocódigo)

```
negociar(tipos, porDefecto = "json"):
    qJson = 0
    qXml  = 0
    cualquiera = falso

    para cada (tipo, params) en tipos:
        q = params["q"] o 1
        si q <= 0: continuar
        si tipo == "application/json":            qJson = max(qJson, q)
        si tipo == "application/xml" o "text/xml":  qXml  = max(qXml, q)
        si tipo == "*/*":                           cualquiera = verdadero

    si qJson == 0 y qXml == 0:
        devolver cualquiera ? porDefecto : nulo

    devolver qXml > qJson ? "xml" : "json"      // empate → JSON
```

```
negociarFormato(request, response):
    elegido = negociar(request.tiposAceptables)

    si elegido == nulo:
        response.formato = JSON                 // cuerpo del 406
        response.tipoAceptado = "application/json"
        lanzar NotAcceptableHttpException

    response.formato = (elegido == "xml") ? XML : JSON
    response.tipoAceptado = (elegido == "xml") ? "application/xml" : "application/json"
```

```
parsearXml(cuerpoCrudo, tipoContenido):
    si cuerpoCrudo vacío o solo espacios: devolver {}
    si tamaño > LIMITE: lanzar BadRequestHttpException
    si contiene "<!DOCTYPE" o "<!ENTITY": lanzar BadRequestHttpException

    root = simplexml_load_string(cuerpoCrudo, LIBXML_NONET)
    si root == falso: limpiar errores; lanzar BadRequestHttpException

    campos = {}
    para cada hijo directo de root:
        nombre = hijo.nombre
        si nombre ya existe en campos: lanzar BadRequestHttpException
        campos[nombre] = hijo tiene elementos ? "" : texto(hijo)

    devolver campos
```

```
renderizarError(excepcion):
    si response.enviada o headers_sent: terminar

    elegido = negociar(request.tiposAceptables) o "json"
    response.formato = (elegido == "xml") ? XML : JSON
    agregar "Vary: Accept" si falta
    delegar en el manejador padre
```

## Interfaz

### HTTP

| Elemento | Comportamiento |
| --- | --- |
| `Accept` ausente | JSON |
| `Accept: */*` | JSON |
| `Accept: application/json` | JSON |
| `Accept: application/xml` | XML |
| `Accept: text/xml` | XML |
| `Accept` con XML y JSON de igual `q` | JSON |
| `Accept` con `q` distinto | El de mayor `q` |
| `Accept` solo con tipos no soportados | `406` + sobre en JSON |
| `Content-Type: application/xml` (+ charset) | Cuerpo XML interpretado |
| `Content-Type: text/xml` | Cuerpo XML interpretado |
| `Content-Type: application/json` | Sin cambios (JSON) |
| XML mal formado, sobredimensionado o con entidades | `400` + sobre en el formato negociado |
| XML válido con campos inválidos | Validaciones actuales del endpoint (`400` + `details`) |

### Clases

```php
final class ResponseFormat
{
    /** @var array<string, string> */
    public const SUPPORTED = [
        'application/json' => 'json',
        'application/xml' => 'xml',
        'text/xml' => 'xml',
    ];

    /** @param array<string, array{q?: float}> $acceptableTypes */
    public static function select(array $acceptableTypes, string $default = 'json'): ?string;
}
```

```php
final class ApiContentNegotiator extends \yii\filters\ContentNegotiator
{
    protected function negotiateContentType($request, $response);
}
```

```php
final class XmlRequestParser implements \yii\web\RequestParserInterface
{
    public function parse($rawBody, $contentType): array;

    /** @return array<string, string> */
    private function flatten(\SimpleXMLElement $root): array;
}
```

## Decisiones justificadas

1. **Negociador propio en vez del `ContentNegotiator` del framework.**
   El del framework, ante un empate de `q`, respeta el orden del `Accept`; la spec exige que
   el empate caiga siempre en JSON. Además, el manejador de errores necesita la misma regla
   para fallos que ocurren antes de ejecutar el controlador. Alternativa descartada: usar el
   filtro tal cual y aceptar empates no deterministas, o duplicar la lógica en dos sitios.

2. **Parser propio para la entrada.**
   El framework no trae parser XML. Alternativa descartada: no aceptar XML de entrada (la spec
   lo exige) o convertir el XML en el controlador (rompería el contrato de `getBodyParams()` y
   duplicaría la lectura en cada endpoint).

3. **Formateador XML del framework con sus nombres por defecto.**
   Raíz `response`, listas con elementos `item`, valores como texto. Alternativa descartada:
   un formateador propio con nombres/atributos tipados; la spec eligió conversión directa y
   no añadir información de tipo.

4. **XML mal formado como `BadRequestHttpException`.**
   Lo trata el manejador global, que ya aplica el sobre, el 400 y las reglas de detalle por
   entorno. Alternativa descartada: devolver el 400 a mano en cada controlador.

5. **Campo escalar repetido como entrada inválida.**
   Evita elegir un valor arbitrario. Alternativa descartada: “gana el último” o “gana el
   primero”, ambas ambiguas para el cliente.

6. **Anidamiento bajo un campo se interpreta como cadena vacía.**
   Cumple “no se interpreta como valor escalar” y deja que las validaciones existentes
   decidan. Alternativa descartada: lanzar `400` por cualquier anidamiento, que convertiría
   un XML con formato inofensivo en un error de transporte.

7. **No se recortan los valores.**
   Se conserva el texto tal cual para no alterar contraseñas ni cadenas con espacios.
   Alternativa descartada: `trim()` de todos los valores, que cambia datos válidos.

8. **Solo `*/*` se trata como comodín.**
   Los comodines de subtipo (`application/*`, `text/*`) no se interpretan. Alternativa
   descartada: intentar casar cada subtipo, que añade ambigüedad no pedida por la spec.

9. **Límite de tamaño explícito en el parser.**
   Constante de 1 MiB antes de parsear, para que un cuerpo enorme no llegue a libxml.
   Alternativa descartada: confiar solo en `post_max_size`, que no produce un 400 determinista
   desde la aplicación.

10. **Sin `?format=` ni sufijos `.xml`.**
    La spec define la selección solo por `Accept`. Alternativa descartada: el parámetro
    `formatParam` del framework, que amplía el contrato sin necesidad.

11. **El `406` se sirve en JSON.**
    El cliente ha rechazado los formatos soportados; se usa el formato por defecto.
    Alternativa descartada: servirlo en XML, que también podría ser rechazado.

## Estrategia de tests

Comando base: `composer test` (PHPUnit 10, sin arrancar Yii en el bootstrap). Tests puntuales:

```bash
vendor/bin/phpunit --configuration phpunit.xml.dist --filter ResponseFormat
vendor/bin/phpunit --configuration phpunit.xml.dist --filter XmlRequestParser
vendor/bin/phpunit --configuration phpunit.xml.dist tests/Feature/Http/ContentNegotiationTest.php
vendor/bin/phpunit --configuration phpunit.xml.dist tests/Feature/Http/XmlInputTest.php
```

Orden por tarea, tests primero en rojo y después el código:

1. **Unitarios de negociación** (`ResponseFormatTest`): vacío, `*/*`, JSON, XML, `text/xml`,
   empate, `q` distinto, `q=0`, solo no soportado, XML + no soportado, comodines de subtipo.
2. **Unitarios del parser** (`XmlRequestParserTest`): XML plano válido, cuerpo vacío, mal
   formado, repetido, desconocido, atributos, espacios de nombres, anidamiento, `DOCTYPE`,
   `ENTITY`, límite de tamaño, valores con espacios y caracteres especiales.
3. **Integración de salida** (`ContentNegotiationTest`): formato real por endpoint, `Vary`,
   `406` en JSON, 404/405/500 en XML, `GET /users` en XML con `items`/`_links`/`_meta`,
   cabeceras de paginación, escapado y `Content-Type`.
4. **Integración de entrada** (`XmlInputTest`): registro/login con `application/xml` y
   `text/xml`, charset, XML mal formado, validación de campos, desconocidos, repetido,
   entidades, y las dos combinaciones entrada/salida.
5. **Regresión**: `ErrorHandlerJsonTest`, `WebErrorHandlerIntegrationTest` y
   `AuthAndUserEndpointsTest` deben seguir en verde sin cambios de expectativas (sin `Accept`
   o con `text/html` el resultado sigue siendo JSON). Si algún test existente cambia de
   nombre o de expectativa, se justifica en la tarea.
6. **Contrato**: `ErrorCatalogDocumentationTest` sigue exigiendo una fila por familia; el
   `406` se documenta en prosa. Se añade una comprobación de que `docs/api-errors.md` y
   `README.md` mencionan el formato negociado y el `406`.

Cada tarea se considera hecha cuando sus tests pasan y la suite completa sigue verde.

## Riesgos y notas

- **Navegadores**: un `Accept` de navegador suele incluir `application/xml`, así que pueden
  recibir XML en endpoints que consumen desde el navegador. Es consecuencia directa de la
  negociación pedida; se documenta y se recuerda que JSON sigue siendo el valor por defecto
  cuando no hay preferencia útil.
- **Pérdida de tipos en XML**: booleanos y números llegan como texto. Es la conversión directa
  acordada; se documenta para que los clientes no esperen tipos.
- **`Vary: Accept`**: debe estar presente en respuestas negociadas y en errores tempranos para
  que las cachés no mezclen formatos.
- **Seguridad**: además de `LIBXML_NONET`, se rechaza cualquier `DOCTYPE`/`ENTITY`. No se
  habilita `LIBXML_NOENT` ni la carga de DTD.
- **Compatibilidad**: `ApiResponse`, `ErrorResponseFactory`, `ErrorFamily`, controladores y
  `Request` models no se tocan; el cambio es de entrega.
- **Spec 001**: la enmienda debe hacerse antes de tocar código para que el contrato quede
  coherente (RF-8, RNF-4 y criterios que hablan de JSON fijo).

## Criterios de aceptación del plan

- Todos los RF de la spec 002 quedan cubiertos por al menos un test.
- `composer test` en verde, incluidos los tests existentes sin cambios de contrato JSON.
- `docs/api-errors.md`, `README.md` y `docs/architecture.md` describen el comportamiento real.
- La spec 001 queda enmendada y coherente con la 002.
- `MEMORY.md` actualizado al cerrar la fase.
