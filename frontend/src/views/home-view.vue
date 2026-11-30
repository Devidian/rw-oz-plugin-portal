<script setup lang="ts">
import { computed, ref } from 'vue'
import { RouterLink } from 'vue-router'
import InputText from 'primevue/inputtext'
import Button from 'primevue/button'
import type { ProjectSummary } from '../interfaces/project'

const props = defineProps<{ projects: ProjectSummary[], loading: boolean, failed: boolean }>()
defineEmits<{ retry: [] }>()
const search = ref('')
const filteredProjects = computed(() => {
  const query = search.value.trim().toLocaleLowerCase('de')
  return props.projects.filter((project) =>
    `${project.displayName} ${project.summary ?? ''}`.toLocaleLowerCase('de').includes(query),
  )
})
</script>

<template>
  <div class="page">
    <p class="eyebrow">Rising World</p>
    <h1>OZ Plugin Portal</h1>
    <p class="intro">Entdecke Plugins und ihre Dokumentation für deinen Rising-World-Server.</p>
    <section class="catalog" aria-labelledby="catalog-heading">
      <div class="section-heading">
        <div><h2 id="catalog-heading">Projekte</h2><p>Alle verfügbaren Plugins im Überblick.</p></div>
        <label class="search-label">
          <span class="sr-only">Projekte suchen</span>
          <InputText v-model="search" placeholder="Projekte suchen" type="search" />
        </label>
      </div>
      <p v-if="loading" class="state" role="status">Projekte werden geladen …</p>
      <div v-else-if="failed" class="state" role="alert">
        <p>Die Projektliste ist derzeit nicht verfügbar.</p>
        <Button label="Erneut versuchen" outlined @click="$emit('retry')" />
      </div>
      <p v-else-if="projects.length === 0" class="state">Noch keine Projekte verfügbar.</p>
      <p v-else-if="filteredProjects.length === 0" class="state">Keine Projekte für diese Suche gefunden.</p>
      <div v-else class="project-grid">
        <RouterLink v-for="project in filteredProjects" :key="project.slug" class="project-card" :to="{ name: 'project', params: { slug: project.slug } }">
          <span class="card-top"><strong>{{ project.displayName }}</strong><span v-if="project.example" class="example">Beispiel</span></span>
          <span>{{ project.summary || 'Keine Beschreibung verfügbar.' }}</span>
          <span class="card-action">Projekt öffnen <span aria-hidden="true">→</span></span>
        </RouterLink>
      </div>
    </section>
  </div>
</template>
