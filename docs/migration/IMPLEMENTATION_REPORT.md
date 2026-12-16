# SIGRA · Ensayo local de AZYRON MVC v1

16 de diciembre de 2026 · Rama migration/azyron-mvc-v1 · Base f164b6eddd142959dc104c355c3767894f79836a

**Resultado para revisión humana.** Aplicación local ejecutable con datos sintéticos. No se autoriza sustituir el sistema actual ni desplegar. [Estado inicial](INITIAL_STATE.txt), [auditoría](ARCHITECTURE_COMPLIANCE.md), [pruebas](TEST_RESULTS.md), [datos](DATA_MIGRATION_REPORT.md), [reversión](ROLLBACK_REPORT.md) y [pendientes](PENDING_ISSUES.md).

## Cómo probar

Abrir [mapa local](http://127.0.0.1:18741/sismos?map=leaflet), [historial](http://127.0.0.1:18741/sismos/historico), [red](http://127.0.0.1:18741/red) y [formulario](http://127.0.0.1:18741/sismos/create). Usar solo información ficticia. Los eventos SGC-LOCAL son simulaciones. Los avisos y contactos del formulario local son de prueba. Las teselas y otros recursos remotos del mapa pueden requerir conexión. No usar credenciales reales.

Si se detuvo el servidor, con MariaDB de XAMPP iniciado, abrir una consola en el directorio independiente y ejecutar

~~~powershell
Set-Location 'C:\Users\Usuario01\AppData\Local\Temp\SIGRA-Azyron-v1'
php tools/azyron-local.php
~~~

El lanzador comprueba la estructura, invoca la sincronización inicial y mantiene el servidor en loopback y la consulta periódica de Spark. Mantener la terminal abierta. No arrancar otra instancia sobre el mismo puerto. Para verificar sin servir, usar php tools/azyron-local.php --check.

1. Comparar marcadores y detalle con el historial, probar filtros y repetir con pantalla estrecha.
2. Enviar un reporte ficticio con consentimiento. Comprobar redirección y que el reenvío del mismo formulario se rechaza.
3. Revisar la red y el listado de alertas con el entorno de prueba. No introducir tokens FCM. Los resultados de pruebas previas pueden figurar como dispositivos inactivos.
4. Comprobar que consultar sismos/sync no inicia otra ingesta. La cadencia efectiva depende del TTL y de que siga activo el proceso programado.

## Alcance

El árbol original conserva sus cambios sin confirmar. El árbol independiente incorpora documentos de diseño y conserva fuera del espacio activo las clases desplazadas en legacy/. El script del usuario tools/separate-mobile.sh se copió sin modificarlo y se excluyó del conjunto de cambios propio. No se copió el .env original.

El código activo incluye modelos de las ocho tablas, despacho HTTP, permisos, ciclos de operaciones, coordinación de ingesta y mantenimiento, equivalencia de identificadores, auditor y pruebas. Los adaptadores originales de proveedores siguen presentes. La configuración local selecciona una fuente sintética y desactiva FCM. Los módulos compartidos aún requieren revisión de responsabilidades. La rama no debe usarse directamente como paquete de despliegue.

## Reproducción en otra copia local

Se necesitan PHP 8.2 o superior con extensiones del proyecto, dependencias de composer.lock, MariaDB local, Node y Chrome para el navegador. En este equipo se reutilizó vendor del proyecto sin copiar secretos. Para reinstalar paquetes de pruebas ejecutar npm ci --prefix tools y node tools/azyron-assets.js. El .env sintético se genera al iniciar el lanzador si falta. Nunca reutilizar un .env desplegado. Las bases ya están creadas en este equipo. Consultar [datos](DATA_MIGRATION_REPORT.md) antes de reconstruir una copia vacía.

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

## Addendum: entorno local con fuentes públicas

El `.env` aislado del worktree ya permite probar el catálogo real en loopback: seis fuentes activas, fixture sintético desactivado, bundle CA explícito y mapa Leaflet. FCM y alertas se mantienen desactivados para evitar efectos de notificación durante la revisión. El resultado observado y las limitaciones están en [LOCAL_FUNCTIONAL_VERIFICATION.md](LOCAL_FUNCTIONAL_VERIFICATION.md). No se cambió el esquema ni se usó la BD de origen.