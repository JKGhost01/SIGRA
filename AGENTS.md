# AZYRON MVC Standard v1.1

**Protocolo obligatorio de desarrollo para agentes de programación**  
Estado: revisión v1.1 — consolidación MVC centralizada; decisiones pendientes en el anexo B.  
Stack de referencia: PHP, MySQL y CodeIgniter 4.

## 1. Mandato general

Este documento establece reglas obligatorias, no sugerencias. El agente debe inspeccionar el proyecto antes de modificarlo, respetar las decisiones aprobadas y detenerse ante contradicciones, requisitos faltantes o cambios arquitectónicos no autorizados. No debe inventar entidades, columnas, relaciones, permisos ni reglas de negocio. Debe informar desviaciones existentes sin corregirlas destructivamente por iniciativa propia.

La base de datos determina la estructura MVC. La arquitectura es una variante de MVC orientada a entidades, con puntos de entrada, validación y procesamiento dentro de los directorios Views. No sustituirla por MVC convencional, HMVC, repositorios o servicios adicionales sin aprobación. La arquitectura objetivo es MVC centralizada, sin módulos funcionales paralelos; esta regla aplica a todos los proyectos, nuevos y existentes.

## 2. Secuencia obligatoria

1. Analizar requisitos y reglas de negocio.
2. Diseñar el MER: entidades, atributos, cardinalidades, obligatoriedad y tablas intermedias.
3. Presentar el MER, diccionario de datos, restricciones, índices y reglas de eliminación para aprobación humana.
4. Crear la base de datos mediante migraciones reproducibles y verificar su estructura real antes de escribir código funcional MVC. Las migraciones son la excepción necesaria al requisito de no programar antes de crear la base de datos.
5. Crear los modelos.
6. Crear los controladores y rutas explícitas.
7. Crear las vistas y sus ciclos de ejecución.
8. Configurar permisos, integrar funcionalidades y ejecutar pruebas locales.
9. Presentar auditoría y solicitar aprobación antes de desplegar.

No avanzar de fase sin verificar la anterior. Si cambia el esquema, actualizar primero el MER y obtener aprobación; después migrar y sincronizar las capas. Nunca ejecutar migraciones destructivas en producción sin autorización y respaldo.

## 3. Base de datos

- Tablas en inglés, plural y snake_case; columnas en inglés y snake_case.
- Clave primaria `id`; claves foráneas con entidad singular y sufijo `_id`.
- Resolver relaciones N:M con tablas intermedias propias; definir restricciones UNIQUE sobre combinaciones cuando corresponda.
- Definir claves foráneas, índices, nulabilidad y acciones referenciales explícitas.
- Usar `created_at`, `updated_at` y, cuando proceda, `deleted_at`.
- Preservar el historial de operaciones. CRUD no implica eliminación física obligatoria.
- Utilizar transacciones para operaciones que afecten múltiples tablas y controles de concurrencia para restricciones dependientes del estado.

### 3.1 Identificadores

Todos los IDs de entidades, incluidas tablas intermedias, serán cadenas hexadecimales de exactamente 13 caracteres en mayúsculas (`^[0-9A-F]{13}$`). Usar `CHAR(13)` con juego de caracteres ASCII y collation binaria compatible en PK y FK. Prohibido `AUTO_INCREMENT`. Los IDs son inmutables y se generan exclusivamente en el servidor mediante un helper centralizado.

Implementación propuesta, pendiente de ratificación humana frente a `strtoupper(uniqid())`:

```php
function generateId(): string
{
    return strtoupper(substr(bin2hex(random_bytes(7)), 0, 13));
}
```

La alternativa aleatoria conserva el formato solicitado y evita depender de la hora. Ninguna opción garantiza ausencia absoluta de colisiones. La PK debe imponer unicidad; ante una colisión de la PK generada, reintentar de forma acotada y gestionar el fallo. No confundir colisiones con otras violaciones UNIQUE. Los IDs no son secretos ni sustituyen la autorización. No cambiar el generador aprobado sin permiso.

## 4. Correspondencia estructural

