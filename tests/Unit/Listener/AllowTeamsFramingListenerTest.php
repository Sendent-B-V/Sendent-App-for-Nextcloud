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

namespace OCA\Sendent\Tests\Unit\Listener;

use OCA\Sendent\Constants;
use OCA\Sendent\Listener\AllowTeamsFramingListener;
use OCA\Sendent\Service\TeamsAddinService;
use OCP\AppFramework\Http\EmptyContentSecurityPolicy;
use OCP\AppFramework\Services\IAppConfig;
use OCP\EventDispatcher\Event;
use OCP\IRequest;
use OCP\Security\CSP\AddContentSecurityPolicyEvent;
use PHPUnit\Framework\TestCase;

class AllowTeamsFramingListenerTest extends TestCase {
	private const EDITOR_PATH = '/apps/files/directEditing/token';

	/** Returns the policy the listener adds, or null when it adds none. */
	private function handle(string $configuredUrl, string $path): ?string {
		$appConfig = $this->createMock(IAppConfig::class);
		$appConfig->method('getAppValueString')
			->with(Constants::CONFIG_TEAMS_ADDIN_URL, '')
			->willReturn($configuredUrl);
		$request = $this->createMock(IRequest::class);
		$request->method('getPathInfo')->willReturn($path);

		$added = null;
		$event = $this->createMock(AddContentSecurityPolicyEvent::class);
		$event->method('addPolicy')
			->willReturnCallback(function (EmptyContentSecurityPolicy $policy) use (&$added): void {
				$added = $policy->buildPolicy();
			});

		(new AllowTeamsFramingListener(new TeamsAddinService($appConfig), $request))->handle($event);

		return $added;
	}

	public function testAllowsAddinAndTeamsOnEditorPages(): void {
		$this->assertStringContainsString(
			'frame-ancestors https://addin.example.com https://teams.microsoft.com'
			. ' https://*.teams.microsoft.com https://*.cloud.microsoft',
			(string)$this->handle('https://addin.example.com', self::EDITOR_PATH)
		);
	}

	/** @dataProvider otherPaths */
	public function testLeavesOtherPagesAlone(string $path): void {
		$this->assertNull($this->handle('https://addin.example.com', $path));
	}

	public static function otherPaths(): array {
		return [
			'files' => ['/apps/files/'],
			'login' => ['/login'],
			'admin settings' => ['/settings/admin/sendent'],
			'editor path not at the start' => ['/s/apps/files/directEditing/token'],
			'empty' => [''],
		];
	}

	/** @dataProvider origins */
	public function testReducesUrlToOrigin(string $url, string $origin): void {
		$this->assertStringContainsString(
			"frame-ancestors $origin https://teams.microsoft.com",
			(string)$this->handle($url, self::EDITOR_PATH)
		);
	}

	public static function origins(): array {
		return [
			'trailing slash' => ['https://addin.example.com/', 'https://addin.example.com'],
			'path' => ['https://addin.example.com/index.html', 'https://addin.example.com'],
			'port' => ['https://addin.example.com:8443', 'https://addin.example.com:8443'],
			'case and whitespace' => [' https://Addin.Example.com ', 'https://addin.example.com'],
		];
	}

	/** @dataProvider unusableUrls */
	public function testIgnoresUnusableUrls(string $url): void {
		$this->assertNull($this->handle($url, self::EDITOR_PATH));
	}

	public static function unusableUrls(): array {
		return [
			'not configured' => [''],
			'no scheme' => ['addin.example.com'],
			'http' => ['http://addin.example.com'],
			'wildcard' => ['https://*'],
			'extra directive' => ['https://addin.example.com; script-src *'],
			'extra directive after path' => ['https://addin.example.com/;script-src'],
			'extra host' => ['https://addin.example.com https://evil.example'],
			'credentials' => ['https://addin.example.com@evil.example'],
			'header injection' => ["https://addin.example.com\r\nX-Test: 1"],
		];
	}

	public function testIgnoresOtherEvents(): void {
		$request = $this->createMock(IRequest::class);
		$request->expects($this->never())->method('getPathInfo');

		(new AllowTeamsFramingListener(new TeamsAddinService($this->createMock(IAppConfig::class)), $request))->handle(new Event());
	}
}
