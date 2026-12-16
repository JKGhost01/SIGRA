---
protocol: initialization
version: 2.0.0
standard: AZYRON Development Standard v2.0
project: TEMPLATE
status: baseline-for-review
---
# Inicialización de proyectos nuevos

**Aplicación:** leer junto con INDEX.md y los protocolos que determine la matriz. Las reglas heredadas de v1.1 siguen siendo obligatorias. Personalizar datos específicos con aprobación humana; no inventar valores faltantes.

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

## Adopción inicial del paquete
- Copiar AGENTS.md de proyecto y protocols/ sin sobrescribir instrucciones existentes; si existen, comparar, conservar y proponer integración. Completar identidad, stack, comandos y reglas de dominio a partir de fuentes verificadas.
- Definir requisitos, actores, alcance, contratos, riesgos y criterios de aceptación. Registrar decisiones pendientes. No asumir que el ejemplo de restaurante es el proyecto.
- Cargar database, architecture y security; diseñar y presentar MER completo antes de código funcional, obtener aprobación y validar esquema físico en local. Crear modelos, controladores/rutas y vistas en ese orden.
- Cargar coding/testing/auditing/documentation/git. Entregar estructura, pruebas, informe y entorno local. Registrar particularidades en protocolos versionados e INDEX; no declarar aprobado el proyecto por copiar la plantilla.
- Si se detecta código o datos existentes, aplicar migration en lugar de inicializar destructivamente. No reemplazar .env, esquema o repositorio sin permiso.

## Evidencias
Ficha del proyecto, requisitos, MER y diccionario, aceptación de fases, matriz de permisos, inventario MVC, comandos locales, tests, auditoría y aprobación humana.
