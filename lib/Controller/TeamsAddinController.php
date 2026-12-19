<?php

/**
 * @copyright Copyright (c) 2026 Sendent B.V.
 *
 * @author Sendent B.V. <info@sendent.com>
 *
 * @license GNU AGPL version 3 or any later version
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program. If not, see <http://www.gnu.org/licenses/>.
 */

namespace OCA\Sendent\Controller;

use OCA\Sendent\Service\TeamsAddinService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;

class TeamsAddinController extends Controller {
	/** @var TeamsAddinService */
	private $teamsAddinService;

	public function __construct($appName, IRequest $request, TeamsAddinService $teamsAddinService) {
		parent::__construct($appName, $request);
		$this->teamsAddinService = $teamsAddinService;
	}

	/**
	 * Admin-only: saves the URL of the MS Teams add-in. An empty URL clears it.
	 */
	public function update(string $url): JSONResponse {
		try {
			return new JSONResponse(['url' => $this->teamsAddinService->setUrl($url)]);
		} catch (\InvalidArgumentException $e) {
			return new JSONResponse(['error' => 'url'], Http::STATUS_BAD_REQUEST);
		}
	}
}
