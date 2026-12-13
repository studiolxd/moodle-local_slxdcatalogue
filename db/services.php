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
 * Web services of local_slxdcatalogue.
 *
 * @package    local_slxdcatalogue
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_slxdcatalogue_get_entries' => [
        'classname' => \local_slxdcatalogue\external\get_entries::class,
        'description' => 'Lists the published entries of the catalogue.',
        'type' => 'read',
        'ajax' => true,
        'loginrequired' => false,
    ],
    'local_slxdcatalogue_get_entry' => [
        'classname' => \local_slxdcatalogue\external\get_entry::class,
        'description' => 'A published course or itinerary, by id or slug, with everything its page shows.',
        'type' => 'read',
        'ajax' => true,
        'loginrequired' => false,
    ],
    'local_slxdcatalogue_get_areas' => [
        'classname' => \local_slxdcatalogue\external\get_areas::class,
        'description' => 'Areas of the catalogue: course categories with published entries.',
        'type' => 'read',
        'ajax' => true,
        'loginrequired' => false,
    ],
];
