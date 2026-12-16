# Reversión y recuperación

La aplicación anterior siguió en release/1.4.1.0. El ensayo usó un worktree independiente y dos esquemas exclusivos. No hubo conmutación de usuarios ni escrituras en la base original. Para abandonar la prueba basta detener el lanzador local y conservar la rama y las bases. No ejecutar reset, down, limpieza de Git ni eliminación de bases.

## Evidencia ejecutada

1. Se provocaron errores de PK, unicidad, FK y formato dentro de una transacción de prueba. Las identidades sintéticas no quedaron en destino tras rollback.
2. Se comprobaron seis relaciones mediante la traducción de nueve filas, reconstrucción de claves anteriores, restauración de los registros sintéticos en el origen de ensayo y comparación estricta antes del rollback.
3. La secuencia de compatibilidad no retrocede al cerrar el archivo y reiniciar procesos. Se permiten huecos. Un contador de origen con AUTO_INCREMENT puede avanzar a pesar de una reversión de datos.
4. El ensayo de cancelación mantuvo la alerta y añadió una decisión. No se emitieron notificaciones reales.

## Antes de una futura sustitución

Congelar productores, inventariar versión y datos, capturar respaldo verificable de ambas bases y archivos .seq y comprobar restauración en otro entorno autorizado. Registrar un punto de corte y el delta completo de altas, modificaciones y purgas. Tras un fallo, impedir escrituras, traducir en orden de dependencia, reconciliar alias, entregas, autorizaciones y eventos y comparar hashes. No sobrescribir datos posteriores con un respaldo antiguo. Restaurar máximos de reserva antes de reanudar cada escritor. No reenviar mensajes cuyo resultado sea incierto.

No se ha demostrado recuperación completa desde un volcado de producción, caída abrupta de host ni reintegración de un delta concurrente. El ensayo transaccional no sustituye esas pruebas.

## Estado exacto de reversibilidad v1.1

Los cambios v1.1 permanecen sin commit en la rama local `migration/azyron-mvc-v1`. El punto de restauracion revisado sigue siendo `a7ad312`; no se cambio el branch de origen, su base ni el branch piloto. Para revertir solo este trabajo, se pueden restaurar los archivos rastreados desde ese commit, conservando los archivos locales preexistentes `AGENTS.md`, `SIGRA_PLAN_DE_MEJORAS.md` y `tools/separate-mobile.sh` segun la revision del operador. No se ejecuto rollback destructivo ni se modifico una base de origen.
