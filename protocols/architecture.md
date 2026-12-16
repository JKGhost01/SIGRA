---
protocol: architecture
version: 2.0.0
standard: AZYRON Development Standard v2.0
project: TEMPLATE
status: baseline-for-review
---
# Arquitectura MVC centralizada

**Aplicación:** leer junto con INDEX.md y los protocolos que determine la matriz. Las reglas heredadas de v1.1 siguen siendo obligatorias. Personalizar datos específicos con aprobación humana; no inventar valores faltantes.

## Regla arquitectónica
Este documento establece reglas obligatorias, no sugerencias. El agente debe inspeccionar el proyecto antes de modificarlo, respetar las decisiones aprobadas y detenerse ante contradicciones, requisitos faltantes o cambios arquitectónicos no autorizados. No debe inventar entidades, columnas, relaciones, permisos ni reglas de negocio. Debe informar desviaciones existentes sin corregirlas destructivamente por iniciativa propia.

La base de datos determina la estructura MVC. La arquitectura es una variante de MVC orientada a entidades, con puntos de entrada, validación y procesamiento dentro de los directorios Views. No sustituirla por MVC convencional, HMVC, repositorios o servicios adicionales sin aprobación. La arquitectura objetivo es MVC centralizada, sin módulos funcionales paralelos; esta regla aplica a todos los proyectos, nuevos y existentes.

## Correspondencia
Para N tablas funcionales aprobadas deben existir N modelos, N controladores y N directorios principales de vistas. Incluye tablas intermedias. Las tablas internas del framework (por ejemplo, historial de migraciones) se inventariarán aparte; su exclusión requiere aprobación explícita. Las clases base, helpers, filtros y plantillas comunes son infraestructura, no módulos de entidad.

| Tabla | Modelo | Controlador | Vista |
|---|---|---|---|
| users | Models/Users.php | Controllers/Users.php | Views/users/ |
| customer_reservations | Models/CustomerReservations.php | Controllers/CustomerReservations.php | Views/customer_reservations/ |

Usar PascalCase en clases y archivos PHP de modelos y controladores; snake_case en directorios de entidad. Mantener namespaces diferenciados. No crear subdirectorios por tabla en Models.

## Modelos
Un archivo por tabla. El modelo define su tabla, PK, campos permitidos, consultas parametrizadas, acceso y persistencia de sus datos. La conexión y credenciales son compartidas y configuradas fuera del código fuente. El modelo no genera HTML, no recibe directamente solicitudes HTTP, no redirecciona y no escribe sobre tablas ajenas. Las consultas relacionales pueden leer datos relacionados cuando esté justificado; las escrituras se delegan al modelo propietario.

## Controladores
Un controlador por modelo, con cinco métodos públicos de operación: `list`, `create`, `delete`, `edit`, `view`. Su responsabilidad exclusiva es direccionar al `index.php` correspondiente y transmitir parámetros de ruta y contexto de solicitud. No contiene SQL, lógica de negocio, persistencia, renderizado de formularios ni decisiones de autorización específicas de la operación.

Ejemplo conceptual: `Reservations::edit($id)` delega a `Views/reservations/edit/index.php`. El mecanismo de ejecución debe permitir devolver una respuesta HTTP real; no ejecutar escrituras como efecto secundario de un renderizador HTML. En CI4 utilizar un mecanismo de despacho interno aprobado que ejecute el punto de entrada y propague su respuesta, manteniendo el controlador como simple direccionador.

## Vistas y ciclo por operación
```text
app/
  Models/
    Reservations.php
  Controllers/
    Reservations.php
  Views/
    reservations/
      list/
        index.php
        deny.php
        form.php
        validator.php
        procesor.php
      create/  (los mismos cinco archivos)
      delete/  (los mismos cinco archivos)
      edit/    (los mismos cinco archivos)
      view/    (los mismos cinco archivos)
```

Cada operación tendrá físicamente los cinco archivos. Conservar literalmente `procesor.php` (una sola s). No sustituirlo por `processor.php`. Los archivos compartidos pueden reutilizarse, pero no reemplazar la estructura obligatoria.

### 7.1 index.php — Aduana

Único punto de entrada de la operación. Identifica al usuario, comprueba sesión, permiso, alcance de sucursal y acceso al registro. Obtiene datos mediante modelos y prepara el contexto de presentación. No contiene HTML propio. En solicitudes de lectura autorizadas carga `form.php`; en solicitudes de procesamiento autorizadas delega a `validator.php`; ante falta de permisos termina la ejecución con `deny.php`. No cargar datos sensibles antes de verificar autorización.

### 7.2 deny.php — Rechazo

Presenta un mensaje seguro y contextualizado. Puede delegar a una plantilla común. Debe terminar el flujo sin ejecutar el procesador. Usar HTTP 403 para usuarios autenticados sin permiso, y el mecanismo de autenticación apropiado (401 o redirección al login) para usuarios no autenticados. No revelar detalles internos ni existencia de registros cuando hacerlo sea inseguro.

### 7.3 form.php — Presentación

