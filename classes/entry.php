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

namespace local_slxdcatalogue;

/**
 * A course or itinerary published in the catalogue. Texts are already formatted for the current language.
 *
 * Part of the public API: get entries with {@see catalogue}.
 *
 * @package    local_slxdcatalogue
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class entry {
    /**
     * Constructor.
     *
     * @param int $id Course id.
     * @param string $type {@see catalogue::TYPE_COURSE} or {@see catalogue::TYPE_ITINERARY}.
     * @param string $slug URL slug ('' if the course has none yet).
     * @param string $fullname Course full name, formatted.
     * @param string $shortname Course short name, formatted.
     * @param string $idnumber Course id number.
     * @param int $categoryid Course category id.
     * @param bool $visible Whether the course is visible to students (independent from being in the catalogue).
     * @param string $summary Course summary, formatted HTML.
     * @param string $subtitle Subtitle, formatted.
     * @param string $description Long description, formatted HTML.
     * @param string $objectives Objectives, formatted HTML.
     * @param string $content Programme, formatted HTML.
     * @param float|null $hours Duration in hours (the sum of its courses for an itinerary without its own value).
     * @param bool $comingsoon Marked as coming soon.
     * @param bool $featured Marked as featured.
     * @param int|null $sortorder Order in the catalogue (lower first), null if not set.
     * @param string $seotitle Title for search engines ('' if not set).
     * @param string $seodescription Description for search engines ('' if not set).
     * @param string $ctamode Main button mode of the course ('' for the site default).
     * @param string $ctaurl URL of the external link button ('' if not set).
     * @param string|null $imageurl Course image URL, null if it has none.
     * @param int[] $childids Ids of the published courses of an itinerary.
     * @param array $feeinstances Active fee enrolment instances: id, cost, currency, enrolstartdate, enrolenddate.
     * @param array $selfinstances Active self enrolment instances open to new enrolments: id, enrolstartdate,
     *     enrolenddate.
     * @param array $instructors Instructors: id, fullname, imageurl, bio (HTML), position, linkedin.
     * @param int $timemodified Last modification of the course.
     * @param bool $hideinstructors Whether the page of the course does not show its instructors.
     */
    public function __construct(
        /** @var int Course id. */
        public readonly int $id,
        /** @var string Type. */
        public readonly string $type,
        /** @var string URL slug. */
        public readonly string $slug,
        /** @var string Full name. */
        public readonly string $fullname,
        /** @var string Short name. */
        public readonly string $shortname,
        /** @var string Id number. */
        public readonly string $idnumber,
        /** @var int Category id. */
        public readonly int $categoryid,
        /** @var bool Visible to students. */
        public readonly bool $visible,
        /** @var string Summary. */
        public readonly string $summary,
        /** @var string Subtitle. */
        public readonly string $subtitle,
        /** @var string Description. */
        public readonly string $description,
        /** @var string Objectives. */
        public readonly string $objectives,
        /** @var string Programme. */
        public readonly string $content,
        /** @var float|null Hours. */
        public readonly ?float $hours,
        /** @var bool Coming soon. */
        public readonly bool $comingsoon,
        /** @var bool Featured. */
        public readonly bool $featured,
        /** @var int|null Sort order. */
        public readonly ?int $sortorder,
        /** @var string SEO title. */
        public readonly string $seotitle,
        /** @var string SEO description. */
        public readonly string $seodescription,
        /** @var string Main button mode. */
        public readonly string $ctamode,
        /** @var string External link URL. */
        public readonly string $ctaurl,
        /** @var string|null Image URL. */
        public readonly ?string $imageurl,
        /** @var int[] Published courses of an itinerary. */
        public readonly array $childids,
        /** @var array Paid enrolment instances (enrol_fee and enrol_gwpayments). */
        public readonly array $feeinstances,
        /** @var array Self enrolment instances. */
        public readonly array $selfinstances,
        /** @var array Instructors. */
        public readonly array $instructors,
        /** @var int Last modification. */
        public readonly int $timemodified,
        /** @var bool Whether the page does not show the instructors. */
        public readonly bool $hideinstructors = false,
    ) {
    }

    /**
     * Whether this entry is an itinerary.
     *
     * @return bool
     */
    public function is_itinerary(): bool {
        return $this->type === catalogue::TYPE_ITINERARY;
    }

    /**
     * Plain array, for caching.
     *
     * @return array
     */
    public function to_array(): array {
        return get_object_vars($this);
    }

    /**
     * Builds an entry from {@see self::to_array()}.
     *
     * @param array $data
     * @return self
     */
    public static function from_array(array $data): self {
        return new self(...$data);
    }
}
