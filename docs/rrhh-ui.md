# Interfaces de Recursos Humanos

El panel administrativo sigue la dirección corporativa solicitada por el usuario:
fondo amarillo pastel (`#fff8e6`), superficies blancas, títulos `slate-900` (`#0f172a`),
texto secundario `slate-500` (`#64748b`) y los colores originales de Escanor:
azul `#06488f`, morado `#6b408e` y dorado `#efb400`, tomado del león.
Las acciones primarias usan dorado con texto azul oscuro. Habilidades técnicas y
entrevistas usan morado; habilidades blandas y postulaciones nuevas, azul;
certificaciones y contratados, dorado. Etiquetas e iconos complementan el color.
El rojo se reserva para rechazo, eliminación y fallos. El tema oscuro adapta
los fondos y tonos de texto para mantener el contraste.

La cabecera de Recursos Humanos usa azul Escanor `#06488f`, título blanco,
texto secundario azul claro y acceso al portal en dorado. El amarillo pastel
se limita al fondo de la página; los campos y secciones interiores conservan
sus superficies claras. El tema oscuro mantiene su fondo oscuro.

Los filtros y las postulaciones se presentan en dos secciones independientes.
«Filtros de candidatos» agrupa búsqueda, filtros avanzados, filtros activos,
actualización y exportación. «Postulantes» contiene el contador de resultados,
las tarjetas, el estado vacío y la paginación. Ambas secciones comparten ancho
y quedan separadas por 24/32 px del fondo amarillo pastel. Permanecen dentro
del mismo componente Alpine para conservar los desplegables y el seguimiento.
Los filtros avanzados empiezan cerrados, incluso cuando hay filtros activos.
«Mostrar filtros» abre el panel y «Mostrar menos» lo cierra; los valores, chips
de filtros activos y avisos de validación permanecen disponibles.

Los estilos administrativos están encapsulados en `resources/css/rrhh-admin.css`,
importado por `app.css` y limitado a `body.hr-admin.hr-ui`. La escala de espacios
es de 4 px, con rellenos de 24/32 px y separaciones principales de 24/32 px.
Los contenedores usan radios de 16 px, borde `slate-100` y sombra
`0 2px 8px rgb(0 0 0 / 0.04)`. Las interacciones tienen transiciones de 200 ms,
foco visible y una elevación de 2 px en tarjetas al pasar el puntero, respetando
la preferencia de movimiento reducido.

El portal público conserva su paleta Escanor: azul `#06488f`, morado `#6b408e`
y amarillo `#efb400`. Ambos módulos mantienen los logos y la mascota originales
de `public/images/rrhh/`; su color de marca no se altera. Se conserva Inter.

## Archivos completos

- `resources/views/rrhh/postular.blade.php`: portal público, carga de PDF,
  archivo seleccionado, validación local de tamaño y avisos de envío.
- `resources/views/rrhh/index.blade.php`: analíticas y listado administrativo.
- `resources/views/rrhh/_analytics.blade.php`: gráfico accesible y estado de los CV.
- `resources/views/rrhh/_scripts.blade.php`: Chart.js y componentes Alpine compartidos
  para progreso, estado y ficha de detalles. Conserva `@push('scripts')`.
- `resources/views/rrhh/_filters.blade.php`: panel de filtros desplegable.
- `resources/views/rrhh/_hero.blade.php`: cabecera con león y accesos por estado.
- `resources/views/rrhh/_candidate-card.blade.php`: tarjeta compartida entre listado
  inicial y actualización de los datos al terminar una extracción.
- `resources/views/rrhh/_processing.blade.php`: barra accesible, etapa, porcentaje,
  intento y explicación del error. Ver `docs/rrhh-progreso.md` para el flujo completo.
- `app/View/Components/AppLayout.php`: opción `brand="escanor"` para el panel.
- `resources/views/layouts/app.blade.php` y `navigation.blade.php`: marca y
  navegación responsiva seleccionadas explícitamente por cada vista.
- `resources/views/components/rrhh/guest-layout.blade.php`: layout público amplio,
  independiente del tamaño de la tarjeta de inicio de sesión.
- `resources/views/components/rrhh/icon.blade.php`: iconos SVG accesibles compartidos.
- `resources/css/app.css`: Tailwind y componentes de estilo limitados a `.hr-ui`.

