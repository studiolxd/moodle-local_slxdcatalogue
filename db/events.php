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
 * Event observers of local_slxdcatalogue.
 *
 * @package    local_slxdcatalogue
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$observer = \local_slxdcatalogue\observer::class;

$observers = [];

// A course saved: give it a slug if it is published, and rebuild the catalogue.
foreach (['course_created', 'course_updated', 'course_restored'] as $event) {
    $observers[] = ['eventname' => '\core\event\\' . $event, 'callback' => $observer . '::course_saved'];
}
$observers[] = ['eventname' => '\core\event\course_deleted', 'callback' => $observer . '::course_deleted'];

// Anything else the catalogue shows: rebuild it.
foreach (
    [
    '\core\event\course_category_created',
    '\core\event\course_category_updated',
    '\core\event\course_category_deleted',
    '\core\event\enrol_instance_created',
    '\core\event\enrol_instance_updated',
    '\core\event\enrol_instance_deleted',
    '\core\event\role_assigned',
    '\core\event\role_unassigned',
    '\core\event\user_updated',
    '\core\event\user_deleted',
    '\core_customfield\event\field_created',
    '\core_customfield\event\field_updated',
    '\core_customfield\event\field_deleted',
    '\core_customfield\event\category_deleted',
    ] as $event
) {
    $observers[] = ['eventname' => $event, 'callback' => $observer . '::purge'];
}
