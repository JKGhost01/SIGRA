---
protocol: auditing
version: 2.0.0
standard: AZYRON Development Standard v2.0
project: TEMPLATE
status: baseline-for-review
---
# Auditoría estructural y semántica

**Aplicación:** leer junto con INDEX.md y los protocolos que determine la matriz. Las reglas heredadas de v1.1 siguen siendo obligatorias. Personalizar datos específicos con aprobación humana; no inventar valores faltantes.

Crear un auditor ejecutable localmente (en CI4, propuesta: `php spark architecture:audit`). Comparar el esquema aprobado y real con el inventario MVC. Para N entidades: N modelos, N controladores, N directorios de vistas, 5N directorios de operación, 25N archivos de vistas, 5N permisos base y 27N archivos MVC de entidad.

El auditor debe detectar archivos faltantes, nombres incorrectos, módulos funcionales paralelos, dependencias heredadas activas, archivos intermediarios que eluden responsabilidades, consultas o escrituras de negocio fuera de modelos, lógica de negocio en controladores, rutas indebidas, IDs autoincrementales y discrepancias de esquema. Complementar con análisis estático, revisión humana y pruebas funcionales; contar archivos no demuestra seguridad ni corrección semántica. Devolver código de salida distinto de cero ante incumplimientos. No declarar PASS en comprobaciones no ejecutadas.

Pruebas mínimas: CRUD permitido y denegado, acceso directo a archivos, CSRF, permisos revocados entre carga y envío, acceso cruzado entre usuarios/sucursales, entradas inválidas, inyección SQL, XSS, colisiones de ID, integridad referencial, rollback y concurrencia. Probar operaciones de lectura sin efectos secundarios. Usar datos de prueba y entorno local aislado.

## Matriz de controles
1. Inventario físico: DDL real frente a MER, tablas, columnas, PK/FK, CHECK, índices, collations, defaults y ausencia de AUTO_INCREMENT. Verificar exclusiones de infraestructura aprobadas.
2. Correspondencia: N modelos y controladores, N directorios de entidad, 5N operaciones, 25N archivos de vista, 5N permisos y 27N archivos MVC de entidad. Auditar nombres, métodos y rutas.
3. Semántica: seguir caminos reales HTTP/API/CLI hasta la persistencia. Detectar envoltorios vacíos, módulos paralelos, incluso renombrados, SQL fuera de modelos, validación y autorización insuficientes, escrituras GET, acceso directo, llamadas indirectas y componentes que asumen todo el caso de uso. Verificar también operaciones deliberadamente denegadas y solo lectura.
4. Evidencia: revisar código y grafo de dependencias, ejecutar pruebas negativas y de regresión, comparar DDL físico; regex y recuentos son señales, no prueba completa. Reportar cada control con archivo/línea o comando, evidencia y PASS/FAIL/PENDIENTE/NO APLICA.
5. Exit code no cero ante incumplimiento de controles automatizados. Separar estado del auditor, pruebas y revisión humana. Ningún PASS global si hay bloqueos o controles críticos pendientes.

## Entrega
Informe con alcance y commit, resultados, hallazgos ordenados por impacto, correcciones propuestas y evidencia pendiente. No corregir destructivamente durante una auditoría de solo lectura.
