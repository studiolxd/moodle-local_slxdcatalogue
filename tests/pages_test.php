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

use local_slxdcatalogue\external\get_areas;
use local_slxdcatalogue\external\get_entries;
use local_slxdcatalogue\external\get_entry;
use local_slxdcatalogue\local\fields;
use local_slxdcatalogue\local\page;
use local_slxdcatalogue\local\profile_fields;
use local_slxdcatalogue\local\sitemap;

/**
 * Tests of the listing and area pages, the sitemap, the home page redirection, the web service and the instructors.
 *
 * @package    local_slxdcatalogue
 * @category   test
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_slxdcatalogue\local\page::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_slxdcatalogue\local\sitemap::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_slxdcatalogue\local\profile_fields::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_slxdcatalogue\hook_callbacks::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_slxdcatalogue\external\get_entries::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_slxdcatalogue\external\get_entry::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_slxdcatalogue\external\get_areas::class)]
final class pages_test extends \advanced_testcase {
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

    public function test_catalogue_page(): void {
        $this->resetAfterTest();
        $this->create_course(['publish' => 1], ['fullname' => 'Derecho bancario']);
        $this->create_course([], ['fullname' => 'Curso privado']);

        $result = page::catalogue();
        $this->assertSame(200, $result['status']);
        $this->assertStringContainsString('Derecho bancario', $result['html']);
        $this->assertStringNotContainsString('Curso privado', $result['html']);
    }

    public function test_catalogue_pages(): void {
        $this->resetAfterTest();
        set_config('perpage', 2, 'local_slxdcatalogue');
        foreach (['Primero', 'Segundo', 'Tercero'] as $i => $name) {
            $this->create_course(['publish' => 1, 'sortorder' => $i + 1], ['fullname' => $name]);
        }

        $first = page::catalogue();
        $this->assertSame(200, $first['status']);
        $this->assertStringContainsString('Primero', $first['html']);
        $this->assertStringContainsString('Segundo', $first['html']);
        $this->assertStringNotContainsString('Tercero', $first['html']);
        $this->assertStringContainsString('3 results', $first['html']);
        $this->assertStringContainsString('page=1', $first['html']);

        $second = page::catalogue('', '', 1);
        $this->assertSame(200, $second['status']);
        $this->assertStringContainsString('Tercero', $second['html']);
        $this->assertStringNotContainsString('Primero', $second['html']);
        $this->assertStringStartsWith('Catalogue, page 2', $GLOBALS['PAGE']->title);

        $this->assertSame(404, page::catalogue('', '', 2)['status']);
        $this->assertSame(404, page::catalogue('', '', -1)['status']);

        // 0: all of them on one page, with no links to other pages.
        set_config('perpage', 0, 'local_slxdcatalogue');
        $all = page::catalogue();
        $this->assertStringContainsString('Tercero', $all['html']);
        $this->assertStringNotContainsString('page=1', $all['html']);
        $this->assertSame(404, page::catalogue('', '', 1)['status']);
    }

    public function test_catalogue_page_with_no_entries(): void {
        $this->resetAfterTest();
        $this->assertSame(200, page::catalogue()['status']);
        $this->assertSame(404, page::catalogue('', '', 1)['status']);
    }

    public function test_catalogue_page_can_be_disabled(): void {
        $this->resetAfterTest();
        set_config('enablelisting', 0, 'local_slxdcatalogue');
        $this->assertSame(404, page::catalogue()['status']);
    }

    public function test_area_page(): void {
        $this->resetAfterTest();
        $civil = $this->getDataGenerator()->create_category(['name' => 'Derecho civil']);
        $penal = $this->getDataGenerator()->create_category(['name' => 'Penal', 'idnumber' => 'derecho-penal']);
        $this->create_course(['publish' => 1], ['fullname' => 'Contratos', 'category' => $civil->id]);
        $this->create_course(['publish' => 1], ['fullname' => 'Delitos', 'category' => $penal->id]);

        $result = page::area('derecho-civil');
        $this->assertSame(200, $result['status']);
        $this->assertStringContainsString('Contratos', $result['html']);
        $this->assertStringNotContainsString('Delitos', $result['html']);
        $this->assertNotNull(catalogue::get_area_by_slug('derecho-penal'));
    }

    public function test_area_pages(): void {
        $this->resetAfterTest();
        set_config('perpage', 1, 'local_slxdcatalogue');
        $civil = $this->getDataGenerator()->create_category(['name' => 'Civil']);
        $this->create_course(['publish' => 1, 'sortorder' => 1], ['fullname' => 'Contratos', 'category' => $civil->id]);
        $this->create_course(['publish' => 1, 'sortorder' => 2], ['fullname' => 'Herencias', 'category' => $civil->id]);

        $first = page::area('civil');
        $this->assertStringContainsString('Contratos', $first['html']);
        $this->assertStringNotContainsString('Herencias', $first['html']);
        $second = page::area('civil', 1);
        $this->assertSame(200, $second['status']);
        $this->assertStringContainsString('Herencias', $second['html']);
        $this->assertStringNotContainsString('Contratos', $second['html']);
        $this->assertSame(404, page::area('civil', 2)['status']);
    }

    public function test_area_page_not_found(): void {
        $this->resetAfterTest();
        $this->assertSame(404, page::area('no-existe')['status']);
    }

    public function test_area_pages_can_be_disabled(): void {
        $this->resetAfterTest();
        $civil = $this->getDataGenerator()->create_category(['name' => 'Civil']);
        $this->create_course(['publish' => 1], ['category' => $civil->id]);
        set_config('enableareas', 0, 'local_slxdcatalogue');
        $this->assertSame(404, page::area('civil')['status']);
    }

    public function test_sitemap(): void {
        global $CFG;
        $this->resetAfterTest();
        $civil = $this->getDataGenerator()->create_category(['name' => 'Civil']);
        $this->create_course(['publish' => 1], ['fullname' => 'Derecho bancario', 'category' => $civil->id]);
        $this->create_course([], ['fullname' => 'Curso privado']);

        $xml = sitemap::get_xml();
        $this->assertNotFalse(simplexml_load_string($xml));
        $this->assertStringContainsString(catalogue::get_catalogue_url()->out(false), $xml);
        $this->assertStringContainsString(catalogue::get_area_url('civil')->out(false), $xml);
        $this->assertStringContainsString('derecho-bancario</loc><lastmod>', $xml);
        $this->assertStringNotContainsString('curso-privado', $xml);
        $this->assertCount(3, sitemap::get_urls());

        set_config('enableareas', 0, 'local_slxdcatalogue');
        $this->assertCount(2, sitemap::get_urls());

        $CFG->forcelogin = 1;
        $this->assertSame([], sitemap::get_urls());
    }

    public function test_home_page_redirection(): void {
        $this->resetAfterTest();
        $this->assertFalse(hook_callbacks::redirects_to_catalogue('/index.php', 'GET'));

        set_config('frontpageredirect', 1, 'local_slxdcatalogue');
        $this->assertTrue(hook_callbacks::redirects_to_catalogue('/index.php', 'GET'));
        $this->assertFalse(hook_callbacks::redirects_to_catalogue('/index.php', 'POST'));
        $this->assertFalse(hook_callbacks::redirects_to_catalogue('/course/view.php', 'GET'));

        $this->setGuestUser();
        $this->assertTrue(hook_callbacks::redirects_to_catalogue('/index.php', 'GET'));
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertFalse(hook_callbacks::redirects_to_catalogue('/index.php', 'GET'));
    }

    public function test_catalogue_search(): void {
        $this->resetAfterTest();
        $this->create_course(['publish' => 1, 'subtitle' => 'Para equipos de formación'], ['fullname' => 'Diseño instruccional']);
        $this->create_course(['publish' => 1], ['fullname' => 'Articulate Rise', 'summary' => 'Cursos con DISEÑO adaptable']);
        $this->create_course(['publish' => 1], ['fullname' => 'Moodle']);

        $this->assertCount(2, catalogue::get_entries(['search' => 'diseno']));
        $this->assertCount(1, catalogue::get_entries(['search' => 'diseño  equipos']));
        $this->assertCount(0, catalogue::get_entries(['search' => 'diseño moodle']));
        $this->assertCount(3, catalogue::get_entries(['search' => '  ']));

        // By relevance: the name first, then the subtitle and the area, then the summary and the description.
        $category = $this->getDataGenerator()->create_category(['name' => 'Storyline']);
        $this->create_course(['publish' => 1, 'sortorder' => 1], ['fullname' => 'Uno', 'summary' => 'Con Storyline']);
        $this->create_course(['publish' => 1, 'sortorder' => 2], ['fullname' => 'Dos', 'category' => $category->id]);
        $this->create_course(['publish' => 1, 'sortorder' => 3], ['fullname' => 'Storyline avanzado']);
        $names = array_values(array_map(fn(entry $e) => $e->fullname, catalogue::get_entries(['search' => 'storyline'])));
        $this->assertSame(['Storyline avanzado', 'Dos', 'Uno'], $names);

        $result = page::catalogue('', '', 0, 'rise');
        $this->assertStringContainsString('Articulate Rise', $result['html']);
        $this->assertStringNotContainsString('>Moodle<', $result['html']);
        $this->assertStringContainsString('value="rise"', $result['html']);

        $result = page::catalogue('', '', 0, 'nada');
        $this->assertStringContainsString(get_string('nosearchresults', 'local_slxdcatalogue', 'nada'), $result['html']);
    }

    public function test_course_pages_redirection(): void {
        $this->resetAfterTest();
        $category = $this->getDataGenerator()->create_category();
        $published = $this->create_course(['publish' => 1, 'slug' => 'publicado'], ['category' => $category->id]);
        $private = $this->create_course([], ['shortname' => 'privado']);
        $catalogueurl = catalogue::get_catalogue_url()->out(false);
        $redirect = fn(string $script, array $params = [], string $method = 'GET'): ?string =>
            hook_callbacks::get_course_page_redirect($script, $method, $params)?->out(false);

        $this->assertNull($redirect('/course/index.php'));

        set_config('replacecoursepages', 1, 'local_slxdcatalogue');
        $this->assertSame($catalogueurl, $redirect('/course/index.php'));
        $this->assertNull($redirect('/course/index.php', [], 'POST'));
        $this->assertNull($redirect('/course/view.php', ['id' => $published->id]));
        $areaurl = catalogue::get_area_url(catalogue::get_areas()[$category->id]['slug'])->out(false);
        $this->assertSame($areaurl, $redirect('/course/index.php', ['categoryid' => $category->id]));
        $this->assertSame($catalogueurl, $redirect('/course/index.php', ['categoryid' => 999999]));
        $entryurl = catalogue::get_url(catalogue::get_entry($published->id))->out(false);
        $this->assertSame($entryurl, $redirect('/course/info.php', ['id' => $published->id]));
        $this->assertSame($catalogueurl, $redirect('/course/info.php', ['id' => $private->id]));
        $this->assertSame($catalogueurl, $redirect('/course/info.php', ['name' => 'privado']));
        $this->assertSame(
            (new \core\url($catalogueurl, ['q' => 'diseño']))->out(false),
            $redirect('/course/search.php', ['search' => 'diseño'])
        );
        $this->assertSame($catalogueurl, $redirect('/course/search.php'));
        $this->assertNull($redirect('/course/search.php', ['tagid' => 3]));

        // Areas off: the categories go to the catalogue.
        set_config('enableareas', 0, 'local_slxdcatalogue');
        $this->assertSame($catalogueurl, $redirect('/course/index.php', ['categoryid' => $category->id]));

        // Those who manage the courses keep Moodle's pages.
        $this->setAdminUser();
        $this->assertNull($redirect('/course/index.php'));
        $creator = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->role_assign('coursecreator', $creator->id);
        $this->setUser($creator);
        $this->assertNull($redirect('/course/info.php', ['id' => $published->id]));
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertSame($entryurl, $redirect('/course/info.php', ['id' => $published->id]));
    }

    public function test_web_service(): void {
        $this->resetAfterTest();
        $category = $this->getDataGenerator()->create_category();
        $one = $this->create_course(
            ['publish' => 1, 'featured' => 1, 'hours' => 12, 'subtitle' => 'Uno'],
            ['category' => $category->id]
        );
        $this->create_course(['publish' => 1]);
        $this->create_course();

        $result = \core_external\external_api::clean_returnvalue(get_entries::execute_returns(), get_entries::execute());
        $this->assertCount(2, $result['entries']);

        $result = \core_external\external_api::clean_returnvalue(
            get_entries::execute_returns(),
            get_entries::execute($category->id, 'course', true, 5)
        );
        $this->assertCount(1, $result['entries']);
        $entry = $result['entries'][0];
        $this->assertSame((int) $one->id, $entry['id']);
        $this->assertSame('Uno', $entry['subtitle']);
        $this->assertSame(12.0, $entry['hours']);
        $this->assertTrue($entry['featured']);
        $this->assertSame(catalogue::get_url(catalogue::get_entry($one->id))->out(false), $entry['url']);
    }

    public function test_web_service_get_entry(): void {
        $this->resetAfterTest();
        \core\plugininfo\enrol::enable_plugin('gwpayments', 1);
        \core\plugininfo\enrol::enable_plugin('meta', 1);
        $plugin = enrol_get_plugin('gwpayments');
        $one = $this->create_course(['publish' => 1], ['fullname' => 'Derecho bancario',
            'customfield_slxdcatalogue_description_editor' => ['text' => '<p>Larga</p>', 'format' => FORMAT_HTML]]);
        $two = $this->create_course(['publish' => 1]);
        $itinerary = $this->create_course(['publish' => 1], ['fullname' => 'Experto en banca']);
        foreach ([[$one, '100'], [$two, '120'], [$itinerary, '150']] as [$course, $cost]) {
            $plugin->add_instance($course, ['cost' => $cost, 'currency' => 'EUR', 'customint1' => 0, 'customint2' => 1,
                'status' => ENROL_INSTANCE_ENABLED]);
        }
        foreach ([$one, $two] as $course) {
            enrol_get_plugin('meta')->add_instance($course, ['customint1' => $itinerary->id]);
        }
        $teacher = $this->getDataGenerator()->create_user(['firstname' => 'Ana', 'lastname' => 'Pérez']);
        $this->getDataGenerator()->enrol_user($teacher->id, $one->id, 'editingteacher');
        catalogue::purge_caches();

        $result = \core_external\external_api::clean_returnvalue(get_entry::execute_returns(), get_entry::execute($one->id));
        $this->assertSame('derecho-bancario', $result['slug']);
        $this->assertStringContainsString('Larga', $result['description']);
        $this->assertSame(100.0, $result['priceamount']);
        $this->assertSame('EUR', $result['currency']);
        $this->assertTrue($result['coupons']);
        $this->assertSame('buy', $result['cta']['action']);
        $this->assertSame(['Ana Pérez'], array_column($result['instructors'], 'fullname'));
        $this->assertSame([], $result['children']);

        $result = \core_external\external_api::clean_returnvalue(
            get_entry::execute_returns(),
            get_entry::execute(0, 'experto-en-banca')
        );
        $this->assertSame((int) $itinerary->id, $result['id']);
        $this->assertSame(catalogue::TYPE_ITINERARY, $result['type']);
        $this->assertEqualsCanonicalizing([(int) $one->id, (int) $two->id], array_column($result['children'], 'id'));
        $this->assertSame(\local_slxdcatalogue\local\price::format(70, 'EUR'), $result['saving']);
    }

    public function test_web_service_get_entry_not_found(): void {
        $this->resetAfterTest();
        $course = $this->create_course();
        $this->expectException(\moodle_exception::class);
        get_entry::execute($course->id);
    }

    public function test_web_service_get_areas(): void {
        $this->resetAfterTest();
        $civil = $this->getDataGenerator()->create_category(['name' => 'Civil']);
        $family = $this->getDataGenerator()->create_category(['name' => 'Familia', 'parent' => $civil->id]);
        $this->getDataGenerator()->create_category(['name' => 'Vacía']);
        $this->create_course(['publish' => 1], ['category' => $family->id]);
        $this->create_course(['publish' => 1], ['category' => $civil->id]);

        $result = \core_external\external_api::clean_returnvalue(get_areas::execute_returns(), get_areas::execute());
        $areas = array_column($result['areas'], null, 'slug');
        $this->assertEqualsCanonicalizing(['civil', 'familia'], array_keys($areas));
        $this->assertSame(2, $areas['civil']['count']);
        $this->assertSame(1, $areas['familia']['count']);
        $this->assertSame((int) $civil->id, $areas['familia']['parentid']);
        $this->assertSame(catalogue::get_area_url('civil')->out(false), $areas['civil']['url']);

        set_config('enableareas', 0, 'local_slxdcatalogue');
        $result = \core_external\external_api::clean_returnvalue(get_areas::execute_returns(), get_areas::execute());
        $this->assertSame('', $result['areas'][0]['url']);
    }

    public function test_profile_fields_are_created_hidden(): void {
        global $DB;
        $this->resetAfterTest();
        $this->assertSame([], profile_fields::create_missing());
        foreach (profile_fields::get_status() as $key => $info) {
            $this->assertSame(fields::STATUS_OK, $info['status'], $key);
            $field = $DB->get_record('user_info_field', ['shortname' => $info['shortname']]);
            $this->assertEquals(PROFILE_VISIBLE_NONE, $field->visible);
            $this->assertEquals(0, $field->signup);
        }
    }

    public function test_instructors(): void {
        global $CFG;
        require_once($CFG->dirroot . '/user/profile/lib.php');
        $this->resetAfterTest();
        $course = $this->create_course(['publish' => 1]);
        $hidden = $this->create_course(['publish' => 1, 'hideinstructors' => 1]);
        $teacher = $this->getDataGenerator()->create_user(['firstname' => 'Ana', 'lastname' => 'Pérez']);
        $assistant = $this->getDataGenerator()->create_user(['firstname' => 'Luis', 'lastname' => 'Gil']);
        $manager = $this->getDataGenerator()->create_user(['firstname' => 'Eva', 'lastname' => 'Ruiz']);
        profile_save_custom_fields($teacher->id, [
            profile_fields::shortname('position') => 'Abogada',
            profile_fields::shortname('linkedin') => 'https://www.linkedin.com/in/ana',
        ]);
        foreach ([$course, $hidden] as $c) {
            $this->getDataGenerator()->enrol_user($teacher->id, $c->id, 'editingteacher');
            $this->getDataGenerator()->enrol_user($assistant->id, $c->id, 'teacher');
            $this->getDataGenerator()->enrol_user($manager->id, $c->id, 'manager');
        }
        catalogue::purge_caches();

        $names = fn(entry $entry) => array_values(array_map(fn(array $i) => $i['fullname'], $entry->instructors));
        $this->assertEqualsCanonicalizing(['Ana Pérez', 'Luis Gil'], $names(catalogue::get_entry($course->id)));
        $this->assertSame([], catalogue::get_entry($hidden->id)->instructors);

        $ana = array_values(array_filter(
            catalogue::get_entry($course->id)->instructors,
            fn(array $i) => (int) $i['id'] === (int) $teacher->id
        ))[0];
        $this->assertSame('Abogada', $ana['position']);
        $this->assertSame('https://www.linkedin.com/in/ana', $ana['linkedin']);
        $this->assertSame('', $ana['bio']);

        $data = output\template_data::entry_page(catalogue::get_entry($course->id));
        $this->assertTrue($data['hasinstructors']);
        $this->assertFalse(output\template_data::entry_page(catalogue::get_entry($hidden->id))['hasinstructors']);

        // Only the chosen roles are instructors.
        $roles = get_all_roles();
        $ids = array_column(array_map(fn($r) => (array) $r, $roles), 'id', 'shortname');
        set_config('instructorroles', $ids['manager'], 'local_slxdcatalogue');
        catalogue::purge_caches();
        $this->assertSame(['Eva Ruiz'], $names(catalogue::get_entry($course->id)));
    }
}
