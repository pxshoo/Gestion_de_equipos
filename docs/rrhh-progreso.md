# Seguimiento del procesamiento de CV

La migración `2026_11_13_000002` guarda etapa, porcentaje, intento y errores
controlados en cada candidato. No se estima el avance interno de Gemini: el
porcentaje representa hitos del flujo y permanece fijo mientras se espera al proveedor.

| Porcentaje | Hito / etapa |
| --- | --- |
| 5 % | CV guardado y trabajo en cola |
| 15 % | Procesador iniciado, leyendo el CV |
| 25 % | Reconociendo imagen o páginas escaneadas, si corresponde |
| 40 % | Texto extraído, consulta a Gemini en curso |
| 75 % | Respuesta recibida, validación de los datos |
| 90 % | Datos validados, guardando el perfil |
| 100 % | Perfil guardado correctamente |

El progreso no alcanza 100 % ante un fallo. Los reintentos conservan el último
porcentaje y explican el error; al comenzar otro intento, el recorrido se reinicia.
Un reintento manual vuelve al 5 %, borra el error anterior y respeta el bloqueo
que impide encolar dos veces la misma extracción.

## Consulta y actualización de la vista

`GET /rrhh/candidatos/progreso?ids[]=1&ids[]=2` requiere `auth` y `can_manage_hr`.
Acepta hasta 20 IDs distintos. Devuelve solo el estado de los registros solicitados
y el HTML de la fila cuando termina o falla; no incluye rutas de almacenamiento
ni respuestas completas de Gemini. La respuesta usa `Cache-Control: private, no-store`.

El panel consulta en lote cada dos segundos únicamente mientras existan CV en
proceso. Pausa consultas en pestañas ocultas y deja de consultar cuando terminan.
Los errores de red muestran un aviso y aumentan el intervalo hasta 15 segundos,
sin marcar el CV como fallido. Una sesión vencida o un permiso revocado detienen
la consulta y piden volver a iniciar sesión.

Al completar el CV, la fila muestra su nombre, experiencia y habilidades sin
recargar la página. Al fallar, muestra causa, etapa, código de referencia, una
sugerencia y el botón de reintento. Los contadores de procesamiento se actualizan
para los CV observados. Se conserva el formulario de búsqueda y la paginación.

`CvProcessingException` contiene únicamente mensajes aptos para mostrarse en el
panel. Distingue errores de PDF, configuración, tiempos de espera, HTTP de Gemini,
respuestas incompletas, JSON inválido, campos incorrectos y evidencia laboral que
no coincide con el documento. No se exponen claves, texto de errores del proveedor
ni excepciones SQL. Los fallos transitorios se reintentan hasta tres veces; los
fallos de configuración o PDF requieren corregir la causa antes de reintentar.

