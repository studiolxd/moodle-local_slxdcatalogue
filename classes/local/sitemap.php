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

use local_slxdcatalogue\catalogue;

/**
 * XML sitemap of the catalogue: listing, areas and entries.
 *
 * @package    local_slxdcatalogue
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class sitemap {
    /**
     * Public URLs of the catalogue. None when the site forces users to log in.
     *
     * @return array List of [url, lastmod timestamp or null].
     */
    public static function get_urls(): array {
        global $CFG;
        if (!empty($CFG->forcelogin)) {
            return [];
        }
        $urls = [];
        if (get_config('local_slxdcatalogue', 'enablelisting')) {
            $urls[] = [catalogue::get_catalogue_url()->out(false), null];
        }
        if (get_config('local_slxdcatalogue', 'enableareas')) {
            foreach (catalogue::get_areas() as $area) {
                $urls[] = [$area['url'], null];
            }
        }
        foreach (catalogue::get_entries() as $entry) {
            $urls[] = [catalogue::get_url($entry)->out(false), $entry->timemodified];
        }
        return $urls;
    }

    /**
     * The sitemap document.
     *
     * @return string XML.
     */
    public static function get_xml(): string {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach (self::get_urls() as [$loc, $lastmod]) {
            $xml .= '  <url><loc>' . s($loc) . '</loc>' .
                ($lastmod ? '<lastmod>' . date('Y-m-d', $lastmod) . '</lastmod>' : '') . "</url>\n";
        }
        return $xml . "</urlset>\n";
    }
}