Cada postulación se presenta como una tarjeta `article`, con nombre, fecha y
selector de estado en la cabecera. El contacto y progreso se sitúan debajo,
seguidos de formación, experiencia y las tres categorías de habilidades.
Las tarjetas usan una columna en móvil y dos desde 1024 px, sin tabla ni
desplazamiento horizontal. La superficie es blanca, con borde gris muy claro,
esquinas de 16 px y sombra suave, sin franjas de estado en el contorno.
Las habilidades muestran tres elementos y las certificaciones dos; «Ver más»
despliega el resto. La experiencia conserva su línea de tiempo y citas originales.
El pie reúne «Ver detalles», «Ver CV original», reintento y eliminación.
Las tarjetas usan 24 px de espacio interior en móvil y 32 px desde 640 px.
El nombre destaca con 18 px y peso 600; contacto y fecha usan 14 px en slate.
El estado se muestra como una píldora con selector nativo superpuesto: conserva
teclado, etiqueta y guardado por AJAX. El foco se indica en el contenedor visible.
Los chips usan fondos suaves morados, azules y dorados; experiencia y formación usan `slate-50`.
«Ver detalles» usa el dorado del león con un cambio de color al pasar el puntero; el CV es una
acción secundaria con borde tenue. Se conservan botones de al menos 44 px y
variantes de contraste en tema oscuro. Las reglas están limitadas al módulo RRHH.

La revisión con Impeccable conserva la identidad existente y la fuente Inter.
Los títulos de habilidades usan 14 px y los chips 12 px; desde
640 px, las habilidades técnicas ocupan el ancho de la tarjeta y las blandas y
certificaciones comparten dos columnas. En móvil se apilan. Los desplegables de
habilidades y experiencia tienen un área de interacción de al menos 44 px.
El foco de teclado, la selección de texto y el cursor de los campos comparten
la paleta de Escanor. Los filtros usan el color de texto del tema activo.
El estado vacío ofrece acceso directo a limpiar filtros o al portal público.

Chart.js 4.4.8 se sirve desde `public/js/vendor/chart.umd.min.js`, con licencia
MIT en `public/js/vendor/chart.LICENSE.md`, para evitar depender del CDN al
mostrar el gráfico. Se conserva la tabla de datos como alternativa accesible.
El selector «Día / Mes / Año» usa `chart_period=day|month|year`: muestra los
últimos 30 días, 6 meses o 5 años, incluyendo el período actual y completando
con cero los intervalos sin postulaciones. Mes es la opción inicial. Título,
contador, etiquetas y tabla cambian juntos; el eje muestra hasta seis etiquetas
sin inclinarlas para conservar la legibilidad en móvil. Los enlaces funcionan
sin JavaScript y conservan los filtros de candidatos. El período no cuenta como
filtro de candidatos ni modifica los resultados del Excel. La selección se
conserva al aplicar filtros, paginar y usar los accesos por estado.

Los CV completados muestran «CV procesado 100 %». Los CV en proceso o con error
conservan barra, etapa e información del fallo. Al finalizar la extracción se
reemplaza únicamente la tarjeta afectada, conservando los eventos de Alpine.
El endpoint conserva la clave `row_html` de su respuesta para compatibilidad;
su contenido ahora es un `article` y el cliente lo lee en un contenedor `div`.
Los cambios de estado en curso posponen el reemplazo hasta completar el guardado.
Los correos y demás datos se escapan con Blade y se ajustan al ancho disponible.

El controlador calcula `hrSummary` con los totales generales de selección y de
procesamiento de CV, independientes de los filtros y la paginación. Los accesos
por estado abren el listado con ese filtro. Al guardar un estado mediante AJAX,
los contadores de selección se actualizan; una respuesta fallida conserva el
recuento anterior. El gráfico utiliza azul y destaca el último mes con dorado,
con un contorno más oscuro para mantener visibles las barras sobre blanco.
Los colores y el contorno se actualizan al cambiar de tema.

## Integración

El portal conserva los colores de Escanor y amplía su composición: cabecera,
contenido y pie comparten un ancho máximo de 1536 px y márgenes alineados.
El cuerpo ocupa como mínimo `100dvh`. Desde 1024 px las columnas se centran
como un conjunto de altura natural, con 48 px de separación y una proporción
de 45 % para la presentación y 55 % para el formulario. En pantallas de
más de 800 px de alto, la tarjeta usa 24 px interiores, 20 px entre grupos y
una zona de archivo de 168–216 px; el título llega a 60 px y el león a 176 px
de ancho. La presentación usa texto de 18 px, los títulos de pasos de 18 px,
sus descripciones de 16 px y sus números en círculos de 40 px. Los pasos
permanecen agrupados, con 24 px entre ellos.
En pantallas bajas se usan 20 px interiores, 12 px entre grupos y una zona
de archivo de al menos 144 px. En móvil se apilan los bloques, con 20/24 px
interiores y textos de ayuda de 14 px. Se conserva el desplazamiento natural
cuando los avisos, el zoom o la pantalla lo requieren; ningún bloque se estira
para rellenar el alto ni se oculta contenido para forzar que quepa.

