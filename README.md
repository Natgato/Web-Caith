# Web CAITH

Web de Casa CAITH, programa del Centro Yanapanakusun en Cusco. Este repositorio muestra el avance del proyecto con Laravel 12 y PHP 8.2+.

## Iniciar rápido

Necesitas **PHP 8.2+, Composer y MySQL**. Puedes usar XAMPP para PHP y MySQL. **No necesitas npm ni Vite, tampoco para el editor nuevo.**

Después de clonar el repositorio, abre PowerShell en su carpeta y ejecuta:

```powershell
.\iniciar.ps1
```

Puedes clonar en `C:\xampp\htdocs\Web-Caith` o en otra carpeta. El script trabaja desde su propia ubicación.

El comando:

1. Localiza PHP e instala las dependencias con Composer si faltan.
2. Crea `.env` desde `.env.example` si no existe.
3. Inicia MySQL si usas XAMPP en `C:\xampp` con la conexión local predeterminada; si ya está encendido, lo reutiliza.
4. **Crea la base indicada en `.env` si no existe**, siempre que el usuario de MySQL tenga permiso.
5. Genera la clave en una instalación nueva, ejecuta las migraciones y carga datos ficticios de demostración.
6. Comprueba los recursos locales del editor y arranca Laravel mostrando los enlaces y las cuentas.

Al repetirlo conserva la configuración, la clave, las ediciones, las contraseñas y los retiros existentes. No borra ni reinicia la base.

Si PowerShell bloquea el archivo: `powershell -ExecutionPolicy Bypass -File .\iniciar.ps1`. Esto aplica solo a esa ejecución.

- Web: http://127.0.0.1:8000
- Administrador: http://127.0.0.1:8000/admin/login
- Usuario: http://127.0.0.1:8000/cuenta/entrar
- Detener el servidor: **Ctrl+C**.

Apache puede permanecer encendido; el servidor de Laravel usa el puerto 8000. Si ese puerto ya está ocupado, abre el servidor existente o usa `-Puerto 8001`.

## Cuentas de demostración

| Cuenta | Correo | Contraseña inicial |
|---|---|---|
| Administrador | demo@caith.test | CaithDemo2026! |
| Usuario | usuario.demo@caith.test | UsuarioDemo2026! |

Si cambiaste una contraseña, utiliza la nueva. Estas cuentas y los contenidos Demo son para presentaciones locales.

## Otros comandos de inicio

Ejecuta estos comandos desde la carpeta del proyecto.

**Iniciar el servidor sin cargar semillas:**

```powershell
C:\xampp\php\php.exe artisan serve
```

**Usar otro puerto si el 8000 está ocupado:**

```powershell
.\iniciar.ps1 -Puerto 8001
```

**Cargar la demo para usar Apache de XAMPP:**

```powershell
.\iniciar.ps1 -SoloSemillas
```

Después enciende Apache y abre http://localhost/Web-Caith/public/. Para probar los formularios con Apache, configura `CAITH_FORMS_ENABLED=true` en `.env`.

## Conexión a la base en otra PC

La configuración inicial corresponde a MySQL local de XAMPP:

```dotenv
APP_ENV=local
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=web_caith
DB_USERNAME=root
DB_PASSWORD=
```

Si tu MySQL tiene otra contraseña, usuario o puerto, ajusta `.env` y vuelve a ejecutar `.\iniciar.ps1`. Si no usas la instalación predeterminada de XAMPP, inicia MySQL manualmente. No necesitas crear las tablas ni importar un SQL: las migraciones y semillas se encargan de ello.

La clave se genera únicamente cuando falta y la base no contiene tablas. Si hay tablas pero falta la clave, el comando se detiene: recupera el `.env` original para conservar los datos cifrados.

## Alternativas con Composer y Artisan

También se mantienen estos comandos para equipos con las dependencias y MySQL ya preparados:

```powershell
composer setup
composer dev
```

`composer setup` prepara la demo sin arrancar el servidor; `composer dev` la prepara y arranca. Inicia MySQL antes de usarlos.

El comando anterior también sigue disponible si ya tienes `.env`, las dependencias y MySQL preparados:

```powershell
php artisan caith:demo
```

Si PHP no está en el PATH y usas XAMPP: `C:\xampp\php\php.exe artisan caith:demo`.

El editor de revista está en Noticias, páginas institucionales y testimonios. Admite cinco imágenes con ajuste al texto y conserva la versión enviada a revisión. [Guía del editor](docs/EDITOR-COMPOSICION.md).

El crédito del pie se personaliza con `CAITH_DEVELOPER_CREDIT` en `.env`. Las opciones confirmadas del formulario de actividades se configuran en `config/caith.php` → `participation_activities`; inicialmente permite solicitar información sobre próximas convocatorias.

## Qué incluye

Páginas institucionales, historia y cronología, noticias, galería, estadísticas, contacto y participación. Los usuarios pueden enviar opiniones y testimonios para revisión. El administrador gestiona publicaciones, consentimientos, solicitudes y partes del diseño desde su panel.

La demo funciona en entornos `local` o `testing`. Antes de publicar el sitio quedan por completar la revisión de dependencias, HTTPS, la configuración de producción y la validación institucional de contenidos y permisos.

Más información: [implementación](docs/IMPLEMENTACION.md), [fuentes](docs/VALIDACION-Y-FUENTES.md), [fotografías de stock](docs/FOTOS-STOCK.md) y [diseño](DESIGN.md).
