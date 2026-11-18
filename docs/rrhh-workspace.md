# Búsqueda y publicación de cargos en RRHH

La vista conserva la identidad de Escanor y su león: azul para orientar y organizar,
amarillo para las acciones principales y morado para habilidades y criterios
especializados. El fondo pastel y las tarjetas de postulantes se mantienen.

## Buscar candidatos

- Nombre o habilidad, cargo y estado están a la vista en un mismo formulario.
- «Buscar candidatos» aplica los valores seleccionados; no hay envíos inesperados
  al cambiar un selector.
- Los criterios avanzados empiezan cerrados. Se agrupan en habilidades,
  formación/experiencia y proceso/fechas, con encabezados de color.
- El contador del desplegable cuenta únicamente los criterios avanzados, no los
  campos que ya están visibles.
- El resultado muestra el total encontrado, filtros removibles y limpieza.
- Actualizar y exportar conservan los filtros. Excel incluye todas las páginas.

## Gestionar cargos

El encabezado azul identifica la administración y ofrece acceso al portal.
«Agregar y publicar» explica el efecto inmediato de la operación. El listado
desplegable distingue publicados de pausados con iconos, texto y contadores.
Pausar conserva candidatos y datos anteriores. El listado se abre tras éxito o
error para mostrar el resultado; validación y permisos no cambian.

## Implementación y comprobaciones

Vistas: `_filters`, `_position-management`, `_analytics` e `index` bajo
`resources/views/rrhh`. Estilos limitados al panel en `resources/css/rrhh-admin.css`.
Se reutilizan los iconos Lucide y las animaciones existentes; no se añadieron
dependencias ni cambios de base de datos.

- Compilación de producción correcta.
- 72 pruebas relacionadas aprobadas, 773 aserciones.
- Navegador con base SQLite y datos sintéticos: búsqueda combinada, vínculo del
  Excel, alta/publicación y apertura del listado, despliegue de criterios.
- Sin desbordamiento horizontal a 320, 390 y 1024 px; escritorio a 1440 px.
- Tema claro y oscuro, sin excepciones JavaScript. Los pares de texto coloreado
  comprobados en oscuro superaron 4.5:1 de contraste.
- Capturas: `output/playwright/rrhh-workspace-*.png`.
