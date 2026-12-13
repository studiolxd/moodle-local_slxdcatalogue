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
 * Hook callbacks of local_slxdcatalogue.
 *
 * @package    local_slxdcatalogue
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

use local_slxdcatalogue\hook_callbacks;

$callbacks = [
    [
        'hook' => \core\hook\output\before_standard_head_html_generation::class,
        'callback' => [hook_callbacks::class, 'before_standard_head_html_generation'],
    ],
    [
        'hook' => \core\hook\navigation\primary_extend::class,
        'callback' => [hook_callbacks::class, 'primary_extend'],
    ],
    [
        'hook' => \core_user\hook\extend_default_homepage::class,
        'callback' => [hook_callbacks::class, 'extend_default_homepage'],
    ],
    [
        'hook' => \core\hook\after_config::class,
        'callback' => [hook_callbacks::class, 'after_config'],
    ],
    [
        'hook' => \core_course\hook\after_form_validation::class,
        'callback' => [hook_callbacks::class, 'after_course_form_validation'],
    ],
    [
        'hook' => \core_course\hook\after_form_submission::class,
        'callback' => [hook_callbacks::class, 'after_course_form_submission'],
    ],
];
