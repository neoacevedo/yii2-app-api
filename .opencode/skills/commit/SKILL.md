---
name: commit
description: Analiza los cambios en el repositorio, genera un mensaje de commit estructurado con tipos esenciales (feat, fix, docs, refactor, chore) y ejecuta el commit de forma segura.
---

## Reglas

- NO generes scripts en Bash ni bloques JSON de herramientas.
- Ejecuta los comandos git uno por uno directamente.

## Instrucciones de Ejecución

1. **Verificar el estado del repositorio:**
   - Ejecuta `git status` para identificar los archivos modificados, creados o eliminados.

2. **Preparar los archivos (Staging):**
   - Si no hay archivos en staging, añade los cambios relevantes usando `git add` (o `git add .` para todo el repositorio si aplica).

3. **Generar el mensaje de commit:**
   - Redacta un mensaje claro siguiendo el estándar **Conventional Commits**, eligiendo **estrictamente** uno de los siguientes tipos:
     - `feat`: Añade una nueva funcionalidad para el usuario.
     - `fix`: Corrige un error o bug en el código.
     - `docs`: Cambios únicamente en la documentación.
     - `refactor`: Reestructuración de código que no añade funciones ni corrige bugs.
     - `chore`: Tareas de mantenimiento o configuración (ej. actualizar `.gitignore`).
   - **Estructura obligatoria:** `<tipo>(<alcance opcional>): <descripción corta>`

4. **Ejecutar el commit:**
   - Realiza el commit utilizando el comando `git commit -m "<mensaje>"`.
   - Informa al usuario el resultado de la operación de forma clara.