El envío mantiene el POST nativo y el bloqueo de envíos duplicados. Mientras
se envía, el botón muestra un indicador giratorio, el icono de subida se mueve
suavemente y una señal indeterminada acompaña al texto de estado. No se simulan
porcentajes ni se afirma que Gemini haya terminado. La confirmación se anima
solo cuando el servidor devuelve `session('success')`: aparece el aviso y se
dibuja una marca de verificación. No se añade ninguna espera artificial.
`prefers-reduced-motion` elimina el movimiento y conserva símbolos y mensajes.
La revisión en navegador cubre 1440×900, 1366×768 y 390×844, envío, confirmación,
error, tema oscuro, nombre largo de archivo, PDF inválido y movimiento reducido.
Las simulaciones visuales no crean postulaciones ni envían documentos a Gemini.

El selector del PDF tiene una etiqueta visible y un input nativo accesible por
teclado. Muestra el nombre completo del archivo y su tamaño, sin truncarlo.
Comprueba la extensión, el tipo declarado y el límite de 2 MB antes del envío;
la validación del servidor sigue siendo la autoridad. Al volver mediante el
historial del navegador, se restablece el botón de envío con `pageshow`.

El botón «Ver detalles» de cada tarjeta abre una ficha en un diálogo nativo, con
contacto, licencia de conducir, fechas, formación, experiencia completa y sus
citas, todas las habilidades y certificaciones, y el estado de extracción con
sus errores. Las habilidades antiguas sin categoría también se conservan.
La ficha consulta datos actuales al abrir y permite actualizarlos manualmente.
La ruta `rrhh.candidatos.details` requiere los mismos permisos de RRHH y responde
sin caché; no envía el archivo ni su ruta privada. El contenido se escapa en Blade.
El diálogo mantiene el foco, admite Escape, devuelve el foco al botón de origen
y presenta un solo contenido desplazable entre cabecera y acciones fijas.
En móvil las secciones se apilan; en escritorio el contacto ocupa la columna
lateral. Los archivos `_details-dialog.blade.php` y `_candidate-details.blade.php`
separan la ventana de la ficha que carga por petición.

Estos archivos utilizan las rutas, permisos, modelo y controlador del módulo ATS
ya implementado. Copiar los archivos respetando sus rutas y compilar Tailwind:

```sh
npm run build
```

Acceso público: `/postular`. Administración: `/rrhh`, con sesión y permiso de RRHH.
La validación del servidor sigue siendo obligatoria para los PDF. La comprobación
de tamaño del navegador solo añade feedback antes del envío.

## Verificación

```sh
php artisan test --filter=RrhhTest
```

Revisión en navegador a 320, 390 y 1440 píxeles: carga de archivo, tamaño máximo,
filtros, detalle de experiencia, estado con éxito y fallo simulado y tema oscuro.
Las capturas de revisión usan candidatos ficticios y no modifican las postulaciones.

## Navegación de RRHH e iconos Lucide

`layouts/rrhh-navigation.blade.php` agrupa logo, Dashboard y Recursos Humanos a
la izquierda; gestión de equipos, tema y cuenta a la derecha. Usa la misma
alineación horizontal del contenido, controles de al menos 44 px y una sección
activa azul suave. Desde 1024 px muestra la navegación de escritorio; entre
1024 y 1279 px el acceso a equipos conserva su icono y nombre accesible. En
pantallas más estrechas despliega las secciones y opciones de cuenta mediante
un botón de menú. Escape cierra el desplegable y devuelve el foco a su botón.
Los nombres largos se recortan solo en la cabecera y se muestran completos
dentro del desplegable. El cambio de tema conserva el comportamiento existente.

La biblioteca instalada es `mallardduck/blade-lucide-icons` (Lucide para Blade),
con `blade-ui-kit/blade-icons`. La versión exacta está fijada por `composer.lock`.
`components/rrhh/icon.blade.php` mantiene los nombres ya utilizados por el módulo
y los traduce a iconos oficiales. Renderiza SVG en el servidor, también en los
fragmentos de tarjetas y fichas obtenidos por petición: no requiere CDN ni
reemplazos del DOM mediante JavaScript. Los iconos decorativos llevan
`aria-hidden="true"` y `focusable="false"`; los controles conservan su texto o
nombre accesible. Bootstrap Icons permanece para las pantallas existentes que
lo utilizan.

