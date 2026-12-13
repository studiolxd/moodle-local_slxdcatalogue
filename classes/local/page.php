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

namespace local_slxdcatalogue\local;

use core\url;
use local_slxdcatalogue\catalogue;
use local_slxdcatalogue\output\template_data;

/**
 * Builds the catalogue pages. Used by the scripts (course.php…) and by the router, so both give the same page.
 *
 * Each method returns a result: status (200, 301 or 404), and html or location.
 *
 * @package    local_slxdcatalogue
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class page {
    /**
     * The page of a course or itinerary, by slug or by course id.
     *
     * An old slug, a course id or the wrong type redirect permanently to the canonical URL. A course that is not
     * published, or does not exist, is not found.
     *
     * @param string $type The type the URL asks for ({@see catalogue::TYPE_COURSE} or {@see catalogue::TYPE_ITINERARY}).
     * @param string $slug
     * @param int $courseid
     * @return array
     */
    public static function entry(string $type, string $slug, int $courseid = 0): array {
        global $OUTPUT, $PAGE;
        self::start();

        if ($courseid) {
            $entry = catalogue::get_entry($courseid);
            if ($entry && $entry->slug !== '') {
                return self::redirect(catalogue::get_url($entry));
            }
        } else {
            $entry = catalogue::get_entry_by_slug($slug);
            if (!$entry && ($oldcourseid = slug::get_course_with_old_slug($slug))) {
                $old = catalogue::get_entry($oldcourseid);
                return $old ? self::redirect(catalogue::get_url($old)) : self::not_found();
            }
        }
        if (!$entry) {
            return self::not_found();
        }
        if ($entry->type !== $type) {
            return self::redirect(catalogue::get_url($entry));
        }

        $url = catalogue::get_url($entry);
        $title = $entry->seotitle !== '' ? $entry->seotitle : seo::plain($entry->fullname);
        self::setup($url, 'local-slxdcatalogue-' . $entry->type, $title);
        $data = template_data::entry_page($entry);
        if ($data['hasarea']) {
            $PAGE->navbar->add($data['area']['name'], new url($data['area']['url']));
        }
        $PAGE->navbar->add(seo::plain($entry->fullname));
        if ($data['cta'] && $data['cta']['ispayment']) {
            $PAGE->requires->js_call_amd('core_payment/gateways_modal', 'init');
        }
        $children = template_data::get_children($entry);
        seo::set_page(
            $title,
            seo::get_entry_description($entry),
            $url,
            $entry->imageurl,
            [seo::get_course_schema($entry, $children)]
        );

        $html = $OUTPUT->header();
        $html .= $OUTPUT->render_from_template('local_slxdcatalogue/' . $entry->type, $data);
        $html .= $OUTPUT->footer();
        return ['status' => 200, 'html' => $html];
    }

    /**
     * The catalogue listing, filtered by area and type.
     *
     * @param string $areaslug
     * @param string $type
     * @return array
     */
    public static function catalogue(string $areaslug = '', string $type = ''): array {
        global $OUTPUT;
        self::start();
        if (!get_config('local_slxdcatalogue', 'enablelisting')) {
            return self::not_found();
        }

        $areas = catalogue::get_areas();
        $area = $areaslug !== '' ? catalogue::get_area_by_slug($areaslug) : null;
        $type = in_array($type, [catalogue::TYPE_COURSE, catalogue::TYPE_ITINERARY], true) ? $type : '';
        $entries = catalogue::get_entries(array_filter(['categoryid' => $area['id'] ?? 0, 'type' => $type]));

        $url = catalogue::get_catalogue_url();
        $title = get_string('catalogue', 'local_slxdcatalogue');
        self::setup($url, 'local-slxdcatalogue-catalogue', $title, false);
        seo::set_page($title, get_string(
            'catalogue_description',
            'local_slxdcatalogue',
            format_string(get_site()->fullname, true)
        ), $url, null, [seo::get_list_schema($entries)]);

        $areaoptions = [];
        foreach ($areas as $option) {
            $areaoptions[] = [
                'value' => $option['slug'],
                'label' => str_repeat('— ', max(0, $option['depth'] - self::get_min_depth($areas))) . $option['name'],
                'selected' => $area && $option['id'] === $area['id'],
            ];
        }
        $typeoptions = [];
        foreach ([catalogue::TYPE_COURSE, catalogue::TYPE_ITINERARY] as $option) {
            $typeoptions[] = [
                'value' => $option,
                'label' => get_string('typeplural_' . $option, 'local_slxdcatalogue'),
                'selected' => $option === $type,
            ];
        }
        $hasitineraries = (bool) catalogue::get_entries(['type' => catalogue::TYPE_ITINERARY]);
        $data = [
            'heading' => $title,
            'actionurl' => $url->out_omit_querystring(),
            'areaoptions' => $areaoptions,
            'hasareaoptions' => count($areaoptions) > 1 && get_config('local_slxdcatalogue', 'enableareas'),
            'typeoptions' => $typeoptions,
            'hastypeoptions' => $hasitineraries,
            'filtered' => $area !== null || $type !== '',
            'entries' => array_values(array_map([template_data::class, 'card'], $entries)),
            'hasentries' => (bool) $entries,
            'count' => get_string('entriescount', 'local_slxdcatalogue', count($entries)),
        ];
        $html = $OUTPUT->header();
        $html .= $OUTPUT->render_from_template('local_slxdcatalogue/catalogue', $data);
        $html .= $OUTPUT->footer();
        return ['status' => 200, 'html' => $html];
    }

    /**
     * The page of an area: its entries, its description and its subareas.
     *
     * @param string $slug
     * @return array
     */
    public static function area(string $slug): array {
        global $OUTPUT, $PAGE;
        self::start();
        $area = get_config('local_slxdcatalogue', 'enableareas') ? catalogue::get_area_by_slug($slug) : null;
        if (!$area) {
            return self::not_found();
        }
        $areas = catalogue::get_areas();
        $entries = catalogue::get_entries(['categoryid' => $area['id']]);

        $url = new url($area['url']);
        self::setup($url, 'local-slxdcatalogue-area', $area['name']);
        $PAGE->navbar->add($area['name']);
        $description = seo::plain($area['description']);
        if ($description === '') {
            $description = get_string('area_description', 'local_slxdcatalogue', (object) [
                'area' => seo::plain($area['name']),
                'site' => seo::plain(format_string(get_site()->fullname, true)),
            ]);
        }
        seo::set_page($area['name'], $description, $url, null, [seo::get_list_schema($entries)]);

        $subareas = array_values(array_filter($areas, fn($a) => $a['parentid'] === $area['id']));
        $data = [
            'heading' => $area['name'],
            'description' => $area['description'],
            'subareas' => $subareas,
            'hassubareas' => (bool) $subareas,
            'entries' => array_values(array_map([template_data::class, 'card'], $entries)),
            'hasentries' => (bool) $entries,
            'count' => get_string('entriescount', 'local_slxdcatalogue', count($entries)),
            'catalogueurl' => get_config('local_slxdcatalogue', 'enablelisting') ?
                catalogue::get_catalogue_url()->out(false) : null,
        ];
        $html = $OUTPUT->header();
        $html .= $OUTPUT->render_from_template('local_slxdcatalogue/area', $data);
        $html .= $OUTPUT->footer();
        return ['status' => 200, 'html' => $html];
    }

    /**
     * Sends a result from a script.
     *
     * @param array $result
     */
    public static function send(array $result): void {
        if ($result['status'] === 301) {
            @header(($_SERVER['SERVER_PROTOCOL'] ?? 'HTTP/1.1') . ' 301 Moved Permanently');
            @header('Location: ' . $result['location']);
            exit;
        }
        http_response_code($result['status']);
        echo $result['html'];
    }

    /**
     * Sets the page context and checks access: visitors can see the catalogue, unless the site forces users to log in.
     *
     * The context goes first, before any catalogue data is read: when its cache is empty, the data is built with
     * format_text(), and the text filters start the theme, which needs the context.
     */
    private static function start(): void {
        global $CFG, $PAGE;
        $PAGE->set_context(\core\context\system::instance());
        if (!empty($CFG->forcelogin)) {
            require_login(null, false);
        }
    }

    /**
     * Sets up the page.
     *
     * @param url $url
     * @param string $pagetype
     * @param string $title
     * @param bool $linkcatalogue Whether to add the catalogue to the breadcrumbs.
     */
    private static function setup(url $url, string $pagetype, string $title, bool $linkcatalogue = true): void {
        global $PAGE;
        $PAGE->set_url($url);
        $layout = (string) get_config('local_slxdcatalogue', 'pagelayout');
        $PAGE->set_pagelayout(array_key_exists($layout, $PAGE->theme->layouts) ? $layout : 'standard');
        $PAGE->set_pagetype($pagetype);
        $PAGE->add_body_class('local-slxdcatalogue');
        $PAGE->set_title($title);
        $PAGE->set_heading('');
        $PAGE->set_secondary_navigation(false);
        $PAGE->set_primary_active_tab('local_slxdcatalogue');
        if (get_config('local_slxdcatalogue', 'enablelisting')) {
            $PAGE->navbar->add(
                get_string('catalogue', 'local_slxdcatalogue'),
                $linkcatalogue ? catalogue::get_catalogue_url() : null
            );
        }
    }

    /**
     * Permanent redirection.
     *
     * @param url $url
     * @return array
     */
    private static function redirect(url $url): array {
        return ['status' => 301, 'location' => $url->out(false)];
    }

    /**
     * Page not found.
     *
     * @return array
     */
    private static function not_found(): array {
        global $OUTPUT, $PAGE;
        seo::reset();
        $PAGE->set_url(new url('/local/slxdcatalogue/index.php'));
        $layout = (string) get_config('local_slxdcatalogue', 'pagelayout');
        $PAGE->set_pagelayout(array_key_exists($layout, $PAGE->theme->layouts) ? $layout : 'standard');
        $PAGE->add_body_class('local-slxdcatalogue');
        $PAGE->set_title(get_string('notfound', 'local_slxdcatalogue'));
        $PAGE->set_heading('');
        $html = $OUTPUT->header();
        $listing = get_config('local_slxdcatalogue', 'enablelisting');
        $html .= $OUTPUT->render_from_template('local_slxdcatalogue/notfound', [
            'catalogueurl' => $listing ? catalogue::get_catalogue_url()->out(false) : null,
        ]);
        $html .= $OUTPUT->footer();
        return ['status' => 404, 'html' => $html];
    }

    /**
     * Depth of the shallowest area, to indent the area menu from it.
     *
     * @param array[] $areas
     * @return int
     */
    private static function get_min_depth(array $areas): int {
        return $areas ? min(array_column($areas, 'depth')) : 0;
    }
}
