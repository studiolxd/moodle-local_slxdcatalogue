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

namespace local_slxdcatalogue\route\shim;

use core\router\route;
use core\router\schema\parameters\path_parameter;
use local_slxdcatalogue\catalogue;
use local_slxdcatalogue\local\page;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Clean URLs of the catalogue with Moodle's router: /local/slxdcatalogue/course/<slug>, /itinerary/<slug> and
 * /area/<slug>. They give the same pages as course.php, itinerary.php and area.php.
 *
 * @package    local_slxdcatalogue
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class catalogue_controller {
    use \core\router\route_controller;

    /**
     * Page of a course.
     *
     * @param ServerRequestInterface $request
     * @param ResponseInterface $response
     * @param string $slug
     * @return ResponseInterface
     */
    #[route(
        path: '/course/{slug}',
        method: ['GET'],
        pathtypes: [new path_parameter(name: 'slug', type: \core\param::ALPHANUMEXT)],
    )]
    public function course(ServerRequestInterface $request, ResponseInterface $response, string $slug): ResponseInterface {
        return $this->respond($response, page::entry(catalogue::TYPE_COURSE, $slug));
    }

    /**
     * Page of an itinerary.
     *
     * @param ServerRequestInterface $request
     * @param ResponseInterface $response
     * @param string $slug
     * @return ResponseInterface
     */
    #[route(
        path: '/itinerary/{slug}',
        method: ['GET'],
        pathtypes: [new path_parameter(name: 'slug', type: \core\param::ALPHANUMEXT)],
    )]
    public function itinerary(ServerRequestInterface $request, ResponseInterface $response, string $slug): ResponseInterface {
        return $this->respond($response, page::entry(catalogue::TYPE_ITINERARY, $slug));
    }

    /**
     * Page of an area.
     *
     * @param ServerRequestInterface $request
     * @param ResponseInterface $response
     * @param string $slug
     * @return ResponseInterface
     */
    #[route(
        path: '/area/{slug}',
        method: ['GET'],
        pathtypes: [new path_parameter(name: 'slug', type: \core\param::ALPHANUMEXT)],
    )]
    public function area(ServerRequestInterface $request, ResponseInterface $response, string $slug): ResponseInterface {
        return $this->respond($response, page::area($slug, (int) ($request->getQueryParams()['page'] ?? 0)));
    }

    /**
     * Turns a page result into the response.
     *
     * @param ResponseInterface $response
     * @param array $result See {@see page}.
     * @return ResponseInterface
     */
    private function respond(ResponseInterface $response, array $result): ResponseInterface {
        if ($result['status'] === 301) {
            return $response->withStatus(301)->withHeader('Location', $result['location']);
        }
        $response->getBody()->write($result['html']);
        return $response->withStatus($result['status']);
    }
}
