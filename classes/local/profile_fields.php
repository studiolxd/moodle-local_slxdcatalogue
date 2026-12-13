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

/**
 * The user profile fields of the instructors the catalogue reads: position, biography and LinkedIn profile.
 *
 * They are visible to nobody but administrators, so learners do not see them in their profile. Fields with these short
 * names that exist with another type are never changed.
 *
 * @package    local_slxdcatalogue
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class profile_fields {
    /** @var array Profile fields, key (short name without prefix) => profile field type. */
    public const DEFINITIONS = [
        'position' => 'text',
        'bio' => 'textarea',
        'linkedin' => 'text',
    ];

    /** @var array Setting of the catalogue that names the profile field of each key. */
    public const SETTINGS = [
        'position' => 'instructorposition',
        'bio' => 'instructorbio',
        'linkedin' => 'instructorlinkedin',
    ];

    /**
     * Short name of a catalogue profile field.
     *
     * @param string $key
     * @return string
     */
    public static function shortname(string $key): string {
        return fields::PREFIX . $key;
    }

    /**
     * Every user profile field, keyed by short name.
     *
     * @return \stdClass[]
     */
    public static function get_all(): array {
        global $DB;
        $all = [];
        foreach ($DB->get_records('user_info_field', null, 'sortorder', 'id, shortname, name, datatype') as $field) {
            $all[$field->shortname] = $field;
        }
        return $all;
    }

    /**
     * Status of each catalogue profile field.
     *
     * @return array Keyed by field key: shortname, type, status (a fields::STATUS_ constant) and field (record or null).
     */
    public static function get_status(): array {
        $all = self::get_all();
        $status = [];
        foreach (self::DEFINITIONS as $key => $type) {
            $shortname = self::shortname($key);
            $field = $all[$shortname] ?? null;
            $status[$key] = [
                'shortname' => $shortname,
                'type' => $type,
                'field' => $field,
                'status' => !$field ? fields::STATUS_MISSING :
                    ($field->datatype === $type ? fields::STATUS_OK : fields::STATUS_CONFLICT),
            ];
        }
        return $status;
    }

    /**
     * Creates the catalogue profile fields that do not exist, in a profile field category "Catalogue".
     *
     * @return string[] Short names of the fields created.
     */
    public static function create_missing(): array {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/user/profile/definelib.php');
        require_once($CFG->dirroot . '/user/profile/lib.php');

        $created = [];
        $categoryid = null;
        foreach (self::get_status() as $key => $info) {
            if ($info['status'] !== fields::STATUS_MISSING) {
                continue;
            }
            if ($categoryid === null) {
                $name = get_string('fieldcategory', 'local_slxdcatalogue');
                $categoryid = (int) $DB->get_field('user_info_category', 'id', ['name' => $name], IGNORE_MULTIPLE);
                if (!$categoryid) {
                    profile_save_category((object) ['name' => $name]);
                    $categoryid = (int) $DB->get_field('user_info_category', 'id', ['name' => $name], IGNORE_MULTIPLE);
                }
            }
            $isbio = $info['type'] === 'textarea';
            profile_save_field((object) [
                'id' => 0,
                'action' => 'editfield',
                'datatype' => $info['type'],
                'shortname' => $info['shortname'],
                'name' => get_string('profilefield_' . $key, 'local_slxdcatalogue'),
                'description' => ['text' => get_string('profilefield_' . $key . '_help', 'local_slxdcatalogue'),
                    'format' => FORMAT_HTML],
                'categoryid' => $categoryid,
                'required' => 0,
                'locked' => 0,
                'visible' => PROFILE_VISIBLE_NONE,
                'forceunique' => 0,
                'signup' => 0,
                'defaultdata' => $isbio ? ['text' => '', 'format' => FORMAT_HTML] : '',
                'param1' => $isbio ? null : 30,
                'param2' => $isbio ? null : 2048,
                'param3' => $isbio ? null : 0,
                'param4' => $key === 'linkedin' ? '$$' : '',
                'param5' => $key === 'linkedin' ? '_blank' : '',
            ], []);
            $created[] = $info['shortname'];
        }
        if ($created) {
            profile_purge_user_fields_cache();
            \local_slxdcatalogue\catalogue::purge_caches();
        }
        return $created;
    }

    /**
     * Profile fields whose data can be imported into a catalogue profile field: other fields with the same type.
     *
     * @param string $key
     * @return \stdClass[] Keyed by field id.
     */
    public static function get_importable(string $key): array {
        $importable = [];
        foreach (self::get_all() as $shortname => $field) {
            if ($field->datatype === self::DEFINITIONS[$key] && !str_starts_with($shortname, fields::PREFIX)) {
                $importable[(int) $field->id] = $field;
            }
        }
        return $importable;
    }

    /**
     * Copies the data of a profile field into a catalogue profile field, for the users whose catalogue field is empty.
     * The source field is not changed.
     *
     * @param string $key
     * @param int $sourceid
     * @return int Number of users imported.
     */
    public static function import(string $key, int $sourceid): int {
        global $DB;
        $status = self::get_status()[$key] ?? null;
        if (!$status || $status['status'] !== fields::STATUS_OK || !isset(self::get_importable($key)[$sourceid])) {
            throw new \coding_exception("Cannot import the profile field {$sourceid} into {$key}");
        }
        $targetid = (int) $status['field']->id;
        $imported = 0;
        foreach ($DB->get_records('user_info_data', ['fieldid' => $sourceid]) as $source) {
            if (trim(strip_tags((string) $source->data, '<img>')) === '') {
                continue;
            }
            $existing = $DB->get_record('user_info_data', ['fieldid' => $targetid, 'userid' => $source->userid]);
            if ($existing && trim(strip_tags((string) $existing->data, '<img>')) !== '') {
                continue;
            }
            $record = (object) ['fieldid' => $targetid, 'userid' => $source->userid, 'data' => $source->data,
                'dataformat' => $source->dataformat];
            if ($existing) {
                $record->id = $existing->id;
                $DB->update_record('user_info_data', $record);
            } else {
                $DB->insert_record('user_info_data', $record);
            }
            $imported++;
        }
        \local_slxdcatalogue\catalogue::purge_caches();
        return $imported;
    }
}
