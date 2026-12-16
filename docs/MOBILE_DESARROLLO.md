# Integración con SIGRA Mobile

El cliente Android se desarrolla en un repositorio independiente: [JKGhost01/SIGRA_MOBILE](https://github.com/JKGhost01/SIGRA_MOBILE). Este backend mantiene el contrato de API v1 y publica rutas de catálogo y de red; no contiene ni compila el cliente Android.

## Estado observado el 16 de diciembre de 2026

- El repositorio móvil público declara Android nativo, versión fuente `1.0.0.0` y contrato v1 compatible con SIGRA 1.3.1 y posteriores. Su configuración predeterminada apunta a `https://sigra.azyrondev.com/`; las claves se suministran localmente y no se versionan.
- El endpoint de Releases de GitHub devolvió una lista vacía. La página local `/app-movil` recibió los metadatos públicos correctamente y reportó `published=false`, versión `1.0.0.0` y `apk=null`. No hay APK publicado por Releases al momento de la comprobación.
- El backend local pasó `node tests/Azyron/http.js` contra ambas familias de rutas `/api/red/*` y `/api/v1/red/*`: autenticación, registro, token de dispositivo, latido, detección, rotación, baja y denegaciones. También pasó `php tests/ApiRedContractTest.php` y `php tests/Unit/MobileReleaseTest.php`.
- La conexión se probó a nivel de contrato HTTP en el servidor local y la BD aislada. No se instaló el APK ni se ejecutó Android Studio/emulador/dispositivo contra este backend.

## Límites y publicación

La existencia del cliente y la compatibilidad de API están confirmadas; no equivale a una prueba extremo a extremo en Android ni a una publicación lista para distribución. La entrega FCM permanece desactivada en el worktree de migración; el backend admite polling. La compilación, permisos, sensores, ubicación, recepción de alertas y certificados deben verificarse en el repositorio/dispositivo Android. No subir esta rama a producción hasta probar localmente el cliente y revisar la configuración de claves y URL del entorno destino.