Para N tablas funcionales aprobadas deben existir N modelos, N controladores y N directorios principales de vistas. Incluye tablas intermedias. Las tablas internas del framework (por ejemplo, historial de migraciones) se inventariarán aparte; su exclusión requiere aprobación explícita. Las clases base, helpers, filtros y plantillas comunes son infraestructura, no módulos de entidad.

| Tabla | Modelo | Controlador | Vista |
|---|---|---|---|
| users | Models/Users.php | Controllers/Users.php | Views/users/ |
| customer_reservations | Models/CustomerReservations.php | Controllers/CustomerReservations.php | Views/customer_reservations/ |

Usar PascalCase en clases y archivos PHP de modelos y controladores; snake_case en directorios de entidad. Mantener namespaces diferenciados. No crear subdirectorios por tabla en Models.

## 5. Modelos

Un archivo por tabla. El modelo define su tabla, PK, campos permitidos, consultas parametrizadas, acceso y persistencia de sus datos. La conexión y credenciales son compartidas y configuradas fuera del código fuente. El modelo no genera HTML, no recibe directamente solicitudes HTTP, no redirecciona y no escribe sobre tablas ajenas. Las consultas relacionales pueden leer datos relacionados cuando esté justificado; las escrituras se delegan al modelo propietario.

## 6. Controladores

Un controlador por modelo, con cinco métodos públicos de operación: `list`, `create`, `delete`, `edit`, `view`. Su responsabilidad exclusiva es direccionar al `index.php` correspondiente y transmitir parámetros de ruta y contexto de solicitud. No contiene SQL, lógica de negocio, persistencia, renderizado de formularios ni decisiones de autorización específicas de la operación.

Ejemplo conceptual: `Reservations::edit($id)` delega a `Views/reservations/edit/index.php`. El mecanismo de ejecución debe permitir devolver una respuesta HTTP real; no ejecutar escrituras como efecto secundario de un renderizador HTML. En CI4 utilizar un mecanismo de despacho interno aprobado que ejecute el punto de entrada y propague su respuesta, manteniendo el controlador como simple direccionador.

## 7. Vistas y estructura obligatoria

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

## 8. Flujo HTTP y seguridad

```text
GET -> Controller -> index -> autorización -> form
                           -> rechazo -> deny
POST -> Controller -> index -> autorización -> validator
                             -> rechazo -> deny
validator -> sin permiso -> deny
          -> datos inválidos -> form / respuesta de error
          -> válido -> procesor -> modelos -> BD -> respuesta
```

- Las rutas públicas apuntan exclusivamente a controladores; desactivar autorouting inseguro y restringir métodos HTTP.
- GET no modifica datos. Las escrituras usan POST u otros métodos de escritura explícitamente aprobados.
- El document root es `public/`; Models, Controllers y Views quedan fuera del acceso directo HTTP.
- Usar filtros globales del framework para protecciones transversales (sesión, CSRF, etc.), sin eliminar las comprobaciones de autorización de index y validator.
- Verificar permisos de operación y de objeto para prevenir IDOR. No confiar en IDs de usuario, roles, sucursal ni precios enviados por el cliente.
- Usar consultas parametrizadas, escape contextual de salida, hash seguro de contraseñas, sesiones seguras, HTTPS en producción y secretos en variables de entorno.
- Registrar errores sin exponer credenciales ni datos sensibles. Evitar mostrar trazas internas en producción.
- Las operaciones sobre tablas intermedias y registros financieros deben respetar las mismas invariantes que las operaciones principales. No permitir que su CRUD independiente eluda reglas de negocio.

## 9. Permisos

Cada entidad tiene cinco permisos base: `<table>.list`, `.create`, `.delete`, `.edit`, `.view`. Ejemplo: `reservations.create`. Denegar por defecto. La existencia de un permiso no implica que deba concederse a ningún rol. Restringir operaciones sensibles, cambios de privilegios y acceso entre sucursales. Facturas emitidas, pagos y registros históricos pueden requerir anulación o inmutabilidad en lugar de modificación o eliminación física.

## 10. Reutilización

Centralizar conexión, generación de IDs, autenticación, autorización, plantillas deny, escape y utilidades comunes. Los componentes compartidos no pueden saltarse las cinco responsabilidades ni convertirse en controladores de negocio encubiertos. Si una regla de negocio se usa desde varias operaciones, reutilizar una función interna aprobada para impedir inconsistencias.

