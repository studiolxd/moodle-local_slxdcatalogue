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

/**
 * Areas of the catalogue: the course categories with published entries.
 *
 * @package    local_slxdcatalogue
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_areas extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([]);
    }

    /**
     * Lists the areas.
     *
     * @return array
     */
    public static function execute(): array {
        global $CFG;
        self::validate_parameters(self::execute_parameters(), []);
        if (!empty($CFG->forcelogin)) {
            self::validate_context(\core\context\system::instance());
        }
        $pages = (bool) get_config('local_slxdcatalogue', 'enableareas');
        $areas = [];
        foreach (catalogue::get_areas() as $area) {
            $areas[] = [
                'id' => $area['id'],
                'parentid' => $area['parentid'],
                'depth' => $area['depth'],
                'slug' => $area['slug'],
                'name' => $area['name'],
                'description' => $area['description'],
                'count' => $area['count'],
                'url' => $pages ? $area['url'] : '',
            ];
        }
        return ['areas' => $areas];
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'areas' => new external_multiple_structure(new external_single_structure([
                'id' => new external_value(PARAM_INT, 'Category id'),
                'parentid' => new external_value(PARAM_INT, 'Parent category id'),
                'depth' => new external_value(PARAM_INT, 'Depth of the category'),
                'slug' => new external_value(PARAM_ALPHANUMEXT, 'URL slug'),
                'name' => new external_value(PARAM_TEXT, 'Name'),
                'description' => new external_value(PARAM_RAW, 'Description (HTML); empty if none'),
                'count' => new external_value(PARAM_INT, 'Published entries in it and its subcategories'),
                'url' => new external_value(PARAM_URL, 'Area page URL; empty if area pages are off'),
            ])),
        ]);
    }
}
