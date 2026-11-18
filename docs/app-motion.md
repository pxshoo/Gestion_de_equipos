# Movimiento de la aplicación

La aplicación comparte una capa de movimiento local entre las plantillas
Blade/Tailwind y las pantallas Bootstrap existentes. No requiere bibliotecas
adicionales. `layouts/theme-assets.blade.php` carga `public/css/app-motion.css`
y `public/js/app-motion.js` en inventario, reasignaciones, accesos, perfil,
autenticación, recuperación de cuenta, RRHH y el portal público.

## Comportamiento

- La cabecera de Escanor reproduce una bienvenida al cargar o recargar la página:
  el isotipo gira 60 grados hasta su posición original (620 ms) y el nombre se
  revela mediante recorte (440 ms, con 100 ms de desfase). Ocurre una sola vez
  por documento, después de decodificar el logo, sin bloquear el contenido.
  Se aplica al panel de RRHH y al portal; con movimiento reducido permanece
  estática. Los cambios de tema, filtros y sondeos no reinician la animación.
- Los controles responden al foco, la pulsación y los cambios de estado con
  transiciones de 120–200 ms. La navegación subraya el enlace señalado.
- `data-motion-page` confirma la llegada a una vista mediante una transición
  breve de opacidad. El contenido siempre es visible sin JavaScript.
- `data-motion-list` anima hasta seis elementos inicialmente visibles, con un
  desfase máximo de 120 ms. Los elementos insertados o sustituidos reciben una
  transición breve. No hay apariciones condicionadas al desplazamiento.
- Las tarjetas sustituidas por el sondeo de RRHH muestran la actualización.
  Guardar un estado confirma el cambio en su badge. El progreso por etapas usa
  `scaleX` y mantiene los atributos ARIA y el porcentaje real del servidor.
- Los desplegables nativos conservan su semántica y navegación por teclado.
  Los menús Alpine y los modales Bootstrap mantienen sus mecanismos existentes.
  La ficha de RRHH tiene entrada y salida; Escape usa la misma salida y devuelve
  el foco al botón que abrió la ficha.
- El portal envía el PDF con `fetch` y `FormData` desde el componente Alpine
  `cvUpload`. Solo cambia el cuerpo de «Comparte tu currículum», manteniendo su
  altura: el logo gira durante la petición y el check verde se dibuja después
  de confirmar el guardado. «CV cargado» significa archivo recibido y trabajo
  encolado, no extracción terminada. No hay porcentajes ficticios ni demoras
  artificiales. El botón «Subir otro CV» restablece el formulario sin navegar.
- Los formularios nativos indican que se están enviando, sin desactivar el
  botón ni quitar sus valores de la petición. Los manejadores que cancelan el
  evento y el formulario de CV mantienen su propio comportamiento. Volver con
  el navegador restablece este indicador.
- Los loaders de inventario e historial se retiran al estar listo el DOM;
  no esperan imágenes externas ni añaden una demora artificial. Sin JavaScript
  tampoco bloquean el contenido.

## Accesibilidad y rendimiento

`prefers-reduced-motion` elimina desplazamientos y reduce las transiciones a
un cambio inmediato, manteniendo textos, colores, porcentajes y confirmaciones.
También cubre las animaciones antiguas y los gráficos. Los gráficos respetan
cambios de preferencia durante la sesión.

Las animaciones se pausan al ocultar la pestaña y los indicadores de actividad
fuera de pantalla se pausan con `IntersectionObserver`. Los widgets GridStack
animan su contenido, sin alterar la geometría de los elementos arrastrables.
Las animaciones de JavaScript usan Web Animations API; si no está disponible,
las acciones y el contenido siguen funcionando. No hay animaciones perpetuas
de decoración ni observación de todas las mutaciones del documento.

## Integración de componentes nuevos

Conserva los componentes y clases de Tailwind o Bootstrap de cada superficie.
Usa `data-motion-page` una vez por pantalla y `data-motion-list` únicamente en
contenedores de listas donde tenga sentido mostrar inserciones. Para un resultado
de una acción puedes llamar `window.AppMotion?.confirm(elemento)`.
`data-motion-feedback` ofrece una confirmación de opacidad al insertar un aviso.
No añadas esos atributos a todas las secciones ni transformes el contenedor
de un widget arrastrable. `data-motion-submit="off"` permite excluir un formulario
especial del indicador compartido de envío.

## Verificación

La compilación `npm run build` y las 196 pruebas de Laravel pasaron
(993 aserciones). PHP 8.5 emite avisos de deprecación de PDO en la configuración
de Laravel que ya existían. La revisión visual usa una base SQLite temporal con
personas, candidatos y equipos ficticios, sin modificar la base de la aplicación
ni enviar documentos a Gemini.

