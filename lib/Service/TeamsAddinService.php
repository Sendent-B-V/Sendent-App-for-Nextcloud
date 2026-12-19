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

namespace OCA\Sendent\Service;

use OCA\Sendent\Constants;
use OCP\AppFramework\Services\IAppConfig;

/**
 * The server-wide URL of the MS Teams add-in, which is allowed to show the
 * document editors (see AllowTeamsFramingListener).
 */
class TeamsAddinService {
	/**
	 * Browsers check every parent frame, so the hosts of Teams itself are needed
	 * in addition to the add-in.
	 *
	 * @see https://learn.microsoft.com/en-us/microsoftteams/platform/tabs/how-to/tab-requirements
	 */
	public const TEAMS_HOSTS = [
		'https://teams.microsoft.com',
		'https://*.teams.microsoft.com',
		'https://*.cloud.microsoft',
	];

	/** @var IAppConfig */
	private $appConfig;

	public function __construct(IAppConfig $appConfig) {
		$this->appConfig = $appConfig;
	}

	/** The origin of the configured URL, or null when there is no usable URL. */
	public function getOrigin(): ?string {
		return $this->toOrigin($this->appConfig->getAppValueString(Constants::CONFIG_TEAMS_ADDIN_URL, ''));
	}

	/**
	 * Saves the origin of the given URL. An empty URL clears the setting.
	 *
	 * @return string the saved value
	 * @throws \InvalidArgumentException when it is not an https URL
	 */
	public function setUrl(string $url): string {
		$origin = trim($url) === '' ? '' : $this->toOrigin($url);
		if ($origin === null) {
			throw new \InvalidArgumentException('Not an https URL');
		}
		$this->appConfig->setAppValueString(Constants::CONFIG_TEAMS_ADDIN_URL, $origin);

		return $origin;
	}

	/**
	 * The origin ends up in a response header, so anything that is not a plain
	 * https URL is rejected.
	 */
	private function toOrigin(string $url): ?string {
		if (!preg_match('#^(https://[a-z0-9.-]+(?::\d+)?)(?:/[^\s;,]*)?$#iD', trim($url), $matches)) {
			return null;
		}

		return strtolower($matches[1]);
	}
}
