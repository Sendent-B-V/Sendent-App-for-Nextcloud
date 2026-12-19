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

namespace OCA\Sendent\Tests\Unit\Controller;

use OCA\Sendent\Constants;
use OCA\Sendent\Controller\TeamsAddinController;
use OCA\Sendent\Service\TeamsAddinService;
use OCP\AppFramework\Http;
use OCP\AppFramework\Services\IAppConfig;
use OCP\IRequest;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class TeamsAddinControllerTest extends TestCase {
	/** @var IAppConfig&MockObject */
	private $appConfig;

	/** @var TeamsAddinController */
	private $controller;

	public function setUp(): void {
		$this->appConfig = $this->createMock(IAppConfig::class);
		$this->controller = new TeamsAddinController(
			'sendent',
			$this->createMock(IRequest::class),
			new TeamsAddinService($this->appConfig)
		);
	}

	/** @dataProvider accepted */
	public function testSavesOrigin(string $url, string $saved): void {
		$this->appConfig->expects($this->once())
			->method('setAppValueString')
			->with(Constants::CONFIG_TEAMS_ADDIN_URL, $saved);

		$response = $this->controller->update($url);

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame(['url' => $saved], $response->getData());
	}

	public static function accepted(): array {
		return [
			'origin' => ['https://addin.example.com', 'https://addin.example.com'],
			'full URL' => [' https://Addin.example.com:8443/index.html ', 'https://addin.example.com:8443'],
			'cleared' => [' ', ''],
		];
	}

	public function testRejectsInvalidUrlWithoutSaving(): void {
		$this->appConfig->expects($this->never())->method('setAppValueString');

		$response = $this->controller->update('http://addin.example.com');

		$this->assertSame(Http::STATUS_BAD_REQUEST, $response->getStatus());
		$this->assertSame(['error' => 'url'], $response->getData());
	}
}
