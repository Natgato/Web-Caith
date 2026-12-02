# Editor de composición

Administrador: Noticias, páginas institucionales y testimonios propios. Usuario: sus testimonios (incluidos relatos cotidianos). Las opiniones conservan el editor breve. Galería y cronología conservan sus formularios específicos.

## Uso

### Plantilla Reportaje CAITH

En «Plantilla del artículo», pulsa «Aplicar Reportaje CAITH». El diseño incluye portada con transparencia orgánica, título con una parte en cursiva, subtítulo, firma, tiempo de lectura, letra inicial grande y columnas independientes con foto y cita. Se incluyen tres recursos conceptuales originales reemplazables. La composición y los textos siguen siendo editables, no una captura estática.

Los textos que ya has escrito se conservan; solo los campos vacíos reciben contenido de ejemplo. La ubicación de cada sección se elige como columna izquierda, derecha o ancho completo. Selecciona las fotos de portada, columna y cierre entre las imágenes de tu composición. Las fotos de biblioteca que no se asignan a la plantilla siguen privadas y no se exponen en la publicación. «Deshacer» recupera el estado anterior y «Composición libre» devuelve el modo de posicionamiento libre.

En móvil se apilan título, bajada y columnas. La plantilla reproduce la composición de la maqueta; las fotografías de ejemplo se generaron como recursos separados y los textos cambian sus alturas según el contenido. La procedencia, los archivos y los prompts se documentan en [Recursos del reportaje](RECURSOS-REPORTAJE.md).

Escribe título y contenido. Puedes añadir una imagen primero y editar después su descripción; si no la has escrito, se usa inicialmente el nombre del archivo. Se permiten hasta cinco PNG/JPG/WebP de 3 MB por composición. Selecciona una imagen para ajustar su descripción, silueta, rectángulo o posición entre párrafos; puedes arrastrarla en escritorio o usar controles de posición. Hay deshacer, rehacer y vista móvil. Las posiciones se guardan con el documento, no en el archivo de imagen.

La edición está encima de una vista previa de ancho completo. Los grupos Texto y secciones, Título y subtítulo, Lectura y columnas e Imágenes y recortes se pueden plegar. «Solo lectura» oculta las herramientas y «Mostrar edición» las recupera; «Ver en móvil» adapta la misma página y «Ir a la vista previa» lleva al artículo.

El título se puede arrastrar en escritorio y ajustar mediante controles de posición, ancho, fuente, tamaño, alineación, color y capa delante/detrás de las imágenes. El subtítulo sigue al título y se distribuye por espacios libres para evitar quedar tapado. Las fotos tienen recortes original, círculo, óvalo, arco, diagonal y papel rasgado, con encuadre horizontal/vertical, pie y crédito. Son máscaras visuales, no eliminación automática de fondo; el motor calcula el espacio de texto usando el mismo recorte.

Se pueden añadir hasta diez secciones de texto, cita o nota, con subtítulo propio, hasta 4000 caracteres cada una, orden modificable y una o dos columnas. En móvil pasan a una columna. El envío puede contener solo secciones: el mínimo de texto se comprueba sobre todo el artículo.

Los testimonios guardan automáticamente en la cuenta texto, composición e identificadores de imágenes. Al enviar se bloquea esa versión para revisión. «Crear copia como borrador» permite continuar de forma independiente. Las fotos antiguas adjuntas fuera de la composición no se duplican; las imágenes del nuevo editor sí conservan sus referencias privadas.

El administrador puede abrir «Ver versión enviada». Una copia inmutable en `editorial_versions` conserva título, texto, firma, composición, versión de motor y checksum. El formulario de moderación protege el contenido de la persona autora y comprueba su versión. Las composiciones publicadas se muestran con el mismo renderizador, adaptado al ancho disponible. Los cambios posteriores de una publicación administrativa se guardan explícitamente; no hay publicación automática.

## Almacenamiento y permisos

`pages`, `posts` y `testimonials` tienen `editorial_layout` JSON. La versión 2 añade subtítulo, composición del título, columnas, secciones, recortes, encuadre y créditos. Conserva una fuente permitida, tamaño de lectura de 15–22 px y hasta cinco imágenes con identificador, descripción, x porcentual, y en píxeles, ancho porcentual, margen y ajuste. Se validan todas las propiedades, el tamaño del documento (64 KB) y la pertenencia de los archivos en el servidor. La versión 1 sigue admitida y se adapta en el renderizador sin reescribir registros ni versiones ya enviadas. `body` y las secciones se muestran como texto seguro también sin JavaScript.

`editorial_assets` guarda archivos en el disco privado. `editorial_asset_links` relaciona la composición actual con sus archivos mediante índices. La ruta de imagen permite acceso al propietario y al administrador; para visitantes exige una publicación vigente. Los testimonios requieren además consentimiento activo con imágenes y evidencia existente. Retirar la publicación revoca el acceso público a sus imágenes, salvo que una de ellas se encuentre también en otra publicación con autorización vigente.

Los archivos del nuevo editor no se sobrescriben ni se eliminan al mover o quitar una imagen de un borrador: las versiones anteriores conservan sus referencias. Los archivos sin referencia permanecen privados; no se publican en Galería.

## Motor y mantenimiento

Pretext 1.0.0, instalado con versión exacta y lockfile, se distribuye en `public/vendor/pretext` con su licencia completa. No hace falta npm ni Vite para abrir la web. Para regenerar esa copia: `npm ci` y `npm run vendor:pretext`.

`public/js/composition.js` sirve al editor y a las vistas públicas. Lee el canal alfa del PNG y combina las zonas ocupadas por todas las imágenes para evitar texto bajo ellas y columnas estrechas. En pantallas pequeñas dispone las imágenes entre párrafos. Espera fuentes locales, conserva la altura durante el movimiento y usa un único cálculo por fotograma para evitar saltos. La composición es adaptable: la versión del contenido se conserva, aunque los saltos de línea dependen del ancho de pantalla y del motor tipográfico del navegador.
