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

use local_slxdcatalogue\local\cta;
use local_slxdcatalogue\local\fields;
use local_slxdcatalogue\local\page;
use local_slxdcatalogue\local\price;
use local_slxdcatalogue\local\seo;
use local_slxdcatalogue\local\slug;

/**
 * Tests of the catalogue: fields, slugs, listing, pages, price and button.
 *
 * @package    local_slxdcatalogue
 * @category   test
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_slxdcatalogue\catalogue::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_slxdcatalogue\local\fields::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_slxdcatalogue\local\slug::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_slxdcatalogue\local\page::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_slxdcatalogue\local\price::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_slxdcatalogue\local\cta::class)]
final class catalogue_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        // Other plugins of the site may turn it on when installed.
        set_config('forcelogin', 0);
    }

    /**
     * Creates a course with catalogue field values.
     *
     * @param array $fieldvalues Values keyed by catalogue field key.
     * @param array $record Course record.
     * @return \stdClass
     */
    private function create_course(array $fieldvalues = [], array $record = []): \stdClass {
        foreach ($fieldvalues as $key => $value) {
            $record['customfield_' . fields::shortname($key)] = $value;
        }
        return $this->getDataGenerator()->create_course($record);
    }

    /**
     * Makes a course an itinerary of others: each of them gets a course meta link to it, so its users are enrolled in
     * them.
     *
     * @param \stdClass $itinerary
     * @param \stdClass[] $courses
     */
    private function link_courses(\stdClass $itinerary, array $courses): void {
        \core\plugininfo\enrol::enable_plugin('meta', 1);
        foreach ($courses as $course) {
            enrol_get_plugin('meta')->add_instance($course, ['customint1' => $itinerary->id]);
        }
        catalogue::purge_caches();
    }

    public function test_fields_are_created_once(): void {
        $this->resetAfterTest();
        $this->assertTrue(fields::all_ok());
        $this->assertSame([], fields::create_missing());
        $this->assertCount(count(fields::DEFINITIONS), fields::get_field_ids());
        $field = fields::get_course_fields()[fields::shortname('slug')];
        $this->assertEquals(0, $field->get_configdata_property('visibility'));
        $this->assertEquals(1, $field->get_configdata_property('uniquevalues'));
    }

    public function test_import_text_duration(): void {
        $this->resetAfterTest();
        $handler = fields::get_handler();
        $category = $handler->create_category('Old');
        $field = \core_customfield\field_controller::create(
            0,
            (object) ['type' => 'text'],
            \core_customfield\category_controller::create($category)
        );
        $handler->save_field_configuration($field, (object) ['name' => 'Length', 'shortname' => 'length',
            'configdata' => ['visibility' => 2, 'maxlength' => 255, 'displaysize' => 50]]);
        $one = $this->getDataGenerator()->create_course(['customfield_length' => '25 horas']);
        $two = $this->getDataGenerator()->create_course(['customfield_length' => '1,5 h']);
        $three = $this->getDataGenerator()->create_course(['customfield_length' => 'Sin definir']);
        $four = $this->create_course(['hours' => 8], ['customfield_length' => '40 horas']);

        $this->assertArrayHasKey($field->get('id'), fields::get_importable('hours'));
        $result = fields::import('hours', $field->get('id'));
        $this->assertSame(2, $result['imported']);
        $this->assertSame([(int) $three->id], $result['skipped']);

        $values = [];
        foreach ([$one, $two, $four] as $course) {
            foreach ($handler->get_instance_data($course->id, true) as $data) {
                if ($data->get_field()->get('shortname') === fields::shortname('hours')) {
                    $values[] = (float) $data->get_value();
                }
            }
        }
        $this->assertSame([25.0, 1.5, 8.0], $values);
    }

    public function test_slug_normalise_and_generate(): void {
        $this->resetAfterTest();
        $this->assertSame('diseno-instruccional-para-elearning', slug::normalise('  Diseño instruccional para eLearning! '));
        $this->assertTrue(slug::is_valid('curso-1'));
        $this->assertFalse(slug::is_valid('Curso_1'));
        $this->assertFalse(slug::is_valid('-curso'));

        $one = $this->create_course(['publish' => 1], ['fullname' => 'Derecho bancario']);
        $two = $this->create_course(['publish' => 1], ['fullname' => 'Derecho Bancario']);
        $this->assertSame('derecho-bancario', catalogue::get_entry($one->id)->slug);
        $this->assertSame('derecho-bancario-2', catalogue::get_entry($two->id)->slug);
        $this->assertFalse(slug::is_available('derecho-bancario', $two->id));
        $this->assertTrue(slug::is_available('derecho-bancario', $one->id));
    }

    public function test_slug_history_redirects(): void {
        $this->resetAfterTest();
        $course = $this->create_course(['publish' => 1, 'slug' => 'antiguo']);
        slug::save($course->id, 'nuevo');
        slug::record($course->id, 'nuevo');
        catalogue::purge_caches();

        $this->assertSame('nuevo', catalogue::get_entry($course->id)->slug);
        $this->assertSame((int) $course->id, slug::get_course_with_old_slug('antiguo'));
        $this->assertFalse(slug::is_available('antiguo', $this->getDataGenerator()->create_course()->id));

        $result = page::entry(catalogue::TYPE_COURSE, 'antiguo');
        $this->assertSame(301, $result['status']);
        $this->assertStringEndsWith('nuevo', $result['location']);
    }

    public function test_only_published_courses_are_listed(): void {
        $this->resetAfterTest();
        $published = $this->create_course(['publish' => 1]);
        $hidden = $this->create_course(['publish' => 1], ['visible' => 0]);
        $this->create_course();
        $this->create_course(['publish' => 0]);

        $ids = array_map(fn(entry $entry) => $entry->id, catalogue::get_entries());
        sort($ids);
        $this->assertSame([(int) $published->id, (int) $hidden->id], $ids);
        $this->assertNull(catalogue::get_entry(SITEID));
    }

    public function test_filters_and_order(): void {
        $this->resetAfterTest();
        $areaone = $this->getDataGenerator()->create_category(['name' => 'Civil']);
        $subarea = $this->getDataGenerator()->create_category(['name' => 'Familia', 'parent' => $areaone->id]);
        $areatwo = $this->getDataGenerator()->create_category(['name' => 'Penal']);
        $first = $this->create_course(['publish' => 1, 'sortorder' => 1, 'featured' => 1], ['category' => $subarea->id]);
        $second = $this->create_course(['publish' => 1, 'sortorder' => 2], ['category' => $areaone->id]);
        $third = $this->create_course(['publish' => 1, 'comingsoon' => 1], ['category' => $areatwo->id]);
        $itinerary = $this->create_course(['publish' => 1, 'sortorder' => 3], ['category' => $areatwo->id]);
        $this->link_courses($itinerary, [$first, $second]);

        $ids = fn(array $entries) => array_values(array_map(fn(entry $entry) => $entry->id, $entries));
        $this->assertSame(
            [(int) $first->id, (int) $second->id, (int) $itinerary->id, (int) $third->id],
            $ids(catalogue::get_entries())
        );
        $this->assertSame([(int) $first->id, (int) $second->id], $ids(catalogue::get_entries(['categoryid' => $areaone->id])));
        $this->assertSame([(int) $first->id], $ids(catalogue::get_entries(['featured' => true])));
        $this->assertSame([(int) $third->id], $ids(catalogue::get_entries(['comingsoon' => true])));
        $this->assertSame([(int) $itinerary->id], $ids(catalogue::get_entries(['type' => catalogue::TYPE_ITINERARY])));
        $this->assertSame([(int) $first->id], $ids(catalogue::get_entries(['limit' => 1])));

        $areas = catalogue::get_areas();
        $civil = catalogue::get_area_by_slug('civil');
        $this->assertNotNull($civil);
        $this->assertSame(2, $civil['count']);
        $this->assertCount(3, $areas);
    }

    public function test_itinerary_adds_up_hours(): void {
        $this->resetAfterTest();
        $one = $this->create_course(['publish' => 1, 'hours' => 10]);
        $two = $this->create_course(['publish' => 1, 'hours' => 15.5]);
        $unpublished = $this->create_course(['hours' => 100]);
        $itinerary = $this->create_course(['publish' => 1]);
        $this->link_courses($itinerary, [$one, $two, $unpublished]);

        $entry = catalogue::get_entry($itinerary->id);
        $this->assertTrue($entry->is_itinerary());
        $this->assertSame(catalogue::TYPE_ITINERARY, $entry->type);
        $this->assertEqualsCanonicalizing([(int) $one->id, (int) $two->id], $entry->childids);
        $this->assertSame(25.5, $entry->hours);
    }

    public function test_page_not_found_for_unpublished_course(): void {
        $this->resetAfterTest();
        $course = $this->create_course(['slug' => 'privado']);
        $this->assertSame(404, page::entry(catalogue::TYPE_COURSE, 'privado')['status']);
        $this->assertSame(404, page::entry(catalogue::TYPE_COURSE, '', (int) $course->id)['status']);
    }

    public function test_page_redirects_id_and_type(): void {
        $this->resetAfterTest();
        $course = $this->create_course(['publish' => 1], ['fullname' => 'Derecho bancario']);
        $result = page::entry(catalogue::TYPE_COURSE, '', (int) $course->id);
        $this->assertSame(301, $result['status']);
        $this->assertSame(catalogue::get_url(catalogue::get_entry($course->id))->out(false), $result['location']);

        $result = page::entry(catalogue::TYPE_ITINERARY, 'derecho-bancario');
        $this->assertSame(301, $result['status']);
        $this->assertStringContainsString('/course', $result['location']);
    }

    public function test_page_renders_course(): void {
        $this->resetAfterTest();
        $this->create_course(
            ['publish' => 1, 'subtitle' => 'Contratos y garantías', 'hours' => 40],
            ['fullname' => 'Derecho bancario', 'visible' => 0]
        );
        $result = page::entry(catalogue::TYPE_COURSE, 'derecho-bancario');
        $this->assertSame(200, $result['status']);
        $this->assertStringContainsString('Derecho bancario', $result['html']);
        $this->assertStringContainsString('Contratos y garantías', $result['html']);
        $this->assertStringContainsString('40 hours', $result['html']);
        $this->assertStringContainsString('"@type":"Course"', seo::get_head_html());
    }

    public function test_blank_text_fields_are_empty(): void {
        $this->resetAfterTest();
        $course = $this->create_course(['publish' => 1], [
            'fullname' => 'Derecho bancario',
            'customfield_' . fields::shortname('description') . '_editor' => ['text' => '<p>Texto</p>', 'format' => FORMAT_HTML],
            'customfield_' . fields::shortname('objectives') . '_editor' => ['text' => '<p><br></p>', 'format' => FORMAT_HTML],
            'customfield_' . fields::shortname('content') . '_editor' => ['text' => '<p>&nbsp; </p>', 'format' => FORMAT_HTML],
        ]);
        $entry = catalogue::get_entry((int) $course->id);
        $this->assertStringContainsString('Texto', $entry->description);
        $this->assertSame('', $entry->objectives);
        $this->assertSame('', $entry->content);
        $this->assertTrue(\local_slxdcatalogue\local\loader::is_blank_html('<p></p>'));
        $this->assertFalse(\local_slxdcatalogue\local\loader::is_blank_html('<p><img src="a.png" alt=""></p>'));
    }

    public function test_urls_with_prefix(): void {
        $this->resetAfterTest();
        $course = $this->create_course(['publish' => 1], ['fullname' => 'Derecho bancario']);
        set_config('prefixcourse', 'cursos', 'local_slxdcatalogue');
        $this->assertSame('/cursos/', catalogue::get_prefix('course'));
        $this->assertSame(
            (new \core\url('/cursos/derecho-bancario'))->out(false),
            catalogue::get_url(catalogue::get_entry($course->id))->out(false)
        );
    }

    public function test_price_and_button(): void {
        global $DB;
        $this->resetAfterTest();
        \core\plugininfo\enrol::enable_plugin('fee', 1);
        $course = $this->create_course(['publish' => 1]);
        $fee = enrol_get_plugin('fee');
        $fee->add_instance($course, ['cost' => 300, 'currency' => 'EUR', 'customint1' => 0]);
        $fee->add_instance($course, ['cost' => 250, 'currency' => 'EUR', 'customint1' => 0,
            'enrolenddate' => time() - DAYSECS]);
        catalogue::purge_caches();

        $entry = catalogue::get_entry($course->id);
        $price = price::get($entry);
        $this->assertSame(300.0, $price['amount']);
        $this->assertSame('EUR', $price['currency']);

        $this->assertSame('buy', cta::get($entry)['action']);
        $this->assertNull(cta::get($entry)['payment']);

        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $this->assertSame('fee', cta::get($entry)['payment']['paymentarea']);

        $this->getDataGenerator()->enrol_user($user->id, $course->id);
        $this->assertSame('gotocourse', cta::get($entry)['action']);

        set_config('ctamode', cta::MODE_NONE, 'local_slxdcatalogue');
        $other = $this->create_course(['publish' => 1, 'comingsoon' => 1]);
        $this->assertSame('comingsoon', cta::get(catalogue::get_entry($other->id))['action']);
        $plain = $this->create_course(['publish' => 1]);
        $this->assertNull(cta::get(catalogue::get_entry($plain->id)));
        $this->assertTrue($DB->record_exists('enrol', ['enrol' => 'fee', 'courseid' => $course->id]));
    }

    public function test_price_with_discount_coupons(): void {
        $this->resetAfterTest();
        \core\plugininfo\enrol::enable_plugin('gwpayments', 1);
        $course = $this->create_course(['publish' => 1]);
        $plugin = enrol_get_plugin('gwpayments');
        $plugin->add_instance($course, ['cost' => '100', 'currency' => 'EUR', 'customint1' => 0, 'customint2' => 1,
            'status' => ENROL_INSTANCE_ENABLED]);
        $plugin->add_instance($course, ['cost' => '20', 'currency' => 'EUR', 'customint1' => 0, 'customint5' => 99,
            'status' => ENROL_INSTANCE_ENABLED]);
        catalogue::purge_caches();

        $entry = catalogue::get_entry($course->id);
        $price = price::get($entry);
        $this->assertSame(100.0, $price['amount']);
        $this->assertSame('enrol_gwpayments', $price['component']);
        $this->assertTrue($price['coupons']);

        // With coupons the button leads to the enrolment page, where the coupon is entered.
        $this->setUser($this->getDataGenerator()->create_user());
        $button = cta::get($entry);
        $this->assertSame('buy', $button['action']);
        $this->assertNull($button['payment']);
        $this->assertStringContainsString('/enrol/index.php', $button['url']);

        \core\plugininfo\enrol::enable_plugin('gwpayments', 0);
        $this->assertNull(price::get($entry));
    }

    public function test_itinerary_saving(): void {
        $this->resetAfterTest();
        \core\plugininfo\enrol::enable_plugin('gwpayments', 1);
        $plugin = enrol_get_plugin('gwpayments');
        $one = $this->create_course(['publish' => 1]);
        $two = $this->create_course(['publish' => 1]);
        $itinerary = $this->create_course(['publish' => 1]);
        foreach ([[$one, '100'], [$two, '120'], [$itinerary, '150']] as [$course, $cost]) {
            $plugin->add_instance($course, ['cost' => $cost, 'currency' => 'EUR', 'customint1' => 0,
                'status' => ENROL_INSTANCE_ENABLED]);
        }
        $this->link_courses($itinerary, [$one, $two]);

        $entry = catalogue::get_entry($itinerary->id);
        $this->assertSame(70.0, price::get_saving($entry)['amount']);
        $data = output\template_data::entry_page($entry);
        $formatted = price::format(70, 'EUR');
        $this->assertSame(get_string('saving', 'local_slxdcatalogue', $formatted), $data['saving']);
        $this->assertStringNotContainsString('"', $data['saving']);
    }

    public function test_slug_validation_in_course_form(): void {
        $this->resetAfterTest();
        $this->create_course(['publish' => 1, 'slug' => 'ocupado']);
        $other = $this->create_course(['publish' => 1]);

        $errors = $this->validate_slug((int) $other->id, 'Con Mayúsculas');
        $this->assertSame(
            get_string('error_slugformat', 'local_slxdcatalogue', 'con-mayusculas'),
            $errors['customfield_slxdcatalogue_slug']
        );
        $errors = $this->validate_slug((int) $other->id, 'ocupado');
        $this->assertArrayHasKey('customfield_slxdcatalogue_slug', $errors);
        $this->assertSame([], $this->validate_slug((int) $other->id, 'libre'));
    }

    /**
     * Runs the course form validation hook with a slug.
     *
     * @param int $courseid
     * @param string $slug
     * @return array Errors.
     */
    private function validate_slug(int $courseid, string $slug): array {
        global $CFG;
        require_once($CFG->dirroot . '/course/edit_form.php');
        $form = $this->createMock(\course_edit_form::class);
        $hook = new \core_course\hook\after_form_validation($form, ['id' => $courseid,
            'customfield_slxdcatalogue_slug' => $slug], []);
        hook_callbacks::after_course_form_validation($hook);
        return $hook->get_errors();
    }
}
