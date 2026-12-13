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

use core\context;
use core\url;
use local_slxdcatalogue\entry;

/**
 * The main button of an entry page, for the current user.
 *
 * @package    local_slxdcatalogue
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class cta {
    /** @var string Buy (fee enrolment) or enrol for free (self enrolment). */
    public const MODE_ENROL = 'enrol';
    /** @var string Link to a request for information form, from a URL template. */
    public const MODE_INFO = 'info';
    /** @var string Link to the external URL of the course. */
    public const MODE_EXTERNAL = 'external';
    /** @var string No button. */
    public const MODE_NONE = 'none';

    /** @var string[] Placeholders of the request for information URL template. */
    public const PLACEHOLDERS = ['{slug}', '{courseid}', '{shortname}', '{idnumber}'];

    /**
     * The main button of an entry for the current user.
     *
     * @param entry $entry
     * @return array|null action (gotocourse, buy, enrol, info, external, comingsoon), label, url (null for a disabled
     *     button) and payment (data attributes of the payment button, or null); null when there is no button.
     */
    public static function get(entry $entry): ?array {
        global $USER;

        $context = context\course::instance($entry->id);
        if (isloggedin() && !isguestuser() && is_enrolled($context, $USER, '', true)) {
            return self::button('gotocourse', new url('/course/view.php', ['id' => $entry->id]));
        }

        if ($entry->comingsoon) {
            if (get_config('local_slxdcatalogue', 'comingsooncta') === self::MODE_INFO && ($url = self::get_info_url($entry))) {
                return self::button('info', $url);
            }
            return self::button('comingsoon', null);
        }

        $mode = $entry->ctamode !== '' ? $entry->ctamode : self::get_default_mode();
        switch ($mode) {
            case self::MODE_ENROL:
                return self::get_enrol_button($entry) ?? (($url = self::get_info_url($entry)) ? self::button('info', $url) : null);
            case self::MODE_INFO:
                $url = self::get_info_url($entry);
                return $url ? self::button('info', $url) : null;
            case self::MODE_EXTERNAL:
                return $entry->ctaurl !== '' ? self::button('external', new url($entry->ctaurl)) : null;
            default:
                return null;
        }
    }

    /**
     * Main button mode of the site.
     *
     * @return string One of the MODE_ constants.
     */
    public static function get_default_mode(): string {
        $mode = (string) get_config('local_slxdcatalogue', 'ctamode');
        return in_array($mode, fields::CTAMODES, true) ? $mode : self::MODE_ENROL;
    }

    /**
     * URL of the request for information form for an entry, from the template in the settings.
     *
     * @param entry $entry
     * @return url|null Null if there is no template.
     */
    public static function get_info_url(entry $entry): ?url {
        global $CFG;
        $template = trim((string) get_config('local_slxdcatalogue', 'infourl'));
        if ($template === '') {
            return null;
        }
        $values = array_map('rawurlencode', [$entry->slug, (string) $entry->id, $entry->shortname, $entry->idnumber]);
        $url = str_replace(self::PLACEHOLDERS, $values, $template);
        if (str_starts_with($url, '/')) {
            $url = $CFG->wwwroot . $url;
        }
        $url = clean_param($url, PARAM_URL);
        return $url !== '' ? new url($url) : null;
    }

    /**
     * Buy or enrol button: payment in the page for users with an account, the enrolment page (which asks to log in)
     * for the others. Only for courses visible to students, the only ones they can enter.
     *
     * @param entry $entry
     * @return array|null
     */
    private static function get_enrol_button(entry $entry): ?array {
        if (!$entry->visible) {
            return null;
        }
        $enrolurl = new url('/enrol/index.php', ['id' => $entry->id]);
        $price = price::get($entry);
        if ($price) {
            $button = self::button('buy', $enrolurl);
            // With discount coupons the buyer goes to the enrolment page, where the coupon is entered before paying.
            if (isloggedin() && !isguestuser() && !$price['coupons']) {
                $button['payment'] = self::get_payment_data($entry, $price);
            }
            return $button;
        }
        if (price::get_self_enrolment($entry)) {
            return self::button('enrol', $enrolurl);
        }
        return null;
    }

    /**
     * Data attributes of Moodle's payment window for a paid enrolment.
     *
     * @param entry $entry
     * @param array $price See {@see price::get()}.
     * @return array
     */
    private static function get_payment_data(entry $entry, array $price): array {
        $area = $price['component'] === 'enrol_gwpayments' ? 'gwpayments' : 'fee';
        $provider = '\\' . $price['component'] . '\\payment\\service_provider';
        $description = get_string('purchasedescription', $price['component'], $entry->fullname);
        return [
            'component' => $price['component'],
            'paymentarea' => 'fee',
            'itemid' => $price['instanceid'],
            'cost' => $price['amount'],
            'successurl' => $provider::get_success_url($area, $price['instanceid'])->out(false),
            // Without quotes, as the enrolment plugins do, because it goes in a data attribute.
            'description' => str_replace(['"', "'"], '', $description),
        ];
    }

    /**
     * Button data.
     *
     * @param string $action
     * @param url|null $url
     * @return array
     */
    private static function button(string $action, ?url $url): array {
        return [
            'action' => $action,
            'label' => get_string('cta_' . $action, 'local_slxdcatalogue'),
            'url' => $url?->out(false),
            'payment' => null,
        ];
    }
}