Al desplegar estos cambios, instalar las dependencias y generar los recursos:

```sh
composer install --no-dev --optimize-autoloader
php artisan icons:cache
npm run build
```

La caché de iconos se genera en cada servidor; no se distribuye la caché local
con rutas absolutas de Windows. La revisión utiliza una base SQLite aislada en
memoria y nombres ficticios. Cubre 320, 390, 768, 1024, 1280 y 1440 px, menús,
Escape, devolución de foco, navegación activa, tema oscuro, nombres largos y
ausencia de desbordamiento horizontal. Los formularios POST se interceptan en
la revisión del navegador para no modificar datos reales.

## Tarjetas de candidatos — 17 de noviembre de 2026

Esta actualización del componente sustituye las descripciones anteriores de
relleno, vistas previas, distribución de habilidades y acciones de la tarjeta.
`resources/css/rrhh-cards.css`, importado por `app.css`, limita sus reglas a
`body.hr-admin.hr-ui` y conserva los tokens de `rrhh-admin.css`: azul Escanor
`#06488f`, fondo de página `--hr-canvas: #fff8e6`, superficies blancas,
neutros slate, variantes oscuras, Inter y radios exteriores de 16 px.
La cabecera, filtros y analíticas conservan sus componentes existentes.

La tarjeta usa 24 px interiores, nombre de 18 px, fecha de 12 px y contacto de
14 px con iconos Lucide. Experiencia y formación comparten una superficie
`--app-bg`. La cuadrícula mantiene dos columnas desde 1024 px y una en móvil;
los pies quedan alineados mediante el crecimiento natural de la tarjeta y
`margin-top: auto`, sin alturas fijas ni recorte de información.

Las tres secciones de habilidades se apilan y muestran inicialmente cuatro
habilidades técnicas, dos blandas y una certificación. Los elementos restantes
permanecen completos en `details` nativos, con «Ver N más» y «Mostrar menos».
Desde 420 px el control se alinea con el título; por debajo queda en el flujo
vertical. La experiencia conserva su desplegable, fechas, explicación del
cálculo y citas originales. Se distinguen extracción pendiente y ausencia de datos.

«Ver detalles» es azul con texto blanco; en oscuro usa azul claro con texto
oscuro. «Ver CV original» es secundario; reintento y eliminación mantienen
etiquetas e iconos discretos. Se conservan controles de al menos 44 px, foco
visible, selector nativo, guardado con confirmación o reversión, diálogo,
formularios con CSRF, confirmación de borrado y acceso protegido al CV.
El chip de habilidades blandas usa `#526177` sobre `#f1f5f9` (5,75:1) y
`#94a3b8` sobre `#1e293b` en oscuro (5,71:1).

Se reutiliza `mallardduck/blade-lucide-icons` 2.0.46, fijado en `composer.lock`,
con nuevos alias en `components/rrhh/icon.blade.php`. Los SVG se renderizan en
servidor y son decorativos; las acciones conservan nombres accesibles. Esta
extensión no añade dependencias npm ni del IDE. El movimiento se detalla en
`docs/app-motion.md`.

La validación de esta entrega pasó `npm run build`, `node --check` y 59 pruebas
de RRHH con 599 aserciones, sin fallos; PHP 8.5 conserva avisos previos de PDO.
Las 26 comprobaciones únicas de navegador cubren guardado, espera y reversión,
tarjetas reemplazadas por Alpine, diálogo con Escape y devolución de foco,
desplegables por teclado, cancelación del borrado y reintento de errores.
No hubo desbordamiento horizontal a 2400, 1440, 1024, 768, 390 y 320 px,
ni errores de JavaScript; se revisaron tema oscuro y movimiento reducido.
Las capturas `output/playwright/rrhh-cards-redesign-*.png` usan datos ficticios
y SQLite en memoria, sin modificar datos reales. La revisión corresponde a
las tarjetas y sus interacciones; no constituye una aprobación de todo el panel.

### Paleta Escanor de las tarjetas — 17 de noviembre de 2026

