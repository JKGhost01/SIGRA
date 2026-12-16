# SIGRA · Acceso y ciclo de ejecución propuestos

## Controles observados

- app/Config/Routes.php, app/Config/Routing.php y Modules/*/Http/Routes.php definen rutas explícitas con autoRoute desactivado. Catálogo web, páginas, salud, configuración y estadísticas públicas no equivalen a acceso a filas privadas. DenyEventWrites protege las rutas edit/delete de sismos. No consta un directorio de usuarios, roles, sucursales ni concesiones CRUD en el esquema revisado.
- app/Shared/Http/ApiAuthentication.php valida el Bearer contra Sigra.apiToken en api/sismos y api/v1/sismos. Para api/red y api/v1/red usa Red.appKey, primero X-SIGRA-KEY y en su ausencia Bearer. Compara mediante hash_equals. Fallo con 401. La clave esperada vacía admite peticiones fuera de producción y las rechaza en producción. No considerar ese modo de desarrollo autenticación. Probar con claves locales explícitas y exigir denegación ante falta de credencial configurada en el destino. Revisar esta diferencia antes de habilitar clientes locales.
- En red son públicos config, red y health. Alertas exige clave de aplicación y admite omitir X-Device-Token. Si se suministra debe ser válido y limita el radio. Registro requiere clave de aplicación. SensorNetworkService::registrarDispositivo exige el token vigente para UUID conocido, genera nuevo token aleatorio de 32 bytes y conserva hash SHA-256. Estado, detección y desactivación exigen clave y X-Device-Token. El UUID no acredita propiedad. Ver SensorNetworkController API y SensorNetworkService::autenticar.
- En sismos/create se aplican csrf y reportguard. El filtro CSRF global está comentado. CitizenReportGuard limita POST a 8192 bytes, aplica no-store y comprueba ReportFormGuard, con campo trampa, desafío de uso único en sesión, tiempo mínimo configurado y vencimiento a una hora. Conservar HMAC, límites por informante y red, consentimiento y versión de política. La sesión del formulario no acredita una identidad administrativa.
- Los comandos Spark dependen del acceso operativo al servidor. CancelAlert recibe UUID y motivo. No se observó autorización nominal por operador. No atribuir trazabilidad personal a la clave de aplicación o a una ejecución CLI. Los proveedores de datos y FCM no poseen credenciales CRUD.

## Matriz de política para ratificación

Son 40 identificadores propuestos, sin crear tablas, roles, usuarios ni credenciales. Asociar cada ruta, comando y paso interno existente a permisos literales fijos en la autorización común del servidor. Evaluar el canal y las comprobaciones existentes de la fila tanto en index como en validator. Una petición no puede elegir el permiso ni el canal. Sin coincidencia exacta, denegar. No hay herencia entre permisos. Una operación restringida a un proceso no se habilita por conocer la clave HTTP. Una concesión adicional requerirá aprobación, no se simula un sistema de roles.

Permitida limita la salida a la proyección web pública. Restringida requiere el flujo indicado y sus controles. Denegada cierra el CRUD independiente. Una lectura técnica de integridad dentro de una escritura no habilita un listado o detalle. Las únicas bajas restringidas son purgas existentes por retención, sin ruta interactiva. Sin política comprobable no se elimina nada.

|Permiso|Clasificación|Alcance máximo|
|---|---|---|
|seismic_events.list|Permitida|Catálogo web público y filtrado. API solo con clave de catálogo.|
|seismic_events.create|Restringida|Ingesta validada de fuentes configuradas.|
|seismic_events.delete|Restringida|Solo mantenimiento por retención, nunca edición web.|
|seismic_events.edit|Restringida|Correcciones, alias y agregados dentro de sincronización o conciliación.|
|seismic_events.view|Permitida|Detalle público filtrado y resolución de alias. API con clave.|
|citizen_reports.list|Restringida|Solo conciliación y límites internos, sin exportar evidencia.|
|citizen_reports.create|Restringida|Formulario público válido con consentimiento, sesión y controles de envío.|
|citizen_reports.delete|Restringida|Exclusivamente purga por retención vigente.|
|citizen_reports.edit|Restringida|Solo conciliación, expiración o reasignación de evento. Preservar evidencia.|
|citizen_reports.view|Denegada|Sin consulta individual pública ni administrativa acreditada.|
|red_devices.list|Restringida|Estadísticas agregadas y selección interna de candidatos, sin exposición de filas.|
|red_devices.create|Restringida|Registro con clave de red. Si el UUID existe exigir también token actual y permiso edit.|
|red_devices.delete|Restringida|Solo limpieza de inactivos elegibles sin referencias.|
|red_devices.edit|Restringida|Estado, renovación o desactivación del propio dispositivo. Actualizaciones técnicas acotadas al flujo autorizado.|
|red_devices.view|Restringida|Solo resolución interna del dispositivo autenticado, sin devolver secretos.|
|red_detections.list|Restringida|Ventana de fusión y agregados internos.|
|red_detections.create|Restringida|Clave de red y token válido del dispositivo emisor.|
|red_detections.delete|Restringida|Solo vencimiento conforme a retención.|
|red_detections.edit|Restringida|Asignar alerta dentro de fusión, sin alterar mediciones.|
|red_detections.view|Denegada|Sin ruta de detalle individual.|
|red_alerts.list|Restringida|Alertas activas por canal y alcance, clave de red para API de red. Agregados públicos sin datos privados.|
|red_alerts.create|Restringida|Solo fusión o evento oficial conforme a política vigente.|
|red_alerts.delete|Restringida|Exclusivamente expiradas tras retención y comprobación de dependientes.|
|red_alerts.edit|Restringida|Actualización controlada por fusión o cancelación por consola con motivo y decisión.|
|red_alerts.view|Restringida|Consulta interna para fusión, entrega y cancelación por UUID.|
|red_alert_deliveries.list|Restringida|Solo coordinación interna de entrega y mantenimiento.|
|red_alert_deliveries.create|Restringida|Una fila por par alerta y dispositivo elegible.|
|red_alert_deliveries.delete|Restringida|Solo mantenimiento por retención, sin borrar para reintentar.|
|red_alert_deliveries.edit|Restringida|Solo resultado de envío atribuible a la entrega. Nunca por GET.|
|red_alert_deliveries.view|Restringida|Comprobación interna del par para evitar duplicados.|
|sigra_ingestion_batches.list|Denegada|Sin listado operativo autorizado.|
|sigra_ingestion_batches.create|Restringida|Solo registrar resultado de ingesta con su correlación.|
|sigra_ingestion_batches.delete|Denegada|Historial inmutable.|
|sigra_ingestion_batches.edit|Denegada|Sin reescritura de lotes.|
|sigra_ingestion_batches.view|Denegada|Sin acceso individual habilitado.|
|sigra_alert_decisions.list|Denegada|Sin listado operativo autorizado.|
|sigra_alert_decisions.create|Restringida|Solo anexar decisión con candidato, versión, evidencia y motivo.|
|sigra_alert_decisions.delete|Denegada|Evidencia inmutable.|
|sigra_alert_decisions.edit|Denegada|Registrar nueva decisión en vez de sustituir evidencia.|
|sigra_alert_decisions.view|Denegada|Sin acceso individual habilitado.|

Total de 2 permitidas, 28 restringidas y 10 denegadas. Las rutas públicas actuales prevalecen como límite. No crear endpoints por el mero hecho de existir directorios. Cada tabla tiene modelo y controlador homónimos en sus respectivos namespaces según TARGET_ARCHITECTURE.md y cinco operaciones físicas, incluidas las denegadas.

## Ciclo obligatorio propuesto

1. **Entrada.** HTTP entra exclusivamente por ruta fija, filtros y controlador de cinco métodos. El despacho interno aprobado deberá resolver archivos desde un mapa fijo privado y propagar la respuesta real. El directorio público excluye app. No aceptar rutas de archivo, nombres de métodos, canal, propietario o decisión de acceso desde el cliente.
2. **index.php.** Identificar canal y operación, comprobar contexto, sesión o credencial aplicable y alcance. Buscar solo los datos mínimos para verificar propiedad antes de cargar evidencia. Ante fallo terminar en deny.php con respuesta segura, 401 o 403 según corresponda. GET autorizado carga form.php o la representación API compatible. No escribe datos de negocio. En list/view mantener validator.php y procesor.php internos sin operaciones ficticias.
3. **validator.php.** Para escrituras repetir método, credencial vigente, permiso, objeto y alcance, además de validar formato, campos permitidos, límites, estado y reglas de negocio. En formularios comprobar que los filtros CSRF y desafío se superaron en esta misma petición mediante contexto interno ligado a ella. No consumir dos veces un desafío ya invalidado ni aceptar una bandera POST de verificación. Si no se puede acreditar el control, denegar. Datos incorrectos vuelven al formulario o error API sin escribir.
4. **procesor.php.** Solo contexto y valores normalizados. Bloquear y releer estado sensible, comprobar cada permiso dependiente antes de modificar otra entidad, coordinar exclusivamente modelos propietarios en una misma transacción y revertir todo ante fallo. Sin SQL, HTML, POST crudo ni acceso directo. Respuesta 303 tras formulario exitoso y códigos y JSON originales en API. Los fallos de entrega externa posteriores al commit se registran sin repetir la alerta.
5. **Ejemplo de composición.** Una detección autorizada permite evaluar la fusión. No concede permiso directo para crear alertas. El servidor obtiene candidatos y revalida umbrales, estado y dispositivo. Para cada escritura dependiente ejecuta su index, validator y procesor en el contexto interno específico, sin commit independiente. Solo tras confirmar alerta, asociación y decisión se habilita la entrega. Una cancelación requiere comando, UUID válido, motivo, alerta activa y decisión anexa. Prohibir cancelación por registro de sensor o llamada de proveedor.
6. **Integraciones.** Ingesta empieza en el comando autorizado y descarga solo desde adaptadores configurados. Tratar cada respuesta como dato no confiable. Normalizar procedencia, coordenadas, fechas, claves y duplicados antes del ciclo de creación o edición. La respuesta externa nunca invoca un procesador. FCM sale después del commit mediante el flujo de entregas. Verificar destinatario, canal, estado y par único antes de enviar y actualizar mediante el ciclo de edición. No garantizar entrega exactamente una vez ante respuesta perdida.
7. **CLI.** Solo desde Spark en proceso CLI real y comando permitido por el servidor. Comprobar ambos en index y validator. Un parámetro, cabecera o --force no concede permisos. sigra:sync se limita a ingesta, conciliación y efectos autorizados. red:limpiar y sigra:db-optimize se limitan a mantenimiento con comprobación de retención y dependencias. sigra:alert-cancel solo cancela y anexa decisión. red:estado solo lectura. Devolver salida y código de consola sin inventar una sesión HTTP. No exponer comandos de reset mediante CRUD ni ejecutarlos en la conversión. El acceso al sistema operativo sigue siendo condición necesaria.
8. **Pendiente de compatibilidad.** GET sismos/sync actualmente llama catalogRefresh. Conservar el contrato de lectura y probar una ejecución independiente de sigra:sync antes de retirar ese efecto. Sin programador disponible no se ha demostrado paridad para hosting sin cron. Bloquear ese corte. No introducir una ruta pública de sincronización privilegiada.

## Pruebas exigidas antes de habilitar

Por cada fila ejecutar el caso autorizado cuando exista, canal incorrecto, intento directo y revocación entre controles. Verificar cero escrituras ante fallo. Probar token ajeno, re-registro, clave vacía, desafío repetido, CSRF, campo adicional, cancelación concurrente, fallo de segundo modelo y reintento de notificación. Confirmar que GET no muta datos y que las denegaciones no revelan registros. Ninguna de estas garantías futuras se considera ya implementada.
