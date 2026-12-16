# Catálogo (local_slxdcatalogue)

Catálogo público de cursos e itinerarios para Moodle 5.0 a 5.3: listado con filtros, una ficha por curso, itinerario y área,
URL limpias, precio y botón de compra de la matrícula de pago, profesores y datos para buscadores.

El catálogo lee datos normales de Moodle: campos personalizados de curso, categorías de cursos (las áreas), enlaces meta de
curso (los itinerarios) y métodos de matriculación (el precio). Funciona con cualquier tema, y el tema puede sustituir sus
plantillas.

## Instalación

1. Copia el plugin en `local/slxdcatalogue` y ejecuta la actualización.
2. La instalación crea los campos de curso del catálogo en la categoría de campos personalizados «Catálogo». Ningún campo se
   ve en los listados de cursos; solo los muestra el catálogo.
3. Revisa *Administración del sitio > Extensiones > Extensiones locales > Catálogo > Ajustes*.
4. Edita un curso, marca **Publicar en el catálogo** y guarda: el curso ya tiene su ficha.

## Campos de curso

| Campo | Nombre corto | Tipo | Uso |
|---|---|---|---|
| Publicar en el catálogo | `slxdcatalogue_publish` | casilla | Solo los cursos publicados están en el catálogo, aunque estén ocultos a los alumnos. |
| URL en el catálogo | `slxdcatalogue_slug` | texto, único | Última parte de la URL. Vacío: se genera del nombre al publicar. |
| Subtítulo | `slxdcatalogue_subtitle` | texto | |
| Descripción | `slxdcatalogue_description` | área de texto | Descripción larga. El resumen del curso es la corta, para las tarjetas. |
| Objetivos | `slxdcatalogue_objectives` | área de texto | |
| Programa | `slxdcatalogue_content` | área de texto | |
| Duración en horas | `slxdcatalogue_hours` | número | Un itinerario sin duración propia suma la de sus cursos. |
| Próximamente | `slxdcatalogue_comingsoon` | casilla | |
| Destacado | `slxdcatalogue_featured` | casilla | Para la API (por ejemplo, un bloque de portada). |
| Orden en el catálogo | `slxdcatalogue_sortorder` | número | Los bajos primero; vacío, detrás, en el orden de los cursos. |
| Título / Descripción para buscadores | `slxdcatalogue_seotitle`, `slxdcatalogue_seodescription` | texto | |
| Botón principal / URL del botón | `slxdcatalogue_ctamode`, `slxdcatalogue_ctaurl` | desplegable, texto | Cambio del botón principal en un curso. |
| Ocultar profesores | `slxdcatalogue_hideinstructors` | casilla | La ficha del curso no muestra sus profesores. |

*Catálogo > Campos del catálogo* muestra su estado, crea los que faltan e importa en ellos los datos de otros campos de curso
(solo en los cursos donde el campo del catálogo está vacío; el otro campo no cambia). Una duración en texto como «25 horas»
se importa como el número 25. Los campos se conservan al desinstalar el plugin.

## Profesores

Los profesores de un curso son sus usuarios con los roles elegidos en los ajustes (por defecto profesor y profesor sin
permiso de edición; se pueden añadir gestor o cualquier otro rol). El plugin crea tres campos de perfil para ellos, en la
categoría de campos de perfil «Catálogo»: `slxdcatalogue_position`, `slxdcatalogue_bio` y `slxdcatalogue_linkedin`. Solo
los ven los administradores, al editar un usuario. Los ajustes pueden usar otros campos de perfil, o la descripción del
perfil para la biografía, y la página de estado importa datos de otros campos de perfil. Lo que un profesor no tiene no
se muestra. «Mostrar profesores» los quita de todo el catálogo, y el campo de curso «Ocultar profesores», de un curso.

## Áreas e itinerarios

- **Áreas**: las categorías de cursos bajo la categoría raíz de los ajustes (todas por defecto). Su slug es el número ID de
  la categoría si es un slug válido; si no, se genera del nombre.
- **Itinerarios**: cursos cuyos usuarios se matriculan en otros con enlaces meta de curso: cada curso del itinerario tiene
  una matriculación «Enlace meta de curso» que apunta al curso del itinerario. Al vender el itinerario, el comprador queda
  matriculado en todos.

El listado y las páginas de área muestran 12 cursos por página por defecto (ajuste *Cursos por página*; 0 los muestra todos
en una sola página), con enlaces a las demás páginas al final. Una página después de la última no existe.

