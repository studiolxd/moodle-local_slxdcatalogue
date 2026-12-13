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

namespace local_slxdcatalogue\output;

use local_slxdcatalogue\catalogue;
use local_slxdcatalogue\entry;
use local_slxdcatalogue\local\cta;
use local_slxdcatalogue\local\price;

/**
 * Data of the catalogue templates. Part of the public API: themes can use {@see self::card()} for their own lists.
 *
 * @package    local_slxdcatalogue
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class template_data {
    /**
     * Data of a card (template local_slxdcatalogue/card).
     *
     * @param entry $entry
     * @return array
     */
    public static function card(entry $entry): array {
        global $OUTPUT;
        $area = self::get_area($entry);
        $price = self::get_price($entry);
        return [
            'id' => $entry->id,
            'type' => $entry->type,
            'isitinerary' => $entry->is_itinerary(),
            'typelabel' => get_string('type_' . $entry->type, 'local_slxdcatalogue'),
            'fullname' => $entry->fullname,
            'subtitle' => $entry->subtitle,
            'summary' => $entry->summary,
            'url' => catalogue::get_url($entry)->out(false),
            'imageurl' => $entry->imageurl ?? $OUTPUT->get_generated_image_for_id($entry->id),
            'hasimage' => $entry->imageurl !== null,
            'area' => $area,
            'hasarea' => $area !== null,
            'hours' => self::format_hours($entry->hours),
            'comingsoon' => $entry->comingsoon,
            'featured' => $entry->featured,
            'price' => $price['formatted'] ?? '',
            'free' => $price === null && price::get_self_enrolment($entry) !== null &&
                (bool) get_config('local_slxdcatalogue', 'showprice'),
            'coursecount' => $entry->is_itinerary() ? count($entry->childids) : 0,
        ];
    }

    /**
     * Data of an entry page (templates local_slxdcatalogue/course and local_slxdcatalogue/itinerary).
     *
     * @param entry $entry
     * @return array
     */
    public static function entry_page(entry $entry): array {
        $data = self::card($entry);
        $children = self::get_children($entry);
        $instructors = get_config('local_slxdcatalogue', 'showinstructors') ? self::get_instructors($entry, $children) : [];
        $button = cta::get($entry);
        $saving = $entry->is_itinerary() && $data['price'] !== '' ? price::get_saving($entry) : null;
        $notice = (string) get_config('local_slxdcatalogue', 'notice');
        return $data + [
            'description' => $entry->description,
            'objectives' => $entry->objectives,
            'content' => $entry->content,
            'pricenote' => $data['price'] !== '' ? format_string((string) get_config('local_slxdcatalogue', 'pricenote')) : '',
            'saving' => $saving ? get_string('saving', 'local_slxdcatalogue', $saving['formatted']) : '',
            'cta' => $button ? [
                'label' => $button['label'],
                'url' => $button['url'],
                'action' => $button['action'],
                'disabled' => $button['url'] === null,
                'payment' => $button['payment'],
                'ispayment' => $button['payment'] !== null,
            ] : null,
            'instructors' => $instructors,
            'hasinstructors' => (bool) $instructors,
            'children' => array_map([self::class, 'card'], $children),
            'haschildren' => (bool) $children,
            'notice' => trim(strip_tags($notice, '<img>')) !== '' ? format_text($notice, FORMAT_HTML) : '',
        ];
    }

    /**
     * Published courses of an itinerary.
     *
     * @param entry $entry
     * @return entry[]
     */
    public static function get_children(entry $entry): array {
        if (!$entry->childids) {
            return [];
        }
        $children = [];
        foreach ($entry->childids as $childid) {
            if ($child = catalogue::get_entry($childid)) {
                $children[] = $child;
            }
        }
        return $children;
    }

    /**
     * Duration as text ('' if there is none).
     *
     * @param float|null $hours
     * @return string
     */
    public static function format_hours(?float $hours): string {
        if (!$hours) {
            return '';
        }
        $decimals = abs($hours - round($hours)) < 0.05 ? 0 : 1;
        $string = abs($hours - 1) < 0.05 ? 'hour' : 'hours';
        return get_string($string, 'local_slxdcatalogue', format_float($hours, $decimals));
    }

    /**
     * Area of an entry, if area pages are enabled and its category is an area.
     *
     * @param entry $entry
     * @return array|null name and url.
     */
    private static function get_area(entry $entry): ?array {
        if (!get_config('local_slxdcatalogue', 'enableareas')) {
            return null;
        }
        $area = catalogue::get_areas()[$entry->categoryid] ?? null;
        return $area ? ['name' => $area['name'], 'url' => $area['url']] : null;
    }

    /**
     * Price to show, if prices are shown.
     *
     * @param entry $entry
     * @return array|null See {@see price::get()}.
     */
    private static function get_price(entry $entry): ?array {
        return get_config('local_slxdcatalogue', 'showprice') ? price::get($entry) : null;
    }

    /**
     * Instructors of an entry; for an itinerary, also those of its courses, without repeating anyone.
     *
     * @param entry $entry
     * @param entry[] $children
     * @return array[]
     */
    private static function get_instructors(entry $entry, array $children): array {
        if ($entry->hideinstructors) {
            return [];
        }
        $instructors = [];
        foreach (array_merge([$entry], $children) as $source) {
            foreach ($source->instructors as $instructor) {
                $instructors[$instructor['id']] = $instructor + [
                    'hasbio' => $instructor['bio'] !== '',
                    'haslinkedin' => $instructor['linkedin'] !== '',
                    'linkedinlabel' => get_string('linkedin', 'local_slxdcatalogue', $instructor['fullname']),
                ];
            }
        }
        return array_values($instructors);
    }
}
