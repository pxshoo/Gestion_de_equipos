# Cargos de postulación

El portal solicita un cargo antes de enviar el CV. Inicialmente están disponibles:

- Practicante de Informática.
- Practicante de Electricidad.
- Practicante de Administración.
- Practicante de Planificación y Proyectos.

El catálogo se guarda en `cargos_postulacion`, mediante `CargoPostulacion`.
Cada cargo tiene código estable, nombre y estado de publicación. Su código se
guarda en `candidatos.applied_position`; sus etiquetas se comparten entre el
portal, filtros, categorías, tarjetas, ficha y Excel. Los cuatro códigos iniciales
se conservan, sin reclasificar las postulaciones existentes. La constante histórica
de `Candidato` sirve solo como respaldo de etiquetas anteriores, no como catálogo
para nuevas postulaciones.

## Administrar desde RRHH

El panel «Cargos para postular», ubicado antes de los filtros, permite agregar un
cargo y publicarlo inmediatamente. Solo acceden usuarios autenticados con permiso
de RRHH o superadministradores; se utilizan los mismos permisos del módulo.

El nombre admite hasta 120 caracteres. Se recortan y unifican los espacios y se
rechazan duplicados ignorando mayúsculas y tildes, con respaldo de un índice único
en base de datos. Los códigos se generan internamente y no dependen del nombre.

«Administrar cargos» permite pausar o volver a publicar. Pausar oculta la opción
para nuevas postulaciones y el servidor rechaza formularios antiguos que intenten
enviarla. Se conservan candidatos, etiquetas, filtros y exportaciones del cargo.
Si no queda ningún cargo activo, el portal explica la situación y deshabilita el
envío. No se implementa eliminación ni cambio de nombre en este panel.

## Registro y extracción

El servidor exige una clave válida y activa antes de guardar el archivo o encolar el
procesamiento. El envío tradicional conserva la selección cuando hay errores;
el envío asíncrono muestra también los errores del cargo. Al iniciar otra
postulación se reinician tanto el archivo como la selección.

El cargo solicitado es una elección de la persona, no una inferencia del CV.
Gemini puede extraer formación y experiencia, pero el trabajo de procesamiento
no puede modificar `applied_position` mediante su respuesta. La elección está
disponible incluso si la lectura del CV está pendiente o falla.

## Listado y exportación

RRHH muestra los cargos registrados, un filtro visible y secciones de tarjetas
por el cargo solicitado. El buscador reconoce los nombres del catálogo con o sin
tildes. Cada acceso conserva los demás filtros y comienza en la primera página.

Los totales por cargo aplican los demás filtros e incluyen todas las páginas.
El listado conserva la paginación de diez candidatos y el orden reciente dentro
de cada sección de la página actual. Cuando hay varias páginas, el encabezado de
cada sección aclara cuántos candidatos se ven en esa página. Seleccionar un cargo
permite recorrer solo sus postulaciones.

Las postulaciones anteriores permanecen con un valor nulo y se muestran en
«Sin cargo indicado»; no se les asigna un cargo inventado. El filtro `sin_cargo`
consulta ese grupo, pero no es una opción válida para nuevas postulaciones.

Las tarjetas usan tres columnas desde 1280 px, dos entre 1024 y 1279 px y una
en pantallas menores. El relleno es de 16 px y las filas de contenido compartidas
mantienen alineadas las secciones de cada grupo. En tres columnas, los botones
de detalles y CV se apilan para conservar etiquetas legibles y controles cómodos.

La exportación utiliza los mismos filtros, sin paginación, e incorpora la columna
M «Cargo de postulación», con ajuste de texto y filtro de Excel. Los controles de
acceso y las protecciones de texto contra fórmulas se mantienen.

## Despliegue y comprobaciones

Aplicar `php artisan migrate --force` antes de activar el código nuevo, y publicar
los recursos compilados mediante el procedimiento habitual de Vite. La migración
`2026_11_17_000002_add_applied_position_to_candidatos_table.php` es aditiva: crea
una columna nullable con índice. Ya se aplicó en la base de datos local.

La migración `2026_11_17_000003_create_cargos_postulacion_table.php` crea el catálogo
y publica los cuatro cargos iniciales conservando sus códigos. También se aplicó
en la base de datos local. En otros entornos, aplicar ambas migraciones antes de
activar las vistas y validaciones nuevas.

Validación: suite completa de 277 pruebas y 1.575 aserciones sin fallos, con avisos
preexistentes de obsolescencia de PDO bajo PHP 8.5. Las pruebas cubren rechazo de
cargos inválidos, las cuatro opciones, persistencia antes y después de Gemini,
búsqueda, filtros, datos anteriores, contadores, paginación y Excel. Tras mejorar
el texto de ayuda se verificó de nuevo el conjunto específico de cargos.

La revisión en navegador usa una base SQLite temporal y datos sintéticos; incluye
un envío real aislado con respuesta 201, selección obligatoria, reinicio del
formulario, categorías, ficha, tema oscuro y anchuras entre 320 y 2876 px. Las
capturas `output/playwright/positions-*.png` muestran el portal y vistas del
listado desplazadas hasta la sección de candidatos. El catálogo se comprobó además
con creación, publicación y pausa reales en una base SQLite aislada; duplicados,
errores, tema oscuro y anchuras de 320 a 1440 px. Capturas del panel:
`output/playwright/position-management-*.png`.
