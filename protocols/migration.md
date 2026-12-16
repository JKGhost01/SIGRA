---
protocol: migration
version: 2.0.0
standard: AZYRON Development Standard v2.0
project: TEMPLATE
status: baseline-for-review
---
# Migraciones de arquitectura y datos

**Aplicación:** leer junto con INDEX.md y los protocolos que determine la matriz. Las reglas heredadas de v1.1 siguen siendo obligatorias. Personalizar datos específicos con aprobación humana; no inventar valores faltantes.

Antes de modificar código funcional, inventariar el esquema real, rutas, permisos, dependencias, módulos heredados y contratos externos. Comparar con el estándar y presentar MER objetivo, mapa de responsabilidades, plan de migración y reversión para aprobación humana. Trabajar en una rama independiente y entorno local aislado; conservar cambios del usuario y un punto de restauración. Validar físicamente la base objetivo antes de migrar las capas MVC. Trasladar responsabilidades de manera progresiva, sin eliminar funcionalidades ni romper identificadores públicos, integraciones o datos históricos. No modificar el origen ni producción sin autorización independiente. Probar equivalencia funcional, concurrencia, seguridad, restauración y contratos externos; documentar los casos no verificados. La coexistencia temporal de arquitecturas durante la migración no constituye cumplimiento final. No declarar la consolidación terminada hasta eliminar las dependencias funcionales paralelas y superar la auditoría semántica.

## Procedimiento con puertas de aceptación
1. Diagnóstico de solo lectura: inventario de DDL real vs migraciones, tablas, recuentos, relaciones, índices, datos huérfanos, lógica, rutas, seguridad, integraciones y contratos. Baseline de pruebas. Informar divergencias; no corregir origen.
2. Proponer MER objetivo, equivalencias, mapa de responsabilidades y estrategia de corte, reversión y compatibilidad; identificar riesgos y solicitar aprobación humana.
3. Crear rama independiente, punto de restauración y esquemas aislados origen/destino; preservar cambios del usuario. Restaurar copia autorizada o datos sintéticos. No usar credenciales operativas.
4. Validar esquema objetivo físico antes del MVC. Mapear IDs antiguos a nuevos por entidad; conservar claves públicas/legacy y sincronización, reanudación idempotente, integridad de relaciones y timestamps. Definir estrategia de concurrencia y retención; no borrar huérfanos para ocultar problemas.
5. Trasladar responsabilidades a la arquitectura centralizada; no renombrar módulos como atajo. Mantener comportamiento, contratos, permisos, evidencia e integraciones. Eliminar dependencias antiguas tras comprobar equivalencia; mantener origen intacto.
6. Verificar igualdad de datos y conteos, referencias, contratos, pruebas de regresión, restauración y reversión del delta; distinguir datos sintéticos de copia representativa. Probar lectores/escritores concurrentes y corte con escritores detenidos o estrategia aprobada.
7. Entregar inventario, MER/DDL, plan, mapa de responsabilidades, riesgos, informe de migración, auditoría y rollback. Esperar revisión manual. Autorizar producción solo mediante deployment.md y aprobación independiente.

## Condición de parada
Diferencias inesperadas, pérdida de datos, regresión crítica, violación de seguridad o necesidad de cambiar el MER aprobado. Detener fase, conservar evidencia y proponer alternativas. La coexistencia temporal no certifica cumplimiento final.
