# Spec 002 — Soporte de XML en peticiones y respuestas

Estado: aprobada (aprobada por el usuario el 2026-12-09)

## Contexto y objetivo

Hoy todas las respuestas de la API se sirven en JSON y los cuerpos de petición solo se interpretan en JSON. Los fallos, además, se devuelven siempre en JSON por contrato explícito de la spec 001, con independencia del formato que pida el cliente. Esto obliga a cualquier consumidor que trabaje de forma nativa con XML a convertir cada respuesta y a construir cada petición en JSON.

El objetivo es que la API pueda **recibir cuerpos XML** y **entregar el mismo contenido lógico en XML** cuando el cliente lo pida, sin dejar de servir JSON y sin alterar el comportamiento de los clientes actuales. La incorporación es aditiva: **JSON sigue siendo el formato por defecto** para las respuestas y su contrato no cambia.

Esta spec amplía el contrato público de la API. En particular, deja sin efecto el requisito de la spec 001 que obliga a responder los fallos siempre en JSON: a partir de esta versión, el formato de las respuestas de error sigue la preferencia del cliente, manteniendo intacto el sobre de error. Además, establece que la entrada y la salida son independientes: un cliente puede enviar XML y recibir JSON, o al contrario.

## Usuarios

- **Consumidores que trabajan con XML**: integraciones y sistemas que construyen peticiones y esperan respuestas en XML, y hoy tienen que convertir en ambos sentidos.
- **Consumidores actuales en JSON**: deben seguir funcionando exactamente igual, tanto al enviar como al recibir.
- **Desarrolladores del proyecto**: necesitan un único contrato lógico que se pueda leer y escribir en dos formatos sin duplicar reglas.
- **Soporte y operación**: necesitan distinguir con claridad un fallo de formato, un cuerpo mal formado y un fallo funcional o de enrutado.

## Historias de usuario

- HU-1. Como consumidor que trabaja con XML, quiero enviar el cuerpo de mis peticiones en XML para no tener que convertirlo a JSON.
- HU-2. Como consumidor que trabaja con XML, quiero pedir la respuesta en XML para integrarla directamente, sin conversores intermedios.
- HU-3. Como consumidor actual, quiero que mis peticiones sigan recibiendo y enviando JSON con la misma estructura y contenido que hoy.
- HU-4. Como consumidor, quiero que el contenido de la respuesta (campos, jerarquía, valores y estado) sea equivalente en JSON y en XML para no mantener dos lógicas de lectura.
- HU-5. Como consumidor, quiero poder enviar XML y recibir JSON, o enviar JSON y recibir XML, según lo que necesite cada integración.
- HU-6. Como desarrollador, quiero que el formato se elija de forma uniforme en toda la API, sin configuración especial por endpoint.
- HU-7. Como soporte, quiero que una preferencia de formato no soportada o un cuerpo XML mal formado se rechacen de forma explícita para detectar pronto un error de integración.

## Definiciones

- **Contenido lógico**: la información que la API recibe o decide devolver (campos, valores, jerarquía y estado HTTP), antes de representarla en un formato concreto.
- **Formato de entrada**: la representación del cuerpo de la petición que el cliente envía, JSON o XML.
- **Formato de respuesta**: la representación del contenido lógico que la API devuelve, JSON o XML.
- **Preferencia de formato**: lo que el cliente declara en su petición sobre los formatos de respuesta que acepta, mediante la cabecera estándar `Accept`. Puede indicar uno o varios formatos, con distinto grado de preferencia.
- **Tipo de contenido**: lo que el cliente declara en su petición sobre el formato del cuerpo que envía, mediante la cabecera estándar `Content-Type`.
- **Negociación de formato**: proceso por el que se elige uno de los formatos de respuesta soportados a partir de la preferencia del cliente.
- **Campos planos**: estructura de entrada XML con un único elemento raíz cuyos hijos directos representan los campos de la petición, usando el nombre del elemento como nombre del campo.
- **Conversión directa**: representación del contenido lógico en XML sin conservar información de tipo; los valores se expresan como texto y las listas como elementos repetidos.
- **Entrada inválida**: cuerpo que no se puede interpretar como XML bien formado o que, una vez interpretado, no satisface las validaciones propias del endpoint.
- **Sobre de error**: la respuesta de fallo del proyecto (indicador de fallo, código, mensaje, estado y detalles opcionales), definida en la spec 001.
- **XML bien formado**: documento con un único elemento raíz, elementos correctamente anidados y caracteres especiales escapados, legible por un analizador XML estándar.
- **Formato no aceptable (406)**: rechazo que indica que ninguno de los formatos de respuesta aceptados por el cliente está soportado.

