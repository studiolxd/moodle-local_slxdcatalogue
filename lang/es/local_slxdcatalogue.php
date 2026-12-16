<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Spanish strings of local_slxdcatalogue.
 *
 * @package    local_slxdcatalogue
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['allareas'] = 'Todas las áreas';
$string['alltypes'] = 'Cursos e itinerarios';
$string['area'] = 'Área';
$string['area_description'] = 'Cursos de {$a->area} en {$a->site}.';
$string['backtocatalogue'] = 'Volver al catálogo';
$string['cachedef_catalogue'] = 'Cursos y áreas publicados en el catálogo';
$string['catalogue'] = 'Catálogo';
$string['catalogue_description'] = 'Cursos e itinerarios de {$a}.';
$string['clearfilters'] = 'Quitar filtros';
$string['closecomingsoon'] = 'Cerrar la matrícula de los cursos próximamente';
$string['closecomingsoon_desc'] = 'Los cursos marcados como próximamente no admiten matrícula ni compra, sin cambiar sus métodos de matriculación: su página de matrícula lleva a la página del curso en el catálogo y se rechazan los pagos de su matrícula. Al desmarcar el curso se abre de nuevo.';
$string['comingsoon'] = 'Próximamente';
$string['comingsooncta'] = 'Botón de los cursos «Próximamente»';
$string['comingsooncta_desc'] = 'Qué hace el botón principal de un curso marcado como «Próximamente»: mostrar «Próximamente» sin enlace, o enlazar al formulario de solicitud de información (si tiene URL).';
$string['contentheading'] = 'Contenido';
$string['coursecount'] = '{$a} cursos';
$string['coursefields'] = 'Campos de curso';
$string['createmissing'] = 'Crear los campos que faltan ({$a})';
$string['cta_buy'] = 'Comprar';
$string['cta_comingsoon'] = 'Próximamente';
$string['cta_enrol'] = 'Matricularme';
$string['cta_external'] = 'Más información';
$string['cta_gotocourse'] = 'Ir al curso';
$string['cta_info'] = 'Solicitar información';
$string['ctaheading'] = 'Precio y botón principal';
$string['ctamode'] = 'Botón principal';
$string['ctamode_desc'] = 'Qué hace el botón principal de las fichas de curso e itinerario. Cada curso puede cambiarlo con su campo «Botón principal». Quien ya está matriculado en el curso ve siempre «Ir al curso».';
$string['ctamode_enrol'] = 'Matrícula: comprar (matrícula de pago) o matricularse gratis (autoinscripción)';
$string['ctamode_external'] = 'Enlace externo (campo «URL del botón» del curso)';
$string['ctamode_info'] = 'Solicitar información';
$string['ctamode_none'] = 'Sin botón';
$string['enableareas'] = 'Páginas de área';
$string['enableareas_desc'] = 'Una página por área (categoría de cursos) con sus cursos, y el filtro por área del listado.';
$string['enablelisting'] = 'Listado del catálogo';
$string['enablelisting_desc'] = 'La página del catálogo con todos los cursos e itinerarios publicados. Desactívalo si el tema los lista en sus propias páginas; las fichas siguen funcionando.';
$string['entriescount'] = '{$a} resultados';
$string['entriescountone'] = '1 resultado';
$string['error_comingsoonclosed'] = 'Este curso estará disponible próximamente: todavía no se puede comprar.';
$string['error_slugformat'] = 'Usa solo minúsculas sin tildes, números y guiones, por ejemplo: {$a}';
$string['error_slugtaken'] = 'Otro curso usa o ha usado esta URL.';
$string['field'] = 'Campo';
$string['field_comingsoon'] = 'Próximamente';
$string['field_comingsoon_help'] = 'Muestra el curso como «Próximamente» en el catálogo.';
$string['field_content'] = 'Programa';
$string['field_content_help'] = 'Contenidos del curso, por ejemplo sus módulos.';
$string['field_ctamode'] = 'Botón principal';
$string['field_ctamode_help'] = 'Botón principal de la ficha del curso. Vacío: el de los ajustes del catálogo.';
$string['field_ctaurl'] = 'URL del botón';
$string['field_ctaurl_help'] = 'Enlace del botón principal cuando es «Enlace externo».';
$string['field_description'] = 'Descripción';
$string['field_description_help'] = 'Descripción larga de la ficha. La corta, para las tarjetas, es el resumen del curso.';
$string['field_featured'] = 'Destacado';
$string['field_featured_help'] = 'Los cursos destacados se pueden mostrar aparte, por ejemplo en la portada.';
$string['field_hideinstructors'] = 'Ocultar profesores';
$string['field_hideinstructors_help'] = 'La ficha del curso no muestra sus profesores.';
$string['field_hours'] = 'Duración en horas';
$string['field_hours_help'] = 'Duración del curso en horas. Un itinerario sin duración propia suma la de sus cursos.';
$string['field_objectives'] = 'Objetivos';
$string['field_objectives_help'] = 'Qué sabrá hacer el alumno al terminar el curso.';
$string['field_publish'] = 'Publicar en el catálogo';
$string['field_publish_help'] = 'Da al curso una ficha pública en el catálogo, aunque esté oculto a los alumnos.';
$string['field_seodescription'] = 'Descripción para buscadores';
$string['field_seodescription_help'] = 'Hasta 160 caracteres. Vacío: el resumen del curso.';
$string['field_seotitle'] = 'Título para buscadores';
$string['field_seotitle_help'] = 'Vacío: el nombre del curso.';
$string['field_slug'] = 'URL en el catálogo';
$string['field_slug_help'] = 'Última parte de la dirección de la ficha: minúsculas sin tildes, números y guiones. Vacío: se genera a partir del nombre del curso. Si cambia, la dirección antigua redirige a la nueva.';
$string['field_sortorder'] = 'Orden en el catálogo';
$string['field_sortorder_help'] = 'Los números más bajos primero. Vacío: detrás de los numerados, en el orden de las categorías de cursos.';
$string['field_subtitle'] = 'Subtítulo';
$string['field_subtitle_help'] = 'Una línea bajo el nombre del curso.';
$string['fieldcategory'] = 'Catálogo';
$string['fieldimported'] = 'Datos importados en {$a} cursos.';
$string['fieldimportskipped'] = 'Cursos cuyo valor no tiene ningún número, que se quedan vacíos: {$a}.';
$string['fieldscreated'] = 'Campos creados: {$a}.';
$string['fieldsstatus'] = 'Campos del catálogo';
$string['fieldsstatus_desc'] = 'El catálogo lee estos campos personalizados de curso y campos del perfil de usuario. Los que faltan se pueden crear. En ellos se pueden importar los datos de otros campos del mismo tipo: se copian donde el campo del catálogo está vacío, y el otro campo no cambia. Una duración en texto («10 horas») se importa como su primer número. Los campos con otro tipo nunca se modifican.';
$string['filter'] = 'Filtrar';
$string['filters'] = 'Filtros del catálogo';
$string['free'] = 'Gratis';
$string['frontpageredirect'] = 'Catálogo como portada';
$string['frontpageredirect_desc'] = 'Lleva a los visitantes sin sesión de la página principal del sitio al catálogo. Quien tiene sesión va a su página de inicio por defecto, que también puede ser el catálogo. No hace falta si el tema muestra el catálogo en la página principal.';
$string['frontpageschema'] = 'Datos de la organización en la portada';
$string['frontpageschema_desc'] = 'Añade a la página principal los datos estructurados de la organización (nombre, dirección y logotipo), para los buscadores.';
$string['homeheading'] = 'Portada, navegación y buscadores';
$string['hour'] = '{$a} hora';
$string['hours'] = '{$a} horas';
$string['import'] = 'Importar datos';
$string['importfrom'] = 'Campo de curso del que importar en {$a}';
$string['infourl'] = 'URL de solicitud de información';
$string['infourl_desc'] = 'Dirección del formulario de solicitud de información, que es de otro plugin. Puede empezar por / para una dirección de este sitio. Marcadores: {$a}.';
$string['instructorbio'] = 'Biografía del profesor';
$string['instructorbio_desc'] = 'De dónde sale la biografía de los profesores: el campo de perfil del catálogo, otro campo de perfil o la descripción de su perfil. Quien no la tiene no muestra biografía.';
$string['instructorlinkedin'] = 'LinkedIn del profesor';
$string['instructorposition'] = 'Cargo del profesor';
$string['instructorprofilefield_desc'] = 'Campo del perfil de usuario del que sale. Quien no lo tiene no lo muestra.';
$string['instructorroles'] = 'Roles de profesor';
$string['instructorroles_desc'] = 'Los usuarios con estos roles en un curso salen como sus profesores, por ejemplo profesor, profesor sin permiso de edición o gestor.';
$string['instructorsheading'] = 'Profesores';
$string['linkedin'] = 'Perfil de LinkedIn de {$a}';
$string['noentries'] = 'Aún no hay cursos aquí.';
$string['nosearchresults'] = 'No hay resultados para «{$a}».';
$string['notfound'] = 'Página no encontrada';
$string['notfound_desc'] = 'Este curso no está en el catálogo.';
$string['notice'] = 'Aviso';
$string['notice_desc'] = 'Texto que aparece en todas las fichas de curso e itinerario, por ejemplo: «Programa orientativo. La duración, las fechas y las condiciones se confirmarán».';
$string['pagelayout'] = 'Diseño de página';
$string['pagelayout_desc'] = 'Diseño del tema para las páginas del catálogo.';
$string['pagetitle'] = '{$a->title}, página {$a->page}';
$string['perpage'] = 'Cursos por página';
$string['perpage_desc'] = 'Cursos e itinerarios en cada página del listado y de las áreas. 0: todos en una sola página.';
$string['pluginname'] = 'Catálogo';
$string['prefix_desc'] = 'Solo con una regla de reescritura en el servidor web para él (ver el README). Vacío: la dirección del router de Moodle, o la del script.';
$string['prefixarea'] = 'Prefijo de URL de las áreas';
$string['prefixcatalogue'] = 'URL del catálogo';
$string['prefixcourse'] = 'Prefijo de URL de los cursos';
$string['prefixitinerary'] = 'Prefijo de URL de los itinerarios';
$string['pricenote'] = 'Nota del precio';
$string['pricenote_desc'] = 'Texto breve junto al precio, por ejemplo «IVA incluido».';
$string['privacy:metadata'] = 'El catálogo no guarda datos personales: muestra datos de los cursos y los datos públicos de sus profesores.';
$string['profilefield_bio'] = 'Biografía';
$string['profilefield_bio_help'] = 'Biografía del profesor, que aparece en las fichas del catálogo.';
$string['profilefield_linkedin'] = 'LinkedIn';
$string['profilefield_linkedin_help'] = 'Dirección del perfil de LinkedIn del profesor, que aparece en las fichas del catálogo.';
$string['profilefield_position'] = 'Cargo';
$string['profilefield_position_help'] = 'Cargo del profesor, que aparece en las fichas del catálogo.';
$string['profilefields'] = 'Campos de perfil de los profesores';
$string['profilefields_desc'] = 'Campos del perfil de usuario con el cargo, la biografía y el perfil de LinkedIn de los profesores. Solo los ven los administradores, al editar un usuario. Los ajustes del catálogo pueden usar otros campos de perfil en su lugar.';
$string['providername'] = 'Nombre de la organización';
$string['providername_desc'] = 'Nombre de la organización que imparte los cursos, para los buscadores. Vacío: el nombre del sitio.';
$string['replacecoursepages'] = 'Sustituir las páginas de cursos de Moodle';
$string['replacecoursepages_desc'] = 'Lleva las páginas de cursos de Moodle al catálogo: la lista de categorías (/course/index.php) al catálogo o a la página del área de la categoría, la información del curso (/course/info.php) a la página del curso, y la búsqueda de cursos (/course/search.php) al buscador del catálogo. Gestores y creadores de cursos (permiso local/slxdcatalogue:viewcoursepages) siguen viendo las páginas de Moodle, desde las que se gestionan los cursos.';
$string['rootcategory'] = 'Categoría raíz';
$string['rootcategory_all'] = 'Todas las categorías';
$string['rootcategory_desc'] = 'Solo están en el catálogo los cursos de esta categoría y sus subcategorías. Sus subcategorías son las áreas.';
$string['saving'] = 'Ahorras {$a} frente a comprar los cursos por separado';
$string['search'] = 'Buscar';
$string['searchplaceholder'] = 'Buscar cursos';
$string['section_children'] = 'Cursos del itinerario';
$string['section_content'] = 'Programa';
$string['section_description'] = 'Sobre el curso';
$string['section_instructors'] = 'Profesores';
$string['section_objectives'] = 'Qué aprenderás';
$string['settings'] = 'Ajustes';
$string['showinstructors'] = 'Mostrar profesores';
$string['showinstructors_desc'] = 'Muestra los profesores en las fichas de curso e itinerario. Cada curso puede ocultarlos con su campo «Ocultar profesores».';
$string['shownav'] = 'Enlace en el menú';
$string['shownav_desc'] = 'Añade «Catálogo» al menú principal.';
$string['showprice'] = 'Mostrar precios';
$string['showprice_desc'] = 'Muestra el precio de la matrícula de pago, o «Gratis» con autoinscripción.';
$string['slxdcatalogue:viewcoursepages'] = 'Abrir las páginas de cursos de Moodle cuando el catálogo las sustituye';
$string['status_conflict'] = 'Existe con otro tipo';
$string['status_missing'] = 'Falta';
$string['status_ok'] = 'Correcto';
$string['subareas'] = 'Subáreas';
$string['type'] = 'Tipo';
$string['type_course'] = 'Curso';
$string['type_itinerary'] = 'Itinerario';
$string['typeplural_course'] = 'Cursos';
$string['typeplural_itinerary'] = 'Itinerarios';
$string['urlheading'] = 'URL';
$string['urlheading_desc'] = 'Sin prefijos, las fichas están en /local/slxdcatalogue/course/&lt;slug&gt; (con el router de Moodle) o en course.php?slug=&lt;slug&gt;. Con un prefijo como /cursos/, la dirección es /cursos/&lt;slug&gt;: ponlo solo después de añadir la regla de reescritura al servidor web.';
