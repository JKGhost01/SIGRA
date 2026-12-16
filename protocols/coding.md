---
protocol: coding
version: 2.0.0
standard: AZYRON Development Standard v2.0
project: TEMPLATE
status: baseline-for-review
---
# Escritura de código

**Aplicación:** leer junto con INDEX.md y los protocolos que determine la matriz. Las reglas heredadas de v1.1 siguen siendo obligatorias. Personalizar datos específicos con aprobación humana; no inventar valores faltantes.


## Antes
Leer arquitectura, seguridad, testing y los protocolos adicionales de INDEX. Inspeccionar estilo existente, versiones, dependencias y contratos. Confirmar MER y permisos; describir alcance y archivos afectados. Cambios de esquema requieren database y migration si aplica; no comenzar sin aprobación.

## Durante
- Mantener nombres ingleses, clases/archivos PascalCase y directorios snake_case según architecture. Aplicar convenciones verificadas del proyecto; proponer PSR-12 para PHP si no existe convención aprobada. Usar tipos y manejo explícito de errores compatibles con el stack.
- Una responsabilidad real por archivo. No crear capas/módulos paralelos, usar modelos para persistencia y procesor para coordinar negocio. UI solo en form y componentes visuales; evitar SQL, datos crudos sin validar y lógica de negocio en controladores.
- Reutilizar utilidades técnicas con contratos pequeños, sin duplicación ni dependencias innecesarias. No mover operaciones completas a librerías. No modificar archivos fuera del alcance ni sobrescribir cambios ajenos.
- Conservar claves públicas, contratos API, estados, precisión, idioma y UX salvo autorización de cambio. No incluir secretos, valores inventados ni fallbacks que oculten fallos.
- Capturar errores con respuestas apropiadas, rollback cuando corresponda y logs seguros. No silenciar excepciones ni eliminar validaciones para hacer pasar tests.

## Después
Ejecutar lint/análisis estático y pruebas pertinentes, revisar diff y auditoría si cambia arquitectura. Actualizar documentación y presentar resultados y limitaciones. No introducir cambios masivos de formato mezclados con funcionalidad.