## Requisitos funcionales

### Entrada

- RF-1. EL SISTEMA acepta cuerpos de petición en XML en todos los endpoints que reciben cuerpo.
- RF-2. CUANDO la petición declara un tipo de contenido XML y el cuerpo está bien formado, EL SISTEMA interpreta sus elementos como los campos de la petición.
- RF-3. EL SISTEMA interpreta el XML de entrada mediante campos planos: un único elemento raíz cuyos hijos directos son los campos, usando el nombre del elemento como nombre del campo.
- RF-4. EL SISTEMA acepta las variantes estándar del tipo de contenido XML (`application/xml` y `text/xml`).
- RF-5. SI el XML de entrada está mal formado o no se puede interpretar, ENTONCES EL SISTEMA responde con el estado de petición inválida (400) y el sobre de error.
- RF-6. CUANDO el XML de entrada está bien formado pero faltan campos o sus valores no son válidos, EL SISTEMA aplica las mismas validaciones y devuelve los mismos errores que aplicaría al mismo contenido enviado en JSON.
- RF-7. CUANDO el XML de entrada contiene elementos que no corresponden a ningún campo, EL SISTEMA los ignora.
- RF-8. EL SISTEMA determina el formato de entrada por el tipo de contenido declarado y el formato de respuesta por la preferencia de formato aceptada, de forma independiente.
- RF-9. EL SISTEMA mantiene sin cambios la lectura de los cuerpos JSON existentes.

### Salida

- RF-10. EL SISTEMA sirve la respuesta en JSON cuando la petición no declara preferencia de formato o declara que acepta cualquier formato.
- RF-11. CUANDO la petición declara XML como formato de respuesta aceptable, EL SISTEMA sirve la respuesta en XML.
- RF-12. CUANDO la petición declara JSON como formato de respuesta aceptable, EL SISTEMA sirve la respuesta en JSON.
- RF-13. CUANDO la petición acepta varios formatos de respuesta soportados, EL SISTEMA sirve la respuesta en el formato de mayor preferencia declarada.
- RF-14. SI la petición declara varios formatos de respuesta soportados con la misma preferencia, ENTONCES EL SISTEMA sirve la respuesta en JSON.
- RF-15. SI ninguno de los formatos de respuesta aceptados por la petición está soportado, ENTONCES EL SISTEMA responde con el estado de formato no aceptable (406) y el sobre de error.
- RF-16. CUANDO el sistema responde con formato no aceptable (406), EL SISTEMA sirve el sobre de error en JSON.
- RF-17. EL SISTEMA aplica la selección de formato de respuesta a todas las respuestas de la API: respuestas correctas, errores deliberados de los endpoints, fallos gestionados y listados paginados.
- RF-18. EL SISTEMA conserva en XML el mismo contenido lógico que entrega en JSON: los mismos campos, la misma jerarquía, los mismos valores y el mismo estado HTTP.
- RF-19. CUANDO una respuesta correcta se sirve en XML, EL SISTEMA conserva el indicador de éxito, los datos y los metadatos que tendría en JSON.
- RF-20. CUANDO un error se sirve en XML, EL SISTEMA conserva el sobre de error completo, con las mismas reglas de exposición de detalles que en JSON y el mismo estado HTTP.
- RF-21. EL SISTEMA produce siempre XML bien formado, con un único elemento raíz común y estable para todas las respuestas.
- RF-22. EL SISTEMA declara en el XML de respuesta una codificación de caracteres compatible con el contenido y con el conjunto de caracteres de la API.
- RF-23. EL SISTEMA representa el contenido de salida mediante conversión directa, sin conservar información de tipo: los valores escalares se expresan como texto, los booleanos como `true`/`false`, los números en su representación decimal y los valores nulos o vacíos como un elemento vacío.
- RF-24. EL SISTEMA representa los objetos como elementos anidados cuyos nombres derivan de los campos, y las listas como elementos repetidos dentro del elemento que las contiene.
- RF-25. EL SISTEMA no añade al XML de respuesta campos, atributos ni información de tipo que no formen parte del contenido lógico.
- RF-26. EL SISTEMA mantiene en ambos formatos de respuesta las cabeceras de paginación y las cabeceras que se exponen a clientes web.
- RF-27. EL SISTEMA mantiene sin cambios la estructura y el contenido de las respuestas JSON existentes.
- RF-28. EL SISTEMA permite elegir el formato de respuesta en todas las rutas de la API sin configuración específica por endpoint.
- RF-29. CUANDO el cliente pide una ruta inexistente o usa un método no permitido y la petición acepta XML, EL SISTEMA sirve el sobre de error en XML con el estado que corresponda.
- RF-30. MIENTRAS el sistema está en modo desarrollo, EL SISTEMA incluye en el XML el mismo detalle técnico de diagnóstico que incluiría en JSON; MIENTRAS está en modo producción, EL SISTEMA no lo incluye.
- RF-31. SI la respuesta ya se había enviado, ENTONCES EL SISTEMA no la reescribe, con independencia del formato negociado.

