# Escanleon y Escanor

El nombre de la plataforma es **Escanleon**. Gestión de equipos y Recursos
Humanos son módulos independientes dentro de ella; ninguno determina el nombre
general del producto.

## Configuración y alcance

El nombre general procede de `config('app.name')`, configurado mediante
`APP_NAME=Escanleon`. El valor por defecto en `config/app.php` y el ejemplo de
entorno utilizan el mismo nombre.

Escanleon se aplica al inicio de sesión, selector de módulos, perfil, gestión de
equipos, usuarios y páginas generales internas. Los correos de cuentas que ya
utilizan el nombre de la aplicación lo heredan.

RRHH tiene la marca **Escanor**, centralizada en `config('rrhh.brand_name')`.
Se muestra en la navegación administrativa de RRHH, portal público, títulos,
pie de página, ficha de candidatos, animaciones de carga y Excel de candidatos.
La navegación y los indicadores de carga compartidos eligen el nombre según
la ruta: `rrhh.*` usa Escanor; las páginas generales usan Escanleon. El atributo
visual histórico `brand="escanor"` no determina por sí solo el nombre, ya que
el selector de módulos y el perfil también comparten ese estilo.

Se conservan los logos aportados, la mascota del león, los colores existentes
y los permisos de acceso. El nombre previsto de carpeta es Escanleon; el traslado
local queda pendiente de cerrar los procesos que la mantienen abierta, según
`docs/architecture.md`. Se conservan la base de datos,
las rutas y los identificadores internos existentes.

## Entorno y despliegue

Laravel puede derivar del nombre de la aplicación los nombres de cookies y
prefijos de caché y Redis. En el entorno local se conservaron los valores
efectivos anteriores mediante `SESSION_COOKIE`, `CACHE_PREFIX` y `REDIS_PREFIX`
explícitos antes de actualizar `APP_NAME`.

Al desplegar en otro entorno, conservar sus valores efectivos anteriores en
esas variables y luego actualizar `APP_NAME`. No copiar los valores del equipo
local a otros servidores. Si se utiliza configuración en caché, regenerarla
con el procedimiento habitual de despliegue. Este cambio no necesita migración.
Publicar también los recursos compilados de Vite o ejecutar `npm run build`.

## Validación del renombrado inicial

- Compilación de Blade y Vite correctas.
- Suite completa: 265 pruebas, 1.418 aserciones, sin fallos; el entorno PHP 8.5
  muestra avisos de obsolescencia preexistentes de PDO en Laravel.
- 42 comprobaciones de navegador sobre ocho rutas: títulos, anchuras entre
  320 y 1440 px, nombre visible y ausencia de excepciones JavaScript.
- Capturas con datos sintéticos en `output/playwright/pcgeekhub-*.png`.
  La captura de equipos se limita a la cabecera: la previsualización estática
  no sirve sus API de métricas.

La revisión visual inicial se hizo en el hilo principal porque el revisor
independiente no estuvo disponible por límite de uso. No se modificó el sistema
visual ni se generaron nuevos tokens. Las restricciones históricas de OCR en
`PRODUCT.md` requieren una actualización aparte y no forman parte del renombrado.

## Validación de la separación de marcas

82 pruebas de RRHH y acceso a plataformas, con 785 aserciones y sin fallos.
Incluyen títulos, navegación y pies de RRHH, marca del Excel, y conservación de
Escanleon en el selector y el perfil. Comprobación adicional en navegador: portal
Escanor, inicio de sesión Escanleon y vista móvil sin desbordamiento. Este cambio
no modifica APP_NAME, sesiones, permisos, datos ni el sistema visual.