Los filtros del listado se aplican en cuanto cambian: los resultados se sustituyen sin salir de la página, el foco se queda
en el filtro, la dirección sigue a los filtros (Atrás y Adelante funcionan) y los lectores de pantalla oyen el nuevo número
de resultados. Sin JavaScript el formulario conserva su botón Filtrar.

Sobre los filtros, un buscador (`?q=`): encuentra las fichas que tienen todas las palabras en el nombre, el subtítulo, el
área, el resumen o la descripción, sin distinguir mayúsculas ni acentos, y las ordena por relevancia: pesa más lo que
enseña la tarjeta (el nombre, luego el subtítulo y el área) que el resumen y la descripción. Se aplica igual, en una pausa
al escribir.

## Precio y botón principal

El precio es la matrícula de pago abierta más barata del curso: `enrol_fee`, o `enrol_gwpayments` (con cupones de descuento); con autoinscripción se muestra «Gratis». Con los cupones activados, **Comprar** lleva a la página de matriculación, donde se introduce el cupón antes de pagar. El
botón principal, por defecto:

- quien está matriculado en el curso: **Ir al curso**;
- un curso «Próximamente»: **Próximamente**, o **Solicitar información** si se configura así;
- con matrícula de pago: **Comprar** (la ventana de pago de Moodle con sesión iniciada; la página de matriculación sin ella);
- con autoinscripción: **Matricularme**;
- si no, **Solicitar información** cuando tiene URL (un formulario de otro plugin), o ningún botón.

El ajuste del sitio y el campo «Botón principal» del curso pueden cambiarlo a solicitar información, enlace externo o sin
botón.

Un curso «Próximamente» tampoco admite matrícula ni compra mientras esté activado el ajuste **Cerrar la matrícula de los cursos próximamente** (lo está por defecto): su página de matriculación (`/enrol/index.php`) y las páginas que empiezan un pago (scripts que acaban en `pay.php`) llevan a su página del catálogo, y fallan las llamadas a los servicios web de pagos de Moodle para él (la lista de pasarelas, el pedido de PayPal). Sus métodos de matriculación no cambian: al desmarcar el curso se abre de nuevo. Las páginas a las que vuelve una pasarela después de pagar siguen abiertas, así que se entrega un pago empezado antes.

## URL

| Página | Script | Router de Moodle | Con prefijos (ejemplo) |
|---|---|---|---|
| Catálogo | `/local/slxdcatalogue/index.php` | igual | `/cursos/` |
| Curso | `course.php?slug=<slug>` | `/local/slxdcatalogue/course/<slug>` | `/cursos/<slug>` |
| Itinerario | `itinerary.php?slug=<slug>` | `/local/slxdcatalogue/itinerary/<slug>` | `/itinerarios/<slug>` |
| Área | `area.php?slug=<slug>` | `/local/slxdcatalogue/area/<slug>` | `/areas/<slug>` |

Las URL del router se usan cuando está configurado (`$CFG->routerconfigured`). `course.php?id=<id del curso>` redirige
siempre a la ficha del curso, así que los enlaces antiguos siguen funcionando, igual que los slugs antiguos.

### Prefijos

Los ajustes de URL admiten un prefijo como `/cursos/`. **Ponlo solo después de que el servidor web lo reescriba**, o los
enlaces fallarán. La reescritura es interna: la dirección no cambia y los scripts leen el slug.

Apache (en el virtual host, antes del `FallbackResource` de Moodle):

```apache
RewriteEngine On
RewriteRule ^/cursos/?$ /local/slxdcatalogue/index.php [L,QSA]
RewriteRule ^/cursos/([a-z0-9-]+)/?$ /local/slxdcatalogue/course.php?slug=$1 [L,QSA]
RewriteRule ^/itinerarios/([a-z0-9-]+)/?$ /local/slxdcatalogue/itinerary.php?slug=$1 [L,QSA]
RewriteRule ^/areas/([a-z0-9-]+)/?$ /local/slxdcatalogue/area.php?slug=$1 [L,QSA]
```

nginx:

```nginx
rewrite ^/cursos/?$ /local/slxdcatalogue/index.php last;
rewrite ^/cursos/([a-z0-9-]+)/?$ /local/slxdcatalogue/course.php?slug=$1 last;
rewrite ^/itinerarios/([a-z0-9-]+)/?$ /local/slxdcatalogue/itinerary.php?slug=$1 last;
rewrite ^/areas/([a-z0-9-]+)/?$ /local/slxdcatalogue/area.php?slug=$1 last;
```