## Requisitos no funcionales

- RNF-1. La selección del formato de respuesta es determinista: la misma petición, con la misma preferencia, produce siempre el mismo formato.
- RNF-2. Existe equivalencia de contenido entre formatos: todo campo presente en una respuesta JSON aparece en su equivalente XML y viceversa, salvo las diferencias propias de la representación.
- RNF-3. El XML de respuesta se puede leer con un analizador XML estándar y no exige un esquema propietario para interpretarlo.
- RNF-4. La conversión no expone información interna distinta de la que ya expone JSON en el mismo entorno.
- RNF-5. El cambio es compatible hacia atrás para los clientes JSON: ninguna petición que hoy funciona cambia de formato, de contenido ni de resultado.
- RNF-6. La selección del formato de respuesta no depende del cuerpo de la petición ni de la ruta concreta.
- RNF-7. El XML de entrada se interpreta sin resolver entidades externas ni expandir entidades no confiables, para evitar la lectura de recursos ajenos o el consumo desmedido de memoria.
- RNF-8. Un XML de entrada que supere los límites de tamaño o de anidamiento admitidos por el servidor se rechaza como entrada inválida, sin agotar los recursos del servicio.
- RNF-9. Cada requisito funcional es verificable mediante pruebas automatizadas por endpoint y por caso de formato.
- RNF-10. Los nombres de los elementos XML de respuesta son estables y derivan de los campos del contenido lógico, de modo que un cliente pueda localizarlos sin ambigüedad.

## Casos límite

### Entrada

- Petición con tipo de contenido XML y cuerpo bien formado: se interpreta como campos planos.
- Petición con `application/xml` o `text/xml`: ambas se aceptan como XML.
- XML mal formado: se responde `400` con el sobre de error, en el formato de respuesta negociado.
- XML bien formado con un campo obligatorio ausente o con un valor inválido: se aplican las validaciones del endpoint y se devuelven los mismos errores de campo que con JSON.
- XML con elementos desconocidos: se ignoran y no alteran los campos reconocidos.
- XML con atributos o espacios de nombres: los atributos y espacios de nombres no se interpretan como campos.
- XML con un campo escalar repetido: se considera entrada inválida (`400`), porque el campo no tiene un valor único.
- XML con elementos anidados bajo un campo: el contenido anidado no se interpreta como valor escalar del campo.
- Cuerpo XML vacío o con raíz sin hijos: se aplica la validación del endpoint como si faltaran todos los campos.
- XML con declaración de entidad o referencia a entidad externa: se rechaza como entrada inválida.
- Cuerpo XML enviado a una ruta o método que no recibe cuerpo: el cuerpo no se interpreta y se aplica el comportamiento propio de esa ruta o método.
- Cuerpo declarado como JSON pero con contenido XML: no se interpreta como XML; se mantiene el tratamiento actual del formato declarado.
- XML de entrada con `Accept` que solo admite formatos no soportados: prevalece el `406`, porque la respuesta no se puede negociar.

### Salida

