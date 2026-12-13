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

use local_slxdcatalogue\local\fields;
use local_slxdcatalogue\local\slug;

/**
 * Event observers: slugs for the published courses, and a fresh catalogue whenever what it shows changes.
 *
 * @package    local_slxdcatalogue
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class observer {
    /**
     * A course was created, updated or restored. When a course is created its custom fields are saved after this event:
     * {@see hook_callbacks::after_course_form_submission()} handles them.
     *
     * @param \core\event\base $event
     */
    public static function course_saved(\core\event\base $event): void {
        self::sync_course((int) $event->courseid);
    }

    /**
     * A published course gets a slug if it has none, and the catalogue is rebuilt.
     *
     * @param int $courseid
     */
    public static function sync_course(int $courseid): void {
        global $DB;
        $publishid = fields::get_field_id('publish');
        if (
            $courseid && $courseid !== SITEID && $publishid
                && $DB->record_exists('customfield_data', ['fieldid' => $publishid, 'instanceid' => $courseid, 'intvalue' => 1])
        ) {
            slug::ensure($courseid);
        }
        catalogue::purge_caches();
    }

    /**
     * A course was deleted: its old slugs are free again.
     *
     * @param \core\event\course_deleted $event
     */
    public static function course_deleted(\core\event\course_deleted $event): void {
        slug::forget((int) $event->courseid);
        catalogue::purge_caches();
    }

    /**
     * Something the catalogue shows changed.
     *
     * @param \core\event\base $event
     */
    public static function purge(\core\event\base $event): void {
        catalogue::purge_caches();
    }
}