### 10.1 Consolidación MVC centralizada (v1.1)

- **MVC-029:** utilizar una única arquitectura MVC centralizada en `app/Models`, `app/Controllers` y `app/Views`. No utilizar HMVC ni `app/Modules` como arquitectura funcional.
- **MVC-030:** prohibir arquitecturas paralelas, incluso si se renombran como Services, Features, Domains, Shared u otros directorios. En proyectos existentes, inventariar y trasladar progresivamente sus responsabilidades; eliminar las dependencias heredadas solo tras verificar equivalencia funcional.
- **MVC-031:** cada archivo obligatorio debe cumplir su responsabilidad real. `index.php` controla el acceso y despacho; `form.php` contiene la interfaz propia de la operación; `validator.php` valida; `procesor.php` coordina el negocio y la persistencia mediante modelos; `deny.php` rechaza accesos. No crear envoltorios vacíos que deleguen íntegramente su responsabilidad a una arquitectura paralela. Se mantienen las excepciones explícitas para operaciones de solo lectura, denegadas y plantillas compartidas.
- **MVC-032:** permitir Helpers, Libraries, Filters, Commands, Config, Database, Language y demás infraestructura justificada del framework. Se permiten algoritmos especializados, clientes API, adaptadores de notificaciones, seguridad y componentes visuales reutilizables. No deben constituir módulos independientes ni asumir la responsabilidad completa de una entidad. Los algoritmos compartidos pueden invocarse desde las operaciones correspondientes; las consultas y escrituras de negocio se realizan mediante los modelos propietarios. No duplicar código por cumplir formalmente el inventario.
- **MVC-033:** centralizar las rutas de aplicación en `app/Config/Routes.php` (o configuración principal equivalente del framework). No importar rutas de módulos funcionales. Conservar métodos HTTP, filtros, autenticación, URLs y contratos existentes durante migraciones. Los comandos CLI e integraciones deben utilizar los mismos controles de autorización, validación y procesamiento aplicables, mediante despacho interno protegido; no simular solicitudes HTTP ni omitir controles.
- **MVC-034:** exigir auditoría estructural y semántica. El recuento de archivos no demuestra cumplimiento. Revisar responsabilidades, dependencias activas, rutas, consultas, escrituras y flujos de autorización; documentar excepciones y pruebas pendientes. No aprobar una arquitectura con dependencias funcionales hacia módulos heredados.

## 11. Auditoría obligatoria

Crear un auditor ejecutable localmente (en CI4, propuesta: `php spark architecture:audit`). Comparar el esquema aprobado y real con el inventario MVC. Para N entidades: N modelos, N controladores, N directorios de vistas, 5N directorios de operación, 25N archivos de vistas, 5N permisos base y 27N archivos MVC de entidad.

El auditor debe detectar archivos faltantes, nombres incorrectos, módulos funcionales paralelos, dependencias heredadas activas, archivos intermediarios que eluden responsabilidades, consultas o escrituras de negocio fuera de modelos, lógica de negocio en controladores, rutas indebidas, IDs autoincrementales y discrepancias de esquema. Complementar con análisis estático, revisión humana y pruebas funcionales; contar archivos no demuestra seguridad ni corrección semántica. Devolver código de salida distinto de cero ante incumplimientos. No declarar PASS en comprobaciones no ejecutadas.

Pruebas mínimas: CRUD permitido y denegado, acceso directo a archivos, CSRF, permisos revocados entre carga y envío, acceso cruzado entre usuarios/sucursales, entradas inválidas, inyección SQL, XSS, colisiones de ID, integridad referencial, rollback y concurrencia. Probar operaciones de lectura sin efectos secundarios. Usar datos de prueba y entorno local aislado.

## 12. Entrega y control de cambios

Antes de modificar: informar alcance, tablas y archivos afectados. Después: listar cambios, migraciones, pruebas ejecutadas y resultados, riesgos, decisiones pendientes y pasos de verificación humana. No desplegar ni modificar producción hasta que el usuario pruebe y apruebe localmente. No cambiar esta arquitectura, omitir archivos o introducir capas adicionales sin autorización. Mantener MER, diccionario, rutas, permisos y documentación sincronizados.

