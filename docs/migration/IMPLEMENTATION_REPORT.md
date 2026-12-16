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
