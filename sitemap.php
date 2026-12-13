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
 * XML sitemap of the catalogue: listing, areas and entries.
 *
 * @package    local_slxdcatalogue
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:disable moodle.Files.RequireLogin.Missing -- Public file; empty when the site forces users to log in.
define('NO_MOODLE_COOKIES', true);
// Under a development symlink __DIR__ is the real path, outside Moodle: fall back to the web root.
require((is_file(__DIR__ . '/../../config.php') || empty($_SERVER['DOCUMENT_ROOT']))
    ? __DIR__ . '/../../config.php'
    : rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/config.php');

// The catalogue data may be built now (empty cache) with format_text(), whose filters need the page context.
$PAGE->set_context(\core\context\system::instance());
header('Content-Type: application/xml; charset=utf-8');
echo \local_slxdcatalogue\local\sitemap::get_xml();
