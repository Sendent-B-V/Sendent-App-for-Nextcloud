<!--
  - @copyright Copyright (c) 2026 Sendent B.V.
  -
  - @author Sendent B.V. <info@sendent.com>
  -
  - @license AGPL-3.0-or-later
  -
  - This program is free software: you can redistribute it and/or modify
  - it under the terms of the GNU Affero General Public License as
  - published by the Free Software Foundation, either version 3 of the
  - License, or (at your option) any later version.
  -
  - This program is distributed in the hope that it will be useful,
  - but WITHOUT ANY WARRANTY; without even the implied warranty of
  - MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
  - GNU Affero General Public License for more details.
  -
  - You should have received a copy of the GNU Affero General Public License
  - along with this program. If not, see <http://www.gnu.org/licenses/>.
  -->
<template>
	<SettingsSection :title="t('sendent', 'Edit documents in Teams')"
		:description="t('sendent', 'Lets users edit documents inside a Teams tab. This setting applies to the whole server, not to a single group.')"
		:definitions="[]"
		:labels="{}">
		<div class="teams-addin-url">
			<div class="teams-addin-url__header">
				<label for="sendent-teams-addin-url">{{ label }}</label>
				<SettingHelp :definition="help" :label="label" />
				<SaveIndicator :saving="store.saving" :saved="store.saved" />
			</div>
			<div class="teams-addin-url__input">
				<input id="sendent-teams-addin-url"
					v-model="localUrl"
					type="url"
					placeholder="https://teams-addin.example.com"
					:aria-invalid="store.error === 'invalid'"
					:aria-describedby="errorMessage ? 'sendent-teams-addin-url-error' : undefined"
					@change="save">
				<p v-if="errorMessage"
					id="sendent-teams-addin-url-error"
					class="teams-addin-url__error"
					role="alert">
					{{ errorMessage }}
				</p>
			</div>
		</div>
		<div v-if="store.collaboraConfig" class="teams-addin-url__collabora">
			<p>{{ t('sendent', 'Collabora Online also has to allow Teams. On the Collabora server, replace the content_security_policy element in the net section of coolwsd.xml with this line, then restart Collabora:') }}</p>
			<pre>{{ store.collaboraConfig }}</pre>
		</div>
	</SettingsSection>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import { translate as t } from '@nextcloud/l10n'
import SettingsSection from '../settings/SettingsSection.vue'
import SettingHelp from '../settings/SettingHelp.vue'
import SaveIndicator from '../settings/SaveIndicator.vue'
import { useTeamsAddinStore } from '../../stores/teamsAddin'

const store = useTeamsAddinStore()
const localUrl = ref(store.url)

const label = t('sendent', 'Teams add-in URL')
const help = {
	description: t('sendent', 'Address where your Nextcloud for MS Teams add-in is hosted. Nextcloud then allows the add-in and Microsoft Teams to show its document editors. Leave empty to turn this off. Collabora Online documents can be edited in Teams from Nextcloud 34.'),
	format: t('sendent', 'An https address, for example https://teams-addin.example.com'),
}

const errorMessage = computed(() => {
	if (store.error === 'invalid') {
		return t('sendent', 'Not saved. Enter an https address, for example https://teams-addin.example.com')
	}
	return store.error === 'failed' ? t('sendent', 'Could not save the Teams add-in URL.') : ''
})

/** Save, and show the URL the way the server stored it */
async function save() {
	await store.save(localUrl.value)
	if (!store.error) {
		localUrl.value = store.url
	}
}
</script>

<style scoped>
.teams-addin-url {
	display: flex;
	align-items: baseline;
	gap: 12px;
	margin-bottom: 12px;
}

.teams-addin-url__header {
	display: flex;
	align-items: center;
	gap: 2px;
	min-width: 250px;
	flex-shrink: 0;
	font-weight: 500;
	font-size: 14px;
}

.teams-addin-url__input {
	flex: 0 0 400px;
	min-width: 0;
}

.teams-addin-url__input input {
	width: 100%;
}

.teams-addin-url__collabora {
	max-width: 720px;
	padding: 8px 12px;
	border-left: 4px solid var(--color-warning);
	border-radius: var(--border-radius);
	background-color: var(--color-background-hover);
}

.teams-addin-url__collabora pre {
	margin: 8px 0 0;
	white-space: pre-wrap;
	overflow-wrap: anywhere;
	user-select: all;
}

.teams-addin-url__error {
	margin: 4px 0 0;
	color: var(--color-error-text);
}
</style>