### 12.1 Migración de proyectos existentes

Antes de modificar código funcional, inventariar el esquema real, rutas, permisos, dependencias, módulos heredados y contratos externos. Comparar con el estándar y presentar MER objetivo, mapa de responsabilidades, plan de migración y reversión para aprobación humana. Trabajar en una rama independiente y entorno local aislado; conservar cambios del usuario y un punto de restauración. Validar físicamente la base objetivo antes de migrar las capas MVC. Trasladar responsabilidades de manera progresiva, sin eliminar funcionalidades ni romper identificadores públicos, integraciones o datos históricos. No modificar el origen ni producción sin autorización independiente. Probar equivalencia funcional, concurrencia, seguridad, restauración y contratos externos; documentar los casos no verificados. La coexistencia temporal de arquitecturas durante la migración no constituye cumplimiento final. No declarar la consolidación terminada hasta eliminar las dependencias funcionales paralelas y superar la auditoría semántica.

## Anexo A. Restaurante de referencia (propuesta, no esquema aprobado)

19 entidades: users, roles, permissions, user_roles, role_permissions, branches, user_branches, customers, tables, reservations, customer_reservations, reservation_tables, categories, products, branch_products, orders, order_details, invoices, payments.

Relaciones principales: users N:M roles; roles N:M permissions; users N:M branches; branches 1:N tables y reservations; customers N:M reservations; reservations N:M tables; categories 1:N products; branches N:M products; reservations 1:N orders (pedido sin reserva permitido si se aprueba); orders 1:N order_details; products 1:N order_details; orders 1:N invoices y invoices 1:N payments (cardinalidades de facturación pendientes de ratificación). Definir también sucursal y cliente de cada pedido, mesa de servicio y restricciones de coherencia en el MER definitivo.

Reglas: conservar reservas históricas; máximo una reserva activa por cliente, con definición de estados activos aprobada; impedir solapamientos de mesas; verificar capacidad y sucursal; proteger las restricciones mediante transacciones y bloqueos adecuados sobre clientes y mesas, en orden consistente, antes de comprobar e insertar. No confiar solo en validaciones preliminares. Definir tratamiento de acompañantes no registrados y titular de reserva antes de implementar.

Ejemplo: crear reserva -> Reservations::create -> index -> validator -> procesor -> transacción con Reservations, CustomerReservations y ReservationTables -> commit o rollback. El formulario nunca escribe directamente.

Estructura esperada para 19 entidades: 19 modelos, 19 controladores, 19 directorios principales de vistas, 95 operaciones, 475 archivos de vistas, 95 permisos y 513 archivos MVC de entidad.

## Anexo B. Decisiones pendientes de auditoría humana

- Ratificar `random_bytes()` frente a `uniqid()` como generador centralizado.
- Aprobar mecanismo concreto de despacho interno compatible con CI4, sin trasladar lógica al controlador ni usar el renderizado como procesador.
- Ratificar exclusiones de tablas internas del framework y nomenclatura PascalCase.
- Aprobar MER físico, estados, cardinalidades y restricciones del restaurante antes de crear su BD.
- Ratificar política de eliminación lógica y reutilización de componentes comunes.

Fin del protocolo. No interpretar los anexos de referencia como autorización para iniciar el desarrollo.

## AZYRON Development Standard v2.0

El propietario designó `C:\Users\Usuario01\Downloads\AZYRON-Development-Standard-v2.0` como fuente normativa del estándar para SIGRA. Se conserva íntegro el mandato local AZYRON MVC v1.1 y sus decisiones aprobadas; v2.0 lo complementa y prevalece en las reglas generales que no cambien el MER ni contradigan una aprobación previa. Antes de cada tarea, leer `protocols/INDEX.md` y los protocolos aplicables completos. Los documentos instalados son la base v2.0; los datos específicos de SIGRA se toman de este archivo y de `docs/migration/`, no de los campos `TEMPLATE` sin personalizar. Toda contradicción o cambio de MER requiere detener la fase afectada y aprobación.
