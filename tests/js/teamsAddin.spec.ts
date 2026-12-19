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
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'

const state = vi.hoisted(() => ({
	url: 'https://addin.example.com',
	teamsHosts: ['https://teams.microsoft.com'],
	usesCollabora: true,
}))

vi.mock('@nextcloud/initial-state', () => ({ loadState: () => state }))
vi.mock('@nextcloud/axios', () => ({
	isAxiosError: (e: { response?: unknown }) => e.response !== undefined,
}))
vi.mock('../../src/services/teamsAddinApi', () => ({ saveAddinUrl: vi.fn() }))

/* eslint-disable import/first */
import { saveAddinUrl } from '../../src/services/teamsAddinApi'
import { useTeamsAddinStore } from '../../src/stores/teamsAddin'
/* eslint-enable import/first */

const api = vi.mocked(saveAddinUrl)

describe('teams add-in store', () => {
	beforeEach(() => {
		setActivePinia(createPinia())
		api.mockReset()
		state.usesCollabora = true
	})

	it('keeps the URL as the server saved it', async () => {
		const store = useTeamsAddinStore()
		store.loadInitialState()
		expect(store.url).toBe('https://addin.example.com')

		api.mockResolvedValue('https://other.example.com')
		await store.save('https://other.example.com/index.html')

		expect(store.url).toBe('https://other.example.com')
		expect(store.error).toBeNull()
	})

	it('reports a rejected URL and keeps the saved one, until a save succeeds', async () => {
		const store = useTeamsAddinStore()
		store.loadInitialState()

		api.mockRejectedValue({ response: { status: 400 } })
		await store.save('nonsense')
		expect(store.error).toBe('invalid')
		expect(store.url).toBe('https://addin.example.com')

		api.mockResolvedValue('')
		await store.save('')
		expect(store.error).toBeNull()
		expect(store.url).toBe('')
	})

	it('offers the Collabora configuration only when it is needed', async () => {
		const store = useTeamsAddinStore()
		store.loadInitialState()
		expect(store.collaboraConfig).toBe('<content_security_policy>frame-ancestors https://addin.example.com https://teams.microsoft.com</content_security_policy>')

		api.mockResolvedValue('')
		await store.save('')
		expect(store.collaboraConfig).toBe('')

		state.usesCollabora = false
		store.loadInitialState()
		expect(store.collaboraConfig).toBe('')
	})

	it('tells other failures apart from a rejected URL', async () => {
		api.mockRejectedValue(new Error('network'))
		const store = useTeamsAddinStore()
		await store.save('https://addin.example.com')
		expect(store.error).toBe('failed')
		expect(store.saving).toBe(false)
	})
})
