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

use local_slxdcatalogue\local\closed_enrolment;
use local_slxdcatalogue\local\fields;

/**
 * Tests of the closed enrolment of coming soon courses.
 *
 * @package    local_slxdcatalogue
 * @category   test
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_slxdcatalogue\local\closed_enrolment::class)]
final class closed_enrolment_test extends \advanced_testcase {
    /**
     * Creates a published course with a fee enrolment.
     *
     * @param bool $comingsoon Marked as coming soon.
     * @param string $slug
     * @return array Course and id of its fee enrolment instance.
     */
    private function create_course(bool $comingsoon, string $slug): array {
        $record = [];
        foreach (['publish' => 1, 'comingsoon' => (int) $comingsoon, 'slug' => $slug] as $key => $value) {
            $record['customfield_' . fields::shortname($key)] = $value;
        }
        $course = $this->getDataGenerator()->create_course($record);
        $instanceid = enrol_get_plugin('fee')->add_instance($course, ['cost' => 100, 'currency' => 'EUR']);
        catalogue::purge_caches();
        return [$course, (int) $instanceid];
    }

    public function test_is_closed(): void {
        $this->resetAfterTest();
        [$soon] = $this->create_course(true, 'soon');
        [$open] = $this->create_course(false, 'open');
        $private = $this->getDataGenerator()->create_course();

        $this->assertTrue(closed_enrolment::is_closed((int) $soon->id));
        $this->assertFalse(closed_enrolment::is_closed((int) $open->id));
        $this->assertFalse(closed_enrolment::is_closed((int) $private->id));

        set_config('closecomingsoon', 0, 'local_slxdcatalogue');
        $this->assertFalse(closed_enrolment::is_closed((int) $soon->id));
    }

    public function test_get_payment_course(): void {
        $this->resetAfterTest();
        [$course, $instanceid] = $this->create_course(true, 'soon');

        $this->assertSame((int) $course->id, closed_enrolment::get_payment_course('enrol_fee', 'fee', $instanceid));
        $this->assertNull(closed_enrolment::get_payment_course('enrol_gwpayments', 'fee', $instanceid));
        $this->assertNull(closed_enrolment::get_payment_course('enrol_fee', 'other', $instanceid));
        $this->assertNull(closed_enrolment::get_payment_course('mod_example', 'fee', $instanceid));
        $this->assertNull(closed_enrolment::get_payment_course('enrol_fee', 'fee', 0));
    }

    public function test_get_redirect(): void {
        $this->resetAfterTest();
        [$soon, $sooninstance] = $this->create_course(true, 'soon');
        [$open, $openinstance] = $this->create_course(false, 'open');
        $payment = fn(int $itemid): array => ['component' => 'enrol_fee', 'paymentarea' => 'fee', 'itemid' => $itemid];

        $target = closed_enrolment::get_redirect('/enrol/index.php', ['id' => $soon->id]);
        $this->assertSame((new \core\url('/local/slxdcatalogue/course.php', ['id' => $soon->id]))->out(false), $target->out(false));
        $this->assertNull(closed_enrolment::get_redirect('/enrol/index.php', ['id' => $open->id]));

        $this->assertNotNull(closed_enrolment::get_redirect('/payment/gateway/bank/pay.php', $payment($sooninstance)));
        $this->assertNotNull(closed_enrolment::get_redirect('/theme/example/bankpay.php', $payment($sooninstance)));
        $this->assertNull(closed_enrolment::get_redirect('/payment/gateway/bank/pay.php', $payment($openinstance)));
        // The return from a gateway after paying stays open.
        $this->assertNull(closed_enrolment::get_redirect('/payment/gateway/stripe/process.php', $payment($sooninstance)));
        $this->assertNull(closed_enrolment::get_redirect('/course/view.php', ['id' => $soon->id]));
    }

    public function test_is_closed_ajax(): void {
        $this->resetAfterTest();
        [, $sooninstance] = $this->create_course(true, 'soon');
        [, $openinstance] = $this->create_course(false, 'open');
        $body = fn(int $itemid): string => json_encode([[
            'index' => 0,
            'methodname' => 'core_payment_get_available_gateways',
            'args' => ['component' => 'enrol_fee', 'paymentarea' => 'fee', 'itemid' => $itemid],
        ]]);

        $this->assertTrue(closed_enrolment::is_closed_ajax('/lib/ajax/service.php', $body($sooninstance)));
        $this->assertFalse(closed_enrolment::is_closed_ajax('/lib/ajax/service.php', $body($openinstance)));
        $this->assertFalse(closed_enrolment::is_closed_ajax('/index.php', $body($sooninstance)));
        $this->assertFalse(closed_enrolment::is_closed_ajax('/lib/ajax/service.php', 'not json'));
        $this->assertFalse(closed_enrolment::is_closed_ajax('/lib/ajax/service.php', json_encode([['args' => ['x' => 1]]])));
    }
}
