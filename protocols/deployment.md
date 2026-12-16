---
protocol: deployment
version: 2.0.0
standard: AZYRON Development Standard v2.0
project: TEMPLATE
status: baseline-for-review
---
# Despliegue y reversión

**Aplicación:** leer junto con INDEX.md y los protocolos que determine la matriz. Las reglas heredadas de v1.1 siguen siendo obligatorias. Personalizar datos específicos con aprobación humana; no inventar valores faltantes.


## Puerta de producción
Un avance local, un commit o un PASS estructural no autorizan desplegar. Requerir aprobación humana explícita del alcance, versión y entorno tras pruebas manuales locales. No combinar autorización para push con autorización de despliegue.

## Antes
- Confirmar destino, versión de runtime/BD, integraciones, configuración y secretos; verificar compatibilidad, dependencias, migraciones, tareas, permisos, observabilidad y ventana de mantenimiento.
- Confirmar auditoría estructural y semántica y pruebas locales, regresión, datos representativos y riesgos críticos resueltos. Preparar respaldo verificable, plan de reversión probado, criterios de abortar y responsables.
- En migraciones, conservar origen, paridad de IDs/contratos y estrategia de corte y sincronización; no hacer migraciones destructivas sin aprobación separada y respaldo.

## Ejecución autorizada
Aplicar solo versión y destino aprobados; controlar escritores y cambios de esquema según plan; verificar comandos y salidas. No enviar notificaciones reales de prueba ni exponer secretos. Ante fallo crítico, detener y ejecutar solo el rollback autorizado.

## Después
Verificar salud, rutas/API, permisos, integridad, tareas e integraciones con pruebas no destructivas. Registrar versión, resultados, incidencias, posibilidad de rollback y aceptación. No declarar éxito sin evidencia ni retirar el sistema anterior antes de autorización.
