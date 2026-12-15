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
use local_slxdcatalogue\local\loader;

/**
 * Public API of the catalogue, for themes and other plugins.
 *
 * Only published entries are ever returned. Everything comes from one cached load, so listing does not run a query
 * per course.
 *
 * @package    local_slxdcatalogue
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class catalogue {
    /** @var string A course. */
    public const TYPE_COURSE = 'course';
    /** @var string An itinerary: a course with other courses linked to it through course meta link enrolments. */
    public const TYPE_ITINERARY = 'itinerary';

    /**
     * Published entries, in catalogue order.
     *
     * @param array $filters Optional: categoryid (int, subcategories included), type (one of the TYPE_ constants),
     *     featured (bool), comingsoon (bool), ids (int[]), search (string: every word in the name, the subtitle, the
     *     area, the summary or the description, without case nor accents; the results by relevance, see
     *     {@see self::search()}), limit (int).
     * @return entry[] Keyed by course id.
     */
    public static function get_entries(array $filters = []): array {
        $data = loader::get_data();
        $entries = $data['entries'];
        if (!empty($filters['categoryid'])) {
            $categoryids = self::get_category_with_descendants((int) $filters['categoryid']);
            $entries = array_filter($entries, fn(entry $e) => isset($categoryids[$e->categoryid]));
        }
        if (!empty($filters['type'])) {
            $entries = array_filter($entries, fn(entry $e) => $e->type === $filters['type']);
        }
        if (isset($filters['featured'])) {
            $entries = array_filter($entries, fn(entry $e) => $e->featured === (bool) $filters['featured']);
        }
        if (isset($filters['comingsoon'])) {
            $entries = array_filter($entries, fn(entry $e) => $e->comingsoon === (bool) $filters['comingsoon']);
        }
        if (isset($filters['ids'])) {
            $ids = array_flip(array_map('intval', (array) $filters['ids']));
            $entries = array_filter($entries, fn(entry $e) => isset($ids[$e->id]));
        }
        if (isset($filters['search']) && trim((string) $filters['search']) !== '') {
            $entries = self::search($entries, (string) $filters['search']);
        }
        if (!empty($filters['limit'])) {
            $entries = array_slice($entries, 0, (int) $filters['limit'], true);
        }
        return $entries;
    }

    /**
     * A published entry by course id.
     *
     * @param int $courseid
     * @return entry|null
     */
    public static function get_entry(int $courseid): ?entry {
        return loader::get_data()['entries'][$courseid] ?? null;
    }

    /**
     * A published entry by its current slug.
     *
     * @param string $slug
     * @return entry|null
     */
    public static function get_entry_by_slug(string $slug): ?entry {
        if ($slug === '') {
            return null;
        }
        foreach (loader::get_data()['entries'] as $entry) {
            if ($entry->slug === $slug) {
                return $entry;
            }
        }
        return null;
    }

    /**
     * Areas: the course categories with published entries (in them or in their subcategories), below the root
     * category of the catalogue.
     *
     * @return array[] Keyed by category id: id, parentid, depth, slug, name, description (HTML), count and url.
     */
    public static function get_areas(): array {
        $areas = loader::get_data()['areas'];
        $root = (int) get_config('local_slxdcatalogue', 'rootcategory');
        unset($areas[$root]);
        foreach ($areas as $id => $area) {
            $areas[$id]['url'] = self::get_area_url($area['slug'])->out(false);
        }
        return $areas;
    }

    /**
     * An area by its slug.
     *
     * @param string $slug
     * @return array|null See {@see self::get_areas()}.
     */
    public static function get_area_by_slug(string $slug): ?array {
        foreach (self::get_areas() as $area) {
            if ($area['slug'] === $slug) {
                return $area;
            }
        }
        return null;
    }

    /**
     * Canonical URL of an entry.
     *
     * @param entry $entry
     * @return url
     */
    public static function get_url(entry $entry): url {
        $script = $entry->is_itinerary() ? 'itinerary' : 'course';
        if ($entry->slug === '') {
            return new url("/local/slxdcatalogue/{$script}.php", ['id' => $entry->id]);
        }
        return self::build_url($script, $entry->slug);
    }

    /**
     * URL of an area page.
     *
     * @param string $slug Area slug.
     * @return url
     */
    public static function get_area_url(string $slug): url {
        return self::build_url('area', $slug);
    }

    /**
     * URL of the catalogue listing.
     *
     * @return url
     */
    public static function get_catalogue_url(): url {
        global $CFG;
        $prefix = self::get_prefix('catalogue');
        return $prefix !== null ? new url($CFG->wwwroot . $prefix) : new url('/local/slxdcatalogue/index.php');
    }

    /**
     * Forgets the cached catalogue, so that it is built again with the current data.
     */
    public static function purge_caches(): void {
        loader::purge();
    }

    /**
     * URL of a page of the catalogue, with the configured prefix, the router or the script.
     *
     * @param string $page course, itinerary or area.
     * @param string $slug
     * @return url
     */
    private static function build_url(string $page, string $slug): url {
        global $CFG;
        $prefix = self::get_prefix($page);
        if ($prefix !== null) {
            return new url($CFG->wwwroot . $prefix . rawurlencode($slug));
        }
        if (!empty($CFG->routerconfigured)) {
            return new url("/local/slxdcatalogue/{$page}/" . rawurlencode($slug));
        }
        return new url("/local/slxdcatalogue/{$page}.php", ['slug' => $slug]);
    }

    /**
     * Configured URL prefix of a page (served by a rewrite rule of the web server).
     *
     * @param string $page catalogue, course, itinerary or area.
     * @return string|null With a slash at both ends; null if not configured.
     */
    public static function get_prefix(string $page): ?string {
        $prefix = trim((string) get_config('local_slxdcatalogue', 'prefix' . $page));
        if ($prefix === '') {
            return null;
        }
        return '/' . trim($prefix, '/') . '/';
    }

    /** @var int[] Weight of each field in the relevance of a search: what the card shows counts more. */
    private const SEARCH_WEIGHTS = ['fullname' => 10, 'subtitle' => 5, 'area' => 5, 'summary' => 1, 'description' => 1];

    /**
     * The entries that have every word of a search in some field, by relevance: each word scores the weight of the
     * strongest field it is in (the name, then the subtitle and the area, then the summary and the description), and
     * the whole search in the name or the subtitle scores as much again. The same relevance keeps the catalogue order.
     *
     * @param entry[] $entries
     * @param string $search
     * @return entry[] Keyed by course id.
     */
    private static function search(array $entries, string $search): array {
        $phrase = trim(preg_replace('/\s+/u', ' ', self::normalise($search)));
        $words = array_unique(explode(' ', $phrase));
        $areas = loader::get_data()['areas'];
        $scores = [];
        foreach ($entries as $id => $entry) {
            $fields = [
                'fullname' => self::normalise($entry->fullname),
                'subtitle' => self::normalise($entry->subtitle),
                'area' => self::normalise((string) ($areas[$entry->categoryid]['name'] ?? '')),
                'summary' => self::normalise($entry->summary),
                'description' => self::normalise($entry->description),
            ];
            $score = 0;
            foreach ($words as $word) {
                $best = 0;
                foreach ($fields as $field => $text) {
                    if (str_contains($text, $word)) {
                        $best = max($best, self::SEARCH_WEIGHTS[$field]);
                    }
                }
                if (!$best) {
                    continue 2;
                }
                $score += $best;
            }
            if (count($words) > 1) {
                foreach (['fullname', 'subtitle'] as $field) {
                    if (str_contains($fields[$field], $phrase)) {
                        $score += self::SEARCH_WEIGHTS[$field] * count($words);
                        break;
                    }
                }
            }
            $scores[$id] = $score;
        }
        // Stable: the same relevance keeps the catalogue order.
        arsort($scores);
        return array_map(fn(int $id): entry => $entries[$id], array_combine(array_keys($scores), array_keys($scores)));
    }

    /**
     * Text to search in: plain, lower case and without accents («Diseño» and «diseno» match).
     *
     * @param string $text Text or HTML.
     * @return string
     */
    private static function normalise(string $text): string {
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return \core_text::strtolower(\core_text::specialtoascii($text));
    }

    /**
     * A category and all its subcategories.
     *
     * @param int $categoryid
     * @return array Category ids as keys.
     */
    private static function get_category_with_descendants(int $categoryid): array {
        global $DB;
        $ids = [$categoryid => true];
        $like = $DB->sql_like('path', ':path');
        foreach ($DB->get_fieldset_select('course_categories', 'id', $like, ['path' => '%/' . $categoryid . '/%']) as $id) {
            $ids[(int) $id] = true;
        }
        return $ids;
    }
}
