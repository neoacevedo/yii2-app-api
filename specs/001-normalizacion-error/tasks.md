# Tareas 001 — Normalización del sobre de error

Plan: `plan.md` · Spec: `spec.md` (aprobada)
Estado: implementación completa; pendiente validación

Orden de dependencia. Cada tarea incluye sus tests y se detiene para revisión.

- [x] **T1. Preparar el bootstrap de PHPUnit.** RNF-5
  - Hecho cuando: `composer test` sigue en verde con `tests/bootstrap.php` definiendo
    `YII_DEBUG=0` y `YII_ENV=test`, y un test de humo confirma que las clases del framework
    y el autoload del proyecto están disponibles sin arrancar la aplicación.

- [x] **T2. Definir el catálogo de familias de error.** RF-4, RNF-6
  - Hecho cuando: cada familia expone estado canónico, código público y mensaje público, y un
    test fija los valores exactos de códigos, estados y mensajes (cambiarlos rompe el test).

- [x] **T3. Implementar el mapeo de estado a familia en la fábrica.** RF-1, RF-2, RF-3, RF-4, RF-13, RF-18
  - Hecho cuando: una tabla de tests cubre 400, 401, 403, 404, 405, 415, 500, 599, estado nulo
    y 4xx de respaldo (409, 418), y el sobre resultante tiene exactamente `success`, `error.code`
    y `error.message`, sin `data` ni campos extra.

- [x] **T4. Implementar el mensaje y los detalles según el modo.** RF-5, RF-6, RF-7, RF-18
  - Hecho cuando: en modo producción el mensaje es el público de la familia y no hay `details`;
    en modo desarrollo el mensaje es el real y `details` contiene tipo, archivo, línea y traza;
    con `details` vacío la clave no aparece.

- [x] **T5. Implementar la conversión de excepción a sobre en el manejador.** RF-2, RF-3, RF-9, RF-10, RF-11, RF-12, RF-13
  - Hecho cuando: excepciones de 400, 401, 403, 404, 405 y 415 producen su familia y su estado,
    una excepción inesperada produce `server_error`, y el modo de desarrollo se puede doblar en
    tests sin depender de la constante global.

- [x] **T6. Forzar JSON en el manejador.** RF-8, RNF-4
  - Hecho cuando: con la respuesta en formato HTML y con `Accept: text/html`, el manejador
    responde el sobre en JSON y el `Content-Type` es JSON.

- [x] **T7. Respetar una respuesta ya enviada.** RF-14, RF-15
  - Hecho cuando: con la respuesta marcada como enviada, el manejador no modifica estado, cuerpo
    ni datos y no emite salida; sin enviar, envía el sobre normalizado.

- [x] **T8. Registrar el manejador en la configuración web.** RF-1, RF-2, RF-8, RF-9, RF-10, RF-14, RF-17
  - Hecho cuando: la configuración web usa el manejador propio y tests de integración con una
    aplicación mínima comprueban 404, 405 y 500 con el sobre, y que el endpoint de salud sigue
    devolviendo el sobre de éxito sin cambios.

- [x] **T9. Verificar el registro interno de fallos.** RF-16, RNF-5
  - Hecho cuando: un doble que captura el registro confirma que una excepción HTTP y una
    inesperada se registran con su traza, también cuando la respuesta ya estaba enviada, y sin
    entradas duplicadas.

- [x] **T10. Publicar el catálogo y cerrar la verificación.** RF-4, RNF-6, RF-17
  - Hecho cuando: `docs/api-errors.md` documenta estado, código, significado y mensaje por
    familia; un test comprueba que el catálogo del código y el documento coinciden; toda la
    suite está en verde y `MEMORY.md` refleja el estado de implementación.
