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
 * Library functions of local_slxdcatalogue.
 *
 * @package    local_slxdcatalogue
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Serves the files of the catalogue text areas of a published course.
 *
 * The catalogue fields are hidden from course listings, so Moodle does not serve their files to visitors; this
 * serves them only for courses published in the catalogue.
 *
 * @param stdClass $course
 * @param stdClass|null $cm
 * @param context $context
 * @param string $filearea
 * @param array $args itemid (custom field data id), then the file path.
 * @param bool $forcedownload
 * @param array $options
 * @return bool false if the file is not served.
 */
function local_slxdcatalogue_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    global $CFG, $DB, $PAGE;

    if ($filearea !== 'field' || $context->contextlevel != CONTEXT_COURSE || count($args) < 2) {
        return false;
    }
    if (!empty($CFG->forcelogin)) {
        require_login(null, false);
    }
    // The catalogue data may be built now (empty cache) with format_text(), whose filters need the page context.
    $PAGE->set_context($context);
    if (!\local_slxdcatalogue\catalogue::get_entry((int) $context->instanceid)) {
        return false;
    }

    $dataid = (int) array_shift($args);
    $textareaids = [];
    foreach (\local_slxdcatalogue\local\fields::get_field_ids() as $key => $fieldid) {
        if (\local_slxdcatalogue\local\fields::DEFINITIONS[$key] === 'textarea') {
            $textareaids[] = $fieldid;
        }
    }
    $data = $DB->get_record('customfield_data', ['id' => $dataid], 'id, fieldid, instanceid');
    if (!$data || (int) $data->instanceid !== (int) $context->instanceid || !in_array((int) $data->fieldid, $textareaids, true)) {
        return false;
    }

    $filename = array_pop($args);
    $filepath = $args ? '/' . implode('/', $args) . '/' : '/';
    $file = get_file_storage()->get_file($context->id, 'customfield_textarea', 'value', $dataid, $filepath, $filename);
    if (!$file || $file->is_directory()) {
        return false;
    }
    \core\session\manager::write_close();
    send_stored_file($file, DAYSECS, 0, $forcedownload, $options);
}
