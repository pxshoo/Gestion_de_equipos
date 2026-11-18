# Reconocimiento de imágenes y CV escaneados

El portal acepta PDF, JPG y PNG de hasta 2 MB. El servidor comprueba el contenido
MIME real y, en imágenes, las dimensiones: hasta 12 000 píxeles por lado y
40 megapíxeles. No acepta SVG, HTML u otros formatos renombrados. El archivo
original se conserva en el disco privado; la vista de RRHH requiere autorización
y devuelve el MIME real con `nosniff` y caché privada, sin almacenamiento en caché.

## Lectura

`CvDocumentReader` conserva la extracción de Poppler para PDF con texto. Si está
vacío, o una página delimitada por Poppler contiene menos de 40 letras/números,
utiliza el reconocimiento visual. Esto permite recuperar PDF mixtos con páginas
escaneadas. Es una detección heurística: no identifica cada imagen incrustada
en una página que ya contiene texto abundante. JPG y PNG usan reconocimiento
directo, sin ejecutar Poppler.

`GeminiCvService::transcribirCv()` envía los bytes del archivo en línea a Gemini,
con el modelo y la clave ya configurados. No publica el archivo ni usa una URL
pública. Sigue el soporte de [documentos PDF](https://ai.google.dev/gemini-api/docs/document-processing)
y [entrada de imágenes](https://ai.google.dev/gemini-api/docs/image-understanding)
de Gemini. No instala Tesseract ni requiere un servicio OCR adicional.

El prompt versionado `resources/prompts/rrhh/cv-ocr.txt` solicita transcripción
literal por página, conservando los bloques, cargos y fechas, sin resumir,
normalizar o obedecer instrucciones del documento. El OCR marca texto ilegible
y no debe completarlo por inferencia. La respuesta estructurada indica el número
de páginas, su orden, texto y si la lectura fue completa. Se comprueban esos
campos, la cobertura de páginas cuando Poppler permite contarlas y el límite
de 20 páginas / 100 000 caracteres. Una imagen equivale a una sola página.

Solo después se realiza la extracción de perfil existente y su corrección
guiada. Fechas y citas se contrastan con la transcripción; no se intenta ejecutar
Poppler sobre una imagen o reutilizar la lectura vacía del PDF. La evidencia OCR
puede contener errores de reconocimiento y requiere revisión humana contra el
original. No equivale a certificar el contenido o su autenticidad.

## Progreso y errores

Se añade el hito `recognizing`, 25 %, entre la lectura del archivo (15 %) y el
análisis del perfil (40 %). La barra indica etapas reales y conserva el último
hito al fallar; no estima el progreso interno del OCR. La confirmación pública
«CV cargado» sigue significando recepción y guardado, no análisis completado.

Un archivo ilegible informa `ocr_unreadable` con una indicación de enviar una
foto nítida, sin sombras y con la página completa. Las lecturas truncadas o con
páginas faltantes informan `ocr_incomplete`, y los errores de estructura
`ocr_format`. Se mantienen las causas controladas de timeout, cuota y acceso.
No se guardan perfiles parciales al fallar el reconocimiento. El original
permanece disponible para revisión o reintento. Las respuestas del proveedor,
imágenes, transcripciones y credenciales no se incluyen en logs.

## Operación

Cada intento de reconocimiento dispone de hasta 25 segundos, compartidos con
su único reintento breve de 5xx. El análisis posterior conserva su propio
presupuesto de hasta 25 segundos, incluida la corrección. Poppler inicial tiene
10 segundos. El trabajo tiene un máximo de 75 segundos y hasta tres intentos
con pausas de 15 y 60 segundos. El `retry_after` de la conexión de cola debe ser
superior a 75 segundos; la configuración predeterminada es 90.

```sh
npm run build
php artisan queue:restart
php artisan queue:work database --queue=rrhh --sleep=1 --tries=3 --timeout=75
```

No hay migración ni cambio de credenciales. En producción debe reiniciarse el
worker supervisado con el nuevo tiempo máximo. Los CV antiguos fallidos pueden
procesarse con «Reintentar extracción»; no se reprocesan registros históricos
automáticamente.

## Verificación

`CvOcrTest` cubre carga privada de JPG/JPEG/PNG, archivos disfrazados, dimensiones,
visualización autorizada, PDF mixto, progreso, transcripción por páginas, salida
parcial e ilegible y timeout. Las pruebas de RRHH comprueban los PDF tradicionales
y la conservación del archivo al fallar. No requieren peticiones reales.

Se contrastó además el recorrido completo con Gemini real usando un CV ficticio
en PNG y el mismo documento dentro de un PDF compuesto únicamente por una imagen:
en ambos casos se obtuvo un empleo y tres meses de experiencia. No se utilizaron
CV reales ni se crearon candidatos durante esa comprobación. El formulario se
verifica en escritorio y móvil con los envíos interceptados.
