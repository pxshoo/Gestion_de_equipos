# Auditoría de seguridad — 17 de noviembre de 2026

Se revisaron PcgeekHub, Gestión de equipos, RRHH/Escanor y el portal público. Las
simulaciones usaron SQLite aislado, archivos sintéticos y correo/colas/proveedor IA
simulados. No se enviaron correos ni CV reales a Gemini, ni se cambiaron usuarios,
contraseñas o permisos de la base de datos habitual.

## Resultado comprobado

- Suite completa: **309 pruebas, 1800 aserciones, sin fallos**.
- Regresión de seguridad: **31 pruebas** incluidas en la suite.
- HTTP real contra servidor aislado: **45/45 comprobaciones**.
- Navegador Chromium: **14/14 comprobaciones**, sin excepciones JavaScript.
- `npm run build`: correcto. Bootstrap, Chart.js, GridStack y los detalles de RRHH
  siguen funcionando con los cambios.
- Escaneo de patrones de claves en fuentes: sin coincidencias. No equivale a revisar
  todo el historial de Git ni a certificar que nunca se haya filtrado una clave.

Evidencia estructurada en `output/security/`: resultados HTTP/navegador y auditorías
de dependencias antes/después. Captura con datos sintéticos:
`output/playwright/security-hr-details.png`.

## Fallos y correcciones

| Hallazgo | Riesgo | Corrección y comprobación |
| --- | --- | --- |
| Usuarios de inventario sin privilegios podían añadir/eliminar destinatarios de avisos | Alto: desviar datos del inventario a otra dirección | Ruta y controlador exigen superadministrador; controles ocultos para el resto; POST/DELETE prohibidos en pruebas |
| Excel de equipos interpretaba entradas que empezaban con `=` como fórmulas | Alto: fórmulas y enlaces activos introducidos por datos almacenados | Binder explícito de texto, conservando ceros iniciales; se inspecciona el tipo real de celda en un XLSX generado |
| Correo de bienvenida contenía la contraseña en texto claro | Alto: contraseña retenida en buzones/transporte/logs | Enlace personal de restablecimiento, con token del broker y caducidad; el correo serializado/renderizado no contiene la contraseña |
| Recuperación revelaba si un correo tenía cuenta y carecía de límite por IP | Medio: enumeración/abuso del correo | Mensaje uniforme y límites independientes por operación; login también limitado por IP además del límite existente por cuenta/IP |
| Cambiar una contraseña no invalidaba necesariamente sesiones anteriores | Alto en caso de sesión comprometida | `AuthenticateSession`, rotación de `remember_token` y revocación de sesiones en base de datos; se conserva únicamente la sesión actual al cambiar la propia contraseña |
| Cabecera Host elegida por el cliente podía influir en enlaces absolutos | Medio: enlaces de recuperación/navegación manipulados | Hosts de producción limitados al host exacto de `APP_URL`; Host ajeno devuelve 400 |
| Faltaban cabeceras contra framing y caché de páginas privadas | Medio | `nosniff`, `DENY`, CSP de framing/base/formularios, política de referencia y permisos; `private, no-store`; HSTS sobre HTTPS de producción y cookie Secure predeterminada en producción |
| Documentos subidos se mostraban sin aislamiento adicional | Defensa adicional frente a contenido activo | CSP `sandbox` y `default-src 'none'` en respuesta del CV, además de MIME real y acceso autorizado; disco privado sin URLs directas |
| Parámetros con arrays en lugar de texto provocaban errores internos | Bajo/medio: errores y posible información de depuración | Tipos y límites validados antes de conversiones, consulta, token de reset o lectura de archivo; respuestas 422 |
| Contraseñas mayores de 72 bytes podían fallar o truncarse con bcrypt | Medio | Validación por bytes antes del hash, incluidos caracteres multibyte; pruebas contra alta de usuarios y cambio de contraseña |
| Confirmación de borrar destinatarios interpolaba el correo dentro de JavaScript | Medio: contexto inseguro para texto con comillas | Mensaje en atributo de datos escapado; código de confirmación estático |
| Seeder creaba credenciales de ejemplo conocidas | Alto si se usa en instalación real | Seeder ya no crea cuentas; comando interactivo con contraseña oculta. Login rechaza las combinaciones de ejemplo conocidas |
| Dependencias con avisos de seguridad | Variable, incluidos avisos altos/críticos | Laravel 11.55 → **12.73**, Symfony, Flysystem, Excel y PhpSpreadsheet actualizados; se quitaron las excepciones que desactivaban el bloqueo de avisos de Composer |

La primera ejecución de las 20 pruebas iniciales obtuvo 12 fallos; después de las
correcciones esas 20 pasan. Dos correspondían a defensas adicionales (cabeceras y
sandbox), y otros a errores de validación/controles concretos: no se interpretan
como doce ataques explotables distintos en producción.

## Controles de ataque verificados

- SQL injection en búsquedas y consultas: no amplía resultados ni cambia tablas.
- XSS almacenado desde nombres/habilidades: escapado en tarjetas, ficha y fragmentos
  de polling; tampoco se ejecutó en Chromium. Se mantuvieron los bindings de texto.
