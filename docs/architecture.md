# Arquitectura de Escanleon

Una plataforma, usuarios y login compartidos. Equipos y RRHH son modulos.
El selector /plataformas muestra las opciones autorizadas; con un solo permiso
se redirige directamente al modulo. El superadministrador administra accesos.

## Nuevos modulos

1. Crear controladores en app/Http/Controllers/NombreModulo y sus vistas.
2. Crear routes/modules/nombre-modulo.php e incluirlo desde routes/web.php.
3. Aplicar autenticacion y autorizacion en servidor. Agregar su permiso mediante
   una migracion y actualizar la administracion de usuarios y las reglas de User.
4. Incorporarlo al selector, navegacion y rutaDeInicio segun permisos.
5. Probar acceso permitido, denegado y redirecciones con distintas combinaciones.

No crear otra instalacion Laravel ni otro .env por modulo. Los modelos,
servicios, trabajos y exportaciones mantienen las convenciones de Laravel.

## Carpeta y cPanel

Nombre de carpeta previsto: Escanleon. Windows bloqueo el traslado local porque
la carpeta estaba abierta en otros procesos. Para completarlo, cerrar el editor,
los servidores y trabajadores y ejecutar desde C:\Users\panch:

```powershell
powershell -ExecutionPolicy Bypass -File .\gestion_equipos\scripts\rename-project.ps1
```

El script valida origen y destino, no sobrescribe carpetas y mueve todo el
proyecto conservando .env y archivos. Abrir luego C:\Users\panch\Escanleon.

Este cambio no renombra bases de datos ni tablas y no
necesita migraciones. Solo cambia APP_NAME; conservar APP_KEY, DB, SMTP,
SESSION_COOKIE, CACHE_PREFIX y REDIS_PREFIX de cada entorno.
No reemplazar el .env de produccion por el local ni compartir sus secretos.

Antes de mover la instalacion del hosting, guardar archivos y base de datos,
detener trabajadores y actualizar las rutas reales de:

- Document root del dominio: /home/USUARIO/Escanleon/public.
- Cron y trabajadores: /home/USUARIO/Escanleon/artisan.
- Enlaces y rutas absolutas personalizadas.
- APP_URL debe contener el dominio, no la ruta del disco.

Despues de desplegar desde la nueva carpeta:

```sh
composer install --no-dev --optimize-autoloader
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart
php artisan security:check --production
```

Publicar public/build generado con npm ci y npm run build. Dar escritura a
storage y bootstrap/cache. Arrancar trabajadores con la ruta nueva y comprobar
login, permisos, correo y CV. Ver docs/rrhh.md para cron y procesamiento.

La configuracion de cPanel no se modifica automaticamente desde este equipo.

## Verificacion del cambio (18 de noviembre de 2026)

- 48 rutas conservan metodos, URLs, nombres y middleware.
- Suite completa: 309 pruebas correctas, 1800 aserciones.
- npm run build correcto.
- En .env solo se cambio APP_NAME; los demas bytes permanecen iguales.
- Traslado fisico pendiente por bloqueo de archivos de Windows.
