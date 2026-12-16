---
protocol: security
version: 2.0.0
standard: AZYRON Development Standard v2.0
project: TEMPLATE
status: baseline-for-review
---
# Seguridad, privacidad y autorización

**Aplicación:** leer junto con INDEX.md y los protocolos que determine la matriz. Las reglas heredadas de v1.1 siguen siendo obligatorias. Personalizar datos específicos con aprobación humana; no inventar valores faltantes.

```text
GET -> Controller -> index -> autorización -> form
                           -> rechazo -> deny
POST -> Controller -> index -> autorización -> validator
                             -> rechazo -> deny
validator -> sin permiso -> deny
          -> datos inválidos -> form / respuesta de error
          -> válido -> procesor -> modelos -> BD -> respuesta
```

- Las rutas públicas apuntan exclusivamente a controladores; desactivar autorouting inseguro y restringir métodos HTTP.
- GET no modifica datos. Las escrituras usan POST u otros métodos de escritura explícitamente aprobados.
- El document root es `public/`; Models, Controllers y Views quedan fuera del acceso directo HTTP.
- Usar filtros globales del framework para protecciones transversales (sesión, CSRF, etc.), sin eliminar las comprobaciones de autorización de index y validator.
- Verificar permisos de operación y de objeto para prevenir IDOR. No confiar en IDs de usuario, roles, sucursal ni precios enviados por el cliente.
- Usar consultas parametrizadas, escape contextual de salida, hash seguro de contraseñas, sesiones seguras, HTTPS en producción y secretos en variables de entorno.
- Registrar errores sin exponer credenciales ni datos sensibles. Evitar mostrar trazas internas en producción.
- Las operaciones sobre tablas intermedias y registros financieros deben respetar las mismas invariantes que las operaciones principales. No permitir que su CRUD independiente eluda reglas de negocio.

## Permisos
Cada entidad tiene cinco permisos base: `<table>.list`, `.create`, `.delete`, `.edit`, `.view`. Ejemplo: `reservations.create`. Denegar por defecto. La existencia de un permiso no implica que deba concederse a ningún rol. Restringir operaciones sensibles, cambios de privilegios y acceso entre sucursales. Facturas emitidas, pagos y registros históricos pueden requerir anulación o inmutabilidad en lugar de modificación o eliminación física.

## Procedimiento y evidencia
- Identificar actores humanos, anónimos autorizados explícitamente, dispositivos, API y CLI; documentar autenticación real, identidad, alcance, expiración y revocación. No inventar tablas de usuarios/roles. Definir matriz de 5N permisos con operaciones permitidas, restringidas y denegadas.
- Comprobar autorización en index y validator, límites por objeto y tenant/sucursal; validar nuevamente en condiciones concurrentes cuando sea necesario. Los permisos no se obtienen del payload. Las rutas y filtros no sustituyen la autorización interna.
- Validar tipos, rangos, listas de campos, tamaño y formato; consultas parametrizadas; escape de HTML/atributos/JS/URL según contexto. No incluir tokens o secretos en logs, repositorio o informes.
- Usar credenciales de pruebas segregadas, mínimo privilegio, control de frecuencia para endpoints sensibles y simulación de integraciones; revisar exposición de documentos y respaldos. No habilitar notificaciones/efectos reales en pruebas.
- Probar acceso directo, CSRF, IDOR, revocación, manipulación de campos, XSS, inyección y permisos denegados. Documentar alcance y limitaciones sin afirmar seguridad absoluta.
