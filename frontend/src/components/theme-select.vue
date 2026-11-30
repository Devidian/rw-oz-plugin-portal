<script setup lang="ts">
import { useTheme } from '../composables/use-theme'
import { t } from '../i18n'

const { preference } = useTheme()
const next = { system: 'light', light: 'dark', dark: 'system' } as const
const icons = { system: '◐', light: '☀', dark: '☾' } as const
const labels = { system: 'themeSystem', light: 'themeLight', dark: 'themeDark' } as const
</script>

<template>
  <button class="display-button" type="button" :aria-label="t(labels[preference])" :title="t(labels[preference])" @click="preference = next[preference]">
    <span aria-hidden="true">{{ icons[preference] }}</span>
  </button>
</template>
