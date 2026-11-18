# Acceso compartido a equipos y Recursos Humanos

Ambas plataformas utilizan la misma aplicación Laravel, la tabla `users` y el
guard `web`. Una cuenta inicia sesión una vez y puede cambiar de plataforma sin
volver a autenticarse; cerrar sesión termina el acceso a ambas. La navegación
interna usa rutas locales, sin depender de `ESCALEON_URL`. Este flujo no implementa
federación entre dominios ni necesita duplicar cuentas o contraseñas.

## Permisos y destino inicial

El superadministrador asigna en `/usuarios` dos permisos independientes:
`can_manage_equipment` y `can_manage_hr`. El acceso efectivo se consulta mediante
`User::puedeGestionarEquipos()` y `User::puedeGestionarRRHH()`.

| Acceso efectivo | Destino después de iniciar sesión |
| --- | --- |
| Solo equipos | `dashboard` (`/dashboard`) |
| Solo RRHH | `rrhh.index` (`/rrhh`) |
| Ambos | `plataformas.index` (`/plataformas`), con dos opciones |
| Ninguno | `/plataformas`, con aviso para solicitar acceso y enlace al perfil |
| Superadministrador | Ambas plataformas, siempre disponibles |

`User::rutaDeInicio()` centraliza esta decisión. La usan el inicio de sesión,
la raíz `/` y la redirección de personas autenticadas que visitan `/login`.
El login elimina `url.intended` para respetar el destino asignado incluso tras
un enlace profundo. Las redirecciones de respaldo de confirmación de contraseña
y verificación de correo también consultan este método.

`PlatformController` redirige automáticamente a quien tiene una sola plataforma.
`puedeElegirPlataforma()` permite mostrar el selector y sus enlaces de navegación
cuando existen ambos accesos. El selector no cambia permisos ni crea otra sesión.
El portal público `/postular` conserva su acceso sin cuenta.

## Administración y protección

El formulario de usuarios permite crear, editar y revocar cada acceso. Los
permisos de crear, editar y eliminar equipos son adicionales: solo tienen efecto
si existe acceso a equipos. El grupo de estos controles se deshabilita al quitar
ese acceso. El superadministrador conserva su acceso implícito a ambas plataformas.
Los errores de validación aparecen en español, reabren el formulario y conservan
los datos y permisos anteriores; los campos de contraseña vuelven a quedar vacíos.
En pantallas pequeñas se desplaza el cuerpo del modal, manteniendo cabecera y
acciones disponibles.

La autorización se comprueba en el servidor en cada petición, también después
de revocar un permiso con la sesión abierta:

- `can_manage_equipment` protege inventario, reasignaciones, fotografías,
  métricas, exportación y destinatarios de notificaciones.
- `can_manage_hr` mantiene la protección del panel de RRHH, candidatos y CV.
- `super_admin` protege los endpoints de administración de usuarios. El perfil
  personal no permite concederse permisos ni convertirse en superadministrador.

Los middleware de acceso se ejecutan antes de resolver los modelos de la ruta:
una cuenta sin permiso recibe `403` aunque el identificador solicitado no exista.
Ocultar un enlace no sustituye estas comprobaciones. `UserManagementController`
valida los booleanos y asigna los permisos explícitamente; no acepta privilegios
de superadministrador desde el formulario.

## Interfaz y archivos de referencia

El selector extiende la identidad Escanor existente: Inter, azul `#06488f`,
fondo `#fff8e6`, superficies blancas y tarjetas con radio de 16 px y relleno de
24/32 px. Equipos usa icono azul y RRHH dorado. Las opciones se apilan en móvil
y forman dos columnas desde 768 px. Reutiliza los tokens de tema oscuro, el foco
visible y la preferencia de movimiento reducido. El login conserva su interfaz
existente y la administración de usuarios mantiene sus componentes Bootstrap.

- `app/Models/User.php`: permisos efectivos y destino inicial.
- `routes/web.php` y `bootstrap/app.php`: rutas, middleware y prioridad de acceso.
- `app/Http/Controllers/PlatformController.php`: selector o redirección directa.
- `resources/views/platforms/index.blade.php` y `resources/css/platforms.css`:
  selector, importado mediante `resources/css/app.css`.
- `resources/views/usuarios/index.blade.php`: asignación de plataformas y acciones.
- `resources/views/layouts/rrhh-navigation.blade.php` y `navigation.blade.php`:
  accesos condicionales para cambiar de plataforma.

Los estilos heredan `resources/css/rrhh-admin.css` y `public/css/app-motion.css`;
[rrhh-ui.md](rrhh-ui.md) describe el sistema existente. Esta extensión no define
un sistema visual nuevo.

## Migración y despliegue

La migración `2026_11_17_000001_add_equipment_platform_access_to_users_table.php`
añade el booleano `can_manage_equipment` con valor predeterminado `false` para
nuevas cuentas. Al ejecutarse, asigna `true` a las cuentas ya existentes para
preservar su acceso anterior al inventario. No modifica contraseñas ni el permiso
de RRHH. El formulario administrativo asigna explícitamente sus selecciones;
el valor `true` de `UserFactory` sirve a las pruebas del inventario previo y no
representa el valor predeterminado de la base de datos.

En cada servidor que reciba estos cambios, ejecutar:

```sh
php artisan migrate --force
npm run build
```

La migración ya se aplicó correctamente a la base local configurada. El despliegue
debe ejecutarla también en su propia base de datos.

## Verificación y límites

`tests/Feature/PlatformAccessTest.php` cubre destinos, acceso a endpoints,
sesión compartida, cierre de sesión, concesión y revocación, protección contra
escalada y rechazo de permisos inválidos. La comprobación dirigida final pasó
20 pruebas y 154 aserciones, incluyendo la prueba existente de concesión de RRHH;
`npm run build` también pasó. La ejecución completa previa tuvo 261 pruebas
correctas y una aserción antigua de marca del perfil; se corrigió esa expectativa
y pasó su repetición aislada. No se repitió la suite completa después.

La revisión visual aprobó el selector, estado sin plataforma y formularios de
permisos en escritorio, móvil y tema oscuro. Se comprobó en navegador la
conservación de selecciones ante errores y la ausencia de desbordamiento horizontal
entre 320 y 1440 px, con datos ficticios y SQLite aislado. Las capturas de referencia están
en `output/playwright/platforms-*.png`; la revisión no utilizó cuentas reales
ni envió correos reales.

## Página de acceso denegado

`resources/views/errors/403.blade.php` presenta los rechazos HTML con un mensaje
en español y la indicación de solicitar acceso al superadministrador. Conserva
el estado HTTP `403`, los permisos existentes y las respuestas JSON de Laravel.
«Volver al inicio» consulta `User::rutaDeInicio()` con los permisos actuales:
abre la única plataforma disponible, el selector si existen ambas o el aviso
sin plataforma si no hay ninguna. Para visitantes sin sesión conduce al login.
Solo las personas autenticadas ven «Cerrar sesión», mediante POST con CSRF.

La vista independiente reutiliza cabecera, cambio de tema, Inter, superficies
y foco visible de Escanor. `resources/css/platforms.css` añade únicamente las
reglas de sus acciones dentro del ámbito administrativo existente; no incorpora
tokens ni un sistema visual nuevo.

La verificación dirigida pasó 22 pruebas y 168 aserciones; la compilación también
pasó. Se comprobaron teclado, destino autorizado, tema oscuro y ausencia de
desbordamiento entre 320 y 2858 px con datos ficticios aislados. Capturas:
`output/playwright/access-denied-*.png`. Esta comprobación no repitió la suite completa.
