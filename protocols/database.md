---
protocol: database
version: 2.0.0
standard: AZYRON Development Standard v2.0
project: TEMPLATE
status: baseline-for-review
---
# Diseño y persistencia de datos

**Aplicación:** leer junto con INDEX.md y los protocolos que determine la matriz. Las reglas heredadas de v1.1 siguen siendo obligatorias. Personalizar datos específicos con aprobación humana; no inventar valores faltantes.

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

## Procedimiento
1. Inventariar requisitos y entidades; representar relaciones 1:1, 1:N, N:M, opcionalidad y claves. Separar cardinalidad histórica de reglas operativas.
2. Entregar MER y diccionario completo: campo, tipo/precisión, nulabilidad, default, PK/FK, restricciones, índices, reglas de borrado y unidades/zonas horarias. Documentar tablas de infraestructura y exclusiones.
3. Esperar aprobación. Generar migraciones reproducibles, probar instalación limpia en motor y versión reales, comparar DDL físico e inventario; resolver divergencias antes de código MVC.
4. Modelar transacciones y concurrencia: revalidar estado dentro de la transacción y asegurar bloqueos o garantías equivalentes. No usar MAX+1 sin control de concurrencia para identificadores legacy.
5. En migraciones conservar referencias, identificadores públicos, historial y evidencia. No alterar valores existentes ni inventar timestamps. Ver migration.md.
6. Verificar CHECK y unicidad, índices no redundantes, tipos/collation de FK, reversión y datos inválidos antes de aprobar.

## Parámetros por proyecto
Registrar motor, versión, esquema local, timezone, DDL aprobado, generador ratificado, límite de reintentos, política de retención y estrategia de respaldo. La alternativa random_bytes() queda recomendada, pero su ratificación global sigue pendiente según v1.1; respetar decisiones ya aprobadas en cada proyecto (como SIGRA). No cambiar el generador por iniciativa propia.

## Entrega
MER aprobado, diccionario, migraciones, comparación DDL, pruebas de integridad y excepciones. Prohibido aplicar al origen o producción sin autorización independiente.