Si Moodle está en un subdirectorio, añádelo a los dos lados.

## Portada

- **Catálogo como portada** lleva a los visitantes sin sesión de la página principal al catálogo.
- **Sustituir las páginas de cursos de Moodle** lleva la lista de categorías (`/course/index.php`) al catálogo o al área
  de la categoría, la información de un curso (`/course/info.php`) a su ficha y la búsqueda de cursos
  (`/course/search.php`) al buscador del catálogo, con una redirección permanente. Quien tiene el permiso
  `local/slxdcatalogue:viewcoursepages` (gestores y creadores de cursos) sigue viendo las páginas de Moodle.
- Los usuarios pueden tener el catálogo como página de inicio (*Página de inicio por defecto*, o en sus preferencias).
- El tema puede mostrar el catálogo donde quiera con la API.

## Buscadores

Cada página lleva descripción, etiquetas Open Graph y Twitter, y datos JSON-LD (`Course` con proveedor, duración y oferta;
`ItemList` en los listados). Moodle imprime el enlace canónico: cada página de un listado tiene su propia dirección
canónica (`?page=1` es la segunda página), y un listado filtrado apunta al catálogo completo. `/local/slxdcatalogue/sitemap.php` es un mapa del sitio del
catálogo para `robots.txt` o Search Console. Con *Forzar a los usuarios a identificarse* el catálogo no es público.

## API

```php
use local_slxdcatalogue\catalogue;

$entries = catalogue::get_entries(['featured' => true, 'limit' => 3]); // Filtros: categoryid, type, featured, comingsoon, ids, search, limit.
$entry = catalogue::get_entry_by_slug('mi-curso');
$url = catalogue::get_url($entry);
$card = \local_slxdcatalogue\output\template_data::card($entry); // Contexto de la plantilla local_slxdcatalogue/card.
```

Servicios web, disponibles sin iniciar sesión (salvo que el sitio la fuerce) y desde JavaScript:

| Función | Devuelve |
|---|---|
| `local_slxdcatalogue_get_entries` | Las fichas publicadas, con los filtros `categoryid`, `type`, `featured` y `limit`. |
| `local_slxdcatalogue_get_entry` | Una ficha por `id` o `slug`, con todo lo que muestra su página: descripción, objetivos, programa, precio, cupones, ahorro de un itinerario, botón principal para el usuario actual, profesores y los cursos de un itinerario. |
| `local_slxdcatalogue_get_areas` | Las áreas con su categoría padre, profundidad, descripción, número de fichas y URL. | El
catálogo está en caché y se reconstruye cuando cambian cursos, categorías, métodos de matriculación, profesores o campos.

## Plantillas

Todas las páginas que ven los visitantes son plantillas Mustache, así que el tema puede cambiarlas todas sustituyéndolas en
`templates/local_slxdcatalogue/`:

| Plantilla | Contenido |
|---|---|
| `catalogue` | Listado: título, filtros, resultados y enlaces a las demás páginas. |
| `filters`, `filters_form` | Buscador y filtros de área y tipo del listado. |
| `area` | Página de área: descripción, subáreas, resultados y enlaces a las demás páginas. |
| `course`, `itinerary` | Fichas de curso e itinerario, hechas con `entry_header` y `entry_sections` (y `card` para los cursos de un itinerario). |
| `entry_header` | Nombre, subtítulo, datos, precio, botón principal (con los atributos de la ventana de pago de Moodle) e imagen. |
| `entry_sections` | Resumen, descripción, objetivos, programa y profesores. |
| `card` | Un curso o itinerario en una lista. |
| `notfound` | Página de algo que no está en el catálogo. |

Las plantillas solo usan clases de Bootstrap; `styles.css` solo fija la proporción de las imágenes. El diseño de página es
del tema (ajuste «Diseño de página»). Las etiquetas para buscadores van en el `<head>`, no son HTML de la página ni
plantillas.

Para que los filtros se apliquen sin el botón, una sobrescritura de `catalogue` debe conservar el contenedor con la clase
`local-slxdcatalogue-catalogue`, el formulario con `role="search"` como hijo suyo (o dentro de un hijo suyo), los resultados
después, y el título con el número de resultados con el id `local-slxdcatalogue-results`. Si no, el formulario funciona con
su botón, como sin JavaScript.

## Licencia

GNU GPL v3 o posterior. © 2026 Studio LXD.
