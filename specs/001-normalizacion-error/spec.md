# Spec 001 — Normalización del sobre de error

Estado: aprobada (enmienda 2026-12-09: RF-2, RF-18 y la definición de "Sobre de error", para
reconocer `error.status` como campo del sobre; el resto del texto queda intacto. Enmienda
2026-12-09 de la spec 002: RF-8, RNF-4, el caso límite del cliente que pide HTML y el criterio
de finalización que exigía JSON, para que el formato de los fallos siga la preferencia del
cliente; el `406` se sirve en JSON.)

## Contexto y objetivo

Las respuestas correctas de la API ya usan un sobre común (`success` + `data`), pero los fallos que atiende el manejador global de errores todavía se devuelven con el formato por defecto del framework. El resultado es un contrato inconsistente: el cliente necesita un camino distinto para leer un éxito y otro para leer un fallo, y no puede clasificar el error sin interpretar el texto libre.

El objetivo es que **todo fallo que llegue al manejador global** responda con el sobre de error del proyecto, conservando el estado HTTP real y un código estable por familia de error, sin filtrar información interna fuera del entorno de desarrollo, en el formato de respuesta negociado con el cliente (JSON por defecto) y sin perder el registro completo del fallo en el servidor.

## Usuarios

- **Consumidores de la API**: clientes, integraciones y frontends que deben tratar los fallos con un único parser.
- **Desarrolladores del proyecto**: necesitan un contrato uniforme y detalle real de diagnóstico mientras desarrollan.
- **Soporte y operación**: necesitan localizar cualquier fallo a partir de los registros del servidor.

## Historias de usuario

- HU-1. Como consumidor de la API, quiero que cualquier fallo tenga siempre el mismo formato para tratarlo con un único camino de código.
- HU-2. Como consumidor de la API, quiero saber la naturaleza del fallo (recurso no encontrado, método no permitido, error del servidor…) para reaccionar sin adivinar por el texto del mensaje.
- HU-3. Como desarrollador, quiero ver el mensaje real y el detalle técnico en desarrollo para depurar, sin que ese detalle se exponga en producción.
- HU-4. Como soporte, quiero que todo fallo quede registrado con su traza para poder localizarlo aunque el cliente solo reciba un mensaje genérico.

## Definiciones

- **Sobre de error**: respuesta con un indicador de fallo, un código, un mensaje y el estado HTTP (`error.status`), más un bloque de detalles opcional. No incluye datos de éxito ni otros campos.
- **Fallo gestionado**: excepción no capturada o error HTTP del framework que alcanza el manejador global de errores. No incluye los errores que un endpoint devuelve de forma deliberada.
- **Familia de error**: agrupación de fallos por su estado HTTP (por ejemplo, no
  encontrado, método no permitido, error interno del servidor).
- **Modo desarrollo / modo producción**: entorno de ejecución que determina cuánto detalle del fallo se muestra al cliente.
- **Detalle técnico**: información de diagnóstico del fallo (tipo de excepción, traza).
- **Mensaje genérico por familia**: texto fijo y seguro asociado a cada familia de error, que orienta al cliente sin revelar información interna.

## Requisitos funcionales

- RF-1. CUANDO una petición provoca un fallo gestionado, EL SISTEMA devuelve el sobre de
  error con indicador de fallo, código y mensaje.
- RF-2. CUANDO el fallo trae un estado HTTP asociado, EL SISTEMA conserva ese estado en la
  respuesta: en la línea de estado y en el campo `error.status` del sobre.
- RF-3. SI el fallo no trae un estado HTTP asociado, ENTONCES EL SISTEMA responde con el
  estado de error interno del servidor.
- RF-4. EL SISTEMA asigna a cada fallo gestionado un código estable y distinto por familia
  de error, tomado de un catálogo público y estable que forma parte del contrato de la API.
- RF-5. MIENTRAS el sistema está en modo producción, EL SISTEMA devuelve un mensaje
  genérico propio de la familia del error, que no revela mensaje interno, tipo de
  excepción, rutas de fichero ni traza.
- RF-6. MIENTRAS el sistema está en modo desarrollo, EL SISTEMA incluye el mensaje real del
  fallo y su detalle técnico de diagnóstico.
- RF-7. EL SISTEMA incluye el bloque de detalles solo cuando tiene contenido; si no lo
  tiene, lo omite.
- RF-8. EL SISTEMA responde en el formato de respuesta negociado con el cliente (JSON por
  defecto), sin alterar el sobre de error.
- RF-9. CUANDO el cliente pide una ruta inexistente, EL SISTEMA responde el sobre de error
  con el estado de no encontrado y el código de esa familia.
- RF-10. CUANDO el cliente usa un método no permitido sobre una ruta existente, EL SISTEMA
  responde el sobre de error con el estado de método no permitido y el código de esa
  familia.
