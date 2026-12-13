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
use local_slxdcatalogue\local\cta;
use local_slxdcatalogue\local\price;
use local_slxdcatalogue\output\template_data;

/**
 * A published course or itinerary, with everything its page shows.
 *
 * @package    local_slxdcatalogue
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_entry extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'id' => new external_value(PARAM_INT, 'Course id; 0 to find it by slug', VALUE_DEFAULT, 0),
            'slug' => new external_value(PARAM_ALPHANUMEXT, 'Slug, when no course id is given', VALUE_DEFAULT, ''),
        ]);
    }

    /**
     * Gets the entry.
     *
     * @param int $id
     * @param string $slug
     * @return array
     */
    public static function execute(int $id = 0, string $slug = ''): array {
        global $CFG;
        $params = self::validate_parameters(self::execute_parameters(), ['id' => $id, 'slug' => $slug]);
        $context = \core\context\system::instance();
        if (!empty($CFG->forcelogin)) {
            self::validate_context($context);
        }
        $entry = $params['id'] ? catalogue::get_entry($params['id']) :
            ($params['slug'] !== '' ? catalogue::get_entry_by_slug($params['slug']) : null);
        if (!$entry) {
            throw new \moodle_exception('notfound_desc', 'local_slxdcatalogue');
        }

        $data = template_data::entry_page($entry);
        $priceinfo = get_config('local_slxdcatalogue', 'showprice') ? price::get($entry) : null;
        $saving = $entry->is_itinerary() && $priceinfo ? price::get_saving($entry) : null;
        $button = cta::get($entry);
        return get_entries::export_entry($entry) + [
            'description' => $entry->description,
            'objectives' => $entry->objectives,
            'content' => $entry->content,
            'notice' => $data['notice'],
            'seotitle' => $entry->seotitle,
            'seodescription' => $entry->seodescription,
            'priceamount' => $priceinfo ? $priceinfo['amount'] : 0.0,
            'currency' => $priceinfo ? $priceinfo['currency'] : '',
            'coupons' => $priceinfo ? $priceinfo['coupons'] : false,
            'pricenote' => $data['pricenote'],
            'saving' => $saving ? $saving['formatted'] : '',
            'cta' => [
                'action' => $button['action'] ?? '',
                'label' => $button['label'] ?? '',
                'url' => (string) ($button['url'] ?? ''),
            ],
            'instructors' => array_map(fn(array $instructor) => [
                'fullname' => $instructor['fullname'],
                'imageurl' => $instructor['imageurl'],
                'position' => $instructor['position'],
                'bio' => $instructor['bio'],
                'linkedin' => $instructor['linkedin'],
            ], $data['instructors']),
            'children' => array_map([get_entries::class, 'export_entry'], template_data::get_children($entry)),
        ];
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure(get_entries::entry_structure()->keys + [
            'description' => new external_value(PARAM_RAW, 'Description (HTML)'),
            'objectives' => new external_value(PARAM_RAW, 'Objectives (HTML)'),
            'content' => new external_value(PARAM_RAW, 'Programme (HTML)'),
            'notice' => new external_value(PARAM_RAW, 'Notice of every page (HTML); empty if none'),
            'seotitle' => new external_value(PARAM_TEXT, 'Title for search engines; empty to use the name'),
            'seodescription' => new external_value(PARAM_TEXT, 'Description for search engines; empty to use the summary'),
            'priceamount' => new external_value(PARAM_FLOAT, 'Price; 0 if not for sale or prices are hidden'),
            'currency' => new external_value(PARAM_ALPHA, 'Currency of the price; empty if none'),
            'coupons' => new external_value(PARAM_BOOL, 'Whether discount coupons can be used when buying it'),
            'pricenote' => new external_value(PARAM_TEXT, 'Note next to the price; empty if none'),
            'saving' => new external_value(PARAM_TEXT, 'Formatted saving of an itinerary over its courses; empty if none'),
            'cta' => new external_single_structure([
                'action' => new external_value(
                    PARAM_ALPHA,
                    'gotocourse, buy, enrol, info, external or comingsoon; empty for no button'
                ),
                'label' => new external_value(PARAM_TEXT, 'Button text'),
                'url' => new external_value(PARAM_URL, 'Button URL; empty for a disabled button'),
            ], 'Main button for the current user'),
            'instructors' => new external_multiple_structure(new external_single_structure([
                'fullname' => new external_value(PARAM_TEXT, 'Full name'),
                'imageurl' => new external_value(PARAM_URL, 'Picture URL'),
                'position' => new external_value(PARAM_TEXT, 'Position; empty if none'),
                'bio' => new external_value(PARAM_RAW, 'Biography (HTML); empty if none'),
                'linkedin' => new external_value(PARAM_URL, 'LinkedIn profile URL; empty if none'),
            ]), 'Instructors; empty when they are hidden'),
            'children' => new external_multiple_structure(get_entries::entry_structure(), 'Courses of an itinerary'),
        ]);
    }
}