- CSRF: se activó explícitamente en PHPUnit, donde Laravel normalmente lo omite;
  también se probaron cookies y tokens reales por HTTP. Token ausente/falso → 419.
- Permisos por plataforma, elevación de privilegios y acceso directo a objetos,
  incluidos HEAD, exportación, CV y foto asociada a otro equipo.
- Traversal y exposición de `.env`, `.git`, almacenamiento privado y PHP interno.
- Archivos con extensión falsa, tipo no permitido y exceso de tamaño; no se guardan
  ni despachan trabajos. Los fixtures PDF ahora tienen contenido identificable.
- Fuerza bruta y abuso de recuperación/carga mediante solicitudes acotadas y 429.
- Expiración/revocación de sesiones tras cambio de contraseña; cookies y HSTS.
- Fórmulas en los Excel de equipos y candidatos: se guardan como texto.
- El flujo Gemini conserva esquema, listas acotadas, whitelist de campos persistidos
  y evidencia laboral. No sigue redirecciones HTTP al enviar su clave. Las pruebas
  existentes de recuperación/prompt injection y de campos protegidos siguen pasando.

## Pendientes que requieren atención

1. **Una cuenta real conserva credenciales de ejemplo.** Se detectó sin mostrar
   secretos ni modificarla. El login con esas combinaciones quedó bloqueado, pero
   hay que rotar la contraseña para cerrar también posibles sesiones antiguas:

   ```powershell
   php artisan security:create-admin correo-de-la-cuenta --reset
   php artisan security:check
   ```

   El comando pide la contraseña de forma oculta y conserva permisos/nombre/correo.
   No envíes la contraseña por chat ni como argumento del comando. Para una cuenta
   nueva, omite `--reset`; entonces se crea un superadministrador explícito.

2. **NPM de desarrollo conserva 13 alertas altas derivadas de Picomatch.** La versión
   publicada más reciente al auditar (`4.0.7`, verificada en el registro npm) sigue
   incluida en el rango afectado. No se aplicó `audit fix --force`, que proponía
   degradar Vite/Laravel Vite a versiones anteriores. Producción: **0 avisos NPM**;
   Composer: **0 avisos** (antes: 31 avisos en 9 paquetes). Vite escucha solo en
   loopback, restringe hosts/orígenes y deniega rutas sensibles. No exponer el
   servidor de desarrollo ni procesar globs proporcionados por usuarios. Volver a
   ejecutar `npm audit` cuando exista una corrección mantenida.

3. **El PHP local es 8.5.8**, mientras PhpSpreadsheet 1.30.8 declara PHP `<8.5`.
   Las pruebas y exportaciones pasan aquí, pero `composer check-platform-reqs
   --no-dev` avisa de esa incompatibilidad. El proyecto resuelve dependencias para
   PHP 8.2.32. Usar PHP 8.2–8.4 con parches vigentes en despliegue hasta que Laravel
   Excel soporte una versión de PhpSpreadsheet compatible con PHP 8.5. No se cambió
   el PHP global ni se alteró el código de terceros para ocultar el requisito.

4. **Infraestructura de producción no auditada**: TLS público, cPanel/servidor,
   permisos del sistema, backups, firewall, versión de Poppler, antivirus/CDR,
   historial completo de secretos y resistencia a ataques distribuidos. Se hicieron
   solicitudes acotadas, sin inundación, malware ejecutable ni explotación de
   vulnerabilidades del sistema operativo. Un PDF con firma válida puede contener
   contenido malicioso: validación de tipo y CSP no sustituyen antivirus o CDR.

La CSP aplicada es compatible con las vistas actuales; no se presenta como una
política estricta de scripts basada en nonces. Esta auditoría no garantiza ausencia
total de vulnerabilidades.

## Repetir comprobaciones y desplegar

```powershell
php artisan test --compact --filter=SecurityAuditTest
php artisan test --compact
composer audit
composer check-platform-reqs --no-dev
npm audit --omit=dev
npm audit
npm run build
php artisan security:check --production
```

`security:check --production` es de solo lectura: revisa depuración, HTTPS, cookies,
clave configurada, disco privado y combinaciones de ejemplo. Los valores locales
de desarrollo no certifican una configuración de producción.

En despliegue: usar los lockfiles actualizados, `composer install --no-dev
--optimize-autoloader`, construir con `npm ci --ignore-scripts` y `npm run build`,
document root en `public/`, `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` con
HTTPS y host real, cookie Secure y caché de configuración regenerada. Reiniciar los
workers con el procedimiento del hosting para que carguen dependencias nuevas.
Las fuentes de Google/Bunny siguen siendo externas; las bibliotecas JavaScript de
la aplicación se sirven localmente y se sincronizan con `scripts/sync-vendor.mjs`.

Referencias primarias: [guía de Laravel 12](https://laravel.com/docs/12.x/upgrade),
[aviso sobre validación de correo](https://github.com/laravel/framework/security/advisories/GHSA-5vg9-5847-vvmq),
[OWASP sobre subidas de archivos](https://cheatsheetseries.owasp.org/cheatsheets/File_Upload_Cheat_Sheet.html).