- Petición sin preferencia de formato: se responde en JSON.
- Petición que acepta cualquier formato: se responde en JSON.
- Petición que acepta solo XML: se responde en XML.
- Petición que acepta solo JSON: se responde en JSON.
- Petición que acepta XML y JSON con la misma preferencia: se responde en JSON.
- Petición que acepta XML y JSON con preferencias distintas: se responde en el formato de mayor preferencia.
- Formato declarado con preferencia nula (no aceptado): se trata como no aceptado.
- Petición que solo acepta un formato no soportado (por ejemplo, HTML): se responde `406` con el sobre de error en JSON.
- Petición que acepta XML junto a un formato no soportado: se responde en XML, porque XML sí es aceptable.
- Ruta inexistente o método no permitido: se responde el estado propio del fallo en el formato aceptado; la comprobación de ruta y método prevalece sobre el rechazo de formato.
- Respuesta correcta sin datos o con datos nulos: se produce un XML bien formado con el elemento correspondiente vacío.
- Lista vacía: se produce el elemento contenedor vacío, sin elementos repetidos.
- Contenido con caracteres especiales (`&`, `<`, `>`, comillas): se escapa correctamente dentro del XML.
- Error en modo desarrollo con traza: la traza se representa como elementos repetidos, con el mismo contenido que en JSON.
- Listado paginado: se conservan los mismos campos lógicos de elementos, enlaces y metadatos, y las mismas cabeceras de paginación.
- Fallo sin estado HTTP asociado: se responde el estado de error interno en el formato aceptado.
- Errores deliberados de los endpoints (validación, credenciales, usuario duplicado): se sirven en el formato aceptado conservando su estado y su sobre.
- Respuesta ya enviada: solo se registra el fallo, sin reescribir el cuerpo ni el estado, sea cual sea el formato negociado.
- Petición que envía XML y acepta JSON: se interpreta el cuerpo XML y se responde en JSON.
- Petición que envía JSON y acepta XML: se interpreta el cuerpo JSON y se responde en XML.

## Fuera de alcance

- Contrato XML tipado: atributos de tipo, espacios de nombres, esquemas o validación contra un esquema, tanto en entrada como en salida.
- Interpretar atributos, espacios de nombres o estructuras anidadas en el XML de entrada más allá de los campos planos.
- Cambiar la estructura, el contenido o el formato por defecto de JSON.
- Configurar el formato de forma individual por endpoint.
- Otros formatos de entrada o de respuesta distintos de JSON y XML (por ejemplo, CSV, YAML o HTML).
- Hojas de estilo, firma, cifrado, compresión o embellecido del XML.
- Negociación de idioma o de cualquier otra dimensión distinta del formato.
- Versionado de la API o mecanismo de convivencia de versiones.
- Añadir campos, metadatos o información de tipo al contenido lógico.
- Normalizar o modificar el catálogo de errores más allá de aplicar el formato elegido.
- Aceptar cuerpos XML en rutas que por su método no reciben cuerpo.

## Criterios de finalización

- Todos los requisitos funcionales quedan cubiertos por pruebas automatizadas que comprueban el formato servido, el contenido lógico, el estado HTTP y las cabeceras.
- Se verifica explícitamente que un cuerpo XML bien formado se interpreta igual que su equivalente JSON en los endpoints que reciben cuerpo.
- Se verifica que un XML mal formado devuelve `400` con el sobre de error.
- Se verifica que los elementos desconocidos, atributos y espacios de nombres no alteran los campos interpretados.
- Se verifica que el XML de entrada no resuelve entidades externas ni expansiones no confiables.
- Se verifica explícitamente que, sin preferencia de formato o aceptando cualquier formato, la respuesta es JSON.
- Se verifica explícitamente que, aceptando XML, la respuesta es XML bien formado y con el mismo contenido lógico que su equivalente JSON.
- Se verifica que las respuestas correctas, los errores deliberados, los fallos gestionados y los listados paginados respetan la preferencia de formato.
- Se verifica el caso `406` con el sobre de error en JSON cuando solo se aceptan formatos de respuesta no soportados.
- Se verifica que la comprobación de ruta y método prevalece sobre el rechazo de formato.
- Se verifica la independencia entre formato de entrada y formato de respuesta en ambas combinaciones.
- Se verifica que los caracteres especiales se escapan y que el XML es legible por un analizador estándar.
- Se verifica que las respuestas JSON y la lectura de cuerpos JSON no han cambiado respecto al contrato actual.
- La spec 001 queda enmendada en el requisito que obliga a responder los fallos siempre en JSON, de modo que el formato de los fallos siga la preferencia del cliente.
- El contrato público de la API documenta ambos formatos, la regla de selección y la estructura del XML de entrada.

## Dudas abiertas

Ninguna por el momento.
