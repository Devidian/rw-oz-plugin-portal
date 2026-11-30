<script setup lang="ts">
import { RouterLink } from 'vue-router'
import { t } from '../i18n'
</script>

<template>
  <div class="page">
    <p class="eyebrow">404</p>
    <h1>{{ t('pageMissing') }}</h1>
    <p class="intro">{{ t('pageUnavailable') }}</p>
    <RouterLink class="back-link" to="/">{{ t('backHome') }}</RouterLink>
  </div>
</template>
