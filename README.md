# Catalogue (local_slxdcatalogue)

Public catalogue of courses and itineraries for Moodle 5.0 to 5.3: a listing with filters, a page for each course, itinerary
and area, clean URLs, prices and a purchase button from fee enrolments, instructors, and data for search engines.

The catalogue reads ordinary Moodle data: course custom fields, course categories (the areas), course meta links (the
itineraries) and enrolment methods (the price). It works with any theme, and themes can override its templates.

## Installation

1. Copy the plugin to `local/slxdcatalogue` and run the upgrade.
2. The installation creates the catalogue course fields in the course custom field category "Catalogue". Every field is
   visible to nobody in course listings; only the catalogue shows them.
3. Review *Site administration > Plugins > Local plugins > Catalogue > Settings*.
4. Edit a course, tick **Publish in the catalogue** and save: the course gets its page.

## Course fields

| Field | Short name | Type | Use |
|---|---|---|---|
| Publish in the catalogue | `slxdcatalogue_publish` | checkbox | Only published courses are in the catalogue, even if they are hidden from students. |
| Catalogue URL | `slxdcatalogue_slug` | text, unique | Last part of the URL. Empty: made from the course name when it is published. |
| Subtitle | `slxdcatalogue_subtitle` | text | |
| Description | `slxdcatalogue_description` | text area | Long description. The course summary is the short one, for cards. |
| Objectives | `slxdcatalogue_objectives` | text area | |
| Programme | `slxdcatalogue_content` | text area | |
| Duration in hours | `slxdcatalogue_hours` | number | Itineraries without their own add up their courses. |
| Coming soon | `slxdcatalogue_comingsoon` | checkbox | |
| Featured | `slxdcatalogue_featured` | checkbox | For the API (for example a home page block). |
| Order in the catalogue | `slxdcatalogue_sortorder` | number | Lower first; empty after the numbered ones, in course order. |
| Title / Description for search engines | `slxdcatalogue_seotitle`, `slxdcatalogue_seodescription` | text | |
| Main button / Button URL | `slxdcatalogue_ctamode`, `slxdcatalogue_ctaurl` | select, text | Per course change of the main button. |
| Hide instructors | `slxdcatalogue_hideinstructors` | checkbox | The course page does not show its instructors. |

*Catalogue > Catalogue fields* shows their status, creates missing fields, and imports the data of other course fields into
them (only into courses where the catalogue field is empty; the other field is not changed). A text duration such as
"25 hours" is imported as the number 25. Fields are kept when the plugin is uninstalled.

## Instructors

The instructors of a course are its users with the roles chosen in the settings (by default teacher and non-editing
teacher; managers or any other role can be added). The plugin creates three user profile fields for them, in the profile
field category "Catalogue": `slxdcatalogue_position`, `slxdcatalogue_bio` and `slxdcatalogue_linkedin`. Only
administrators see them, when they edit a user. The settings can use other profile fields, or the profile description
for the biography, and the status page imports data from other profile fields. What an instructor does not have is not
shown. "Show instructors" turns them off in the whole catalogue, and the course field "Hide instructors" in one course.

## Areas and itineraries

- **Areas** are the course categories under the root category of the settings (all of them by default). Their URL slug is
  the category ID number when it is a valid slug, otherwise it is made from the name.
- **Itineraries** are courses whose users are enrolled in other courses through course meta links: each course of the
  itinerary has a meta link enrolment pointing to the itinerary course. Selling the itinerary course enrols the buyer in
  all of them.

The listing and the area pages show 12 courses per page by default (setting *Courses per page*; 0 shows all of them on
one page), with links to the other pages at the bottom. A page after the last one is not found.

The filters of the listing apply as soon as they change: the results are replaced without leaving the page, the focus
stays on the filter, the address follows the filters (Back and Forward work) and screen readers hear the new number of
results. Without JavaScript the form keeps its Filter button.

Above the filters, a search (`?q=`): it finds the entries with every word in the name, the subtitle, the area, the
summary or the description, without case nor accents, and sorts them by relevance: what the card shows (the name, then
the subtitle and the area) weighs more than the summary and the description. It applies in the same way, on a pause
while typing.

## Price and main button

The price is the cheapest open paid enrolment of the course: `enrol_fee`, or `enrol_gwpayments` ("Payments with discounts", with discount coupons); a self enrolment shows "Free". With coupons enabled, **Buy** leads to the enrolment page, where the coupon is entered before paying. The main button,
by default:

- a user enrolled in the course: **Go to the course**;
- a course marked as coming soon: **Coming soon**, or **Request information** if set so;
- a fee enrolment: **Buy** (the Moodle payment window for logged in users, the enrolment page for visitors);
- a self enrolment: **Enrol**;
- otherwise **Request information** when its URL is set (a form of another plugin), or no button.

The site setting and the course field "Main button" can change it to request information, an external link or no button.

