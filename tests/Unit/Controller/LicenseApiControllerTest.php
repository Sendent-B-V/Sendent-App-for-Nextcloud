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

use OCA\Sendent\Controller\LicenseApiController;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use PHPUnit\Framework\TestCase;

/**
 * The license status contains the license key and email address.
 *
 * Clients (Outlook, Thunderbird) read the license of the calling user, so
 * show() and showInternal() stay open to normal users: they only look at the
 * caller's own groups. The ...ForNCGroup endpoints take any group name from
 * the request, so only administrators may call them.
 */
class LicenseApiControllerTest extends TestCase {
	public static function adminOnlyMethods(): array {
		return [
			'licensestatusForNCGroup' => ['showForNCGroup'],
			'licensestatusForNCGroupinternal' => ['showForNCGroupInternal'],
			'licensereport' => ['report'],
			'license POST' => ['create'],
			'license DELETE' => ['delete'],
		];
	}

	public static function userMethods(): array {
		return [
			'licensestatus' => ['show'],
			'licensestatusinternal' => ['showInternal'],
		];
	}

	/**
	 * @dataProvider adminOnlyMethods
	 */
	public function testAdminEndpointsAreAdminOnly(string $method): void {
		$reflection = new \ReflectionMethod(LicenseApiController::class, $method);
		$this->assertSame([], $reflection->getAttributes(NoAdminRequired::class));
		$this->assertSame([], $reflection->getAttributes(PublicPage::class));
	}

	/**
	 * @dataProvider userMethods
	 */
	public function testOwnLicenseEndpointsStayOpenToUsers(string $method): void {
		$reflection = new \ReflectionMethod(LicenseApiController::class, $method);
		$this->assertCount(1, $reflection->getAttributes(NoAdminRequired::class));
		$this->assertSame([], $reflection->getAttributes(PublicPage::class));
	}
}
