/**
 * @copyright Copyright (c) 2026 Sendent B.V.
 *
 * @author Sendent B.V. <info@sendent.com>
 *
 * @license AGPL-3.0-or-later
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
import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { isAxiosError } from '@nextcloud/axios'
import { loadState } from '@nextcloud/initial-state'
import * as api from '../services/teamsAddinApi'

interface TeamsAddinState {
	url: string
	teamsHosts: string[]
	usesCollabora: boolean
}

export const useTeamsAddinStore = defineStore('teamsAddin', () => {
	/** Saved URL of the MS Teams add-in ('' = not configured) */
	const url = ref('')
	/** Hosts of Microsoft Teams, which have to be allowed together with the add-in */
	const teamsHosts = ref<string[]>([])
	/** Whether Nextcloud Office (Collabora) is enabled */
	const usesCollabora = ref(false)
	const saving = ref(false)
	const saved = ref(false)
	/** Why the last save failed: the server rejected the URL, or the request failed */
	const error = ref<'invalid' | 'failed' | null>(null)

	/**
	 * Line for the Collabora server configuration, which Nextcloud cannot change.
	 * Empty when there is nothing to configure.
	 */
	const collaboraConfig = computed(() => usesCollabora.value && url.value
		? `<content_security_policy>frame-ancestors ${[url.value, ...teamsHosts.value].join(' ')}</content_security_policy>`
		: '',
	)

	/** Load initial state from PHP */
	function loadInitialState() {
		try {
			const state = loadState('sendent', 'teamsAddin') as TeamsAddinState
			url.value = state.url
			teamsHosts.value = state.teamsHosts
			usesCollabora.value = state.usesCollabora
		} catch {
			// Not configured
		}
	}

	/**
	 * Save the add-in URL
	 * @param newUrl
	 */
	async function save(newUrl: string) {
		saving.value = true
		error.value = null
		try {
			url.value = await api.saveAddinUrl(newUrl)
			saved.value = true
			setTimeout(() => { saved.value = false }, 1500)
		} catch (e) {
			error.value = isAxiosError(e) && e.response?.status === 400 ? 'invalid' : 'failed'
		} finally {
			saving.value = false
		}
	}

	return { url, collaboraConfig, saving, saved, error, loadInitialState, save }
})
