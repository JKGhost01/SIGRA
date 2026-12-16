---
protocol: debugging
version: 2.0.0
standard: AZYRON Development Standard v2.0
project: TEMPLATE
status: baseline-for-review
---
# Diagnóstico y corrección de errores

**Aplicación:** leer junto con INDEX.md y los protocolos que determine la matriz. Las reglas heredadas de v1.1 siguen siendo obligatorias. Personalizar datos específicos con aprobación humana; no inventar valores faltantes.


## Flujo
1. Recoger síntomas, entorno, versión, pasos reproducibles, impacto y salida exacta (sin secretos). No adivinar causa.
2. Reproducir localmente o documentar por qué no se puede. Capturar prueba que falle antes de arreglar. Revisar logs, stack trace, rutas, permisos, BD y dependencias según alcance.
3. Formular hipótesis verificables, aislar causa raíz y aplicar cambio mínimo. No desactivar auth, restricciones, CSRF o tratamiento de errores para que desaparezca el síntoma.
4. Si la corrección requiere esquema, arquitectura, dependencias críticas o cambio de contrato, consultar sus protocolos y solicitar aprobación cuando corresponda.
5. Repetir reproducción y regresión; distinguir arreglo confirmado de hipótesis. Si persiste, documentar pruebas y rollback; no ocultar fallos.

## Entrega
Síntoma, causa demostrada o pendiente, archivos afectados, antes/después, pruebas y limitaciones. No intervenir producción sin autorización.
