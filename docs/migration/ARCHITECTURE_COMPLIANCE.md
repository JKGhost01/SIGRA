# Conformidad estructural y límites

Resultado local de php spark architecture:audit con salida 0. El comando compara el esquema de MariaDB con el bloque SQL de TARGET_DATABASE.md. Comprueba tipos, valores predeterminados, nulabilidad, collation de IDs, nombres de CHECK, orden y unicidad de índices, FK y acciones, ausencia de AUTO_INCREMENT y correspondencia de entidades. También inspecciona operaciones, archivos, permisos, rutas, acceso directo y patrones de lógica fuera de lugar. Devuelve error si una regla verificada falla.

|Elemento|Observado|
|---|---:|
|Tablas funcionales, modelos, controladores de entidad y directorios principales|8 de cada uno|
|Operaciones|40|
|Archivos por operación|5|
|Archivos de vistas de entidad|200|
|Archivos MVC de entidad|216|
|Permisos de la matriz|40|

Los ocho controladores concretos de app/Controllers delegan a BaseController. Las funciones de idioma, salud y páginas comunes permanecen como infraestructura de System. Los recursos visuales heredados están en Templates y Presentation, fuera del recuento por entidad. El directorio público de prueba es public. No hay rutas directas a los archivos internos.

La matriz de [acceso](ACCESS_MATRIX.md) se refleja en azyron_access_helper.php. En HTTP se mantienen filtros de API, CSRF, desafío de sesión y token de dispositivo. Se rechaza una clave de aplicación vacía. El filtro reportguard deja constancia sobre el objeto de petición para evitar consumir dos veces el desafío. Los flujos internos limitan modelos y métodos según contexto. La autorización CLI exige Spark, el comando previsto y el contexto de ejecución.

Los procesadores de escritura resuelven el modelo propietario. El catálogo coordina consolidación, alias, reasignación de evidencia y recuento en transacción. Las lecturas no crean escrituras artificiales. Los archivos de operaciones denegadas terminan sin cambios. Las validaciones sintácticas y las pruebas de caja negra no demuestran la corrección de todas las reglas. Persisten servicios de dominio, adaptadores, plantillas y manejadores previos para preservar funcionalidad, incluidas decisiones transaccionales en AlertingService y los manejadores de reportes. No se certifica conformidad semántica total.

## Addendum AZYRON MVC Standard v1.1 — 2026-12-16

Estado: implementacion y verificaciones locales completadas en la rama de migracion. El MER aprobado y el DDL objetivo no cambiaron.

- Se retiraron `app/Modules` y `app/Shared`; la aplicacion activa no conserva dependencias `App\\Modules` ni `App\\Shared`.
- Rutas web, API y trabajos CLI entran por controladores de entidad y sus operaciones en `app/Views`; `AzyronAccess` restringe los flujos de trabajo y sus escrituras dependen de `azyronPersist` y del modelo propietario.
- Adaptadores externos, algoritmos, contratos de transporte y componentes visuales reutilizables residen en `app/Libraries` y `app/Templates`. No hay controladores paralelos de negocio ni repositorios funcionales.
- Se mantienen 8 tablas funcionales, 8 modelos, 8 controladores, 8 directorios de vistas, 40 operaciones, 200 archivos y 40 permisos.
- La autenticacion de las API conserva `X-SIGRA-KEY`, Bearer y los tokens de dispositivo existentes. No se agregaron tablas de usuarios ni un proveedor de identidad nuevo.
- Las escrituras GET siguen bloqueadas; las rutas de consulta y sincronizacion publica son de solo lectura. La sincronizacion continua por el comando `php spark sigra:sync`.
- `EntityRecord` y `AzyronAccess` se alinearon con PSR-4; Composer autoload optimizado termina sin advertencias.
- El esquema se verifico localmente: 8 tablas, 122 columnas, 8 PK, 6 FK, 14 CHECK, 46 indices y cero AUTO_INCREMENT.

El piloto queda servido solo localmente para revision manual. La base usada es `sigra_azyron_test` en 127.0.0.1; FCM esta desactivado. No se uso la base de origen, credenciales de produccion, notificaciones reales ni despliegue.

Detalles de pruebas, limites pendientes y pasos manuales: ver `TEST_RESULTS.md`, `ARCHITECTURE_COMPLIANCE.md` y `PENDING_ISSUES.md`.
