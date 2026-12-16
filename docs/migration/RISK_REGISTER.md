# Registro de riesgos de transición

Estimación cualitativa previa a ensayos. P indica probabilidad e I impacto. A significa alto y M medio. Son escenarios de migración, no incidentes confirmados. Toda diferencia sin explicar bloquea el grupo afectado.

|ID|P/I|Escenario y señal de alarma|Prevención y recuperación|
|---|---|---|---|
|01|A/A|Esquema instalado distinto del consolidado. Faltan filas o aparecen columnas antiguas.|Inventariar DDL e historial. No ejecutar SigraDbReset ni down. Restaurar clon y corregir correspondencias.|
|02|A/A|Una conversión int de la nueva clave rompe detecciones, entregas o enlaces.|Verificar tipos de extremo a extremo, incluidos JSON y clientes antiguos. Revertir grupo con mapa inverso.|
|03|M/A|Colisión de clave generada o confusión con un duplicado de negocio.|Forzar ambos errores. Reintentar solo PK generada. Revertir transacción si se agota el límite.|
|04|A/A|Alias cíclico, referencia huérfana o conteo ciudadano distinto.|Comprobar seis enlaces y comparar agregados. Conservar anomalías para decisión humana, restaurar lote íntegro.|
|05|M/A|Una FK impide la limpieza o una cascada elimina historia.|Simular expiración y baja de dispositivo. Detener purgas locales y retirar cambio en el clon.|
|06|M/A|El sondeo GET escribe o desaparece la actualización sin cron.|Medir frescura y escrituras por petición. Validar disparador alterno antes de sustituir el flujo. Reponer coordinación previa en local.|
|07|M/A|Cambio de procedencia, coordenadas USGS invertidas dos veces o publicación de SGI histórico.|Comparar metadatos, marcador lat-lon-v2, filtros y mapa por proveedor. Recuperar instantánea sin repetir reparación.|
|08|M/A|FCM duplicado, cancelación incompleta o alerta sin decisión asociada.|Simular fallos antes y después de confirmar. Conciliar UUID, evidencia y entregas antes de reactivar. Los envíos reales son irreversibles.|
|09|M/A|Pérdida de consentimiento o filtración de ubicación, HMAC o token en copias y logs.|Restringir y anonimizar datos. Revisar respuestas, trazas y retención. Aislar artefactos afectados y detener ensayo.|
|10|A/A|Prueba local con clave vacía oculta una regresión de acceso.|Configurar credenciales ficticias explícitas. Contrastar denegación y propiedad en ambas versiones. Deshabilitar recorrido nuevo al fallar.|
|11|M/A|Sesiones, CSRF o raíz pública incompatibles con móviles o formularios.|Probar cabeceras, cookies y accesos directos en servidor local. Recuperar filtros y rutas compatibles.|
|12|M/M|Caché del navegador o service worker sirve formatos incompatibles.|Probar actualización con caché vieja, modo offline e idiomas. Restaurar conjunto coherente de recursos y versión.|
|13|M/A|Nuevos índices, bloqueos o collation alteran latencia, unicidad y orden.|Comparar EXPLAIN, tiempos y concurrencia con carga equivalente. Volver al esquema anterior si excede límites acordados.|
|14|M/A|Restaurar respaldo pierde escrituras posteriores o repite entregas.|Ensayar captura e inversión del delta, incluidos borrados. Mantener escritores detenidos si la conciliación falla.|
|15|M/M|Retirar compatibilidad rompe comandos, instaladores, pruebas o integraciones externas.|Rastrear consumidores, probar scripts en aislamiento y obtener aceptación móvil antes de retirar clases. Reponer versión compatible.|

Para cerrar cada riesgo registrar responsable, revisión ensayada, evidencia antes y después, resultado de reversión y aceptación humana. Ninguno se declara cerrado en esta fase.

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

## Riesgos residuales y controles v1.1

| Riesgo | Estado | Control o pendiente |
|---|---|---|
| Regresion por retirar el arbol modular | Mitigado localmente | Prueba HTTP, mapa/API equivalentes y auditor que rechaza namespaces y directorios heredados. |
| Perdida de evidencia/alertas/ingesta | Mitigado en pruebas, no migrado desde origen | MER/DDL conservados; roundtrip sintetico, decisiones y cancelacion verificados; no ejecutar origen. |
| Fallo de autorizacion interna | Mitigado para flujos cubiertos | Denegar por defecto; operacion y flujo confiable pasan por `AzyronAccess`, `validator.php` y `azyronPersist`; GET solo lectura. |
| Notificaciones reales durante pruebas | Mitigado | FCM desactivado y fixtures locales. |
| Diferencias con motor de produccion | Abierto | Motor productivo desconocido; comparar solo tras aprobacion y sin usar sus credenciales en esta fase. |
| Compatibilidad del APK publicado | Abierto | Contratos HTTP comparados; prueba con cliente Android real pendiente. |
| Reversion de codigo local | Mitigado | Commit local en la rama independiente; conservar branch piloto y base de origen sin tocar. Sin despliegue ni push. |

Correccion de estado: la implementacion v1.1 esta en el arbol de trabajo local sin commit. El checkpoint reversible es `a7ad312`; no se hizo push.