- RF-11. CUANDO el fallo corresponde a credenciales ausentes o inválidas, EL SISTEMA responde
  con el estado de no autorizado y el código de esa familia.
- RF-12. CUANDO el fallo corresponde a un acceso denegado, EL SISTEMA responde con el estado
  de prohibido y el código de esa familia.
- RF-13. CUANDO el fallo corresponde a un formato de contenido no soportado, EL SISTEMA
  responde con el estado de formato no soportado y el código de esa familia.
- RF-14. SI la respuesta de error aún no se ha enviado, ENTONCES EL SISTEMA la envía con el
  sobre de error normalizado.
- RF-15. SI la respuesta ya se ha enviado, ENTONCES EL SISTEMA solo registra el fallo y
  termina, sin intentar reescribir el estado ni el cuerpo de la respuesta.
- RF-16. CUANDO se produce un fallo gestionado, EL SISTEMA registra en el servidor el fallo
  completo con su traza, con independencia del detalle mostrado al cliente y del entorno.
- RF-17. EL SISTEMA mantiene sin cambios las respuestas correctas y los errores que los
  endpoints ya devuelven de forma deliberada.
- RF-18. EL SISTEMA no añade campos al sobre de error más allá del indicador de fallo, el
  código, el mensaje, el estado HTTP (`error.status`) y el bloque opcional de detalles.

## Requisitos no funcionales

- RNF-1. Todos los fallos gestionados comparten la misma estructura de sobre: mismas claves
  obligatorias y misma semántica en todos los casos.
- RNF-2. En modo producción, ninguna respuesta de fallo expone mensajes internos, tipos de
  excepción, rutas de fichero ni trazas.
- RNF-3. Cada familia de error es verificable por la combinación de estado HTTP y código
  esperados.
- RNF-4. La normalización del sobre no depende del formato: el formato solo cambia la
  representación de la respuesta, no su estructura ni su contenido.
- RNF-5. El registro interno del fallo se produce en todos los entornos y no depende de lo
  que se muestre al cliente.
- RNF-6. El catálogo de códigos por familia es público y estable: cambiar el valor o el
  significado de un código se considera un cambio de contrato.

## Casos límite

- Fallo sin estado HTTP asociado: se responde como error interno del servidor con el código
  de esa familia.
- Ruta inexistente y método no permitido: ambos usan el sobre y su familia propia, sin
  respuesta HTML ni formato por defecto.
- Cliente que solicita HTML o cualquier formato no soportado: recibe `406` con el sobre en
  JSON.
- Fallo con estado HTTP de petición inválida: se conserva ese estado y se usa el código de
  su familia.
- Credenciales ausentes o inválidas, acceso denegado y formato de contenido no soportado:
  cada caso usa el estado y el código de su propia familia.
- Si la respuesta de error aún no se ha enviado, se envía el sobre normalizado; si ya se
  había enviado, solo se registra el fallo y se termina sin reescribir la respuesta.
- El mismo fallo en producción y en desarrollo: misma estructura de sobre y mismo estado;
  solo cambia el nivel de detalle expuesto.
- Fallos que no llegan al manejador global (por ejemplo, errores de arranque o de consola):
  no se normalizan en esta versión.
- Errores deliberados de un endpoint (validación, reglas de negocio): conservan su
  comportamiento actual.

## Fuera de alcance

- Traducir excepciones de dominio o de aplicación a estados HTTP y códigos propios.
- Normalizar errores en contexto de consola o durante el arranque y la configuración.
- Modificar el sobre de éxito o unificar los contratos de listados.
- Añadir identificador de correlación, marca temporal u otros campos ajenos a los enumerados
  en RF-18 al sobre.
- Ofrecer una página HTML de error para navegadores.
- Cambiar el contenido o el nivel del registro interno más allá de garantizar que el fallo
  completo se registra.
- Traducción o internacionalización de mensajes.
- Versionar el catálogo de códigos: esta versión lo publica como estable, pero no define
  mecanismo de cambios de versión.

## Criterios de finalización

- Todos los requisitos funcionales quedan cubiertos por pruebas automatizadas que
  comprueban estado HTTP, código, mensaje y presencia o ausencia de detalles.
- Se verifica explícitamente el comportamiento en modo producción y en modo desarrollo para
  un mismo fallo.
- Se verifica que una ruta inexistente y un método no permitido devuelven el sobre en el
  formato negociado (JSON por defecto).
- Se verifica que los fallos gestionados quedan registrados con su traza en todos los
  entornos.
- El catálogo de códigos por familia está publicado y fijado por pruebas, de modo que
  cualquier cambio de valor o significado haga fallar la verificación.
- Se verifica que, si la respuesta ya se había enviado, el fallo solo se registra y no se
  reescribe la respuesta.
- No hay regresiones en las respuestas correctas ni en los errores deliberados ya
  existentes.

## Dudas abiertas

Ninguna por el momento.
