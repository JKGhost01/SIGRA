# Pruebas de SIGRA

Requisitos y dependencias: [INSTALLATION.md](INSTALLATION.md).

## Regresión sin base de producción

```bash
composer test
composer analyse
python3 tools/check-git.py
python3 tests/ApiHttpTest.py
python3 tests/CitizenReportHttpTest.py
```

`composer test` ejecuta arquitectura, dominio, contratos heredados/v1, normalización
SGC/USGS con fixtures, fallos de ingestión, concurrencia de actualización, reportes,
fusión experimental, presentación MVC, filtros JS y service workers.
Los dos scripts CGI verifican rechazos de la API y del formulario sin una conexión
de negocio. PHPStan nivel 3 analiza `app/Libraries` y `app/Models`.

## Integración con MariaDB aislada

Prepara una instancia desechable en `127.0.0.1`, separada de las bases locales que
ya contienen datos. Crea dos esquemas vacíos en esa misma instancia y una cuenta
exclusiva de pruebas. Los permisos por esquema están en
[php-lint.yml](../.github/workflows/php-lint.yml). La cuenta necesita acceso a ambos
para comprobar las referencias de ida y vuelta en una única transacción.

| Esquema | Inicialización | Verificación |
|---|---|---|
| `sigra_source_test` | Seis migraciones históricas de CI4 | Reparación USGS, 8 tablas funcionales, 107 columnas y 38 índices |
| `sigra_azyron_test` | [DDL aprobado](migration/TARGET_SCHEMA.sql) | Auditoría MVC, 8 tablas, 122 columnas, 46 índices y 6 claves foráneas |

Define `SIGRA_TEST_USER` y `SIGRA_TEST_PASSWORD` en el entorno del proceso.
Se rechazan la cuenta root y las contraseñas vacías. `SIGRA_TEST_PORT` vale 3306 por
defecto. Usa el puerto de la instancia desechable. El ejecutor lo propaga a CLI y
CGI como `SIGRA_LOCAL_PORT`. Si PHP CGI no está en PATH, indica su ruta en `PHP_CGI`.
Si Python está integrado en otra aplicación y no detecta su propio ejecutable,
define `SIGRA_TEST_PYTHON` con la ruta del intérprete. Se requiere Python 3.9 o posterior.

```bash
python3 tools/test-mysql-architecture.py --source-database sigra_source_test --database sigra_azyron_test
```

El ejecutor comprueba ambos nombres y que los dos esquemas estén vacíos antes de
aplicar DDL. Usa TCP local porque los modelos y el auditor exigen `127.0.0.1`.
Excluye el `.env` del proyecto, genera directorios de escritura temporales y ejecuta
las pruebas de integridad, concurrencia, modelos, paginación y alertas con datos
sintéticos y FCM desactivado. En las dos raíces web comprueba que GET conserve
los datos, que la rotación invalide el token anterior y que el formulario valide
CSRF y registre el consentimiento una sola vez.

Tras el éxito se conservan las tablas y el historial de migraciones del origen.
Se comprueba que las tablas funcionales queden vacías. El DDL puede persistir
si hay un fallo. Para repetir, usa otra instancia desechable limpia. El ejecutor
rechaza esquemas ya inicializados y nunca los vacía para volver a empezar.

CI repite estas comprobaciones con PHP 8.2, Node 22 y MariaDB 10.11 en un servicio
separado. La configuración del workflow no equivale a una ejecución verde en GitHub;
espera ese resultado antes de publicar una Release.

## Navegador real (opcional)

Con un servidor de staging y navegador Chromium instalado:

```bash
cd tools
npm ci
CHROME_PATH=/ruta/chromium node test-web.js
```

Lee la configuración de `tools/test-web.js` antes de ejecutarlo; no lo apuntes a un
sitio productivo para pruebas experimentales. Las capturas se guardan bajo `writable/`
y quedan ignoradas en Git. Las pruebas de DOM/CGI no sustituyen geolocalización, mapa,
accesibilidad o comportamiento offline comprobados en un navegador real.

Los resultados y límites de esta revisión están en
[RECOMMENDATIONS_STATUS.md](RECOMMENDATIONS_STATUS.md). Las cifras de simulación de
ondas P no validan precisión en campo ni tiempos útiles de aviso.
