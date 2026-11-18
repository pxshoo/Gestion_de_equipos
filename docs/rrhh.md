# Módulo ATS / Recursos Humanos

## Acceso

- Portal público: `GET /postular`; envío: `POST /postular`, campo `cv` (PDF, JPG o PNG, máximo 2 MB).
- El envío con `Accept: application/json` devuelve `201` con `success: true` y
  `message` solo después de guardar el archivo privado y encolar su extracción.
  La tarjeta muestra entonces «CV cargado» sin recargar la página. La validación
  devuelve `422`; un fallo de guardado revierte el registro y archivo, y devuelve
  `500` con un error controlado. No se incluyen IDs ni rutas privadas en la
  respuesta. El envío HTML conserva la redirección y confirmación de sesión.
- Panel: `GET /rrhh`, requiere sesión y permiso `can_manage_hr` o superadministrador.
- CV privado: `GET /rrhh/candidatos/{candidato}/cv`, con los mismos permisos.
- Estado: `PATCH /rrhh/candidatos/{candidato}/status`, JSON `{"status":"entrevista"}` y token CSRF.
- Eliminación: `DELETE /rrhh/candidatos/{candidato}` elimina la postulación y su CV privado, con los mismos permisos.
- Excel: `GET /rrhh/candidatos/export?search=Laravel`, con los mismos permisos de RRHH.
- Estados: `nuevo`, `entrevista`, `contratado`, `rechazado`.
- El superadministrador puede asignar el permiso desde **Accesos → Editar usuario → Puede gestionar Recursos Humanos**.

## Normalización de cargos y formación

La extracción exige que `education_level` contenga la carrera y su especialidad,
no solo «Ingeniería» o «Técnico de Nivel Superior». El prompt conserva el estado
académico explícito (Titulado, Egresado, Estudiante o Cursando) y separa la carrera
de los cargos desempeñados. Si Gemini devuelve un nivel genérico,
`CvEducationResolver` busca un nombre concreto en las secciones académicas del
texto del PDF, respetando la separación entre columnas. No completa especialidades
desde habilidades, empleos, requisitos de ofertas ni universidades. Sin una carrera
explícita se mantiene el dato genérico o null. Esta comprobación no genera otra
consulta a Gemini. Los CV completados con formación genérica ofrecen el botón
«Actualizar formación», bajo los mismos permisos y bloqueo contra trabajos duplicados.

`config/rrhh.php` contiene un catálogo de equivalencias explícitas, ampliable sin
consultar a Gemini. `CvTitleNormalizer` ignora diferencias de mayúsculas, tildes,
puntuación y espacios para reconocer nombres completos. Por ejemplo, «Ing.
informático», «Ingeniero informático» e «Ingeniería en informática» se presentan
como **Ingeniería en Informática** en formación y **Ingeniero en Informática**
cuando el dato corresponde al cargo de un empleo.

El catálogo separa ingeniería, ingeniería civil y títulos técnicos. Conserva
aclaraciones como `(Estudiante)`, `(Egresado)` o especialidades; no deduce que una
persona terminó una carrera ni modifica la antigüedad. Si un nombre es ambiguo,
compuesto o no tiene una equivalencia explícita, se conserva tal como se recibió.

La normalización se aplica al leer la vista y exportar Educación, por lo que
también funciona con los CV existentes. Los valores de `education_level`,
`work_experience.*.role` y las citas permanecen intactos en la base de datos. La
vista conserva el nombre original en el atributo `title` y la experiencia sigue
mostrando la cita del PDF. No necesita migración ni reprocesamiento de CV.

El buscador general expande las equivalencias en formación y en los cargos
laborales del JSON; el filtro Formación aplica las mismas equivalencias solamente
a `education_level`. Los filtros del listado y del Excel comparten la consulta.
Las consultas parciales o con estado académico siguen siendo búsquedas literales.
Al modificar el catálogo en producción, reconstruir la configuración con
`php artisan config:cache`.

## Instalación

```sh
composer install
php artisan migrate
npm install
npm run build
```

Configurar en `.env` (sin publicar la clave):

```dotenv
GEMINI_API_KEY=tu_clave
GEMINI_MODEL=gemini-3.1-flash-lite
PDFTOTEXT_BINARY="C:/ruta/poppler/Library/bin/pdftotext.exe"
```

