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
use local_slxdcatalogue\entry;

/**
 * Price and free enrolment of an entry, from its fee and self enrolment instances.
 *
 * @package    local_slxdcatalogue
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class price {
    /**
     * The paid enrolment (enrol_fee or enrol_gwpayments) open now with the lowest cost.
     *
     * @param entry $entry
     * @param int|null $now Time to check the enrolment dates against (now by default).
     * @return array|null instanceid, component, coupons (whether it accepts discount coupons), amount, currency and
     *     formatted; null if the course cannot be bought now.
     */
    public static function get(entry $entry, ?int $now = null): ?array {
        $now = $now ?? time();
        $best = null;
        foreach ($entry->feeinstances as $instance) {
            $component = $instance['component'] ?? 'enrol_fee';
            if (
                !enrol_is_enabled(substr($component, strlen('enrol_')))
                    || !self::is_open($instance, $now) || (float) $instance['cost'] < 0.01
            ) {
                continue;
            }
            if ($best === null || (float) $instance['cost'] < (float) $best['cost']) {
                $best = $instance;
            }
        }
        if ($best === null) {
            return null;
        }
        return [
            'instanceid' => (int) $best['id'],
            'component' => $best['component'] ?? 'enrol_fee',
            'coupons' => !empty($best['coupons']),
            'amount' => (float) $best['cost'],
            'currency' => (string) $best['currency'],
            'formatted' => self::format((float) $best['cost'], (string) $best['currency']),
        ];
    }

    /**
     * The self enrolment open now, if any.
     *
     * @param entry $entry
     * @param int|null $now Time to check the enrolment dates against (now by default).
     * @return int|null Enrolment instance id.
     */
    public static function get_self_enrolment(entry $entry, ?int $now = null): ?int {
        if (!enrol_is_enabled('self')) {
            return null;
        }
        $now = $now ?? time();
        foreach ($entry->selfinstances as $instance) {
            if (self::is_open($instance, $now)) {
                return (int) $instance['id'];
            }
        }
        return null;
    }

    /**
     * How much is saved buying an itinerary instead of its courses one by one.
     *
     * Only when every course of the itinerary can be bought now in the same currency as the itinerary.
     *
     * @param entry $itinerary
     * @param int|null $now
     * @return array|null amount and formatted; null when there is no saving or it cannot be worked out.
     */
    public static function get_saving(entry $itinerary, ?int $now = null): ?array {
        $price = self::get($itinerary, $now);
        if (!$price || !$itinerary->childids) {
            return null;
        }
        $total = 0.0;
        foreach ($itinerary->childids as $childid) {
            $child = catalogue::get_entry($childid);
            $childprice = $child ? self::get($child, $now) : null;
            if (!$childprice || $childprice['currency'] !== $price['currency']) {
                return null;
            }
            $total += $childprice['amount'];
        }
        $saving = $total - $price['amount'];
        if ($saving < 0.01) {
            return null;
        }
        return ['amount' => $saving, 'formatted' => self::format($saving, $price['currency'])];
    }

    /**
     * An amount in a currency, as the payment subsystem shows it.
     *
     * @param float $amount
     * @param string $currency
     * @return string
     */
    public static function format(float $amount, string $currency): string {
        return \core_payment\helper::get_cost_as_string($amount, $currency);
    }

    /**
     * Whether an enrolment instance accepts enrolments at a time.
     *
     * @param array $instance With enrolstartdate and enrolenddate.
     * @param int $now
     * @return bool
     */
    private static function is_open(array $instance, int $now): bool {
        $start = (int) ($instance['enrolstartdate'] ?? 0);
        $end = (int) ($instance['enrolenddate'] ?? 0);
        return ($start === 0 || $start <= $now) && ($end === 0 || $end > $now);
    }
}
