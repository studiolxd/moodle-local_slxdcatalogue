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
 * English strings of local_slxdcatalogue.
 *
 * @package    local_slxdcatalogue
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['allareas'] = 'All areas';
$string['alltypes'] = 'Courses and itineraries';
$string['area'] = 'Area';
$string['area_description'] = '{$a->area} courses at {$a->site}.';
$string['backtocatalogue'] = 'Back to the catalogue';
$string['cachedef_catalogue'] = 'Published courses and areas of the catalogue';
$string['catalogue'] = 'Catalogue';
$string['catalogue_description'] = 'Courses and itineraries at {$a}.';
$string['clearfilters'] = 'Clear filters';
$string['closecomingsoon'] = 'Close the enrolment of coming soon courses';
$string['closecomingsoon_desc'] = 'Courses marked as coming soon cannot be enrolled in nor bought, without changing their enrolment methods: their enrolment page goes to the page of the course in the catalogue, and the payments of their enrolment fee are refused. Unmarking the course opens it again.';
$string['comingsoon'] = 'Coming soon';
$string['comingsooncta'] = 'Button of coming soon courses';
$string['comingsooncta_desc'] = 'What the main button of a course marked as coming soon does: show "Coming soon" without a link, or link to the request for information form (when its URL is set).';
$string['contentheading'] = 'Contents';
$string['coursecount'] = '{$a} courses';
$string['coursefields'] = 'Course fields';
$string['createmissing'] = 'Create the missing fields ({$a})';
$string['cta_buy'] = 'Buy';
$string['cta_comingsoon'] = 'Coming soon';
$string['cta_enrol'] = 'Enrol';
$string['cta_external'] = 'More information';
$string['cta_gotocourse'] = 'Go to the course';
$string['cta_info'] = 'Request information';
$string['ctaheading'] = 'Price and main button';
$string['ctamode'] = 'Main button';
$string['ctamode_desc'] = 'What the main button of the course and itinerary pages does. Each course can change it with its "Main button" field. A user enrolled in the course always sees "Go to the course".';
$string['ctamode_enrol'] = 'Enrol: buy (fee enrolment) or enrol for free (self enrolment)';
$string['ctamode_external'] = 'External link (the course\'s "Button URL" field)';
$string['ctamode_info'] = 'Request information';
$string['ctamode_none'] = 'No button';
$string['enableareas'] = 'Area pages';
$string['enableareas_desc'] = 'A page for each area (course category) with its courses, and the area filter of the listing.';
$string['enablelisting'] = 'Catalogue listing';
$string['enablelisting_desc'] = 'The catalogue page with every published course and itinerary. Turn it off if the theme lists them in its own pages; course pages keep working.';
$string['entriescount'] = '{$a} results';
$string['entriescountone'] = '1 result';
$string['error_comingsoonclosed'] = 'This course is coming soon: it cannot be bought yet.';
$string['error_slugformat'] = 'Use only lower case letters without accents, numbers and hyphens, for example: {$a}';
$string['error_slugtaken'] = 'Another course uses or used this URL.';
$string['field'] = 'Field';
$string['field_comingsoon'] = 'Coming soon';
$string['field_comingsoon_help'] = 'Shows the course as coming soon in the catalogue.';
$string['field_content'] = 'Programme';
$string['field_content_help'] = 'Contents of the course, for example its modules.';
$string['field_ctamode'] = 'Main button';
$string['field_ctamode_help'] = 'Main button of the course page. Empty: the one in the catalogue settings.';
$string['field_ctaurl'] = 'Button URL';
$string['field_ctaurl_help'] = 'Link of the main button when it is "External link".';
$string['field_description'] = 'Description';
$string['field_description_help'] = 'Long description of the course page. The short one, for the cards, is the course summary.';
$string['field_featured'] = 'Featured';
$string['field_featured_help'] = 'Featured courses can be shown apart, for example on the home page.';
$string['field_hideinstructors'] = 'Hide instructors';
$string['field_hideinstructors_help'] = 'The course page does not show the instructors of the course.';
$string['field_hours'] = 'Duration in hours';
$string['field_hours_help'] = 'Duration of the course in hours. An itinerary without its own duration adds up those of its courses.';
$string['field_objectives'] = 'Objectives';
$string['field_objectives_help'] = 'What the learner will be able to do after the course.';
$string['field_publish'] = 'Publish in the catalogue';
$string['field_publish_help'] = 'Gives the course a public page in the catalogue, even if it is hidden from students.';
$string['field_seodescription'] = 'Description for search engines';
$string['field_seodescription_help'] = 'Up to 160 characters. Empty: the course summary.';
$string['field_seotitle'] = 'Title for search engines';
$string['field_seotitle_help'] = 'Empty: the course name.';
$string['field_slug'] = 'Catalogue URL';
$string['field_slug_help'] = 'Last part of the address of the course page: lower case letters without accents, numbers and hyphens. Empty: it is made from the course name. If it changes, the old address redirects to the new one.';
$string['field_sortorder'] = 'Order in the catalogue';
$string['field_sortorder_help'] = 'Lower numbers first. Empty: after the numbered ones, in the order of the course categories.';
$string['field_subtitle'] = 'Subtitle';
$string['field_subtitle_help'] = 'One line under the course name.';
$string['fieldcategory'] = 'Catalogue';
$string['fieldimported'] = 'Data imported into {$a} courses.';
$string['fieldimportskipped'] = 'Courses whose value has no number, left empty: {$a}.';
$string['fieldscreated'] = 'Fields created: {$a}.';
$string['fieldsstatus'] = 'Catalogue fields';
$string['fieldsstatus_desc'] = 'The catalogue reads these course custom fields and user profile fields. Missing fields can be created. The data of other fields with the same type can be imported into them: it is copied where the catalogue field is empty, and the other field is not changed. A text duration ("10 hours") is imported as its first number. Fields with another type are never changed.';
$string['filter'] = 'Filter';
$string['filters'] = 'Catalogue filters';
$string['free'] = 'Free';
$string['frontpageredirect'] = 'Catalogue as the home page';
$string['frontpageredirect_desc'] = 'Sends visitors without a session from the site home page to the catalogue. Users with a session go to their default home page, which can also be the catalogue. Not needed if the theme shows the catalogue on the site home page.';
$string['frontpageschema'] = 'Organisation data on the home page';
$string['frontpageschema_desc'] = 'Adds the structured data of the organisation (name, address and logo) to the site home page, for search engines.';
$string['homeheading'] = 'Home page, navigation and search engines';
$string['hour'] = '{$a} hour';
$string['hours'] = '{$a} hours';
$string['import'] = 'Import data';
$string['importfrom'] = 'Course field to import into {$a}';
$string['infourl'] = 'Request information URL';
$string['infourl_desc'] = 'Address of the request for information form, which belongs to another plugin. It can start with / for an address of this site. Placeholders: {$a}.';
$string['instructorbio'] = 'Instructor biography';
$string['instructorbio_desc'] = 'Where the biography of the instructors comes from: the profile field of the catalogue, another profile field or their profile description. Instructors without it show no biography.';
$string['instructorlinkedin'] = 'Instructor LinkedIn';
$string['instructorposition'] = 'Instructor position';
$string['instructorprofilefield_desc'] = 'User profile field it comes from. Instructors without it do not show it.';
$string['instructorroles'] = 'Instructor roles';
$string['instructorroles_desc'] = 'Users with these roles in a course are shown as its instructors, for example teacher, non-editing teacher or manager.';
$string['instructorsheading'] = 'Instructors';
$string['linkedin'] = 'LinkedIn profile of {$a}';
$string['noentries'] = 'There are no courses here yet.';
$string['nosearchresults'] = 'No results for «{$a}».';
$string['notfound'] = 'Page not found';
$string['notfound_desc'] = 'This course is not in the catalogue.';
$string['notice'] = 'Notice';
$string['notice_desc'] = 'Text shown on every course and itinerary page, for example: "Indicative programme. Duration, dates and conditions will be confirmed."';
$string['pagelayout'] = 'Page layout';
$string['pagelayout_desc'] = 'Layout of the theme for the catalogue pages.';
$string['pagetitle'] = '{$a->title}, page {$a->page}';
$string['perpage'] = 'Courses per page';
$string['perpage_desc'] = 'Courses and itineraries on each page of the listing and of the areas. 0: all of them on one page.';
$string['pluginname'] = 'Catalogue';
$string['prefix_desc'] = 'Only with a rewrite rule in the web server for it (see the README). Empty: the address of Moodle\'s router, or of the script.';
$string['prefixarea'] = 'Area URL prefix';
$string['prefixcatalogue'] = 'Catalogue URL';
$string['prefixcourse'] = 'Course URL prefix';
$string['prefixitinerary'] = 'Itinerary URL prefix';
$string['pricenote'] = 'Price note';
$string['pricenote_desc'] = 'Short text next to the price, for example "VAT included".';
$string['privacy:metadata'] = 'The catalogue does not store personal data: it shows course data and the public data of their instructors.';
$string['profilefield_bio'] = 'Biography';
$string['profilefield_bio_help'] = 'Biography of the instructor, shown on the course pages of the catalogue.';
$string['profilefield_linkedin'] = 'LinkedIn';
$string['profilefield_linkedin_help'] = 'Address of the LinkedIn profile of the instructor, shown on the course pages of the catalogue.';
$string['profilefield_position'] = 'Position';
$string['profilefield_position_help'] = 'Position of the instructor, shown on the course pages of the catalogue.';
$string['profilefields'] = 'Instructor profile fields';
$string['profilefields_desc'] = 'User profile fields with the position, biography and LinkedIn profile of the instructors. Only administrators see them, when they edit a user. The settings of the catalogue can use other profile fields instead.';
$string['providername'] = 'Organisation name';
$string['providername_desc'] = 'Name of the organisation that offers the courses, for search engines. Empty: the site name.';
$string['replacecoursepages'] = 'Replace Moodle\'s course pages';
$string['replacecoursepages_desc'] = 'Sends Moodle\'s own course pages to the catalogue: the list of categories (/course/index.php) to the catalogue or to the page of the category\'s area, the course information (/course/info.php) to the page of the course, and the course search (/course/search.php) to the catalogue\'s search. Managers and course creators (capability local/slxdcatalogue:viewcoursepages) keep Moodle\'s pages, from which the courses are managed.';
$string['rootcategory'] = 'Root category';
$string['rootcategory_all'] = 'All categories';
$string['rootcategory_desc'] = 'Only courses in this category and its subcategories are in the catalogue. Its subcategories are the areas.';
$string['saving'] = 'You save {$a} compared to buying the courses separately';
$string['search'] = 'Search';
$string['searchplaceholder'] = 'Search courses';
$string['section_children'] = 'Courses of the itinerary';
$string['section_content'] = 'Programme';
$string['section_description'] = 'About the course';
$string['section_instructors'] = 'Instructors';
$string['section_objectives'] = 'What you will learn';
$string['settings'] = 'Settings';
$string['showinstructors'] = 'Show instructors';
$string['showinstructors_desc'] = 'Shows the instructors on the course and itinerary pages. Each course can hide them with its "Hide instructors" field.';
$string['shownav'] = 'Link in the menu';
$string['shownav_desc'] = 'Adds "Catalogue" to the main menu.';
$string['showprice'] = 'Show prices';
$string['showprice_desc'] = 'Shows the price of the fee enrolment, or "Free" with self enrolment.';
$string['slxdcatalogue:viewcoursepages'] = 'Open Moodle\'s course pages when the catalogue replaces them';
$string['status_conflict'] = 'Exists with another type';
$string['status_missing'] = 'Missing';
$string['status_ok'] = 'OK';
$string['subareas'] = 'Subareas';
$string['type'] = 'Type';
$string['type_course'] = 'Course';
$string['type_itinerary'] = 'Itinerary';
$string['typeplural_course'] = 'Courses';
$string['typeplural_itinerary'] = 'Itineraries';
$string['urlheading'] = 'URLs';
$string['urlheading_desc'] = 'Without prefixes, pages are at /local/slxdcatalogue/course/&lt;slug&gt; (with Moodle\'s router) or course.php?slug=&lt;slug&gt;. With a prefix such as /courses/, the address is /courses/&lt;slug&gt;: set it only after adding the rewrite rule to the web server.';
