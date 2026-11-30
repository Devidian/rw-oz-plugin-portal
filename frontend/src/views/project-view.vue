<script setup lang="ts">
import { ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import Button from 'primevue/button'
import { ApiError, getProject } from '../services/api'
import type { Project } from '../interfaces/project'

const props = defineProps<{ slug: string }>()
const project = ref<Project | null>(null)
const loading = ref(true)
const missing = ref(false)
const failed = ref(false)
let requestNumber = 0

async function loadProject() {
  const current = ++requestNumber
  loading.value = true
  missing.value = false
  failed.value = false
  project.value = null
  try {
    const result = await getProject(props.slug)
    if (current === requestNumber) project.value = result
  } catch (error) {
    if (current === requestNumber) {
      missing.value = error instanceof ApiError && error.status === 404
      failed.value = !missing.value
    }
  } finally {
    if (current === requestNumber) loading.value = false
  }
}

watch(() => props.slug, loadProject, { immediate: true })
</script>

<template>
  <div class="page">
    <RouterLink class="back-link" to="/">← Alle Projekte</RouterLink>
    <p v-if="loading" class="state" role="status">Projekt wird geladen …</p>
    <div v-else-if="missing" class="state"><h1>Projekt nicht gefunden</h1><p>Dieses Projekt ist nicht im Katalog vorhanden.</p></div>
    <div v-else-if="failed" class="state" role="alert"><h1>Projekt nicht verfügbar</h1><p>Die Projektdaten konnten nicht geladen werden.</p><Button label="Erneut versuchen" outlined @click="loadProject" /></div>
    <section v-else-if="project">
      <p class="eyebrow">Projekt <span v-if="project.example">· Beispiel</span></p>
      <h1>{{ project.displayName }}</h1>
      <p class="intro">{{ project.summary || 'Keine Beschreibung verfügbar.' }}</p>
      <div class="detail-panel"><h2>Übersicht</h2><p>Weitere Informationen und Dokumentation werden ergänzt.</p></div>
    </section>
  </div>
</template>
