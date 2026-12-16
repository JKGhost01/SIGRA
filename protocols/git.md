---
protocol: git
version: 2.0.0
standard: AZYRON Development Standard v2.0
project: TEMPLATE
status: baseline-for-review
---
# Control de versiones y colaboración

**Aplicación:** leer junto con INDEX.md y los protocolos que determine la matriz. Las reglas heredadas de v1.1 siguen siendo obligatorias. Personalizar datos específicos con aprobación humana; no inventar valores faltantes.


## Procedimiento
- Antes de editar, revisar estado, rama, diff y commits relevantes; conservar cambios del usuario. No reset --hard, clean destructivo, force push ni reescribir historia sin autorización específica.
- Para migraciones o cambios de alto impacto crear rama independiente aprobada y punto de retorno verificable. No mezclar cambios ajenos con el trabajo.
- Mantener .env, credenciales, volcados sensibles y artefactos locales fuera del repositorio. Revisar archivos staged antes de commit.
- Realizar commits delimitados y descriptivos si están autorizados; documentar pruebas y cambios. No afirmar commit/push si no se ejecutó.
- No push, merge remoto ni publicación sin autorización explícita. Antes de merge comprobar pruebas, auditoría, conflictos y revisión humana.
- Para revertir, preferir acciones no destructivas; acordar restauración de BD separadamente. Informar rama, commit, estado y archivos pendientes.
