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
