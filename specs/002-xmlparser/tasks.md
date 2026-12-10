# Tareas 002 — Soporte de XML en peticiones y respuestas

Plan: `plan.md` · Spec: `spec.md` (aprobada)
Estado: implementación completada (T1–T9 hechas); pendiente de validación del usuario

Orden de dependencia. Cada tarea incluye sus tests y se detiene para revisión. Si una tarea
supera los 35 minutos, se divide antes de continuar.

- [x] **T1. Enmendar la spec 001 para el formato negociado.** RF-8 (spec 001), RNF-4 (spec 001)
  - Hecho cuando: el RF-8, el RNF-4, el caso límite del cliente que pide HTML y el criterio que
    exigía JSON hablan del formato de respuesta negociado; el `406` se documenta con cuerpo en
    JSON; la spec 001 deja de afirmar que los fallos se sirven siempre en JSON y sigue siendo
    coherente con la spec 002.

- [x] **T2. Implementar la regla pura de negociación.** RF-10, RF-11, RF-12, RF-13, RF-14, RNF-1, RNF-6
  - Hecho cuando: `ResponseFormat::select()` devuelve `json` sin `Accept`, con `*/*`, con JSON,
    con empate XML/JSON y con `q` de JSON mayor; devuelve `xml` con XML, con `text/xml` y con
    `q` de XML mayor; ignora `q <= 0`; devuelve `null` cuando solo hay tipos no soportados; y
    una tabla de tests unitarios fija todos esos casos.

- [x] **T3. Sustituir el negociador de los controladores.** RF-10 a RF-17, RF-19, RF-28, RNF-1
  - Hecho cuando: `ApiContentNegotiator` aplica `ResponseFormat::select()` y fija el formato de
    la respuesta; `ApiController` lo usa con los formatos JSON, `application/xml` y `text/xml`;
    una aplicación real responde JSON sin `Accept`, XML con `Accept: application/xml` y
    `text/xml`, JSON en el empate, `406` con sobre en JSON cuando solo hay tipos no soportados,
    y añade `Vary: Accept` cuando hay más de un formato.

- [x] **T4. Alinear el manejador global de errores con la negociación.** RF-29, RF-31, RNF-1
  - Hecho cuando: un 404, un 405 y un 500 tempranos con `Accept: application/xml` producen el
    sobre en XML con su estado; con `Accept: text/html` producen el sobre en JSON; el `406`
    sale en JSON; `Vary: Accept` está presente; y una respuesta ya enviada no se reescribe.

- [x] **T5. Implementar el parser XML de entrada.** RF-1, RF-2, RF-3, RF-4, RF-5, RF-7, RNF-7, RNF-8
  - Hecho cuando: `XmlRequestParser::parse()` convierte un XML plano válido en un array de
    campos; devuelve `[]` con cuerpo vacío; lanza petición inválida ante XML mal formado,
    `DOCTYPE`, `ENTITY`, campo escalar repetido y cuerpo por encima del límite; no interpreta
    atributos, espacios de nombres ni anidamiento; y conserva los valores sin recortar.

- [x] **T6. Registrar el parser y cubrir la entrada en los endpoints.** RF-1 a RF-9, RNF-5
  - Hecho cuando: `config/web.php` registra el parser para `application/xml` y `text/xml`;
    registro y login aceptan el mismo cuerpo en XML que en JSON; se acepta `charset` en el
    `Content-Type`; un XML mal formado devuelve `400` con el sobre en el formato negociado; un
    XML válido con campos inválidos devuelve las mismas validaciones que JSON; los elementos
    desconocidos se ignoran; y las combinaciones XML→JSON y JSON→XML funcionan.

- [x] **T7. Cubrir la salida XML de extremo a extremo.** RF-18 a RF-26, RF-30
  - Hecho cuando: `GET /health` con `Accept: application/xml` devuelve el sobre de éxito en XML
    bien formado; `GET /users` devuelve `items`, `_links` y `_meta` en XML y conserva las
    cabeceras `X-Pagination-*`; los errores deliberados 400, 401 y 409 salen en XML cuando se
    piden; los caracteres especiales se escapan; y el `Content-Type` es XML con charset.

- [x] **T8. Actualizar el contrato público y la documentación.** RF-4, RF-10 a RF-17, RF-29, RNF-3, RNF-10
  - Hecho cuando: `docs/api-errors.md` describe el formato negociado, el `406` en JSON y el
    `400` por XML mal formado sin añadir filas nuevas a la tabla de familias; `README.md`
    documenta `Accept`, `Content-Type`, los ejemplos XML y la forma del XML (raíz, listas,
    valores, elementos vacíos); `docs/architecture.md` refleja la negociación; y el test de
    contrato del catálogo sigue en verde.

- [x] **T9. Regresión completa y cierre de la fase.** Todos los RF y RNF
  - Hecho cuando: `composer test` está en verde con los 75 tests existentes más los nuevos; las
    respuestas y los cuerpos JSON no cambian; `src/Domain` y `src/Application` siguen sin
    dependencias de Yii; `MEMORY.md` refleja el estado y las decisiones; y la spec queda
    pendiente de validación (no se marca `implementada` todavía).
