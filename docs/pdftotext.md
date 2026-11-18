# pdftotext en Windows y cPanel

El proyecto utiliza `PDFTOTEXT_BINARY`, enlazada a
`config('services.pdftotext.binary')`. No se necesita modificar el PATH global.

## Windows

1. Abrir las [publicaciones de Poppler para Windows](https://github.com/oschwartz10612/poppler-windows/releases).
2. Descargar el archivo `Release-<version>.zip` de Assets, no el código fuente.
3. Extraer el ZIP completo y ubicar `Library/bin/pdftotext.exe`.
4. Copiar la carpeta completa `Library` a `C:/tools/poppler/Library`, conservando
   las DLL y los demás subdirectorios. No copiar únicamente el EXE.
5. Comprobar en PowerShell:

```powershell
& 'C:\tools\poppler\Library\bin\pdftotext.exe' -v
```

En el `.env` local:

```dotenv
PDFTOTEXT_BINARY="C:/tools/poppler/Library/bin/pdftotext.exe"
```

También puede comprobarse la extracción con un PDF de prueba:

```powershell
& 'C:\tools\poppler\Library\bin\pdftotext.exe' 'C:\ruta\prueba.pdf' -
```

## cPanel: Linux x86_64 con binario estático

Una distribución de terceros que publica Poppler compilado estáticamente para
Linux es [unpins/poppler-utils](https://github.com/unpins/poppler-utils).
Su [configuración de compilación](https://github.com/unpins/poppler-utils/blob/v26.06.0-1/flake.nix)
usa `pkgsStatic`. El binario contiene varias utilidades y selecciona la utilidad
por el nombre del ejecutable: debe instalarse con el nombre exacto **pdftotext**.

Ejemplo fijado en la [versión v26.06.0-1](https://github.com/unpins/poppler-utils/releases/tag/v26.06.0-1),
que publica `poppler-utils-26.06.0-1-x86_64-linux.zst` y su SHA-256. No es una
publicación oficial del proyecto Poppler. Revisar su procedencia y las políticas
del proveedor antes de usarla en producción.

Sustituir `TU_USUARIO` por el usuario real de cPanel. Estos comandos se ejecutan
en Terminal de cPanel o SSH, no en PowerShell:

```bash
uname -m
mkdir -p /home/TU_USUARIO/bin /home/TU_USUARIO/tmp/poppler-download
cd /home/TU_USUARIO/tmp/poppler-download
poppler_release_url='https://github.com/unpins/poppler-utils/releases/download/v26.06.0-1'
poppler_asset='poppler-utils-26.06.0-1-x86_64-linux.zst'
curl --fail --location "$poppler_release_url/$poppler_asset" --output "$poppler_asset"
curl --fail --location "$poppler_release_url/$poppler_asset.sha256" --output "$poppler_asset.sha256"
sha256sum --check "$poppler_asset.sha256"
```

Confirmar `x86_64` en `uname -m` y `OK` en la verificación antes de continuar.

```bash
zstd --decompress --stdout "$poppler_asset" > pdftotext
file pdftotext
install -m 0755 pdftotext /home/TU_USUARIO/bin/pdftotext
/home/TU_USUARIO/bin/pdftotext -v
```

`file` debe identificar un ELF x86-64 estático o static-PIE. Si `zstd` no está
disponible, descomprimir el archivo en otra máquina que lo tenga y subir el
binario resultante con el Administrador de archivos de cPanel. También se puede
usar una versión de 7-Zip con soporte Zstandard en Windows; no ejecutar allí el
binario Linux. El archivo `.zst` comprime un ejecutable, no es un TAR.

Sin SSH: descargar el asset y su SHA-256 en la PC, comprobar el checksum,
descomprimir y subir el resultado a `/home/TU_USUARIO/bin/pdftotext`. En
Administrador de archivos, seleccionar el archivo y establecer permisos **755**.
Si se dispone de Terminal, aplicar o comprobar con:

```bash
chmod 755 /home/TU_USUARIO/bin
chmod 755 /home/TU_USUARIO/bin/pdftotext
/home/TU_USUARIO/bin/pdftotext -v
```

Esta ruta está fuera de `/home/TU_USUARIO/public_html`. No usar permisos 777.
En `.env` de producción:

```dotenv
PDFTOTEXT_BINARY=/home/TU_USUARIO/bin/pdftotext
```

No se comprobó este binario en tu hosting: la arquitectura, permisos, límites y
políticas de ejecución se deben verificar allí. Si el proveedor ya ofrece
`/usr/bin/pdftotext`, puede configurarse esa ruta y usar su paquete mantenido.

## Código existente

En `config/services.php`:

```php
'pdftotext' => [
    'binary' => env('PDFTOTEXT_BINARY'),
],
```

`AppServiceProvider::register()` valida la ruta y devuelve `new Pdf($binary)`.
El controlador resuelve `app(Pdf::class)` para usar ese binding y mantener la
posibilidad de simular el extractor en las pruebas. No usar `new Pdf()` sin
argumentos, ya que omitiría el binding del contenedor.

En `.env.example`, dejar `PDFTOTEXT_BINARY=` sin una ruta propia del equipo.
Después de editar `.env`, ejecutar desde la carpeta que contiene `artisan`:

```bash
php artisan config:clear
```

En producción, reconstruir la caché en el servidor de destino:

```bash
php artisan config:cache
```

Usar el ejecutable PHP correspondiente al dominio en cPanel. No subir
`bootstrap/cache/config.php` generado en Windows al servidor Linux.

## Diagnóstico

- `binary not found`: ruta incorrecta, configuración vacía o caché desactualizada.
- `Permission denied`: permisos del ejecutable o directorios, propietario,
  restricciones de montaje `noexec` o aislamiento del hosting.
- `GLIBC_* not found` o bibliotecas ausentes: binario dinámico incompatible;
  usar un estático compatible o solicitar el paquete al proveedor.
- `Exec format error`: arquitectura o sistema operativo incorrectos, o se está
  intentando ejecutar un archivo comprimido.
- Error de Symfony Process sobre `proc_open`: solicitar al hosting que habilite
  la ejecución de procesos para el PHP-FPM del dominio. Comprobar solo PHP CLI
  no garantiza la misma configuración en la web.
- PDF protegido, dañado o escaneado: el ejecutable puede funcionar y aun así no
  extraer el documento; los escaneados requieren OCR.

Fuentes: [Spatie](https://github.com/spatie/pdf-to-text/blob/1.54.0/README.md),
[cPanel PHP-FPM](https://support.cpanel.net/hc/en-us/articles/360051980414-How-to-modify-disable-functions-in-WHM-when-using-PHP-FPM),
[caché de configuración en Laravel 11](https://laravel.com/docs/11.x/configuration#configuration-caching).