Único responsable de la interfaz visual de la operación. Recibe datos preparados, escapa la salida según contexto y presenta errores y mensajes. No consulta la BD, no modifica datos y no decide autorización. Puede ocultar acciones según permisos ya calculados, sin sustituir controles del servidor.

- list: listado, filtros, paginación.
- create: formulario de creación.
- delete: confirmación de eliminación, anulación o desactivación.
- edit: formulario de edición.
- view: detalle de un registro.

### 7.4 validator.php — Segunda barrera

Se ejecuta en el servidor para solicitudes de procesamiento. Revalida sesión, permisos vigentes, acceso al registro, alcance de sucursal, método HTTP, CSRF cuando corresponda, formato de IDs, tipos, campos permitidos y reglas preliminares de negocio. Rechaza campos inesperados o los excluye mediante una lista explícita. Entrega al procesador únicamente datos validados y normalizados. Si falla autorización, usar deny; si fallan datos, devolver errores al formulario o una respuesta de validación apropiada. No realiza escrituras.

### 7.5 procesor.php — Ejecución

Recibe exclusivamente datos y contexto autorizados por validator. Coordina los modelos propietarios, inicia transacciones cuando corresponda, revalida restricciones sensibles a concurrencia dentro de la transacción, confirma o revierte los cambios y devuelve el resultado HTTP. No ejecuta SQL directo ni genera HTML. No puede invocarse desde el navegador ni aceptar directamente datos crudos de POST. Después de una escritura exitosa, usar redirección segura (por ejemplo, 303) para evitar reenvíos accidentales.

En list y view los cinco archivos siguen siendo obligatorios; validator y procesor podrán gestionar consultas de lectura o permanecer como puntos internos no utilizados, sin rutas públicas ni escrituras ficticias.

## Reutilización y reglas MVC-029 a MVC-034
Centralizar conexión, generación de IDs, autenticación, autorización, plantillas deny, escape y utilidades comunes. Los componentes compartidos no pueden saltarse las cinco responsabilidades ni convertirse en controladores de negocio encubiertos. Si una regla de negocio se usa desde varias operaciones, reutilizar una función interna aprobada para impedir inconsistencias.

### Consolidación MVC centralizada (v1.1)

- **MVC-029:** utilizar una única arquitectura MVC centralizada en `app/Models`, `app/Controllers` y `app/Views`. No utilizar HMVC ni `app/Modules` como arquitectura funcional.
- **MVC-030:** prohibir arquitecturas paralelas, incluso si se renombran como Services, Features, Domains, Shared u otros directorios. En proyectos existentes, inventariar y trasladar progresivamente sus responsabilidades; eliminar las dependencias heredadas solo tras verificar equivalencia funcional.
- **MVC-031:** cada archivo obligatorio debe cumplir su responsabilidad real. `index.php` controla el acceso y despacho; `form.php` contiene la interfaz propia de la operación; `validator.php` valida; `procesor.php` coordina el negocio y la persistencia mediante modelos; `deny.php` rechaza accesos. No crear envoltorios vacíos que deleguen íntegramente su responsabilidad a una arquitectura paralela. Se mantienen las excepciones explícitas para operaciones de solo lectura, denegadas y plantillas compartidas.
- **MVC-032:** permitir Helpers, Libraries, Filters, Commands, Config, Database, Language y demás infraestructura justificada del framework. Se permiten algoritmos especializados, clientes API, adaptadores de notificaciones, seguridad y componentes visuales reutilizables. No deben constituir módulos independientes ni asumir la responsabilidad completa de una entidad. Los algoritmos compartidos pueden invocarse desde las operaciones correspondientes; las consultas y escrituras de negocio se realizan mediante los modelos propietarios. No duplicar código por cumplir formalmente el inventario.
- **MVC-033:** centralizar las rutas de aplicación en `app/Config/Routes.php` (o configuración principal equivalente del framework). No importar rutas de módulos funcionales. Conservar métodos HTTP, filtros, autenticación, URLs y contratos existentes durante migraciones. Los comandos CLI e integraciones deben utilizar los mismos controles de autorización, validación y procesamiento aplicables, mediante despacho interno protegido; no simular solicitudes HTTP ni omitir controles.
- **MVC-034:** exigir auditoría estructural y semántica. El recuento de archivos no demuestra cumplimiento. Revisar responsabilidades, dependencias activas, rutas, consultas, escrituras y flujos de autorización; documentar excepciones y pruebas pendientes. No aprobar una arquitectura con dependencias funcionales hacia módulos heredados.

## Comprobación de aceptación
- Elaborar mapa tabla → modelo → controlador → vistas → permisos y rutas.
- Asegurar que form contiene la presentación propia (HTML o serialización de respuesta API, según el contrato); puede utilizar componentes compartidos, no reenviar toda la responsabilidad a una vista antigua.
- Toda persistencia de negocio debe llegar a modelos propietarios; los procesadores coordinan el flujo y las transacciones. Infraestructura CLI, páginas generales e idioma no son entidades; documentar sus excepciones sin inventar tablas.
- Revisar el grafo de dependencias, incluyendo llamadas indirectas, y no solo namespaces.
- Consultar auditing.md, security.md y testing.md antes de declarar terminada una implementación.
