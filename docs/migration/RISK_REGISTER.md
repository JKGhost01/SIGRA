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
