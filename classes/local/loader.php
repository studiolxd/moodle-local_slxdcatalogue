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

use core\context;
use local_slxdcatalogue\catalogue;
use local_slxdcatalogue\entry;

/**
 * Loads every published entry and area in a few queries, and keeps them in the application cache.
 *
 * The cache is per language, because names and texts are formatted (multi-language filter included).
 *
 * @package    local_slxdcatalogue
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class loader {
    /** @var array|null Data loaded in this request, keyed by language. */
    private static ?array $loaded = null;

    /**
     * Published entries and areas.
     *
     * @return array entries (entry[] keyed by course id, in catalogue order) and areas (arrays keyed by category id).
     */
    public static function get_data(): array {
        $lang = current_language();
        if (isset(self::$loaded[$lang])) {
            return self::$loaded[$lang];
        }
        $cache = \cache::make('local_slxdcatalogue', 'catalogue');
        $data = $cache->get($lang);
        if ($data === false) {
            $data = self::build();
            $cache->set($lang, $data);
        }
        $data['entries'] = array_map([entry::class, 'from_array'], $data['entries']);
        self::$loaded[$lang] = $data;
        return $data;
    }

    /**
     * Forgets the data, so that it is built again.
     */
    public static function purge(): void {
        self::$loaded = null;
        \cache::make('local_slxdcatalogue', 'catalogue')->purge();
    }

    /**
     * Builds the data from the database.
     *
     * @return array entries (as arrays, for the cache) and areas.
     */
    private static function build(): array {
        global $CFG, $DB;
        require_once($CFG->libdir . '/filelib.php');

        $fieldids = fields::get_field_ids();
        if (!isset($fieldids['publish'])) {
            return ['entries' => [], 'areas' => []];
        }

        $params = ['publishid' => $fieldids['publish'], 'siteid' => SITEID];
        $rootwhere = '';
        $root = (int) get_config('local_slxdcatalogue', 'rootcategory');
        if ($root && $DB->record_exists('course_categories', ['id' => $root])) {
            $rootwhere = 'AND (cc.id = :root OR ' . $DB->sql_like('cc.path', ':rootpath') . ')';
            $params['root'] = $root;
            $params['rootpath'] = '%/' . $root . '/%';
        }
        $courses = $DB->get_records_sql(
            "SELECT c.id, c.fullname, c.shortname, c.idnumber, c.category, c.visible, c.summary, c.summaryformat,
                    c.sortorder, c.timemodified
               FROM {course} c
               JOIN {customfield_data} d ON d.instanceid = c.id AND d.fieldid = :publishid AND d.intvalue = 1
               JOIN {course_categories} cc ON cc.id = c.category
              WHERE c.id <> :siteid {$rootwhere}
           ORDER BY c.sortorder",
            $params
        );
        if (!$courses) {
            return ['entries' => [], 'areas' => []];
        }
        $courseids = array_keys($courses);

        $values = self::load_field_values($courseids, $fieldids);
        $children = self::load_children($courseids);
        [$feeinstances, $selfinstances] = self::load_enrolments($courseids);
        $instructors = self::load_instructors($courseids);

        $entries = [];
        foreach ($courses as $course) {
            $context = context\course::instance($course->id);
            $v = $values[$course->id] ?? [];
            $summary = file_rewrite_pluginfile_urls(
                $course->summary ?? '',
                'pluginfile.php',
                $context->id,
                'course',
                'summary',
                null
            );
            $hours = isset($v['hours']) && $v['hours'] !== null && $v['hours'] !== '' ? (float) $v['hours'] : null;
            $sortorder = isset($v['sortorder']) && $v['sortorder'] !== null && $v['sortorder'] !== '' ?
                (int) $v['sortorder'] : null;
            $ctamodeindex = (int) ($v['ctamode'] ?? 0);
            $image = \core_course\external\course_summary_exporter::get_course_image($course);
            $entries[$course->id] = [
                'id' => (int) $course->id,
                'type' => array_key_exists($course->id, $children) ? catalogue::TYPE_ITINERARY : catalogue::TYPE_COURSE,
                'slug' => (string) ($v['slug'] ?? ''),
                'fullname' => format_string($course->fullname, true, ['context' => $context]),
                'shortname' => format_string($course->shortname, true, ['context' => $context]),
                'idnumber' => (string) $course->idnumber,
                'categoryid' => (int) $course->category,
                'visible' => (bool) $course->visible,
                'summary' => format_text($summary, $course->summaryformat, ['context' => $context]),
                'subtitle' => format_string((string) ($v['subtitle'] ?? ''), true, ['context' => $context]),
                'description' => $v['description'] ?? '',
                'objectives' => $v['objectives'] ?? '',
                'content' => $v['content'] ?? '',
                'hours' => $hours,
                'comingsoon' => !empty($v['comingsoon']),
                'featured' => !empty($v['featured']),
                'sortorder' => $sortorder,
                'seotitle' => format_string((string) ($v['seotitle'] ?? ''), true, ['context' => $context]),
                'seodescription' => format_string((string) ($v['seodescription'] ?? ''), true, ['context' => $context]),
                'ctamode' => fields::CTAMODES[$ctamodeindex - 1] ?? '',
                'ctaurl' => clean_param((string) ($v['ctaurl'] ?? ''), PARAM_URL),
                'imageurl' => $image ?: null,
                'childids' => [],
                'feeinstances' => $feeinstances[$course->id] ?? [],
                'selfinstances' => $selfinstances[$course->id] ?? [],
                'instructors' => empty($v['hideinstructors']) ? ($instructors[$course->id] ?? []) : [],
                'hideinstructors' => !empty($v['hideinstructors']),
                'timemodified' => (int) $course->timemodified,
            ];
        }

        // Itineraries list their published courses and, without hours of their own, add up theirs.
        foreach ($children as $parentid => $childids) {
            $published = array_values(array_filter($childids, fn($id) => isset($entries[$id])));
            usort($published, fn($a, $b) => $courses[$a]->sortorder <=> $courses[$b]->sortorder);
            $entries[$parentid]['childids'] = $published;
            if ($entries[$parentid]['hours'] === null && $published) {
                $total = 0.0;
                foreach ($published as $childid) {
                    $total += $entries[$childid]['hours'] ?? 0;
                }
                $entries[$parentid]['hours'] = $total > 0 ? $total : null;
            }
        }

        // Catalogue order: the sort order field first (lower first, empty last), then Moodle's course order.
        $position = array_flip($courseids);
        uasort($entries, function (array $a, array $b) use ($position): int {
            $ordera = $a['sortorder'] ?? PHP_INT_MAX;
            $orderb = $b['sortorder'] ?? PHP_INT_MAX;
            return [$ordera, $position[$a['id']]] <=> [$orderb, $position[$b['id']]];
        });

        return ['entries' => $entries, 'areas' => self::build_areas($entries)];
    }

    /**
     * Values of the catalogue fields of some courses. Text areas are formatted, with their files served by this
     * plugin (the fields are hidden from course listings, so Moodle would not serve them).
     *
     * @param int[] $courseids
     * @param int[] $fieldids Field ids keyed by field key.
     * @return array[] Keyed by course id, then field key.
     */
    private static function load_field_values(array $courseids, array $fieldids): array {
        $keys = array_flip($fieldids);
        $values = [];
        foreach (fields::get_handler()->get_instances_data($courseids, true) as $courseid => $datas) {
            $context = context\course::instance($courseid);
            foreach ($datas as $data) {
                $key = $keys[(int) $data->get_field()->get('id')] ?? null;
                if ($key === null) {
                    continue;
                }
                if (fields::DEFINITIONS[$key] === 'textarea') {
                    $text = (string) $data->get('value');
                    if ($text !== '' && $data->get('id')) {
                        $text = file_rewrite_pluginfile_urls(
                            $text,
                            'pluginfile.php',
                            $context->id,
                            'local_slxdcatalogue',
                            'field',
                            $data->get('id')
                        );
                    }
                    $values[$courseid][$key] = self::is_blank_html($text) ? '' :
                        format_text($text, $data->get('valueformat'), ['context' => $context]);
                } else {
                    $values[$courseid][$key] = $data->get_value();
                }
            }
        }
        return $values;
    }

    /**
     * Courses linked to each course through course meta link enrolments (the courses of an itinerary).
     *
     * @param int[] $courseids
     * @return int[][] Course ids keyed by the itinerary course id.
     */
    private static function load_children(array $courseids): array {
        global $DB;
        [$insql, $params] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED);
        $records = $DB->get_records_select(
            'enrol',
            "enrol = 'meta' AND status = :enabled AND customint1 {$insql}",
            $params + ['enabled' => ENROL_INSTANCE_ENABLED],
            'id',
            'id, courseid, customint1'
        );
        $children = [];
        foreach ($records as $record) {
            $children[(int) $record->customint1][] = (int) $record->courseid;
        }
        return array_map('array_unique', $children);
    }

    /**
     * Enabled paid enrolments (enrol_fee, and enrol_gwpayments, which adds discount coupons), and enabled self
     * enrolments open to new enrolments, of some courses.
     *
     * @param int[] $courseids
     * @return array Fee instances and self instances, each keyed by course id.
     */
    private static function load_enrolments(array $courseids): array {
        global $DB;
        [$insql, $params] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED);
        $records = $DB->get_records_select(
            'enrol',
            "enrol IN ('fee', 'gwpayments', 'self') AND status = :enabled AND courseid {$insql}",
            $params + ['enabled' => ENROL_INSTANCE_ENABLED],
            'id',
            'id, courseid, enrol, cost, currency, enrolstartdate, enrolenddate, customint2, customint5, customint6'
        );
        $gwdefaultcost = (float) get_config('enrol_gwpayments', 'cost');
        $fee = [];
        $self = [];
        foreach ($records as $record) {
            $instance = [
                'id' => (int) $record->id,
                'enrolstartdate' => (int) $record->enrolstartdate,
                'enrolenddate' => (int) $record->enrolenddate,
            ];
            if ($record->enrol === 'fee') {
                $fee[$record->courseid][] = $instance + ['component' => 'enrol_fee', 'cost' => (float) $record->cost,
                    'currency' => $record->currency, 'coupons' => false];
            } else if ($record->enrol === 'gwpayments') {
                // Instances only for a cohort are not a public price. Without a cost, the plugin uses its default.
                if (!empty($record->customint5)) {
                    continue;
                }
                $cost = (float) $record->cost > 0 ? (float) $record->cost : $gwdefaultcost;
                $fee[$record->courseid][] = $instance + ['component' => 'enrol_gwpayments', 'cost' => $cost,
                    'currency' => $record->currency, 'coupons' => !empty($record->customint2)];
            } else if (!empty($record->customint6)) {
                $self[$record->courseid][] = $instance;
            }
        }
        return [$fee, $self];
    }

    /**
     * Instructors of some courses: the users with the configured roles in each course.
     *
     * @param int[] $courseids
     * @return array[] Keyed by course id: list of id, fullname, imageurl, bio, position and linkedin.
     */
    private static function load_instructors(array $courseids): array {
        global $DB, $PAGE;
        $roleids = array_filter(array_map('intval', explode(',', (string) get_config(
            'local_slxdcatalogue',
            'instructorroles'
        ))));
        if (!$roleids) {
            return [];
        }
        [$courseinsql, $courseparams] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED, 'c');
        [$roleinsql, $roleparams] = $DB->get_in_or_equal($roleids, SQL_PARAMS_NAMED, 'r');
        $userfields = \core_user\fields::for_userpic()->including('description', 'descriptionformat')
            ->get_sql('u', false, '', '', false)->selects;
        $records = $DB->get_recordset_sql(
            "SELECT ra.id AS raid, ctx.instanceid AS courseid, r.sortorder AS rolesortorder, {$userfields}
               FROM {role_assignments} ra
               JOIN {role} r ON r.id = ra.roleid
               JOIN {context} ctx ON ctx.id = ra.contextid AND ctx.contextlevel = :courselevel
               JOIN {user} u ON u.id = ra.userid AND u.deleted = 0 AND u.suspended = 0
              WHERE ctx.instanceid {$courseinsql} AND ra.roleid {$roleinsql}
           ORDER BY r.sortorder, u.lastname, u.firstname, u.id",
            $courseparams + $roleparams + ['courselevel' => CONTEXT_COURSE]
        );
        $users = [];
        $bycourse = [];
        foreach ($records as $record) {
            $users[$record->id] = $record;
            if (!in_array((int) $record->id, $bycourse[$record->courseid] ?? [], true)) {
                $bycourse[$record->courseid][] = (int) $record->id;
            }
        }
        $records->close();
        if (!$users) {
            return [];
        }

        $config = get_config('local_slxdcatalogue');
        $profile = self::load_profile_values(array_keys($users), array_filter([
            $config->instructorbio ?? '',
            $config->instructorposition ?? '',
            $config->instructorlinkedin ?? '',
        ], fn($shortname) => $shortname !== '' && $shortname !== 'description'));

        $instructors = [];
        foreach ($users as $userid => $user) {
            $usercontext = context\user::instance($userid, IGNORE_MISSING);
            $picture = new \core\output\user_picture($user);
            $picture->size = 200;
            $bio = '';
            $biofield = $config->instructorbio ?? '';
            if ($biofield === 'description' && $usercontext && trim((string) $user->description) !== '') {
                $text = file_rewrite_pluginfile_urls(
                    $user->description,
                    'pluginfile.php',
                    $usercontext->id,
                    'user',
                    'profile',
                    null
                );
                $bio = format_text($text, $user->descriptionformat, ['context' => $usercontext]);
            } else if ($biofield !== '' && isset($profile[$userid][$biofield])) {
                [$value, $format] = $profile[$userid][$biofield];
                $bio = format_text($value, $format, ['context' => $usercontext ?: \context_system::instance()]);
            }
            $positionfield = $config->instructorposition ?? '';
            $linkedinfield = $config->instructorlinkedin ?? '';
            $instructors[$userid] = [
                'id' => (int) $userid,
                'fullname' => fullname($user),
                'imageurl' => $picture->get_url($PAGE)->out(false),
                'bio' => $bio,
                'position' => isset($profile[$userid][$positionfield]) ?
                    format_string($profile[$userid][$positionfield][0], true) : '',
                'linkedin' => isset($profile[$userid][$linkedinfield]) ?
                    clean_param($profile[$userid][$linkedinfield][0], PARAM_URL) : '',
            ];
        }

        $result = [];
        foreach ($bycourse as $courseid => $userids) {
            $result[$courseid] = array_map(fn($userid) => $instructors[$userid], $userids);
        }
        return $result;
    }

    /**
     * Values of some user profile fields.
     *
     * @param int[] $userids
     * @param string[] $shortnames
     * @return array[] Keyed by user id, then short name: value and format.
     */
    private static function load_profile_values(array $userids, array $shortnames): array {
        global $DB;
        if (!$userids || !$shortnames) {
            return [];
        }
        [$userinsql, $userparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'u');
        [$fieldinsql, $fieldparams] = $DB->get_in_or_equal(array_values($shortnames), SQL_PARAMS_NAMED, 'f');
        $records = $DB->get_recordset_sql(
            "SELECT d.id, d.userid, f.shortname, d.data, d.dataformat
               FROM {user_info_data} d
               JOIN {user_info_field} f ON f.id = d.fieldid
              WHERE d.userid {$userinsql} AND f.shortname {$fieldinsql}",
            $userparams + $fieldparams
        );
        $values = [];
        foreach ($records as $record) {
            if (trim((string) $record->data) !== '') {
                $values[$record->userid][$record->shortname] = [$record->data, (int) $record->dataformat];
            }
        }
        $records->close();
        return $values;
    }

    /**
     * Areas: the categories with published entries, in them or in their subcategories.
     *
     * @param array[] $entries
     * @return array[] Keyed by category id: id, parentid, depth, slug, name, description and count (entries in the
     *     category and its subcategories).
     */
    private static function build_areas(array $entries): array {
        global $DB;
        $counts = [];
        foreach ($entries as $entry) {
            $counts[$entry['categoryid']] = ($counts[$entry['categoryid']] ?? 0) + 1;
        }
        $categories = $DB->get_records(
            'course_categories',
            null,
            'sortorder',
            'id, name, idnumber, description, descriptionformat, parent, depth, path, sortorder'
        );
        $root = (int) get_config('local_slxdcatalogue', 'rootcategory');

        // Add each count to the category and its ancestors, up to the root category.
        $totals = [];
        foreach ($counts as $categoryid => $count) {
            if (!isset($categories[$categoryid])) {
                continue;
            }
            foreach (array_filter(explode('/', $categories[$categoryid]->path)) as $ancestorid) {
                $totals[$ancestorid] = ($totals[$ancestorid] ?? 0) + $count;
            }
        }

        $areas = [];
        $usedslugs = [];
        foreach ($categories as $category) {
            if (empty($totals[$category->id])) {
                continue;
            }
            if ($root && (int) $category->id !== $root && !str_contains($category->path . '/', '/' . $root . '/')) {
                continue;
            }
            $context = context\coursecat::instance($category->id);
            $slug = slug::normalise((string) $category->idnumber);
            if ($slug === '') {
                $slug = slug::normalise($category->name);
            }
            if ($slug === '' || isset($usedslugs[$slug])) {
                $slug = trim($slug . '-' . $category->id, '-');
            }
            $usedslugs[$slug] = true;
            $description = file_rewrite_pluginfile_urls(
                (string) $category->description,
                'pluginfile.php',
                $context->id,
                'coursecat',
                'description',
                null
            );
            $areas[$category->id] = [
                'id' => (int) $category->id,
                'parentid' => (int) $category->parent,
                'depth' => (int) $category->depth,
                'slug' => $slug,
                'name' => format_string($category->name, true, ['context' => $context]),
                'description' => trim($description) === '' ? '' :
                    format_text($description, $category->descriptionformat, ['context' => $context]),
                'count' => $totals[$category->id],
            ];
        }
        return $areas;
    }

    /**
     * Whether an editor's text has nothing to show: no text and no image. An editor emptied by hand may keep empty
     * paragraphs or line breaks (<p><br></p>, <p>&nbsp;</p>), which would show a section's title with nothing below.
     *
     * @param string $html
     * @return bool
     */
    public static function is_blank_html(string $html): bool {
        $text = html_entity_decode(strip_tags($html, '<img>'), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim(str_replace("\u{00A0}", ' ', $text)) === '';
    }
}
