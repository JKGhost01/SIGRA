---
protocol: refactoring
version: 2.0.0
standard: AZYRON Development Standard v2.0
project: TEMPLATE
status: baseline-for-review
---
# Refactorización sin regresión

**Aplicación:** leer junto con INDEX.md y los protocolos que determine la matriz. Las reglas heredadas de v1.1 siguen siendo obligatorias. Personalizar datos específicos con aprobación humana; no inventar valores faltantes.


## Objetivo
Mejorar mantenibilidad sin alterar comportamiento público ni datos. No confundir refactorización con migración arquitectónica o nueva funcionalidad: cargar migration/database cuando corresponda.

## Procedimiento
- Inventariar responsabilidades y dependencias; registrar contratos, baseline y punto de restauración; definir alcance y aceptación.
- Identificar duplicación y código muerto mediante referencias, rutas, autoload, tareas y pruebas. No eliminar por ausencia en un simple grep.
- Reasignar responsabilidades según architecture, conservando MVC centralizado. Evitar envoltorios vacíos, capas funcionales paralelas y duplicación de algoritmos. Mantener utilidades técnicas justificadas.
- Realizar cambios pequeños y verificables. Mantener comportamiento, permisos, formatos, efectos y rendimiento aceptado. No alterar IDs, MER, APIs o reglas sin aprobación expresa.
- Ejecutar pruebas tras cada lote, auditoría semántica y revisión de diff; revertir de forma no destructiva si falla.
- Documentar mapa anterior/nuevo, archivos eliminados y motivo, dependencias conservadas, pruebas y riesgos.
