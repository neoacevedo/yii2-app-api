# Constitución

1. **Stack mínimo**: solo dependencias ya presentes en `composer.json`; toda librería nueva requiere aprobación explícita.
2. **Spec → código**: nada se implementa sin una `specs/NNN-*/spec.md` aprobada; el código y sus tests cumplen cada RF.
3. **Lógica ≠ interfaz**: `src/Domain` y `src/Application` sin imports de Yii ni de infraestructura (verificable por grep).
4. **Tests sin instalar nada**: `composer test` en verde solo con las dependencias actuales; sin añadir librerías de test.
5. **Datos del usuario**: `.env` fuera de git y ningún dato sensible en logs o respuestas; detalle técnico solo en desarrollo.
6. **Idioma**: identificadores, mensajes y comentarios de código en inglés; specs, docs y `MEMORY.md` en español.
