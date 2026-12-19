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

namespace OCA\Sendent\Listener;

use OCA\Sendent\Service\TeamsAddinService;
use OCP\AppFramework\Http\EmptyContentSecurityPolicy;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\IRequest;
use OCP\Security\CSP\AddContentSecurityPolicyEvent;

/**
 * Lets the MS Teams add-in show Nextcloud's document editor pages in an iframe.
 *
 * Does nothing until an administrator configures the URL of the add-in, and only
 * ever applies to the token-protected editor pages: every other Nextcloud page
 * keeps its default protection against being framed by other sites.
 *
 * @template-implements IEventListener<Event>
 */
class AllowTeamsFramingListener implements IEventListener {
	/**
	 * Page of every editor that registers through Nextcloud's directEditing API.
	 * Nextcloud Office (Collabora) does so since Nextcloud 34.
	 */
	private const EDITOR_PATH = '/apps/files/directEditing/';

	/** @var TeamsAddinService */
	private $teamsAddinService;

	/** @var IRequest */
	private $request;

	public function __construct(TeamsAddinService $teamsAddinService, IRequest $request) {
		$this->teamsAddinService = $teamsAddinService;
		$this->request = $request;
	}

	public function handle(Event $event): void {
		if (!($event instanceof AddContentSecurityPolicyEvent)
			|| !str_starts_with((string)$this->request->getPathInfo(), self::EDITOR_PATH)) {
			return;
		}

		$addinOrigin = $this->teamsAddinService->getOrigin();
		if ($addinOrigin === null) {
			return;
		}

		$policy = new EmptyContentSecurityPolicy();
		foreach ([$addinOrigin, ...TeamsAddinService::TEAMS_HOSTS] as $host) {
			$policy->addAllowedFrameAncestorDomain($host);
		}
		$event->addPolicy($policy);
	}
}
