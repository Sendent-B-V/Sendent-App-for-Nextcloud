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
	<div class="teams-settings-tab">
		<SettingsSection :title="t('sendent', 'Teams')"
			:description="t('sendent', 'Where files shared from Microsoft Teams are stored and how users can open them.')"
			:definitions="definitions"
			:labels="labels" />
		<TeamsAddinUrl v-if="settingsStore.currentGroupId === ''" />
		<GuestAccountSettings client="teams" />
	</div>
</template>

<script setup lang="ts">
import { translate as t } from '@nextcloud/l10n'
import SettingsSection from '../settings/SettingsSection.vue'
import GuestAccountSettings from '../outlook/GuestAccountSettings.vue'
import TeamsAddinUrl from './TeamsAddinUrl.vue'
import { getSettingsForSection } from '../../common/settingsRegistry'
import { useSettingsStore } from '../../stores/settings'

const settingsStore = useSettingsStore()
const definitions = getSettingsForSection('Teams')

const labels: Record<string, string> = {
	teams_pathuploadfiles: t('sendent', 'Path for uploaded files'),
	teams_openfilemode: t('sendent', 'Open files locally via'),
}
</script>
