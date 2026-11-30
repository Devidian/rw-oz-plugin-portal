<script setup lang="ts">
import { RouterLink } from 'vue-router'
</script>

<template>
  <div class="page">
    <p class="eyebrow">404</p>
    <h1>Seite nicht gefunden</h1>
    <p class="intro">Die angeforderte Seite ist nicht verfügbar.</p>
    <RouterLink class="back-link" to="/">Zur Übersicht</RouterLink>
  </div>
</template>
