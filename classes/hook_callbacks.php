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

namespace local_slxdcatalogue;

use core\url;
use local_slxdcatalogue\local\fields;
use local_slxdcatalogue\local\seo;
use local_slxdcatalogue\local\slug;

/**
 * Hook callbacks.
 *
 * @package    local_slxdcatalogue
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class hook_callbacks {
    /**
     * Adds the meta tags and structured data of the catalogue pages, and of the site home page.
     *
     * @param \core\hook\output\before_standard_head_html_generation $hook
     */
    public static function before_standard_head_html_generation(
        \core\hook\output\before_standard_head_html_generation $hook
    ): void {
        global $PAGE;
        if (during_initial_install()) {
            return;
        }
        $html = seo::get_head_html();
        if ($html === '' && $PAGE->pagetype === 'site-index' && get_config('local_slxdcatalogue', 'frontpageschema')) {
            $html = seo::get_frontpage_head_html();
        }
        if ($html !== '') {
            $hook->add_html($html);
        }
    }

    /**
     * Adds the catalogue to the primary navigation.
     *
     * @param \core\hook\navigation\primary_extend $hook
     */
    public static function primary_extend(\core\hook\navigation\primary_extend $hook): void {
        global $CFG;
        if (!get_config('local_slxdcatalogue', 'shownav') || (!empty($CFG->forcelogin) && !isloggedin())) {
            return;
        }
        $hook->get_primaryview()->add(
            get_string('catalogue', 'local_slxdcatalogue'),
            catalogue::get_catalogue_url(),
            \navigation_node::TYPE_CUSTOM,
            null,
            'local_slxdcatalogue'
        );
    }

    /**
     * Offers the catalogue as a default home page.
     *
     * @param \core_user\hook\extend_default_homepage $hook
     */
    public static function extend_default_homepage(\core_user\hook\extend_default_homepage $hook): void {
        $hook->add_option(catalogue::get_catalogue_url(), new \lang_string('catalogue', 'local_slxdcatalogue'));
    }

    /**
     * Sends the visitors without a session from the site home page to the catalogue, when it is configured so.
     *
     * @param \core\hook\after_config $hook
     */
    public static function after_config(\core\hook\after_config $hook): void {
        global $SCRIPT;
        if (during_initial_install() || CLI_SCRIPT) {
            return;
        }
        $script = (string) ($SCRIPT ?? '');
        \local_slxdcatalogue\local\closed_enrolment::check_request($script);
        if (AJAX_SCRIPT) {
            return;
        }
        $method = (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if (self::redirects_to_catalogue($script, $method)) {
            redirect(catalogue::get_catalogue_url());
        }
        $target = self::get_course_page_redirect($script, $method, $_GET);
        if ($target) {
            \local_slxdcatalogue\local\page::send(['status' => 301, 'location' => $target->out(false)]);
        }
    }

    /**
     * Where a request to one of Moodle's course pages goes instead, with the setting "Replace Moodle's course pages"
     * on: the list of categories (/course/index.php) to the catalogue, or to the page of the category's area; the
     * course information (/course/info.php) to the page of the entry, or to the catalogue if it is not published; the
     * course search (/course/search.php) to the catalogue with the same words. Only GET requests, and not for those
     * who can open Moodle's pages (local/slxdcatalogue:viewcoursepages: managers and course creators), who manage the
     * courses from them. The searches by tag, block or activity type stay in Moodle.
     *
     * @param string $script Script requested, from the web root.
     * @param string $method HTTP method.
     * @param array $params Query parameters of the request.
     * @return url|null The catalogue's page, or null to stay.
     */
    public static function get_course_page_redirect(string $script, string $method, array $params): ?url {
        $scripts = ['/course/index.php', '/course/info.php', '/course/search.php'];
        if (!in_array($script, $scripts, true) || $method !== 'GET' || !get_config('local_slxdcatalogue', 'replacecoursepages')) {
            return null;
        }
        if (has_capability('local/slxdcatalogue:viewcoursepages', \core\context\system::instance())) {
            return null;
        }
        $listing = get_config('local_slxdcatalogue', 'enablelisting') ? catalogue::get_catalogue_url() : null;
        $param = fn(string $name): string => is_scalar($params[$name] ?? null) ? trim((string) $params[$name]) : '';

        if ($script === '/course/index.php') {
            $categoryid = (int) $param('categoryid');
            $areas = get_config('local_slxdcatalogue', 'enableareas') ? catalogue::get_areas() : [];
            return isset($areas[$categoryid]) ? catalogue::get_area_url($areas[$categoryid]['slug']) : $listing;
        }

        if ($script === '/course/info.php') {
            $entry = null;
            if ((int) $param('id')) {
                $entry = catalogue::get_entry((int) $param('id'));
            } else if ($param('name') !== '') {
                global $DB;
                $courseid = $DB->get_field('course', 'id', ['shortname' => $param('name')]);
                $entry = $courseid ? catalogue::get_entry((int) $courseid) : null;
            }
            return $entry ? catalogue::get_url($entry) : $listing;
        }

        foreach (['blocklist', 'modulelist', 'tagid'] as $name) {
            if ($param($name) !== '') {
                return null;
            }
        }
        $search = $param('search') !== '' ? $param('search') : $param('q');
        return $listing && $search !== '' ? new url($listing, ['q' => $search]) : $listing;
    }

    /**
     * Whether a request goes from the site home page to the catalogue: a GET of /index.php by a visitor without a
     * session, with the setting "Catalogue as the home page" on.
     *
     * @param string $script Script requested, from the web root.
     * @param string $method HTTP method.
     * @return bool
     */
    public static function redirects_to_catalogue(string $script, string $method): bool {
        return $script === '/index.php' && $method === 'GET' && get_config('local_slxdcatalogue', 'frontpageredirect')
            && (!isloggedin() || isguestuser());
    }

    /**
     * Checks the slug typed in the course form: its format, and that no other course uses or used it.
     *
     * @param \core_course\hook\after_form_validation $hook
     */
    public static function after_course_form_validation(\core_course\hook\after_form_validation $hook): void {
        $element = 'customfield_' . fields::shortname('slug');
        $data = $hook->get_data();
        $value = trim((string) ($data[$element] ?? ''));
        if ($value === '' || !fields::get_field_id('slug')) {
            return;
        }
        if (!slug::is_valid($value)) {
            $hook->add_errors([$element => get_string('error_slugformat', 'local_slxdcatalogue', slug::normalise($value))]);
        } else if (!slug::is_available($value, (int) ($data['id'] ?? 0))) {
            $hook->add_errors([$element => get_string('error_slugtaken', 'local_slxdcatalogue')]);
        }
    }

    /**
     * A course was created or updated, with its custom fields already saved (they are saved after course_created).
     *
     * @param \core_course\hook\after_form_submission $hook
     */
    public static function after_course_form_submission(\core_course\hook\after_form_submission $hook): void {
        $courseid = (int) ($hook->get_data()->id ?? 0);
        if ($courseid) {
            observer::sync_course($courseid);
        }
    }
}
