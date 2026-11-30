<script setup lang="ts">
import { useTheme } from '../composables/use-theme'

const { preference } = useTheme()
</script>

<template>
  <label class="theme-control">
    <span>Darstellung</span>
    <select v-model="preference">
      <option value="system">System</option>
      <option value="light">Hell</option>
      <option value="dark">Dunkel</option>
    </select>
  </label>
</template>
