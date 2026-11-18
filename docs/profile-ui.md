# Interfaz de Mi perfil

La cuenta autenticada usa la identidad existente de Escanor. Es una extensión de
esa interfaz, sin un sistema visual nuevo. La vista elige
`<x-app-layout brand="escanor">` y el título «Mi perfil | Escanor».

## Presentación

Se conservan Inter, el fondo amarillo pastel (`#fff8e6`), las superficies blancas,
los textos y los tonos semánticos de `resources/css/rrhh-admin.css`. Los botones
de guardado de esta pantalla usan azul Escanor (`#06488f`); esto no cambia la
acción dorada del listado de RRHH. Las iniciales usan el fondo y texto dorados
existentes. El tema oscuro hereda los tokens administrativos y adapta los
botones, errores y confirmaciones.

La composición usa un contenedor de hasta 1280 px. Desde 1024 px, una columna
de identidad y anclas de 240 px acompaña los formularios; permanece visible al
desplazarse. Por debajo se apila en una columna, con desplazamiento natural.
Nombre y correo, y nueva contraseña y confirmación, comparten dos columnas
desde 640 px. La contraseña actual aparece antes y la eliminación ocupa una
sección independiente.

Los paneles tienen radio de 16 px, relleno de 24/32 px y separación de 24 px;
la separación entre columnas es de 32 px. El título usa `text-3xl` (30 px), los
encabezados de sección 18 px y el texto habitual 14 px. Los campos usan 16 px
en móvil y 14 px desde 640 px. Se conservan el movimiento compartido y la
preferencia de movimiento reducido de `public/css/app-motion.css`.

## Archivos y contratos

- `resources/css/profile.css`: estilos limitados a la pantalla de perfil dentro
  de `body.hr-admin.hr-ui`; importados por `resources/css/app.css`.
- `resources/views/profile/edit.blade.php`: identidad, navegación por anclas y
  composición. `aria-current="location"` sigue el fragmento de la URL.
- `resources/views/profile/partials/`: información personal, contraseña y
  eliminación. Se mantienen `PATCH profile.update`, `PUT password.update` y
  `DELETE profile.destroy`, los tokens CSRF y los grupos de errores existentes.
- `resources/views/components/profile/password-input.blade.php`: campo con
  estado local de visibilidad; cada botón controla solo su campo e informa
  `aria-controls`, `aria-pressed` y «Mostrar/Ocultar contraseña». Los iconos SVG
  `eye` y `eye-off` se resuelven en el componente compartido `rrhh/icon`.
- La navegación compartida comprueba `puedeGestionarRRHH()` en escritorio y
  móvil. La marca enlaza a RRHH para usuarios autorizados y al dashboard para
  los demás; el enlace de RRHH respeta ese mismo permiso.

Los campos tienen etiquetas y asocian los errores mediante `aria-invalid` y
`aria-describedby`. El guardado muestra una confirmación persistente con
`role="status"`. Se conserva el reenvío de verificación del correo cuando
corresponde.

La eliminación abre un `dialog` nativo con `showModal()`, descripción y
contraseña obligatoria. El foco inicial va a esa contraseña. Cancelar o Escape
cierran el diálogo, restauran el foco al disparador y el desplazamiento previo.
Los errores del grupo `userDeletion` vuelven a abrirlo al renderizar la página.

## Verificación y límites

La revisión final aceptó el resultado para entrega sin correcciones materiales.
La implementación se contrastó con `docs/rrhh-ui.md`, los tokens administrativos,
el movimiento compartido y las capturas del resultado.

La validación de implementación registró 24 comprobaciones de navegador:
ausencia de desbordamiento horizontal a 320, 390, 768, 1024, 1440 y 2834 px;
controles de visibilidad independientes; anclas; estados del diálogo; errores
asociados; confirmaciones; permisos de navegación y ausencia de errores de
JavaScript. La comprobación de anclas esperó la actualización de `hashchange`;
la primera lectura inmediata era prematura. Las relaciones de contraste
registradas fueron 3,13:1 para borde de campo, 9,01:1 para botón y 4,76:1 para
texto secundario. No equivalen a una auditoría completa de accesibilidad.

El diálogo usa la modalidad e inactividad del fondo proporcionadas por el
navegador; no se afirma haber validado un bucle de foco personalizado.
`Shift+Tab` puede alcanzar la interfaz del navegador.

`npm run build` pasó. `ProfileTest` y `PasswordUpdateTest` pasaron con siete
pruebas y 29 aserciones; persistieron avisos de obsolescencia preexistentes de
PHP 8.5. El detector de la revisión no registró hallazgos en los objetivos
modificados.

Las capturas están en `output/playwright/profile-redesign-{desktop,mobile,wide,errors,dialog-mobile,dark-mobile}.png`
y sus copias de revisión en `.impeccable/review/profile-*.png`. Usan datos
sintéticos («Francisco González» y `example.com`), sin cambios de datos reales
ni de base de datos. Esta documentación se basa en lectura de código y de la
captura de escritorio, además del registro de validación de la implementación;
no repite las pruebas de navegador.

## Desfase preexistente

`PRODUCT.md` todavía describe carga exclusiva de PDF con texto seleccionable
y ausencia de OCR. El código actual de `ProcesarCv` y `GeminiCvService`, junto
con `docs/rrhh.md`, contempla reconocimiento de imágenes y PDF escaneados.
Se registra este desfase sin corregirlo: queda fuera del cambio de perfil y
no se convierte en una regla de interfaz. `PRODUCT.md`, `DESIGN.md` y el
sidecar del sistema visual se preservan.
