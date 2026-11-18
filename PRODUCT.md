# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

- Administradores y usuarios internos con permisos para gestionar equipos,
  asignaciones y reasignaciones.
- Equipo de Recursos Humanos: revisa postulaciones, consulta los CV originales,
  filtra candidatos y da seguimiento al proceso de selección.
- Postulantes externos: envían su currículum mediante el portal público, sin
  necesitar una cuenta para postular.
- Superadministradores: administran usuarios y sus permisos.

## Product Purpose

Escanleon reúne módulos de gestión de equipos y gestión de
postulaciones bajo una misma plataforma. El contexto cubre toda la aplicación; la prioridad actual de
trabajo es el módulo ATS de Recursos Humanos y su portal público.

El resultado buscado es mantener el seguimiento de los equipos y permitir que
RRHH encuentre, comprenda y revise candidatos sin perder acceso a la información
original de sus CV.

## Operating Context

- Interfaz y comunicación dirigidas a usuarios de habla española.
- Gestión interna con sesión y permisos; envío de postulaciones desde `/postular`
  y revisión administrativa desde `/rrhh`.
- Los postulantes cargan un PDF. El sistema lo guarda y procesa en segundo plano
  para que el envío no dependa de terminar la extracción con IA.
- El texto del documento se envía a Google Gemini para extraer y organizar datos.
  El equipo de RRHH revisa la postulación y puede contrastarla con el CV original.
- Desarrollo local en Windows; el entorno de producción indicado por el usuario
  es cPanel sobre Linux. No se presupone una configuración concreta del servidor.

## Capabilities and Constraints

- Gestión de equipos: inventario, datos técnicos, asignaciones, reasignaciones,
  fotografías, métricas y exportación.
- RRHH: listado de postulaciones, ficha de detalles, contacto, formación,
  experiencia, habilidades técnicas, habilidades blandas y certificaciones.
- Cargo de postulación elegido en el portal: prácticas de Informática,
  Electricidad, Administración y Planificación y Proyectos; búsqueda, filtros
  y secciones de candidatos por cargo. Mantener los registros anteriores sin
  atribuirles una elección que no realizaron.
- Catálogo de cargos administrado desde RRHH: crear, publicar o pausar opciones
  en el portal público, conservando los candidatos de cargos pausados.
- Búsqueda y filtros de candidatos, incluida la búsqueda de habilidades;
  exportación a Excel de los resultados de los filtros, no solo de la página actual.
- Seguimiento con los estados Nuevo, Entrevista, Contratado y Rechazado.
- Procesamiento del CV con avance por etapas, errores explicados y reintentos.
  El porcentaje por etapas no representa una medición del avance interno de Gemini.
- Cálculo de experiencia a partir de fechas laborales y normalización de cargos
  y carreras mediante equivalencias explícitas. Mantener la especialidad y el
  estado académico; no inventar información ausente ni confundir una carrera
  con un cargo desempeñado.
- Acceso al CV original y eliminación de postulaciones con su archivo privado.
- PDF de un máximo de 2 MB; la extracción actual requiere texto seleccionable.
  No prometer lectura de documentos escaneados mediante OCR.
- CV almacenados de forma privada; acceso administrativo sujeto a autenticación
  y permiso de RRHH. Preservar la revisión humana y el aviso de envío a Gemini.
- Permisos del usuario basados en atributos booleanos y acceso de superadministrador.
- Integración con el proyecto existente de Laravel 12 y Breeze, usando Blade,
  Tailwind CSS y Alpine.js; conservar las funciones existentes al mejorar interfaces.
- Las credenciales pertenecen al entorno y a la configuración del servidor;
  no incorporarlas a documentación de producto, código público ni mensajes de UI.

## Brand Commitments

- Nombre de producto confirmado: Escanleon. Gestión de equipos y Recursos
  Humanos son módulos de la plataforma, preparada para incorporar otras áreas.
- RRHH utiliza la marca Escanor en su administración, portal público, fichas,
  cargas y exportaciones. El selector de módulos y las páginas generales internas
  conservan Escanleon como nombre de la plataforma.
- Conservar los logos y la mascota de león aportados por el usuario y la
  paleta existente. Los nombres históricos de los archivos de imagen no
  determinan el nombre visible de la marca.
- Mantener textos claros en español, especialmente en acciones, confirmaciones,
  estados de procesamiento y errores.

## Evidence on Hand

- `routes/web.php`: entradas públicas, módulos internos y permisos de acceso.
- `app/Models/Equipo.php` y `app/Models/Candidato.php`: datos y operaciones del dominio.
- `app/Services/GeminiCvService.php` y `app/Jobs/ProcesarCv.php`: extracción y procesamiento.
- `app/Services/CvTitleNormalizer.php`, `CvEducationResolver.php`,
  `CvExperienceCalculator.php` y `CvEmploymentEvidence.php`: tratamiento de
  formación, cargos, fechas y evidencias del documento.
- `public/images/rrhh/grupo-avanze-isotipo.png`: isotipo aportado por el usuario.
- `public/images/rrhh/escanor-leon.png`: mascota aportada por el usuario.
- `docs/rrhh.md`, `docs/rrhh-progreso.md`, `docs/rrhh-ui.md` y `docs/pdftotext.md`:
  documentación existente del módulo y sus dependencias.
- No se han confirmado cifras comerciales, testimonios, tasas de precisión
  de la IA ni garantías de contratación; no inventarlos.

## Product Principles

1. Priorizar que RRHH encuentre y revise la información necesaria para decidir.
2. Preservar el CV original y distinguir los datos extraídos de la revisión humana.
3. Comunicar el estado real de una operación y ofrecer una salida ante errores.
4. Mantener privacidad y permisos en cada acceso a datos de postulantes.
5. Mejorar la experiencia sin perder funciones de gestión ya existentes.

## Accessibility & Inclusion

El usuario requiere diseño móvil primero, contraste adecuado, jerarquía clara y
etiquetas accesibles cuando correspondan. Formularios, filtros, acciones y detalles
deben poder utilizarse con teclado. Permitir desplazamiento cuando el contenido,
el tamaño de pantalla o el zoom lo requieran; no ocultar controles para forzar
que una pantalla completa quepa en el viewport.

## Open Decisions

No se han definido políticas de retención de CV, plazos de respuesta a postulantes
ni reglas de selección automática. No presentar esos comportamientos como existentes.
