# Catálogo y selección de protocolos AZYRON v2.0

Este índice es obligatorio en cada tarea. No es un decimocuarto protocolo de acción: contiene la matriz que selecciona los 13 protocolos especializados.

## Jerarquía y resolución

1. Respetar instrucciones de mayor autoridad de la herramienta y del usuario. El estándar global define el núcleo; AGENTS.md del proyecto y los protocolos locales concretan su aplicación.
2. Leer las instrucciones aplicables del repositorio y subdirectorios. Un archivo específico no constituye autorización para relajar el estándar; documentar excepciones aprobadas. Ante contradicción real, detener la fase afectada, explicar impacto y solicitar decisión; continuar solo trabajo independiente seguro.
3. Clasificar la tarea, elegir la unión de las filas aplicables y leer cada documento completo una vez. Todos los cambios de código requieren coding, security, testing y documentation; si afectan capas/responsabilidades, architecture y auditing; si implican control de versiones, git. Revisar database cuando se afecten datos, consultas o esquema. Para tareas de solo lectura, aplicar únicamente protocolos pertinentes; no modificar ni ejecutar operaciones que la auditoría no autoriza.
4. Las dependencias se resuelven por unión, sin bucles: no agregar deployment por el simple hecho de que testing lo mencione. Leer deployment solo si se solicita preparar/publicar/revertir una versión; leer migration si se adopta un sistema existente o se migran datos/esquema. Toda ampliación de alcance requiere nueva selección antes de actuar.
5. Presentar selección y alcance, ejecutar etapas autorizadas, evidenciar resultados y reportar pendientes. Si falta un documento aplicable, detener fase de modificación y solicitar su incorporación/restauración. No usar un archivo vacío para cumplir el requisito.

## Catálogo

| Archivo | Activador principal |
|---|---|
| [architecture.md](architecture.md) | MVC, responsabilidades, estructura, rutas |
| [database.md](database.md) | MER, DDL, modelos, consultas, IDs, integridad |
| [coding.md](coding.md) | Crear/modificar código |
| [security.md](security.md) | Acceso, validación, datos, integraciones |
| [testing.md](testing.md) | Pruebas, verificación, regresión |
| [migration.md](migration.md) | Adopción legacy, migración de datos/esquema/arquitectura |
| [debugging.md](debugging.md) | Diagnóstico y corrección |
| [refactoring.md](refactoring.md) | Mejorar estructura sin cambios de contrato |
| [documentation.md](documentation.md) | Documentación, memoria, decisiones |
| [auditing.md](auditing.md) | Revisión de cumplimiento |
| [git.md](git.md) | Ramas, commits, puntos de restauración |
| [deployment.md](deployment.md) | Preparación, publicación y reversión |
| [initialization.md](initialization.md) | Proyecto nuevo e instalación del estándar |

## Matriz de selección por acción

Los nombres abreviados corresponden a los archivos .md del catálogo.

| Acción solicitada | Protocolos mínimos |
|---|---|
| Inicializar proyecto nuevo | initialization, database, architecture, security, documentation, git; coding, testing, auditing al iniciar implementación |
| Adoptar proyecto existente | migration, architecture, database, security, testing, auditing, documentation, git |
| Crear CRUD o módulo de entidad (no HMVC) | architecture, database, coding, security, testing, auditing, documentation |
| Agregar función o API | architecture, coding, security, testing, documentation, auditing; database si consulta o escribe datos |
| Modificar UI | coding, security, testing, documentation; architecture si modifica responsabilidades |
| Crear/modificar esquema o migrar datos | database, migration, architecture, coding, security, testing, auditing, documentation, git |
| Corregir bug | debugging, coding, security, testing, documentation; añadir database/architecture si afectados |
| Refactorizar | refactoring, architecture, coding, security, testing, auditing, documentation, git |
| Auditar arquitectura | auditing, architecture, database, security |
| Auditar seguridad | auditing, security, testing; solo pruebas autorizadas |
| Ejecutar pruebas | testing, security; añadir protocolo del área probada |
| Actualizar documentación | documentation; añadir protocolo del área documentada |
| Crear rama/commit o revertir código | git, documentation; aplicar otros si se modifica código |
| Preparar despliegue | deployment, git, testing, security, auditing, documentation |
| Ejecutar despliegue/reversión | deployment, git, testing, security, auditing, documentation; migration/database si hay datos/esquema |
| Ajustar protocolos del proyecto | documentation, auditing, git; protocolo afectado y aprobación del responsable |

Ejemplo: "Migra SIGRA a AZYRON v2.0 y elimina Modules" selecciona adoption/migration + refactoring + coding + architecture/database/security/testing/auditing/documentation/git. No selecciona despliegue ni autoriza producción.

## Personalización de este proyecto

Completar con el responsable: pruebas específicas, contratos críticos, reglas de dominio, recursos necesarios, entorno aislado y excepciones aprobadas. Agregar protocolos de dominio con nombre en inglés, metadatos de versión/estado/proyecto y fila de selección. Ejemplos: seismic.md y alerts.md para SIGRA; financial.md y privacy.md para MiFinance. Estos ejemplos no imponen requisitos ni crean archivos de dominio sin análisis.

Registrar cambios en Git, con fecha, motivo y aprobación. Las reglas pendientes de v1.1 (generador de IDs, despacho CI4, exclusiones de infraestructura, nomenclatura, retención y reutilización) se resuelven por proyecto, sin invalidar las decisiones vigentes. El restaurante queda solo como ejemplo histórico en la referencia del paquete.
