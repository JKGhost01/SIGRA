---
protocol: testing
version: 2.0.0
standard: AZYRON Development Standard v2.0
project: TEMPLATE
status: baseline-for-review
---
# Pruebas locales y regresión

**Aplicación:** leer junto con INDEX.md y los protocolos que determine la matriz. Las reglas heredadas de v1.1 siguen siendo obligatorias. Personalizar datos específicos con aprobación humana; no inventar valores faltantes.


## Precondiciones
Usar entorno local/CI aislado, datos sintéticos y credenciales de prueba. Identificar comandos reales, versiones y dependencias. No usar producción ni enviar alertas, correos, pagos u otros efectos reales. Simular servicios externos y distinguir simulaciones de pruebas reales.

## Plan mínimo
- Capturar comportamiento base antes de cambiar código existente. Definir casos de aceptación y resultados esperados.
- Lint y análisis estático; unitarias de validaciones/reglas; integración con modelos/BD; pruebas HTTP/API/CLI y UI; regresión de contratos públicos y funciones críticas.
- CRUD permitido/denegado, acceso directo a archivos, CSRF, revocación entre carga y envío, acceso cruzado de objetos/tenants, entradas inválidas, SQL injection, XSS, colisiones de ID, integridad referencial, rollback y concurrencia.
- Lecturas GET sin escrituras de negocio; restricciones de historial y borrado; instalación limpia y, para migraciones, conversión, paridad, recuperación y reversión.
- Probar escenarios de carga, dispositivos o integraciones reales solo en entornos autorizados cuando el proyecto lo requiera; diferenciar evidencia física de mock.

## Ejecución y salida
Ejecutar comandos documentados del proyecto, registrar entorno, commit, comando, salida, conteos y casos fallidos. No modificar tests exclusivamente para ocultar errores; justificar adaptaciones de contratos. Clasificar PASS/FAIL/PENDIENTE/NO APLICA con motivo. Corregir fallos dentro del alcance y repetir regresión. Si no se puede ejecutar, explicar blocker y no declarar éxito.
Dejar entorno local reproducible para pruebas manuales del usuario. La aprobación humana es independiente de los tests automáticos.
