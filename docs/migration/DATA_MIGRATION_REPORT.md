# Datos y equivalencias

Se comprobó que no existían los dos esquemas de ensayo antes de crearlos en 127.0.0.1, puerto 3306, MariaDB 10.4.32. No se conectó el prototipo a la base original. No hay información confirmada del motor de producción.

|Propiedad|sigra_source_test|sigra_azyron_test|
|---|---:|---:|
|Tablas funcionales|8|8|
|Columnas funcionales|107|122|
|Índices funcionales|38|46|
|PK|8|8|
|FK|0|6|
|CHECK|0|14|
|AUTO_INCREMENT funcionales|6|0|

Origen reconstruido con las seis migraciones de CI4 mediante tests/Integration/MigrateTestDatabase.php. La tabla migrations es exclusiva del origen y está excluida de ese recuento. El destino recibió exclusivamente [TARGET_SCHEMA.sql](TARGET_SCHEMA.sql) y no requiere cambios de MER. La configuración normal de la rama deshabilita las migraciones históricas. Para reproducir la instalación en dos esquemas vacíos, usar el [ejecutor de integración](../PRUEBAS_WEB.md#integración-con-mariadb-aislada). El ejecutor asigna SIGRA_TEST_DATABASE por proceso y comprueba las dos bases antes de crear tablas. Las bases existentes quedan fuera del ensayo.

La identificación usa random_bytes y 13 dígitos hexadecimales en mayúsculas. Máximo tres intentos por duplicado de PRIMARY. Las referencias se resuelven por external_id, batch_id o legacy_id en su propia entidad. La API mantiene id de evento, id de dispositivo, detection_id, db_id de alerta, UUID y claves de proveedores. La red trabaja con números de compatibilidad y las FK físicas usan las nuevas cadenas.

Se reserva legacy_id con un archivo por tabla en writable/legacy-sequences, bloqueo exclusivo, verificación de longitud, máximo entre la última reserva y los valores persistidos, escritura de tamaño fijo, vaciado y fsync. Los abortos pueden dejar huecos. Se rechaza exceder el entero seguro de JavaScript. Se comprobó una serie de seis procesos y reinicio. Los archivos no forman parte de Git. Respaldarlos y restaurarlos junto con la BD antes de reanudar escritores. No compartir esta implementación entre varios hosts sin verificación adicional.

El ensayo tests/Azyron/roundtrip.php usa una conexión con transacción sobre los dos esquemas locales. Crea nueve filas sintéticas con alias, reporte confirmado, consentimiento, dispositivos, detección, alerta, entrega, decisión y lote. Traduce las seis referencias, recupera la identidad anterior y compara todos los campos y tipos. Restaura las filas sintéticas de origen desde la imagen inversa y revierte la transacción. La prueba no mueve registros reales ni equivale a un conversor masivo. Los contadores de MySQL del origen de prueba pueden avanzar pese al rollback. La prueba de contratos utilizó un evento sintético común y las pruebas HTTP dejan únicamente datos de demostración en el destino.

## Migracion de datos v1.1

No se copio ni altero informacion de `sigra_source_test` o de produccion. La comprobacion y carga funcional se limitaron a `sigra_azyron_test` con eventos y dispositivos sinteticos; el roundtrip confirma restauracion de las filas de prueba. Los identificadores externos permanecen en sus columnas/contratos existentes, los `id` internos del MER aprobado se generan centralmente y las referencias `legacy_id` se mantienen en la capa de compatibilidad existente. No se realizo una transformacion de IDs del origen ni una migracion de relaciones entre bases.
