# Verificación funcional local de SIGRA

Fecha: 16 de diciembre de 2026. Rama: `migration/azyron-mvc-v1`. Entorno: copia aislada en `%TEMP%\SIGRA-Azyron-v1`; base de pruebas `sigra_azyron_test`. No se accedió a la BD original ni a producción.

## Hallazgo y corrección local

La copia local tenía `SIGRA_LOCAL_FIXTURE=true` y las seis fuentes (`quakes.sgcEnabled`, `globalEnabled`, `emscEnabled`, `geonetEnabled`, `geofonEnabled`, `ingvEnabled`) en `false`. El mapa mostraba únicamente eventos de prueba y no se hacía consulta real a los catálogos. La configuración local ahora usa fixture `false` y habilita las seis fuentes.

Las primeras consultas reales alcanzaron los proveedores, pero PHP no tenía `curl.cainfo` ni `openssl.cafile`; los seis transportes fallaron verificando TLS (`unable to get local issuer certificate`). No se deshabilitó la verificación de certificados. Se añadió `Quakes::$caBundle` opcional, leído desde `quakes.caBundle`, y el transporte pasa esa ruta a Guzzle como `verify`; el valor predeterminado sigue siendo `true`. En el `.env` ignorado local se configuró el bundle de certificados presente en esta instalación de Git.

La instalación local carece del paquete Cesium configurado por defecto. En el `.env` local se seleccionó Leaflet, cuyo bundle sí está presente en `public/assets/azyron/leaflet/leaflet.js`. El entorno local mantiene `red.fcmEnabled=false` y `red.alertingEnabled=false`; no se enviaron push, alertas ni notificaciones. Estas dos opciones son locales y no alteran la configuración versionada.

## Evidencia observada

- `php spark sigra:sync` con la nueva configuración final: salida 0; SGC 560, USGS 280, EMSC 925, GeoNet 24, GEOFON 39 e INGV 12. El segundo pase guardó 1 cambio por deduplicación/actualización del catálogo.
- Primer pase con fuentes habilitadas: SGC 562, USGS 280, EMSC 926, GeoNet 24, GEOFON 39 e INGV 12; 1.571 filas nuevas o actualizadas. La ejecución posterior confirma que el transporte TLS ya funciona sin un parámetro PHP especial.
- `GET /api/health`: estado `ok`.
- `GET /sismos`: HTTP 200; configuración HTML reporta motor Leaflet y 1.573 eventos iniciales al momento de la comprobación.
- `GET /assets/azyron/leaflet/leaflet.js`: HTTP 200.
- `GET /api/sismos/recent` con el token local: 300 eventos recientes; incluye SGC, USGS, EMSC y GeoNet en esa ventana/página.
- `GET /sismos/sync`: HTTP 200, sin errores; informa los conteos de las seis fuentes y la última sincronización satisfactoria.
- Auditor `php spark architecture:audit`: salida 0; 8 entidades, 122 columnas, 46 índices, 6 FK, 14 CHECK y 40 permisos.
- `tests/Unit/FeedTransportTest.php`, `ProviderHeadersTest.php` y `ProviderNormalizationTest.php`: salida 0.

## Reproducir en este entorno

Con MariaDB local iniciado y desde la raíz del worktree:

```powershell
php spark sigra:sync
php -S 127.0.0.1:18741 -t public
```

Abrir `http://127.0.0.1:18741/sismos`. Para la API local se conserva el token existente en `.env`. El `.env` anterior se respaldó en `writable/cache/sigra-env-before-live-feed.bak`; no se versiona. El servidor ya quedó ejecutándose en loopback para pruebas manuales.

## Límites

La comprobación real cubrió ingesta de catálogos públicos, persistencia aislada, salud, página del mapa, API y asset Leaflet. No valida teselas externas en el navegador, globo Cesium, sensores/dispositivos móviles, proveedor FCM ni entrega real. El flujo de alertas se dejó desactivado para esta prueba; la generación/entrega de alertas sigue cubierta solo por las pruebas sintéticas previamente documentadas. El registro sintético `SGC-LOCAL-TEST` preexistente se conservó en la base aislada y puede aparecer junto a los datos del catálogo.
## Comprobación del mapa en navegador

Una sesión headless de Chromium cargó `/sismos` contra el servidor local: HTTP 200, contenedor Leaflet presente, 20 filas iniciales en la lista y 1.573 geometrías SVG de eventos renderizadas en el overlay del mapa. No aparecieron excepciones JavaScript. El navegador bloqueó intencionalmente solicitudes a dominios externos durante esta comprobación, por lo que no se declara verificada la descarga de teselas OpenStreetMap ni de fuentes tipográficas remotas.
## Integración móvil

El cliente Android existe en un repositorio independiente [JKGhost01/SIGRA_MOBILE](https://github.com/JKGhost01/SIGRA_MOBILE), declara contrato v1 y apunta por defecto a `https://sigra.azyrondev.com/`. Consulté su metadata y README; la API de GitHub devolvió `[]` para Releases. La página local `/app-movil` respondió HTTP 200 y mostró versión de fuente `1.0.0.0`, `published=false`, sin URL APK.

`node tests/Azyron/http.js` pasó contra el backend local. Cubrió ambas rutas `/api/red/*` y `/api/v1/red/*`, autenticación de clave/token, registro, latido, validación de detección, detección idempotente, renovación de token, baja y respuestas denegadas. También pasaron `php tests/ApiRedContractTest.php` y `php tests/Unit/MobileReleaseTest.php`. `red.alertingEnabled=false` y `red.fcmEnabled=false` se mantuvieron en el `.env` local durante la prueba.

Esto demuestra compatibilidad del backend HTTP con el contrato móvil, no la conexión real de un APK. No se compiló/instaló la app ni se usaron sensores, ubicación real, FCM, claves de despliegue o el endpoint de producción. Para publicar faltan la prueba del cliente en emulador/dispositivo y revisión humana del entorno y sus claves.