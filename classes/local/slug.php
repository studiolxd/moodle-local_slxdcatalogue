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

/**
 * URL slugs of the catalogue: format, generation, uniqueness and history of old slugs.
 *
 * @package    local_slxdcatalogue
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class slug {
    /** @var int Maximum length of a slug. */
    public const MAXLENGTH = 100;

    /** @var string Table of the slugs a course has had. */
    private const HISTORY = 'local_slxdcatalogue_slug';

    /**
     * Turns any text into a slug: lower case ASCII letters and digits separated by single hyphens.
     *
     * @param string $text
     * @return string '' if nothing is left.
     */
    public static function normalise(string $text): string {
        $text = trim(strip_tags($text));
        if (class_exists(\Transliterator::class)) {
            $transliterator = \Transliterator::create('Any-Latin; Latin-ASCII; Lower()');
            if ($transliterator) {
                $text = (string) $transliterator->transliterate($text);
            }
        }
        $text = \core_text::strtolower($text);
        $text = preg_replace('/[^a-z0-9]+/', '-', $text);
        $text = trim($text, '-');
        if (strlen($text) > self::MAXLENGTH) {
            $text = substr($text, 0, self::MAXLENGTH);
            // Cut at the last hyphen, when there is one, so that no word is left half.
            $hyphen = strrpos($text, '-');
            if ($hyphen !== false && $hyphen > self::MAXLENGTH / 2) {
                $text = substr($text, 0, $hyphen);
            }
            $text = trim($text, '-');
        }
        return $text;
    }

    /**
     * Whether a slug has the expected format.
     *
     * @param string $slug
     * @return bool
     */
    public static function is_valid(string $slug): bool {
        return strlen($slug) <= self::MAXLENGTH && preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $slug) === 1;
    }

    /**
     * Course that uses a slug as its current one.
     *
     * @param string $slug
     * @return int|null Course id.
     */
    public static function get_course_with_slug(string $slug): ?int {
        global $DB;
        $fieldid = fields::get_field_id('slug');
        if (!$fieldid || $slug === '') {
            return null;
        }
        $courseid = $DB->get_field_select(
            'customfield_data',
            'instanceid',
            'fieldid = :fieldid AND charvalue = :slug',
            ['fieldid' => $fieldid, 'slug' => $slug],
            IGNORE_MULTIPLE
        );
        return $courseid ? (int) $courseid : null;
    }

    /**
     * Course that used a slug before.
     *
     * @param string $slug
     * @return int|null Course id.
     */
    public static function get_course_with_old_slug(string $slug): ?int {
        global $DB;
        $courseid = $DB->get_field(self::HISTORY, 'courseid', ['slug' => $slug]);
        return $courseid ? (int) $courseid : null;
    }

    /**
     * Whether a slug is free for a course: no other course uses it now or used it before.
     *
     * @param string $slug
     * @param int $courseid
     * @return bool
     */
    public static function is_available(string $slug, int $courseid): bool {
        $current = self::get_course_with_slug($slug);
        if ($current !== null && $current !== $courseid) {
            return false;
        }
        $old = self::get_course_with_old_slug($slug);
        return $old === null || $old === $courseid;
    }

    /**
     * A free slug for a course, from a text: the text itself, or with -2, -3… after it.
     *
     * @param string $text
     * @param int $courseid
     * @return string
     */
    public static function generate(string $text, int $courseid): string {
        $base = self::normalise($text);
        if ($base === '') {
            $base = 'course-' . $courseid;
        }
        $slug = $base;
        for ($i = 2; !self::is_available($slug, $courseid); $i++) {
            $suffix = '-' . $i;
            $slug = substr($base, 0, self::MAXLENGTH - strlen($suffix)) . $suffix;
        }
        return $slug;
    }

    /**
     * Makes sure a published course has a valid slug (generating one from its name when it is empty or not valid)
     * and records it in the history, so that the old ones keep working.
     *
     * @param int $courseid
     * @return string The slug of the course ('' if the catalogue fields do not exist).
     */
    public static function ensure(int $courseid): string {
        global $DB;
        $fieldid = fields::get_field_id('slug');
        if (!$fieldid) {
            return '';
        }
        $current = (string) $DB->get_field('customfield_data', 'charvalue', ['fieldid' => $fieldid, 'instanceid' => $courseid]);
        $slug = $current;
        if (!self::is_valid($slug) || !self::is_available($slug, $courseid)) {
            $text = $slug !== '' ? $slug : $DB->get_field('course', 'fullname', ['id' => $courseid], MUST_EXIST);
            $slug = self::generate($text, $courseid);
        }
        if ($slug !== $current) {
            self::save($courseid, $slug);
        }
        self::record($courseid, $slug);
        return $slug;
    }

    /**
     * Saves the slug of a course in its custom field.
     *
     * @param int $courseid
     * @param string $slug
     */
    public static function save(int $courseid, string $slug): void {
        $handler = fields::get_handler();
        $shortname = fields::shortname('slug');
        foreach ($handler->get_instance_data($courseid, true) as $data) {
            if ($data->get_field()->get('shortname') === $shortname) {
                if (!$data->get('id')) {
                    $data->set('contextid', \core\context\course::instance($courseid)->id);
                }
                $data->instance_form_save((object) [$data->get_form_element_name() => $slug]);
                return;
            }
        }
    }

    /**
     * Records a slug of a course in the history. If another course had used it, it now belongs to this one.
     *
     * @param int $courseid
     * @param string $slug
     */
    public static function record(int $courseid, string $slug): void {
        global $DB;
        if ($slug === '') {
            return;
        }
        $record = $DB->get_record(self::HISTORY, ['slug' => $slug]);
        if (!$record) {
            $DB->insert_record(self::HISTORY, (object) ['courseid' => $courseid, 'slug' => $slug, 'timecreated' => time()]);
        } else if ((int) $record->courseid !== $courseid) {
            $DB->update_record(self::HISTORY, (object) ['id' => $record->id, 'courseid' => $courseid, 'timecreated' => time()]);
        }
    }

    /**
     * Forgets the slugs of a deleted course.
     *
     * @param int $courseid
     */
    public static function forget(int $courseid): void {
        global $DB;
        $DB->delete_records(self::HISTORY, ['courseid' => $courseid]);
    }
}