El servicio usa `gemini-3.1-flash-lite` como valor predeterminado configurable.
Es necesario indicar un modelo disponible en la cuenta que
soporte `generateContent`, salida JSON y temperatura 0.1. No se realizan llamadas
reales a Gemini durante las pruebas automatizadas.

Spatie requiere el ejecutable `pdftotext` (Poppler/Xpdf) además de la dependencia PHP.
En Linux puede instalarse con `sudo apt-get install poppler-utils`; en Windows,
instalar Poppler/Xpdf y definir la ruta absoluta al ejecutable. Comprobar con
`pdftotext -v` o ejecutando directamente la ruta configurada. Para configuración
cacheada, volver a ejecutar `php artisan config:cache` después de cambiar `.env`.

La variable `PDFTOTEXT_BINARY` es obligatoria: el contenedor valida que el archivo
exista y tenga permisos de lectura y ejecución. Ver la [guía de instalación para
Windows y cPanel](pdftotext.md) para descargas y comprobaciones.

Fuentes: [Spatie](https://github.com/spatie/pdf-to-text),
[modelos Gemini](https://firebase.google.com/docs/ai-logic/models?api=dev).

## Comportamiento

Los archivos se guardan en `storage/app/private/cvs` usando nombres generados. No se
publican mediante `storage:link`. El contenido se envía a Gemini para extracción; no se
clasifica ni se decide automáticamente el estado del candidato. El portal informa
al postulante de este procesamiento. Las imágenes y PDF escaneados usan
[reconocimiento visual con Gemini](rrhh-ocr.md). El texto se limita a 100.000 caracteres y la subida a cinco
intentos por minuto por IP.

Los campos extraídos admiten null. `skills` se declara con `jsonb()` en la migración:
PostgreSQL usa JSONB, MySQL usa JSON y SQLite usa texto según la gramática de Laravel.
La IA no controla `user_id`, ruta del archivo ni estado. Si el procesamiento falla,
el CV y la postulación se conservan para revisión manual y reintento. Los errores públicos no incluyen
el texto del CV, claves ni respuestas del proveedor.

Los meses del gráfico incluyen el mes actual y los cinco anteriores, con valores
cero para meses sin postulaciones. El panel pagina 10 candidatos por página.
El buscador GET `search` filtra por nombre, apellido, nivel educativo y habilidades,
y conserva el término en los enlaces de paginación. PostgreSQL usa `ILIKE` y
`skills::text ILIKE ?` para coincidencias parciales dentro del JSONB, con parámetros
enlazados. MySQL convierte las listas JSON a texto y aplica `LOWER()` antes de
comparar para ignorar mayúsculas. SQLite lee los elementos con `json_each()` para
decodificar tildes y aplica `LOWER()` y `LIKE`. El gráfico mantiene el total de
postulaciones según «Día / Mes / Año»: últimos 30 días, 6 meses o 5 años.
La opción inicial es mensual; el período se valida como `chart_period` y no
se mezcla con los filtros del listado ni con la exportación.

El botón **Exportar a Excel** descarga `candidatos.xlsx` con todas las coincidencias
del filtro actual, aunque ocupen varias páginas. Sin búsqueda exporta todos los
candidatos. El listado y `CandidatosExport` comparten el scope `filtrar()` del
modelo. Se exportan nombre, apellidos, correo, teléfono, años de experiencia,
habilidades técnicas, habilidades blandas y certificaciones en columnas separadas,
educación y estado, además de la fecha de postulación y el procesamiento del CV.
El archivo usa el isotipo y la paleta de Escanor, un encabezado con fecha y filtros
aplicados, y un resumen de los resultados por estado de procesamiento. La marca
ocupa A:D con la altura original de tres filas, título de 21 puntos e isotipo
de 64 px; E:H muestra los filtros e I:L el total y la fecha. Se reduce el ancho
de las columnas manteniendo el tamaño de letra. Debajo aparecen el resumen de CV
y los cuatro estados de selección, como en la web. El listado comienza en la fila 9 y separa contacto,
experiencia, habilidades técnicas, habilidades blandas, certificaciones, formación
y seguimiento con encabezados propios. Las habilidades
y certificaciones se muestran en líneas separadas dentro de cada celda, con anchos
controlados y ajuste de texto. Toda la hoja se desplaza libremente, sin paneles
divididos ni filas o columnas inmovilizadas; las columnas permiten filtrar en Excel. La impresión
usa orientación horizontal y repite los encabezados en cada página. Si no hay
coincidencias, conserva las secciones y muestra un aviso explícito.
Los textos se guardan como texto de Excel, conservando teléfonos y evitando
interpretarlos como fórmulas. Los datos extraídos y las certificaciones declaradas
siguen sujetos a revisión humana; no se incluyen rutas privadas ni el contenido del PDF.

Las categorías se guardan como arrays JSONB en `technical_skills`, `soft_skills`
y `certifications`; `skills` conserva la unión de habilidades técnicas y blandas
para compatibilidad. El buscador incluye todas las listas. Las certificaciones son
las declaradas explícitamente en el CV, no verificadas: conocer una tecnología no
implica estar certificado. Las listas vacías muestran «No informadas»; null indica
que un registro antiguo aún necesita extracción. El botón «Clasificar habilidades»
permite reprocesarlo desde su CV privado, en segundo plano y sin cambiar su estado
de selección. No se asignan habilidades blandas por inferencia a partir del cargo.

## Verificación

La recepción del CV guarda la postulación y un trabajo en la cola `rrhh` de la
conexión `database`, sin esperar a Gemini. El trabajo `ProcesarCv` extrae texto y
actualiza los datos en segundo plano. Usa hasta tres intentos, pausas de 15 y 60
segundos, un presupuesto compartido máximo de 25 segundos para Gemini por intento
(consulta, recuperación HTTP y corrección), hasta 25 adicionales si se necesita
reconocimiento visual y 10 para la lectura inicial de Poppler. El trabajo dispone
de 75 segundos y el `retry_after` de la cola debe ser superior (90 por defecto). El panel
indica extracción pendiente o fallida y permite reintentar con permiso de RRHH.
Los registros incluyen etapa, duración y causa controlada, sin texto del CV.

## Ejecución del procesador

En desarrollo, `composer dev` inicia servidor, Vite y el procesador de RRHH.
Si se ejecuta solo `php artisan serve`, abrir otra terminal con:

```sh
php artisan queue:work database --queue=rrhh --sleep=1 --tries=3 --timeout=75
```

En cPanel, configurar un worker supervisado o un cron cada minuto, con la ruta
real al PHP del dominio y a la aplicación (el segundo plano es necesario para
completar la extracción; la recepción sigue funcionando si el worker está parado):

```sh
* * * * * /usr/bin/flock -n /home/TU_USUARIO/rrhh-worker.lock /RUTA/AL/PHP /home/TU_USUARIO/gestion_equipos/artisan queue:work database --queue=rrhh --stop-when-empty --max-time=80 --tries=3 --timeout=75 >> /home/TU_USUARIO/gestion_equipos/storage/logs/rrhh-worker.log 2>&1
```

Aplicar migraciones antes de iniciar el worker. Tras desplegar cambios o editar
credenciales, reiniciarlo con `php artisan queue:restart`. `GEMINI_TIMEOUT=25`
se configura en `.env` y se lee mediante `config()`; el servicio limita el máximo
a 25 segundos para mantenerlo dentro del tiempo del worker.

## Pruebas

```sh
php artisan test --filter=RrhhTest
npm run build
```

Las pruebas usan SQLite en memoria, almacenamiento temporal y respuestas simuladas
de Gemini y del extractor PDF. No requieren credenciales ni ejecutable `pdftotext`.

## Extracción de experiencia laboral

La migración `2026_11_13_000001` agrega `experience_months`, `experience_source`
y `work_experience`. Gemini devuelve empleos con cargo, empresa, fechas normalizadas,
indicador de empleo actual y una cita literal del documento. Se exige una respuesta
JSON con esquema; las citas se contrastan con el texto extraído del PDF. Poppler
usa `-layout -enc UTF-8` para conservar espacios y columnas. Si hace falta
reconocimiento visual, las citas se contrastan con la transcripción de Gemini;
la revisión humana sigue teniendo acceso al archivo original.

`CvEmploymentEvidence` compara palabras completas normalizando espacios, tildes y
puntuación. Prefiere la cita en orden original; admite que Gemini haya cambiado
el orden de las columnas únicamente si todas sus palabras aparecen en una misma
zona del documento, con un margen máximo de ocho palabras intermedias. Comprueba
que esa zona contenga el cargo o la empresa, los meses/años de cada fecha y una
referencia de actualidad si corresponde. No busca palabras dispersas por todo el
CV ni acepta fechas ajenas a la cita. Guarda como `source` el fragmento original
del PDF, conservando sus saltos de línea, para que RRHH pueda contrastarlo.

Si una cita no se puede comprobar en el texto con `-layout`, `ProcesarCv` extrae
el mismo archivo una segunda vez en orden de lectura (`-enc UTF-8`, sin `-layout`),
con un máximo de cinco segundos. Esto evita intercalar datos de la columna
izquierda dentro de un empleo situado en la derecha. La segunda lectura solo se
realiza una vez cuando hace falta: primero se valida la respuesta ya recibida
contra ambas lecturas del PDF. Cada empleo debe conservar evidencia
comprobable y sus fechas deben coincidir en al menos una lectura. Los empleos o
fechas que no se pueden corroborar siguen rechazándose.

Si persiste una evidencia inválida, el servicio pide a Gemini una sola corrección
con el error concreto de cada campo, el texto original y la lectura alternativa.
También corrige JSON ilegible, listas o tipos incorrectos y salidas truncadas,
si queda tiempo dentro del mismo presupuesto. La corrección se valida de nuevo
y no puede descartar empleos ya comprobados. Nunca se guarda un perfil parcial
para eludir el error. Ver [los límites y pruebas de recuperación](rrhh-progreso.md#corrección-guiada-por-el-error).

`CvExperienceCalculator` calcula en Laravel la unión de los intervalos mensuales:

- Solo años: 2020–2025 equivale a 60 meses, sin inventar meses concretos.
- Meses conocidos: enero–marzo incluye enero, febrero y marzo (3 meses).
- Se suman períodos separados y se elimina la duplicación de meses simultáneos.
- Actualidad incluye el mes de procesamiento; se excluyen períodos futuros.
- Una fecha final ausente no implica empleo actual. Los períodos incompletos no
  se inventan; si hay otros calculables se indica que el cálculo es parcial.
- Si no hay períodos calculables se usa una duración total explícita, cuando
  exista. Esa declaración nunca se suma a los empleos. Sin datos se conserva null.
- En ayudantías o prácticas, `2026-1` y `2026-2` pueden ser períodos académicos.
  El prompt impide convertir esos períodos en enero y febrero sin confirmación
  del CV. Si únicamente se puede confirmar el año y no hay duración suficiente,
  la experiencia queda sin calcular en lugar de inventar meses.

Los años sin meses representan una estimación con la convención anterior.
`years_of_experience` conserva los años completos para compatibilidad; el panel
y el Excel muestran los meses adicionales. Los filtros comparan meses, por lo
que un máximo de 5 años excluye 5 años y 3 meses. Los registros antiguos conservan
su valor hasta que RRHH pulse «Recalcular experiencia» o «Clasificar habilidades».
El detalle «Ver experiencia extraída» permite revisar fechas y citas.

## Uso del panel de filtros

El panel desplegable divide los criterios en habilidades/certificaciones,
formaci?n/experiencia y proceso de selecci?n. Los filtros se combinan con AND.
En habilidades t?cnicas, blandas y certificaciones, cada t?rmino separado por
coma es obligatorio dentro de esa categor?a; se permiten coincidencias parciales
y se ignoran may?sculas. La b?squeda general sigue incluyendo las listas antiguas
`skills`; los filtros por categor?a requieren que el CV ya est? clasificado.

El rango de experiencia incluye cero y excluye datos desconocidos. Certificaciones
distingue listas no vac?as, listas vac?as (no informadas) y null (extracci?n
pendiente). Las fechas incluyen ambos d?as completos. Los criterios se validan
con `FiltrarCandidatosRequest` para el listado y la exportaci?n. El gr?fico sigue
mostrando el resumen general; el contador, el listado y Excel respetan los filtros.

Los chips permiten quitar un criterio; Limpiar todo vuelve al listado base.
Aplicar filtros reinicia la paginaci?n. Exportar descarga todos los resultados
aplicados, no los cambios del formulario que a?n no se han enviado. Actualizar
resultados vuelve a consultar conservando los filtros para revisar CV reci?n
procesados, sin recargar autom?ticamente mientras se edita el formulario.
