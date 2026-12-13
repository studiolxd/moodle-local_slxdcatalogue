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

namespace local_slxdcatalogue\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use local_slxdcatalogue\catalogue;
use local_slxdcatalogue\entry;
use local_slxdcatalogue\output\template_data;

/**
 * Lists the published entries of the catalogue, with optional filters.
 *
 * @package    local_slxdcatalogue
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_entries extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'categoryid' => new external_value(PARAM_INT, 'Only entries in this category or its subcategories', VALUE_DEFAULT, 0),
            'type' => new external_value(PARAM_ALPHA, 'course or itinerary; empty for both', VALUE_DEFAULT, ''),
            'featured' => new external_value(PARAM_BOOL, 'Only featured entries', VALUE_DEFAULT, false),
            'limit' => new external_value(PARAM_INT, 'Maximum number of entries; 0 for all', VALUE_DEFAULT, 0),
        ]);
    }

    /**
     * Lists the entries.
     *
     * @param int $categoryid
     * @param string $type
     * @param bool $featured
     * @param int $limit
     * @return array
     */
    public static function execute(int $categoryid = 0, string $type = '', bool $featured = false, int $limit = 0): array {
        global $CFG;
        $params = self::validate_parameters(self::execute_parameters(), compact('categoryid', 'type', 'featured', 'limit'));
        $context = \core\context\system::instance();
        if (!empty($CFG->forcelogin)) {
            self::validate_context($context);
        }
        $filters = array_filter([
            'categoryid' => $params['categoryid'],
            'type' => $params['type'],
            'limit' => $params['limit'],
        ]);
        if ($params['featured']) {
            $filters['featured'] = true;
        }
        $entries = catalogue::get_entries($filters);
        return ['entries' => array_values(array_map([self::class, 'export_entry'], $entries))];
    }

    /**
     * Data of an entry for web services.
     *
     * @param entry $entry
     * @return array
     */
    public static function export_entry(entry $entry): array {
        $card = template_data::card($entry);
        return [
            'id' => $entry->id,
            'type' => $entry->type,
            'slug' => $entry->slug,
            'fullname' => $entry->fullname,
            'subtitle' => $entry->subtitle,
            'summary' => $entry->summary,
            'url' => $card['url'],
            'imageurl' => (string) $entry->imageurl,
            'categoryid' => $entry->categoryid,
            'area' => $card['area']['name'] ?? '',
            'hours' => (float) $entry->hours,
            'comingsoon' => $entry->comingsoon,
            'featured' => $entry->featured,
            'price' => $card['price'],
        ];
    }

    /**
     * Structure of an entry.
     *
     * @return external_single_structure
     */
    public static function entry_structure(): external_single_structure {
        return new external_single_structure([
            'id' => new external_value(PARAM_INT, 'Course id'),
            'type' => new external_value(PARAM_ALPHA, 'course or itinerary'),
            'slug' => new external_value(PARAM_ALPHANUMEXT, 'URL slug'),
            'fullname' => new external_value(PARAM_TEXT, 'Course name'),
            'subtitle' => new external_value(PARAM_TEXT, 'Subtitle'),
            'summary' => new external_value(PARAM_RAW, 'Course summary (HTML)'),
            'url' => new external_value(PARAM_URL, 'Page URL'),
            'imageurl' => new external_value(PARAM_URL, 'Course image URL; empty if none'),
            'categoryid' => new external_value(PARAM_INT, 'Category id'),
            'area' => new external_value(PARAM_TEXT, 'Area name; empty if none'),
            'hours' => new external_value(PARAM_FLOAT, 'Duration in hours; 0 if not set'),
            'comingsoon' => new external_value(PARAM_BOOL, 'Coming soon'),
            'featured' => new external_value(PARAM_BOOL, 'Featured'),
            'price' => new external_value(PARAM_TEXT, 'Formatted price; empty if not for sale or prices are hidden'),
        ]);
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'entries' => new external_multiple_structure(self::entry_structure()),
        ]);
    }
}
