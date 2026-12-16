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
 * Settings of local_slxdcatalogue.
 *
 * @package    local_slxdcatalogue
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

use local_slxdcatalogue\local\cta;

if ($hassiteconfig) {
    $plugin = 'local_slxdcatalogue';
    $ADMIN->add('localplugins', new admin_category($plugin, new lang_string('pluginname', $plugin)));
    $settings = new admin_settingpage($plugin . '_settings', new lang_string('settings', $plugin));

    if ($ADMIN->fulltree) {
        // Contents.
        $settings->add(new admin_setting_heading("{$plugin}/contentheading", new lang_string('contentheading', $plugin), ''));
        $categories = [0 => new lang_string('rootcategory_all', $plugin)] + core_course_category::make_categories_list();
        $settings->add(new admin_setting_configselect(
            "{$plugin}/rootcategory",
            new lang_string('rootcategory', $plugin),
            new lang_string('rootcategory_desc', $plugin),
            0,
            $categories
        ));
        $settings->add(new admin_setting_configcheckbox(
            "{$plugin}/enablelisting",
            new lang_string('enablelisting', $plugin),
            new lang_string('enablelisting_desc', $plugin),
            1
        ));
        $settings->add(new admin_setting_configcheckbox(
            "{$plugin}/enableareas",
            new lang_string('enableareas', $plugin),
            new lang_string('enableareas_desc', $plugin),
            1
        ));
        $settings->add(new admin_setting_configtext(
            "{$plugin}/perpage",
            new lang_string('perpage', $plugin),
            new lang_string('perpage_desc', $plugin),
            \local_slxdcatalogue\local\page::PERPAGE,
            PARAM_INT,
            4
        ));
        $settings->add(new admin_setting_confightmleditor(
            "{$plugin}/notice",
            new lang_string('notice', $plugin),
            new lang_string('notice_desc', $plugin),
            ''
        ));
        $layouts = [];
        foreach (array_keys(theme_config::load($CFG->theme)->layouts) as $layout) {
            $layouts[$layout] = $layout;
        }
        $settings->add(new admin_setting_configselect(
            "{$plugin}/pagelayout",
            new lang_string('pagelayout', $plugin),
            new lang_string('pagelayout_desc', $plugin),
            'standard',
            $layouts
        ));

        // Price and main button.
        $settings->add(new admin_setting_heading("{$plugin}/ctaheading", new lang_string('ctaheading', $plugin), ''));
        $modes = [];
        foreach (\local_slxdcatalogue\local\fields::CTAMODES as $mode) {
            $modes[$mode] = new lang_string('ctamode_' . $mode, $plugin);
        }
        $settings->add(new admin_setting_configselect(
            "{$plugin}/ctamode",
            new lang_string('ctamode', $plugin),
            new lang_string('ctamode_desc', $plugin),
            cta::MODE_ENROL,
            $modes
        ));
        $settings->add(new admin_setting_configtext(
            "{$plugin}/infourl",
            new lang_string('infourl', $plugin),
            new lang_string('infourl_desc', $plugin, implode(', ', cta::PLACEHOLDERS)),
            '',
            PARAM_RAW_TRIMMED,
            60
        ));
        $settings->add(new admin_setting_configselect(
            "{$plugin}/comingsooncta",
            new lang_string('comingsooncta', $plugin),
            new lang_string('comingsooncta_desc', $plugin),
            'comingsoon',
            [
                'comingsoon' => new lang_string('cta_comingsoon', $plugin),
                cta::MODE_INFO => new lang_string('ctamode_info', $plugin),
            ]
        ));
        $settings->add(new admin_setting_configcheckbox(
            "{$plugin}/showprice",
            new lang_string('showprice', $plugin),
            new lang_string('showprice_desc', $plugin),
            1
        ));
        $settings->add(new admin_setting_configtext(
            "{$plugin}/pricenote",
            new lang_string('pricenote', $plugin),
            new lang_string('pricenote_desc', $plugin),
            '',
            PARAM_TEXT,
            40
        ));

        // Instructors.
        $settings->add(new admin_setting_heading(
            "{$plugin}/instructorsheading",
            new lang_string('instructorsheading', $plugin),
            ''
        ));
        $settings->add(new admin_setting_configcheckbox(
            "{$plugin}/showinstructors",
            new lang_string('showinstructors', $plugin),
            new lang_string('showinstructors_desc', $plugin),
            1
        ));
        $settings->add(new admin_setting_pickroles(
            "{$plugin}/instructorroles",
            new lang_string('instructorroles', $plugin),
            new lang_string('instructorroles_desc', $plugin),
            ['editingteacher', 'teacher']
        ));
        $profilefields = ['' => new lang_string('none')];
        foreach ($DB->get_records('user_info_field', null, 'sortorder', 'id, shortname, name') as $field) {
            $profilefields[$field->shortname] = format_string($field->name) . ' (' . $field->shortname . ')';
        }
        $settings->add(new admin_setting_configselect(
            "{$plugin}/instructorbio",
            new lang_string('instructorbio', $plugin),
            new lang_string('instructorbio_desc', $plugin),
            'slxdcatalogue_bio',
            ['description' => new lang_string('userdescription')] + $profilefields
        ));
        $settings->add(new admin_setting_configselect(
            "{$plugin}/instructorposition",
            new lang_string('instructorposition', $plugin),
            new lang_string('instructorprofilefield_desc', $plugin),
            'slxdcatalogue_position',
            $profilefields
        ));
        $settings->add(new admin_setting_configselect(
            "{$plugin}/instructorlinkedin",
            new lang_string('instructorlinkedin', $plugin),
            new lang_string('instructorprofilefield_desc', $plugin),
            'slxdcatalogue_linkedin',
            $profilefields
        ));

        // URLs.
        $settings->add(new admin_setting_heading(
            "{$plugin}/urlheading",
            new lang_string('urlheading', $plugin),
            new lang_string('urlheading_desc', $plugin)
        ));
        foreach (['catalogue', 'course', 'itinerary', 'area'] as $page) {
            $settings->add(new admin_setting_configtext(
                "{$plugin}/prefix{$page}",
                new lang_string('prefix' . $page, $plugin),
                new lang_string('prefix_desc', $plugin),
                '',
                '/^(\/?[a-z0-9-]+)*\/?$/',
                20
            ));
        }

        // Home page, navigation and search engines.
        $settings->add(new admin_setting_heading("{$plugin}/homeheading", new lang_string('homeheading', $plugin), ''));
        $settings->add(new admin_setting_configcheckbox(
            "{$plugin}/shownav",
            new lang_string('shownav', $plugin),
            new lang_string('shownav_desc', $plugin),
            1
        ));
        $settings->add(new admin_setting_configcheckbox(
            "{$plugin}/frontpageredirect",
            new lang_string('frontpageredirect', $plugin),
            new lang_string('frontpageredirect_desc', $plugin),
            0
        ));
        $settings->add(new admin_setting_configcheckbox(
            "{$plugin}/closecomingsoon",
            new lang_string('closecomingsoon', $plugin),
            new lang_string('closecomingsoon_desc', $plugin),
            1
        ));
        $settings->add(new admin_setting_configcheckbox(
            "{$plugin}/replacecoursepages",
            new lang_string('replacecoursepages', $plugin),
            new lang_string('replacecoursepages_desc', $plugin),
            0
        ));
        $settings->add(new admin_setting_configtext(
            "{$plugin}/providername",
            new lang_string('providername', $plugin),
            new lang_string('providername_desc', $plugin),
            '',
            PARAM_TEXT,
            40
        ));
        $settings->add(new admin_setting_configcheckbox(
            "{$plugin}/frontpageschema",
            new lang_string('frontpageschema', $plugin),
            new lang_string('frontpageschema_desc', $plugin),
            1
        ));

        // Settings that change the cached catalogue.
        foreach (['rootcategory', 'instructorroles', 'instructorbio', 'instructorposition', 'instructorlinkedin'] as $name) {
            $settings->settings->{$plugin . $name}->set_updatedcallback('\\local_slxdcatalogue\\catalogue::purge_caches');
        }
    }
    $ADMIN->add($plugin, $settings);
    $ADMIN->add($plugin, new admin_externalpage(
        $plugin . '_fields',
        new lang_string('fieldsstatus', $plugin),
        new moodle_url('/local/slxdcatalogue/fields.php')
    ));
}
