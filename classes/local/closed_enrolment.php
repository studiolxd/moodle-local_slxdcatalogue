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

/**
 * Courses marked as coming soon cannot be enrolled in nor bought, with the setting "Close the enrolment of coming
 * soon courses" on. Their enrolment methods stay as they are: unmarking the course opens it again.
 *
 * Closed are the requests that start an enrolment or a payment for one of those courses: the enrolment page
 * (/enrol/index.php), which goes to the page of the course in the catalogue; the pages that start a payment (any
 * script ending in pay.php, such as a gateway's pay.php or a theme page that replaces one), which go there too; and
 * the web service calls of Moodle payments for them (the payment gateways' list, PayPal's order), which fail. The
 * pages a gateway returns to after a payment (Stripe's process.php…) stay open, so a payment begun before the course
 * was closed is still delivered.
 *
 * A payment belongs to a course when its component is an enrolment plugin (enrol_*), its payment area is "fee" and its
 * item is an enrolment instance of the course, as with enrol_fee and enrol_gwpayments.
 *
 * @package    local_slxdcatalogue
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class closed_enrolment {
    /** @var string[] Scripts of Moodle's web services called by the browser. */
    private const AJAX_SCRIPTS = ['/lib/ajax/service.php', '/lib/ajax/service-nologin.php'];

    /**
     * Whether the enrolment of a course is closed: the setting is on and the course is published as coming soon.
     *
     * @param int $courseid
     * @return bool
     */
    public static function is_closed(int $courseid): bool {
        global $DB;
        if (!get_config('local_slxdcatalogue', 'closecomingsoon')) {
            return false;
        }
        // Straight from the course's fields, not from the catalogue's cache: this runs from after_config, before the
        // page is set up, and building the cache formats texts, which sets up the theme too early for the page.
        $fieldids = fields::get_field_ids();
        if (!isset($fieldids['publish'], $fieldids['comingsoon'])) {
            return false;
        }
        $sql = "SELECT COUNT(1)
                  FROM {customfield_data} p
                  JOIN {customfield_data} s ON s.instanceid = p.instanceid AND s.fieldid = :comingsoon AND s.intvalue = 1
                 WHERE p.instanceid = :courseid AND p.fieldid = :publish AND p.intvalue = 1";
        return (bool) $DB->count_records_sql($sql, [
            'comingsoon' => $fieldids['comingsoon'],
            'courseid' => $courseid,
            'publish' => $fieldids['publish'],
        ]);
    }

    /**
     * The course a payment is for, when it is an enrolment fee.
     *
     * @param string $component
     * @param string $paymentarea
     * @param int $itemid
     * @return int|null Course id, or null if the payment is not an enrolment fee.
     */
    public static function get_payment_course(string $component, string $paymentarea, int $itemid): ?int {
        global $DB;
        if (!str_starts_with($component, 'enrol_') || $paymentarea !== 'fee' || $itemid <= 0) {
            return null;
        }
        $courseid = $DB->get_field('enrol', 'courseid', ['id' => $itemid, 'enrol' => substr($component, strlen('enrol_'))]);
        return $courseid ? (int) $courseid : null;
    }

    /**
     * Where a page request for a closed course goes instead: the page of the course in the catalogue.
     *
     * @param string $script Script requested, from the web root.
     * @param array $params Parameters of the request (query and form).
     * @return url|null Page to go to, or null to stay.
     */
    public static function get_redirect(string $script, array $params): ?url {
        $param = fn(string $name): string => is_scalar($params[$name] ?? null) ? trim((string) $params[$name]) : '';
        $courseid = null;
        if ($script === '/enrol/index.php') {
            $courseid = (int) $param('id');
        } else if (str_ends_with($script, 'pay.php')) {
            $courseid = self::get_payment_course($param('component'), $param('paymentarea'), (int) $param('itemid'));
        }
        if (!$courseid || !self::is_closed($courseid)) {
            return null;
        }
        // The catalogue's script by id, which sends on to the course's own address (or the itinerary's).
        return new url('/local/slxdcatalogue/course.php', ['id' => $courseid]);
    }

    /**
     * Whether a call to Moodle's web services asks for a payment of a closed course.
     *
     * @param string $script Script requested, from the web root.
     * @param string $body Body of the request: the JSON list of calls.
     * @return bool
     */
    public static function is_closed_ajax(string $script, string $body): bool {
        if (!in_array($script, self::AJAX_SCRIPTS, true)) {
            return false;
        }
        $calls = json_decode($body, true);
        if (!is_array($calls)) {
            return false;
        }
        foreach ($calls as $call) {
            $args = is_array($call) && is_array($call['args'] ?? null) ? $call['args'] : [];
            if (!is_scalar($args['component'] ?? null) || !is_scalar($args['paymentarea'] ?? null)) {
                continue;
            }
            $itemid = (int) ($args['itemid'] ?? 0);
            $courseid = self::get_payment_course((string) $args['component'], (string) $args['paymentarea'], $itemid);
            if ($courseid && self::is_closed($courseid)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Closes the request when it starts an enrolment or a payment of a closed course (callback of after_config).
     *
     * @param string $script Script requested, from the web root.
     */
    public static function check_request(string $script): void {
        if (!get_config('local_slxdcatalogue', 'closecomingsoon')) {
            return;
        }
        if (AJAX_SCRIPT) {
            if (self::is_closed_ajax($script, (string) file_get_contents('php://input'))) {
                throw new \moodle_exception('error_comingsoonclosed', 'local_slxdcatalogue');
            }
            return;
        }
        $target = self::get_redirect($script, $_GET + $_POST);
        if ($target) {
            redirect($target);
        }
    }
}
