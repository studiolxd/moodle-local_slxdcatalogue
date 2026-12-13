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
 * Status of the fields the catalogue reads (course custom fields and instructor profile fields): create the missing
 * ones and import data into them from other fields.
 *
 * @package    local_slxdcatalogue
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// Under a development symlink __DIR__ is the real path, outside Moodle: fall back to the web root.
require((is_file(__DIR__ . '/../../config.php') || empty($_SERVER['DOCUMENT_ROOT']))
    ? __DIR__ . '/../../config.php'
    : rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/config.php');
require_once($CFG->libdir . '/adminlib.php');

use core\output\notification;
use local_slxdcatalogue\local\fields;
use local_slxdcatalogue\local\profile_fields;

admin_externalpage_setup('local_slxdcatalogue_fields');

$action = optional_param('action', '', PARAM_ALPHA);
$kind = optional_param('kind', 'course', PARAM_ALPHA) === 'profile' ? 'profile' : 'course';
$pageurl = new moodle_url('/local/slxdcatalogue/fields.php');

if ($action === 'create' && confirm_sesskey()) {
    $created = $kind === 'profile' ? profile_fields::create_missing() : fields::create_missing();
    redirect(
        $pageurl,
        get_string('fieldscreated', 'local_slxdcatalogue', count($created)),
        null,
        notification::NOTIFY_SUCCESS
    );
}
if ($action === 'import' && confirm_sesskey()) {
    $key = required_param('key', PARAM_ALPHA);
    $fieldid = required_param('fieldid', PARAM_INT);
    if ($kind === 'profile') {
        $result = ['imported' => profile_fields::import($key, $fieldid), 'skipped' => []];
    } else {
        $result = fields::import($key, $fieldid);
    }
    $message = get_string('fieldimported', 'local_slxdcatalogue', $result['imported']);
    if ($result['skipped']) {
        $message .= ' ' . get_string('fieldimportskipped', 'local_slxdcatalogue', implode(', ', $result['skipped']));
    }
    redirect($pageurl, $message, null, $result['skipped'] ? notification::NOTIFY_WARNING : notification::NOTIFY_SUCCESS);
}

/**
 * Table of the status of some fields, with the forms to import data, and the button to create the missing ones.
 *
 * @param string $kind course or profile.
 * @param array $status Status of each field: shortname, type, status and field.
 * @param callable $importable Fields whose data can be imported into a key: id => [name, shortname].
 * @param callable $label Name of a field key.
 * @param callable $typename Name of a field type.
 * @param moodle_url $pageurl
 * @return string HTML.
 */
function local_slxdcatalogue_fields_table(
    string $kind,
    array $status,
    callable $importable,
    callable $label,
    callable $typename,
    moodle_url $pageurl
): string {
    global $OUTPUT;
    $table = new html_table();
    $table->head = [
        get_string('field', 'local_slxdcatalogue'),
        get_string('shortname'),
        get_string('type', 'local_slxdcatalogue'),
        get_string('status'),
        get_string('import', 'local_slxdcatalogue'),
    ];
    $missing = 0;
    foreach ($status as $key => $info) {
        if ($info['status'] === fields::STATUS_OK) {
            $badge = html_writer::span(get_string('status_ok', 'local_slxdcatalogue'), 'badge bg-success text-white');
        } else if ($info['status'] === fields::STATUS_MISSING) {
            $missing++;
            $badge = html_writer::span(get_string('status_missing', 'local_slxdcatalogue'), 'badge bg-warning text-dark');
        } else {
            $badge = html_writer::span(get_string('status_conflict', 'local_slxdcatalogue'), 'badge bg-danger text-white');
        }
        $actions = '';
        $options = $info['status'] === fields::STATUS_OK ? $importable($key) : [];
        if ($options) {
            $id = 'import-' . $kind . '-' . $key;
            $actions = html_writer::start_tag('form', ['method' => 'post', 'action' => $pageurl->out(false),
                'class' => 'd-flex flex-wrap gap-2 align-items-center']);
            foreach (['sesskey' => sesskey(), 'action' => 'import', 'kind' => $kind, 'key' => $key] as $name => $value) {
                $actions .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => $name, 'value' => $value]);
            }
            $actions .= html_writer::label(
                get_string('importfrom', 'local_slxdcatalogue', $info['shortname']),
                $id,
                false,
                ['class' => 'visually-hidden']
            );
            $actions .= html_writer::select($options, 'fieldid', '', false, ['id' => $id, 'class' => 'form-select w-auto']);
            $actions .= html_writer::empty_tag('input', ['type' => 'submit', 'class' => 'btn btn-secondary',
                'value' => get_string('import', 'local_slxdcatalogue')]);
            $actions .= html_writer::end_tag('form');
        }
        $table->data[] = [$label($key), html_writer::tag('code', $info['shortname']), $typename($info['type']), $badge,
            $actions];
    }
    $html = html_writer::table($table);
    if ($missing) {
        $html .= $OUTPUT->single_button(
            new moodle_url($pageurl, ['action' => 'create', 'kind' => $kind, 'sesskey' => sesskey()]),
            get_string('createmissing', 'local_slxdcatalogue', $missing),
            'post',
            ['type' => \core\output\single_button::BUTTON_PRIMARY]
        );
    }
    return $html;
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('fieldsstatus', 'local_slxdcatalogue'));
echo html_writer::tag('p', get_string('fieldsstatus_desc', 'local_slxdcatalogue'));

echo $OUTPUT->heading(get_string('coursefields', 'local_slxdcatalogue'), 3);
echo local_slxdcatalogue_fields_table(
    'course',
    fields::get_status(),
    function (string $key): array {
        $options = [];
        foreach (fields::get_importable($key) as $field) {
            $options[$field->get('id')] = format_string($field->get('name')) . ' (' . $field->get('shortname') . ')';
        }
        return $options;
    },
    fn(string $key) => get_string('field_' . $key, 'local_slxdcatalogue'),
    fn(string $type) => get_string('pluginname', 'customfield_' . $type),
    $pageurl
);

echo $OUTPUT->heading(get_string('profilefields', 'local_slxdcatalogue'), 3);
echo html_writer::tag('p', get_string('profilefields_desc', 'local_slxdcatalogue'));
echo local_slxdcatalogue_fields_table(
    'profile',
    profile_fields::get_status(),
    function (string $key): array {
        $options = [];
        foreach (profile_fields::get_importable($key) as $field) {
            $options[$field->id] = format_string($field->name) . ' (' . $field->shortname . ')';
        }
        return $options;
    },
    fn(string $key) => get_string('profilefield_' . $key, 'local_slxdcatalogue'),
    fn(string $type) => get_string('pluginname', 'profilefield_' . $type),
    $pageurl
);
echo $OUTPUT->footer();
