# Escanleon

Plataforma Laravel con login y permisos compartidos para Equipos y RRHH.
RRHH conserva la marca Escanor.

## Estructura

- `routes/web.php`: inicio, selector de modulos, usuarios y perfil.
- `routes/modules/equipos.php`: inventario, fotos y reasignaciones.
- `routes/modules/rrhh.php`: portal, cargos y candidatos.
- `app/Http/Controllers/Equipos`: controladores de inventario y avisos.
- `app/Http/Controllers/RRHH`: controladores de reclutamiento.
- `app/Http/Controllers/Auth`: autenticacion compartida.

Modelos, servicios y exportaciones mantienen la estructura habitual de Laravel.
Ver [arquitectura y despliegue](docs/architecture.md), [RRHH](docs/rrhh.md)
y [auditoria de seguridad](docs/security-audit.md).

## Desarrollo

Con PHP compatible con composer.lock, Composer y Node.js:

```sh
composer install
npm ci
npm run build
php artisan test
composer run dev
```

Configurar `.env` a partir de `.env.example` solo para instalaciones nuevas.
Conservar APP_KEY y credenciales de instalaciones existentes. Las pruebas usan
SQLite en memoria y correo simulado. El dominio debe apuntar a `public`.