La revisión en navegador pasó 56 comprobaciones en escritorio (1440 px) y móvil
(390 px), incluyendo menús, apertura/cierre de modales, foco después de Escape,
filtros por teclado, cambio de estado, carga de CV simulada, retorno del navegador
y movimiento reducido. No hubo errores de JavaScript. Las capturas están en
`output/playwright/motion-*.png`.

La carga dentro de la tarjeta tiene 50 comprobaciones adicionales de navegador,
con respuestas interceptadas y documentos ficticios: escritorio, móvil, giro del
logo, confirmación verde, altura estable, bloqueo de envíos duplicados, archivos
inválidos, validación 422, guardado fallido, sesión 419, límite 429, conexión
interrumpida y respuesta sin confirmación. Se conserva el archivo para reintentar;
ante una conexión interrumpida se advierte que el servidor pudo haberlo recibido.
No se reenvía automáticamente. El tiempo máximo de espera del cliente es 60 s.
También se verifican tema oscuro, movimiento reducido y foco accesible. Las
capturas están en `output/playwright/cv-upload-*.png`. Pasaron las 65 pruebas de
RRHH (634 aserciones), incluidas las tres nuevas pruebas del contrato de carga
JSON; la compatibilidad del envío HTML y los permisos se conserva.

## Tarjetas de candidatos — 17 de noviembre de 2026

Los `details.hr-card-disclosure` de experiencia y habilidades conservan el
comportamiento nativo. Al abrir, `AppMotion` revela solo su contenido mediante
opacidad de 0,65 a 1 y `clip-path: inset(0 0 12px 0)` a `inset(0 0 0 0)`,
durante 240 ms con `cubic-bezier(0.16, 1, 0.3, 1)`. El recorte está limitado
a 12 px, incluso en listas extensas; no se anima la altura. El cierre es nativo
y «Mostrar menos» depende de `[open]`, por lo que funciona sin JavaScript.
El manejador delegado también cubre las tarjetas reemplazadas por el sondeo.

El estado mantiene la confirmación existente en su badge. Un icono Lucide gira
solo mientras Alpine indica `saving`; el selector se desactiva durante esa
petición y los mensajes de éxito o fallo conservan su región accesible.
Al pasar el puntero, la tarjeta cambia suavemente de sombra sin desplazarse;
la flecha de «Ver detalles» avanza 3 px con una transición de 200 ms.
`prefers-reduced-motion` evita el giro, la flecha y el reveal; las acciones,
etiquetas, confirmaciones y contenido permanecen disponibles. Se reutiliza la
capa local sin bibliotecas adicionales. `layouts/theme-assets.blade.php` carga
`app-motion.js?v=4`; la hoja de movimiento compartida conserva `?v=3`.

La validación de esta entrega pasó la compilación, la comprobación sintáctica
de JavaScript y las comprobaciones de navegador de movimiento reducido,
teclado, espera, confirmación y reversión de estado. La evidencia y el alcance
del componente están registrados en `docs/rrhh-ui.md`, en la nota de esta fecha.

## Logo en la microcarga — 17 de noviembre de 2026

`x-rrhh.loading-mark` comparte el isotipo original, el nombre Escanor y una
etiqueta accesible entre la entrada de página y la ficha. La animación CSS
`hr-brand-loading-turn` gira el logo en 1200 ms mientras está visible.
Con movimiento reducido el logo permanece estático; el contenido y los
mensajes de estado siguen disponibles. No se añadieron dependencias.

Los layouts de RRHH y el portal incluyen `rrhh._page-loader`. Su cubierta no
intercepta clics y está oculta por defecto para funcionar sin JavaScript.
Un arranque inline la muestra durante la carga inicial o F5 y la retira al
inicializar el documento, con una presencia mínima de 320 ms y una salida
de 140 ms. En movimiento reducido el mínimo es 120 ms, sin salida animada.
Un límite independiente de 2 s evita que una dependencia lenta mantenga la
cubierta; `pagehide` y el retorno desde caché la ocultan inmediatamente.

La ficha muestra el logo dentro de su propio cuerpo, con `aria-busy` y el
refresco desactivado durante la petición. Las respuestas rápidas conservan
una microcarga de 260 ms (100 ms con movimiento reducido); las lentas usan
su duración real y mantienen el límite de petición existente de 10 s.
Datos, carga y error se muestran en estados separados. Cerrar permite abortar;
una respuesta anterior no sustituye la ficha que se abrió después.

Compilación completada y cuatro pruebas de vistas/permisos de RRHH con 52
aserciones, sin fallos. Las 25 comprobaciones de navegador cubren F5, portal,
logo local, respuestas rápidas, error y reintento, cierre durante petición,
devolución de foco, tema oscuro, móvil, movimiento reducido, límite de 2 s,
retorno desde caché y JavaScript desactivado. No hubo excepciones JavaScript.
Las capturas `output/playwright/escanor-*-loading-*.png` usan candidatos
ficticios y una base SQLite en memoria; no acceden a CV reales.