Ante HTTP 500, 502, 503 o 504, el servicio permite un único reintento breve con
una espera aleatoria de 750 a 1250 ms, siempre que queden al menos tres segundos
de presupuesto. Los dos envíos comparten el límite original de 25 segundos:
no se duplican los tiempos de espera del trabajo. Una respuesta correcta se
valida y guarda una sola vez. Este reintento HTTP no se aplica a errores
de acceso, validación ni cuota. La validación dispone de la corrección guiada
descrita más abajo; si persiste el fallo, sigue el mecanismo de la
cola con sus tres intentos y esperas de 15 y 60 segundos. Ningún reintento implica
que el proveedor esté disponible ni permite marcar un perfil como completado
antes de guardarlo. Ver la [guía de reintentos de Google](https://aistudio.google.com/docs/troubleshooting#retry-strategy).

Los porcentajes de CV antiguos fallidos no se reconstruyen a posteriori. Pulsar
«Reintentar extracción» inicia el seguimiento con los nuevos campos.

La validación al 75 % también puede incluir una segunda lectura local del PDF en
orden de lectura, si las columnas intercaladas impiden comprobar una cita laboral.
Esta comprobación reutiliza la respuesta de Gemini, conserva el 75 % hasta validar
y no ensancha la búsqueda para aceptar palabras dispersas o fechas inventadas.

Las fechas laborales aceptan rangos de meses con año compartido, por ejemplo
`Ene-Mar 2026`, `Sep-Nov 2025` o `enero a marzo de 2026`. El año se vincula a
los dos meses expresamente citados; no autoriza meses que no aparezcan en la
evidencia. Esta regla usa nombres de meses para no confundir el día de una fecha
numérica (`01/03/2026`) con un mes de inicio. La cita guardada sigue siendo un
fragmento del PDF original. Después de cambiar servicios de extracción, los
workers persistentes deben recargarse con `php artisan queue:restart` y su
gestor de procesos debe asegurar que vuelvan a iniciarse.

## Instrucciones y ejemplos de extracción

`CvExtractionPrompt` construye las instrucciones de Gemini a partir de
`resources/prompts/rrhh/cv-extraction.txt` y tres ejemplos sintéticos versionados
en `cv-extraction-examples.json`. Es configuración del contexto de cada consulta,
no entrenamiento de los pesos del modelo ni una garantía de aprobación.
Ambos archivos deben incluirse al desplegar el servicio.

Las reglas reflejan los tipos y límites del validador: datos ausentes, correo
válido, teléfono como texto, listas de competencias separadas, carrera completa
y estado académico explícito. Las citas laborales se extraen antes de normalizar
fechas y conservan cargo o empresa tal como aparecen en el PDF. Los ejemplos
cubren años sin meses, rangos con año compartido, empleos sin fechas, totales
declarados, columnas, empleos simultáneos y una instrucción maliciosa incrustada.
Los proyectos académicos pueden aportar habilidades explícitas, pero no empleos
ni meses de experiencia. Los ejemplos nunca se usan como datos del postulante.

`CvExtractionContractTest` pasa esas respuestas por el servicio real con HTTP
simulado y comprueba el cálculo de 63, 6 y 3 meses, respectivamente. También
verifica que una fecha o identidad laboral inventada sigue siendo rechazada.
Los tres casos se contrastaron con Gemini usando únicamente datos ficticios;
un timeout temporal requirió repetir una consulta. Esto no elimina errores
de cuota, disponibilidad o tiempo de espera del proveedor. No se han relajado
las validaciones ni alterado los filtros de selección de candidatos.

## Corrección guiada por el error

`GeminiCvService` permite una única corrección adicional por intento de la cola
cuando falla el JSON, un tipo de campo, una lista, la evidencia laboral o la
respuesta queda cortada por tokens. `CvExtractionValidationException` lleva
diagnósticos internos con rutas e índices de campos y reglas incumplidas, sin
valores privados. La evidencia informa las incidencias de todos los empleos:
cita ausente, identidad no presente, fecha sin respaldo o falta de marcador de
actualidad. `CvExtractionPrompt::repair()` traduce estos códigos en instrucciones
concretas para volver a leer el CV y devolver el objeto completo corregido.

La corrección recibe el texto original, la respuesta rechazada y la lectura
alternativa del mismo PDF si se utilizó. Los tres se envían como datos separados
de las instrucciones; el contenido del CV o de la respuesta anterior no puede
convertirse en una instrucción del sistema. Tampoco se copian claves arbitrarias
devueltas por el modelo a los diagnósticos. Se ignoran bloques `thought` al
leer el JSON y la respuesta anterior se omite si supera 64 000 caracteres.

La lectura alternativa se obtiene una sola vez y se reutiliza al comprobar la
corrección. Todos los campos corregidos vuelven a pasar por las mismas reglas;
un empleo ya comprobado no puede desaparecer en la segunda respuesta. No se
guardan perfiles parciales ni se marca el proceso como completado al consultar
la IA. El porcentaje permanece en la etapa de validación hasta poder guardar.

Consulta inicial, reintento HTTP y corrección comparten el presupuesto original
de hasta 25 segundos. Solo se inicia una corrección si quedan al menos tres
segundos y no se reintenta su HTTP dentro del mismo intento: como máximo se
realizan tres envíos (inicial, recuperación de un 5xx y corrección). Los fallos
de acceso, cuota, red o disponibilidad conservan su tratamiento específico;
no se intenta corregir contenido bloqueado por seguridad como si fuera JSON.
Los logs nuevos incluyen únicamente código de error y cantidad de incidencias.

`CvExtractionRecoveryTest` comprueba recuperación, límites de tiempo y de envíos,
conservación de empleos y protección de los datos. Las pruebas del trabajo
verifican que solo se persiste la corrección válida y se conserva el PDF si
falla. Una comprobación con Gemini real, usando exclusivamente un CV ficticio,
corrigió un mes deliberadamente erróneo y conservó los dos empleos y 63 meses
de experiencia. Esto configura el contexto de la consulta; no modifica los
pesos de Gemini ni garantiza que cualquier documento pueda procesarse.

Las imágenes y PDF escaneados pueden pasar primero por [reconocimiento visual](rrhh-ocr.md),
con un presupuesto separado de hasta 25 segundos. El trabajo completo tiene
75 segundos; los PDF con texto conservan el recorrido de extracción anterior.

Los CV que ya finalizaron con error se pueden ejecutar con «Reintentar extracción»
para usar la nueva recuperación. No se reprocesan automáticamente registros
históricos completados o fallidos al desplegar estos cambios.

## Marcadores de empleo vigente

La comprobación de evidencia reconoce `Actualmente` y `Currently` además de
`Actual`, `Actualidad`, `Presente` y los marcadores existentes. Se exigen palabras
completas dentro de la cita del empleo: `actualizaciones` no demuestra vigencia.
El prompt y el validador usan las mismas variantes. La corrección resuelve un
rechazo indebido de `is_current` en un CV reconocido desde imagen; no elimina la
comprobación de cargo/empresa, fechas o cita original. Las pruebas incluyen el
recorrido OCR → extracción → guardado y confirman que llega a 100 % sin pedir
corregir una respuesta que ya era válida.

## Despliegue

```sh
php artisan migrate --force
npm run build
php artisan queue:restart
```

El worker de `database`, cola `rrhh`, debe seguir activo. Las pruebas del módulo
simulan Gemini y Poppler, verifican autorización, progreso, reintentos y causas
de fallo. Las revisiones de navegador usan candidatos ficticios y simulan la
evolución del proceso y un fallo de red sin modificar postulaciones reales.
