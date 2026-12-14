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

use core\url;
use local_slxdcatalogue\catalogue;
use local_slxdcatalogue\entry;

/**
 * Meta tags and structured data (JSON-LD) of the catalogue pages.
 *
 * A page sets its data with {@see self::set_page()} before printing the header, and the head hook prints it.
 *
 * @package    local_slxdcatalogue
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class seo {
    /** @var int Maximum length of the meta description. */
    private const DESCRIPTION_LENGTH = 160;

    /** @var array|null Data of the current page. */
    private static ?array $page = null;

    /**
     * Sets the data of the current page.
     *
     * @param string $title Title for social networks.
     * @param string $description Plain text description.
     * @param url $canonical Canonical URL.
     * @param string|null $imageurl Image for social networks.
     * @param array[] $schemas JSON-LD objects.
     * @param string $type Open Graph type.
     */
    public static function set_page(
        string $title,
        string $description,
        url $canonical,
        ?string $imageurl,
        array $schemas,
        string $type = 'website'
    ): void {
        self::$page = [
            'title' => $title,
            'description' => self::shorten($description),
            'canonical' => $canonical->out(false),
            'imageurl' => $imageurl,
            'schemas' => $schemas,
            'type' => $type,
        ];
    }

    /**
     * Forgets the data of the current page.
     */
    public static function reset(): void {
        self::$page = null;
    }

    /**
     * HTML for the head of the current page ('' if it is not a catalogue page).
     *
     * @return string
     */
    public static function get_head_html(): string {
        global $SITE;
        if (self::$page === null) {
            return '';
        }
        $page = self::$page;
        $tags = [];
        if ($page['description'] !== '') {
            $tags[] = self::meta('name', 'description', $page['description']);
        }
        // Moodle prints the canonical link itself, from the page URL.
        $tags[] = self::meta('property', 'og:type', $page['type']);
        $tags[] = self::meta('property', 'og:title', $page['title']);
        $tags[] = self::meta('property', 'og:url', $page['canonical']);
        $tags[] = self::meta('property', 'og:site_name', format_string($SITE->fullname, true));
        $tags[] = self::meta('property', 'og:locale', explode('.', get_string('locale', 'langconfig'))[0]);
        if ($page['description'] !== '') {
            $tags[] = self::meta('property', 'og:description', $page['description']);
        }
        $tags[] = self::meta('name', 'twitter:card', $page['imageurl'] ? 'summary_large_image' : 'summary');
        $tags[] = self::meta('name', 'twitter:title', $page['title']);
        if ($page['description'] !== '') {
            $tags[] = self::meta('name', 'twitter:description', $page['description']);
        }
        if ($page['imageurl']) {
            $tags[] = self::meta('property', 'og:image', $page['imageurl']);
            $tags[] = self::meta('name', 'twitter:image', $page['imageurl']);
        }
        foreach ($page['schemas'] as $schema) {
            $tags[] = self::json_ld($schema);
        }
        return implode("\n", $tags) . "\n";
    }

    /**
     * Structured data of the site home page: the organisation.
     *
     * @return string
     */
    public static function get_frontpage_head_html(): string {
        return self::json_ld(self::get_provider() + ['@context' => 'https://schema.org']) . "\n";
    }

    /**
     * Plain text description of an entry: its SEO description, else its summary, else its subtitle.
     *
     * @param entry $entry
     * @return string
     */
    public static function get_entry_description(entry $entry): string {
        foreach ([$entry->seodescription, $entry->summary, $entry->subtitle, $entry->description] as $text) {
            $text = self::plain($text);
            if ($text !== '') {
                return $text;
            }
        }
        return '';
    }

    /**
     * JSON-LD Course of an entry.
     *
     * @param entry $entry
     * @param entry[] $children Courses of an itinerary.
     * @return array
     */
    public static function get_course_schema(entry $entry, array $children = []): array {
        $url = catalogue::get_url($entry)->out(false);
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Course',
            'name' => self::plain($entry->fullname),
            'description' => self::get_entry_description($entry),
            'url' => $url,
            'provider' => self::get_provider(),
            'inLanguage' => current_language(),
        ];
        if ($entry->idnumber !== '') {
            $schema['courseCode'] = $entry->idnumber;
        }
        if ($entry->imageurl) {
            $schema['image'] = $entry->imageurl;
        }
        $instance = ['@type' => 'CourseInstance', 'courseMode' => 'Online'];
        if ($entry->hours) {
            $instance['courseWorkload'] = self::iso_duration($entry->hours);
        }
        $schema['hasCourseInstance'] = [$instance];
        $price = get_config('local_slxdcatalogue', 'showprice') ? price::get($entry) : null;
        if ($price) {
            $schema['offers'] = [[
                '@type' => 'Offer',
                'category' => 'Paid',
                'price' => round($price['amount'], 2),
                'priceCurrency' => $price['currency'],
                'url' => $url,
            ]];
        } else if (price::get_self_enrolment($entry)) {
            $schema['offers'] = [['@type' => 'Offer', 'category' => 'Free', 'price' => 0, 'url' => $url]];
        }
        if ($children) {
            $schema['hasPart'] = array_values(array_map(fn(entry $child) => [
                '@type' => 'Course',
                'name' => self::plain($child->fullname),
                'url' => catalogue::get_url($child)->out(false),
            ], $children));
        }
        return $schema;
    }

    /**
     * JSON-LD ItemList of some entries (catalogue and area pages).
     *
     * @param entry[] $entries
     * @param int $first Position of the first entry in the whole list (on the second page of a listing, after the first).
     * @return array
     */
    public static function get_list_schema(array $entries, int $first = 1): array {
        $items = [];
        $position = $first;
        foreach ($entries as $entry) {
            $items[] = ['@type' => 'ListItem', 'position' => $position++, 'url' => catalogue::get_url($entry)->out(false)];
        }
        return ['@context' => 'https://schema.org', '@type' => 'ItemList', 'itemListElement' => $items];
    }

    /**
     * The organisation that offers the courses.
     *
     * @return array
     */
    public static function get_provider(): array {
        global $CFG, $OUTPUT, $SITE;
        $name = trim((string) get_config('local_slxdcatalogue', 'providername'));
        $provider = [
            '@type' => 'Organization',
            'name' => $name !== '' ? $name : self::plain(format_string($SITE->fullname, true)),
            'url' => $CFG->wwwroot . '/',
        ];
        $logo = $OUTPUT->get_logo_url();
        if ($logo) {
            $provider['logo'] = $logo->out(false);
        }
        return $provider;
    }

    /**
     * Plain text, with entities decoded and spaces collapsed.
     *
     * @param string $html
     * @return string
     */
    public static function plain(string $html): string {
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim(preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * Shortens a text for the meta description.
     *
     * @param string $text
     * @return string
     */
    private static function shorten(string $text): string {
        $text = self::plain($text);
        if (\core_text::strlen($text) <= self::DESCRIPTION_LENGTH) {
            return $text;
        }
        return shorten_text($text, self::DESCRIPTION_LENGTH, false, '…');
    }

    /**
     * A meta tag.
     *
     * @param string $attribute name or property.
     * @param string $name
     * @param string $content
     * @return string
     */
    private static function meta(string $attribute, string $name, string $content): string {
        return \html_writer::empty_tag('meta', [$attribute => $name, 'content' => $content]);
    }

    /**
     * A JSON-LD script tag.
     *
     * @param array $data
     * @return string
     */
    private static function json_ld(array $data): string {
        $json = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
        return \html_writer::tag('script', $json, ['type' => 'application/ld+json']);
    }

    /**
     * ISO 8601 duration of some hours (PT10H, PT1H30M).
     *
     * @param float $hours
     * @return string
     */
    private static function iso_duration(float $hours): string {
        $minutes = (int) round($hours * 60);
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;
        return 'PT' . ($h ? $h . 'H' : '') . ($m || !$h ? $m . 'M' : '');
    }
}