La ampliación de color mantiene la estructura anterior. Las cabeceras pasan a
azul Escanor `#06488f`, con nombre blanco y fecha azul pálido `#dbeafe`;
las iniciales usan dorado `#ffdf85` con texto `#684600`, inspirado en el león.
La experiencia combina `#edf4fe`, título `#153e6b` y texto secundario `#3b5f87`.
Las habilidades técnicas heredan la pareja morada, las blandas la pareja azul
y las certificaciones la pareja dorada de los tokens existentes. Esto sustituye
el chip gris descrito en la nota anterior: la nueva pareja azul de habilidades
blandas alcanza 7,85:1 en claro y 6,93:1 en oscuro.

Los roles locales `--hr-card-header-*`, `--hr-card-avatar-*`,
`--hr-card-profile-*` y `--hr-card-border` viven en `rrhh-cards.css`;
su variante oscura usa cabecera `#10345b`, perfil `#132b48` y texto claro.
El foco del selector es dorado para destacar sobre la cabecera azul. Los estados
mantienen sus etiquetas y significados; el rojo permanece asociado a errores
y eliminación. La página conserva su fondo amarillo pastel y su identidad.

Compilación completada y 55 comprobaciones de navegador sin fallos: 30 parejas
de contraste de texto en ambos temas, cuatro estados con etiqueta por tema,
foco, desplegables, teclado y ausencia de desbordamiento en 320, 390, 420, 768,
1024 y 1440 px. Se inspeccionó además la simulación de deuteranopía.
Las capturas `output/playwright/rrhh-card-palette-*.png` utilizan datos ficticios
y SQLite en memoria; no se modificaron postulaciones reales.

### Microcarga con identidad Escanor — 17 de noviembre de 2026

Al entrar o recargar RRHH y el portal se muestra brevemente el logo de Escanor.
La ficha reutiliza el mismo componente dentro de su área de carga, con cierre
disponible y estados separados de datos y error. El comportamiento, los límites,
la accesibilidad y las comprobaciones se documentan en `docs/app-motion.md`,
en «Logo en la microcarga». El diseño de las tarjetas y su paleta se conservan.

### Alineación de tarjetas por parejas — 17 de noviembre de 2026

En escritorio, desde 1024 px y cuando el navegador admite filas `subgrid`,
la cuadrícula comparte siete filas por pareja: cabecera, contacto/procesamiento,
perfil, habilidades técnicas, habilidades blandas, certificaciones y acciones.
Cada tarjeta abarca esas siete filas y `hr-card-skills` hereda las tres filas
de habilidades. La altura depende del contenido más largo de cada pareja;
no se fijan alturas ni se recortan textos, errores o listas desplegadas.

El espaciado compartido es de 20 px, sin duplicar los márgenes de contacto ni
el relleno vertical anterior del bloque de habilidades. La cabecera usa dos
columnas y alinea las fechas al pie de la identidad aunque un nombre ocupe
varias líneas. El perfil cerrado coloca su desplegable al final; el pie
mantiene botones arriba y acciones secundarias abajo, incluso cuando solo
una tarjeta muestra un mensaje de guardado. Los tres grupos de habilidades
siguen presentes aunque no tengan datos, para conservar la correspondencia.

En móvil las tarjetas mantienen el flujo independiente existente; los
navegadores sin `subgrid` conservan el diseño flex anterior. El sondeo puede
reemplazar una tarjeta sin mediciones JavaScript ni sincronizadores de altura.
Se mantienen contenido, controles, paleta y animaciones existentes.

Compilación completada y 207 comprobaciones geométricas/de interacción sin
fallos en el navegador: bloques equivalentes con diferencia de 0 px en las
parejas medidas a 1024, 1280, 1440 y 2486 px; nombres largos, procesamiento
oculto/visible, errores, tarjeta impar, listas y experiencia desplegadas,
mensajes de estado y sustitución de fragmentos. También se verificaron
ausencia de desbordamiento y orden natural a 320, 390, 420 y 768 px, tema
oscuro y movimiento reducido. Las capturas
`output/playwright/rrhh-card-alignment-*.png` usan datos ficticios y una base
SQLite aislada en memoria, sin modificar postulaciones reales.

### Bienvenida personal — 17 de noviembre de 2026

La cabecera de RRHH saluda con el primer nombre de la persona autenticada:
«¡Hola, Francisco!», seguido de una bienvenida y una invitación a revisar
postulaciones. `Str::squish` normaliza los espacios antes de tomar el nombre;
Blade escapa su contenido y, si no existe, se muestra «¡Hola!». El nombre
permanece vinculado a la cuenta, sin un saludo fijo para todos los usuarios.
