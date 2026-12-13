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

use core_course\customfield\course_handler;
use core_customfield\category_controller;
use core_customfield\field_controller;

/**
 * The course custom fields the catalogue reads: their definition, status, creation and data import.
 *
 * @package    local_slxdcatalogue
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class fields {
    /** @var string Prefix of the short names of the catalogue fields. */
    public const PREFIX = 'slxdcatalogue_';

    /** @var array Catalogue fields, key (short name without prefix) => custom field type. */
    public const DEFINITIONS = [
        'publish' => 'checkbox',
        'slug' => 'text',
        'subtitle' => 'text',
        'description' => 'textarea',
        'objectives' => 'textarea',
        'content' => 'textarea',
        'hours' => 'number',
        'comingsoon' => 'checkbox',
        'featured' => 'checkbox',
        'sortorder' => 'number',
        'seotitle' => 'text',
        'seodescription' => 'text',
        'ctamode' => 'select',
        'ctaurl' => 'text',
        'hideinstructors' => 'checkbox',
    ];

    /** @var string The field exists with the expected type. */
    public const STATUS_OK = 'ok';
    /** @var string There is no field with this short name. */
    public const STATUS_MISSING = 'missing';
    /** @var string A field with this short name exists but its type is not the expected one. */
    public const STATUS_CONFLICT = 'conflict';

    /** @var string[] Options of the ctamode menu field, in order (the value stored is the position, from 1). */
    public const CTAMODES = [cta::MODE_ENROL, cta::MODE_INFO, cta::MODE_EXTERNAL, cta::MODE_NONE];

    /**
     * Short name of a catalogue field.
     *
     * @param string $key Key of the field in {@see self::DEFINITIONS}.
     * @return string
     */
    public static function shortname(string $key): string {
        return self::PREFIX . $key;
    }

    /**
     * Course custom field handler.
     *
     * @return course_handler
     */
    public static function get_handler(): course_handler {
        return course_handler::create();
    }

    /**
     * All course custom fields, keyed by short name.
     *
     * @return field_controller[]
     */
    public static function get_course_fields(): array {
        $fields = [];
        foreach (self::get_handler()->get_fields() as $field) {
            $fields[$field->get('shortname')] = $field;
        }
        return $fields;
    }

    /**
     * Status of every catalogue field.
     *
     * @return array[] Keyed by field key: shortname, type, status and field (the field controller, or null).
     */
    public static function get_status(): array {
        $existing = self::get_course_fields();
        $status = [];
        foreach (self::DEFINITIONS as $key => $type) {
            $shortname = self::shortname($key);
            $field = $existing[$shortname] ?? null;
            if (!$field) {
                $state = self::STATUS_MISSING;
            } else if ($field->get('type') !== $type) {
                $state = self::STATUS_CONFLICT;
            } else {
                $state = self::STATUS_OK;
            }
            $status[$key] = ['shortname' => $shortname, 'type' => $type, 'status' => $state, 'field' => $field];
        }
        return $status;
    }

    /**
     * Ids of the catalogue fields that exist with their type.
     *
     * @return int[] Keyed by field key.
     */
    public static function get_field_ids(): array {
        global $DB;
        $handler = self::get_handler();
        $shortnames = array_map([self::class, 'shortname'], array_keys(self::DEFINITIONS));
        [$insql, $params] = $DB->get_in_or_equal($shortnames, SQL_PARAMS_NAMED);
        $records = $DB->get_records_sql(
            "SELECT f.id, f.shortname, f.type
               FROM {customfield_field} f
               JOIN {customfield_category} c ON c.id = f.categoryid
              WHERE c.component = :component AND c.area = :area AND c.itemid = 0 AND f.shortname {$insql}",
            $params + ['component' => $handler->get_component(), 'area' => $handler->get_area()]
        );
        $ids = [];
        foreach ($records as $record) {
            $key = substr($record->shortname, strlen(self::PREFIX));
            if ((self::DEFINITIONS[$key] ?? null) === $record->type) {
                $ids[$key] = (int) $record->id;
            }
        }
        return $ids;
    }

    /**
     * Id of a catalogue field, if it exists with its type.
     *
     * @param string $key Key of the field in {@see self::DEFINITIONS}.
     * @return int|null
     */
    public static function get_field_id(string $key): ?int {
        return self::get_field_ids()[$key] ?? null;
    }

    /**
     * Whether every catalogue field exists with its type.
     *
     * @return bool
     */
    public static function all_ok(): bool {
        foreach (self::get_status() as $info) {
            if ($info['status'] !== self::STATUS_OK) {
                return false;
            }
        }
        return true;
    }

    /**
     * Creates the catalogue fields that do not exist. Existing fields, even with another type, are never changed.
     *
     * @return string[] Short names of the fields created.
     */
    public static function create_missing(): array {
        $created = [];
        $categoryid = null;
        foreach (self::get_status() as $key => $info) {
            if ($info['status'] !== self::STATUS_MISSING) {
                continue;
            }
            $categoryid = $categoryid ?? self::get_category_id();
            self::create_field($key, $categoryid);
            $created[] = $info['shortname'];
        }
        if ($created) {
            \local_slxdcatalogue\catalogue::purge_caches();
        }
        return $created;
    }

    /**
     * Course fields whose data can be imported into a catalogue field: other fields with the same type, and text
     * fields for the duration (the first number of the text is taken as hours).
     *
     * @param string $key Key of the catalogue field.
     * @return field_controller[] Keyed by field id.
     */
    public static function get_importable(string $key): array {
        $types = [self::DEFINITIONS[$key]];
        if ($key === 'hours') {
            $types[] = 'text';
        }
        $importable = [];
        foreach (self::get_course_fields() as $shortname => $field) {
            if (in_array($field->get('type'), $types, true) && !str_starts_with($shortname, self::PREFIX)) {
                $importable[$field->get('id')] = $field;
            }
        }
        return $importable;
    }

    /**
     * Copies the data of a course field into a catalogue field, course by course, for the courses where the catalogue
     * field is empty. Files of text areas are copied too. The source field is not changed.
     *
     * @param string $key Key of the catalogue field.
     * @param int $sourceid Id of the course field to import from.
     * @return array imported (number of courses) and skipped (course ids whose value could not be converted).
     */
    public static function import(string $key, int $sourceid): array {
        global $DB;
        $targetid = self::get_field_id($key);
        $importable = self::get_importable($key);
        if (!$targetid || !isset($importable[$sourceid])) {
            throw new \coding_exception("Cannot import the course field {$sourceid} into {$key}");
        }
        $sourcetype = $importable[$sourceid]->get('type');
        $targettype = self::DEFINITIONS[$key];
        $fs = get_file_storage();
        $imported = 0;
        $skipped = [];
        $now = time();
        foreach ($DB->get_records('customfield_data', ['fieldid' => $sourceid]) as $source) {
            $existing = $DB->get_record('customfield_data', ['fieldid' => $targetid, 'instanceid' => $source->instanceid]);
            if ($existing && !self::is_empty_data($existing, $targettype)) {
                continue;
            }
            // Same columns as the source, so the record keeps its context, component, area and item id.
            $record = clone $source;
            unset($record->id);
            $record->fieldid = $targetid;
            $record->timemodified = $now;
            if ($targettype === 'number' && $sourcetype === 'text') {
                if (!preg_match('/\d+(?:[.,]\d+)?/', (string) $source->charvalue, $matches)) {
                    if (trim((string) $source->charvalue) !== '') {
                        $skipped[] = (int) $source->instanceid;
                    }
                    continue;
                }
                foreach (['intvalue', 'shortcharvalue', 'charvalue'] as $column) {
                    $record->$column = null;
                }
                $record->valueformat = FORMAT_MOODLE;
                $record->decvalue = (float) str_replace(',', '.', $matches[0]);
                $record->value = (string) $record->decvalue;
            } else if (self::is_empty_data($source, $targettype)) {
                continue;
            }
            if ($existing) {
                $record->id = $existing->id;
                $DB->update_record('customfield_data', $record);
                $fs->delete_area_files($existing->contextid, 'customfield_textarea', 'value', $existing->id);
            } else {
                $record->timecreated = $now;
                $record->id = $DB->insert_record('customfield_data', $record);
            }
            if ($targettype === 'textarea') {
                $files = $fs->get_area_files($source->contextid, 'customfield_textarea', 'value', $source->id, 'id', false);
                foreach ($files as $file) {
                    $fs->create_file_from_storedfile(['itemid' => $record->id], $file);
                }
            }
            $imported++;
        }
        \local_slxdcatalogue\catalogue::purge_caches();
        return ['imported' => $imported, 'skipped' => $skipped];
    }

    /**
     * Whether a custom field data record has no value.
     *
     * @param \stdClass $data
     * @param string $type Field type.
     * @return bool
     */
    private static function is_empty_data(\stdClass $data, string $type): bool {
        return match ($type) {
            'checkbox', 'select' => empty($data->intvalue),
            'number' => $data->decvalue === null || $data->decvalue === '',
            'text' => trim((string) $data->charvalue) === '',
            default => trim(strip_tags((string) $data->value, '<img>')) === '',
        };
    }

    /**
     * Id of the catalogue field category: the one recorded in the settings, or a new one.
     *
     * @return int
     */
    public static function get_category_id(): int {
        global $DB;
        $categoryid = (int) get_config('local_slxdcatalogue', 'fieldcategoryid');
        $handler = self::get_handler();
        $conditions = ['id' => $categoryid, 'component' => $handler->get_component(), 'area' => $handler->get_area()];
        if ($categoryid && $DB->record_exists('customfield_category', $conditions)) {
            return $categoryid;
        }
        $categoryid = $handler->create_category(get_string('fieldcategory', 'local_slxdcatalogue'));
        set_config('fieldcategoryid', $categoryid, 'local_slxdcatalogue');
        return $categoryid;
    }

    /**
     * Creates one catalogue field.
     *
     * @param string $key Key of the catalogue field.
     * @param int $categoryid Category to create it in.
     * @return field_controller
     */
    private static function create_field(string $key, int $categoryid): field_controller {
        $type = self::DEFINITIONS[$key];
        $handler = self::get_handler();
        $category = category_controller::create($categoryid, null, $handler);
        $field = field_controller::create(0, (object) ['type' => $type], $category);
        $handler->save_field_configuration($field, (object) [
            'name' => get_string('field_' . $key, 'local_slxdcatalogue'),
            'shortname' => self::shortname($key),
            'description' => get_string('field_' . $key . '_help', 'local_slxdcatalogue'),
            'descriptionformat' => FORMAT_HTML,
            'configdata' => self::get_configdata($key),
        ]);
        return $field;
    }

    /**
     * Configuration of a new catalogue field.
     *
     * @param string $key Key of the catalogue field.
     * @return array
     */
    private static function get_configdata(string $key): array {
        $configdata = [
            'required' => 0,
            'uniquevalues' => 0,
            'locked' => 0,
            'visibility' => course_handler::NOTVISIBLE,
        ];
        switch (self::DEFINITIONS[$key]) {
            case 'checkbox':
                $configdata['checkbydefault'] = 0;
                break;
            case 'text':
                $configdata += [
                    'defaultvalue' => '',
                    'displaysize' => 50,
                    'maxlength' => $key === 'slug' ? 100 : 1333,
                    'ispassword' => 0,
                    'link' => '',
                    'linktarget' => '',
                ];
                if ($key === 'slug') {
                    $configdata['uniquevalues'] = 1;
                }
                break;
            case 'textarea':
                $configdata += ['defaultvalue' => '', 'defaultvalueformat' => FORMAT_HTML];
                break;
            case 'number':
                $configdata += [
                    'fieldtype' => '',
                    'defaultvalue' => '',
                    'minimumvalue' => '0',
                    'maximumvalue' => '',
                    'decimalplaces' => $key === 'hours' ? 1 : 0,
                    'display' => '{value}',
                    'displaywhenzero' => '0',
                ];
                break;
            case 'select':
                $options = array_map(
                    fn(string $mode): string => get_string('ctamode_' . $mode, 'local_slxdcatalogue'),
                    self::CTAMODES
                );
                $configdata += ['options' => implode("\n", $options), 'defaultvalue' => ''];
                break;
        }
        return $configdata;
    }
}