A course marked as coming soon cannot be enrolled in nor bought either, while the setting **Close the enrolment of coming soon courses** is on (by default): its enrolment page (`/enrol/index.php`) and the pages that start a payment (scripts ending in `pay.php`) go to its page in the catalogue, and the web service calls of Moodle payments for it (the list of gateways, PayPal's order) fail. Its enrolment methods are not changed: unmarking the course opens it again. The pages a gateway returns to after paying stay open, so a payment begun earlier is still delivered.

## URLs

| Page | Script | Moodle router | With prefixes (example) |
|---|---|---|---|
| Catalogue | `/local/slxdcatalogue/index.php` | same | `/courses/` |
| Course | `course.php?slug=<slug>` | `/local/slxdcatalogue/course/<slug>` | `/courses/<slug>` |
| Itinerary | `itinerary.php?slug=<slug>` | `/local/slxdcatalogue/itinerary/<slug>` | `/itineraries/<slug>` |
| Area | `area.php?slug=<slug>` | `/local/slxdcatalogue/area/<slug>` | `/areas/<slug>` |

The router URLs are used when Moodle's router is configured (`$CFG->routerconfigured`). `course.php?id=<course id>` always
redirects to the page of the course, so old links keep working, and so do old slugs.

### Prefixes

The URL settings take a prefix such as `/courses/`. **Set it only after the web server rewrites it**, or the links will
break. The rewrite is internal: the address does not change and the scripts read the slug.

Apache (in the virtual host, before Moodle's `FallbackResource`):

```apache
RewriteEngine On
RewriteRule ^/courses/?$ /local/slxdcatalogue/index.php [L,QSA]
RewriteRule ^/courses/([a-z0-9-]+)/?$ /local/slxdcatalogue/course.php?slug=$1 [L,QSA]
RewriteRule ^/itineraries/([a-z0-9-]+)/?$ /local/slxdcatalogue/itinerary.php?slug=$1 [L,QSA]
RewriteRule ^/areas/([a-z0-9-]+)/?$ /local/slxdcatalogue/area.php?slug=$1 [L,QSA]
```

nginx:

```nginx
rewrite ^/courses/?$ /local/slxdcatalogue/index.php last;
rewrite ^/courses/([a-z0-9-]+)/?$ /local/slxdcatalogue/course.php?slug=$1 last;
rewrite ^/itineraries/([a-z0-9-]+)/?$ /local/slxdcatalogue/itinerary.php?slug=$1 last;
rewrite ^/areas/([a-z0-9-]+)/?$ /local/slxdcatalogue/area.php?slug=$1 last;
```

If Moodle is in a subdirectory, add it to both sides.

## Home page

- **Catalogue as the home page** sends visitors without a session from the site home page to the catalogue.
- **Replace Moodle's course pages** sends the list of categories (`/course/index.php`) to the catalogue or to the
  category's area, a course's information (`/course/info.php`) to its page and the course search (`/course/search.php`)
  to the catalogue's search, with a permanent redirection. Those with the capability
  `local/slxdcatalogue:viewcoursepages` (managers and course creators) keep Moodle's pages.
- Users can choose the catalogue as their default home page (*Default home page for users*, or their preferences).
- Themes can show the catalogue anywhere with the API.

## Search engines

Each page has a description, Open Graph and Twitter tags and JSON-LD data (`Course` with its provider, duration and offer;
`ItemList` for listings). Moodle prints the canonical link: each page of a listing is its own canonical address
(`?page=1` is the second page), and a filtered listing points to the whole catalogue. `/local/slxdcatalogue/sitemap.php` is a sitemap of the
catalogue for `robots.txt` or Search Console. With *Force users to log in* the catalogue is not public.

## API

```php
use local_slxdcatalogue\catalogue;

$entries = catalogue::get_entries(['featured' => true, 'limit' => 3]); // Filters: categoryid, type, featured, comingsoon, ids, search, limit.
$entry = catalogue::get_entry_by_slug('my-course');
$url = catalogue::get_url($entry);
$card = \local_slxdcatalogue\output\template_data::card($entry); // Context of the local_slxdcatalogue/card template.
```

Web services, available without login (unless the site forces users to log in) and from JavaScript:

| Function | Returns |
|---|---|
| `local_slxdcatalogue_get_entries` | Published entries, with the filters `categoryid`, `type`, `featured` and `limit`. |
| `local_slxdcatalogue_get_entry` | One entry by `id` or `slug`, with everything its page shows: description, objectives, programme, price, coupons, saving of an itinerary, main button for the current user, instructors and the courses of an itinerary. |
| `local_slxdcatalogue_get_areas` | Areas with their parent, depth, description, number of entries and URL. |
The catalogue is cached and rebuilt when courses, categories, enrolment methods, instructors or fields change.

## Templates

Every page visitors see is a Mustache template, so a theme can change all of it by overriding them in
`templates/local_slxdcatalogue/`:

| Template | Content |
|---|---|
| `catalogue` | Listing: heading, filters, results and links to the other pages. |
| `filters`, `filters_form` | Search and area and type filters of the listing. |
| `area` | Area page: description, subareas, results and links to the other pages. |
| `course`, `itinerary` | Course and itinerary pages, made of `entry_header` and `entry_sections` (and `card` for the courses of an itinerary). |
| `entry_header` | Name, subtitle, facts, price, main button (with the data attributes of Moodle's payment window) and image. |
| `entry_sections` | Summary, description, objectives, programme and instructors. |
| `card` | A course or itinerary in a list. |
| `notfound` | Page of something that is not in the catalogue. |

The templates use Bootstrap classes only; `styles.css` just sets the image ratios. The page layout comes from the theme
(setting "Page layout"). The head tags for search engines are not HTML of the page and are not templates.

For the filters to apply without the button, an override of `catalogue` must keep the container with the class
`local-slxdcatalogue-catalogue`, the form with `role="search"` as a child of it (or inside a child of it), the results after
it, and the heading with the number of results with the id `local-slxdcatalogue-results`. Otherwise the form works with
its button, as without JavaScript.

## License

GNU GPL v3 or later. © 2026 Studio LXD.
