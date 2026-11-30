<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import Button from 'primevue/button'
import HistoryList from '../components/history-list.vue'
import { ApiError, getDocument, getProject } from '../services/api'
import { renderMarkdown, safeExternalUrl, safeProjectUrl } from '../services/markdown'
import type { ApiResponse, DocumentType, Project, ProjectDocument } from '../interfaces/project'

const props = defineProps<{ slug: string, section?: string }>()
const project = ref<Project | null>(null)
const projectStale = ref(false)
const projectUpdatedAt = ref<string | null>(null)
const loading = ref(true)
const missing = ref(false)
const failed = ref(false)
const document = ref<ApiResponse<ProjectDocument> | null>(null)
const documentLoading = ref(false)
const documentFailed = ref(false)
let projectRequest = 0
let documentRequest = 0

const currentType = computed<DocumentType | null>(() => {
  if (!props.section) return 'overview'
  if (props.section === 'installation' || props.section === 'readme') return props.section
  return null
})
const title = computed(() => ({
  installation: 'Installation',
  releases: 'Release Notes',
  patchnotes: 'Patch Notes',
  readme: 'README',
}[props.section ?? ''] ?? 'Übersicht'))
const html = computed(() => document.value?.data.markdown && project.value
  ? renderMarkdown(document.value.data.markdown, document.value.data, project.value.repositoryUrl ?? null)
  : '')
const sourceUrl = computed(() => safeExternalUrl(document.value?.data.sourceUrl))
const repositoryUrl = computed(() => safeExternalUrl(project.value?.repositoryUrl))
const releaseUrl = computed(() => project.value?.latestStableRelease
  ? safeProjectUrl(project.value.latestStableRelease.url, project.value.repositoryUrl, 'release')
  : null)

async function loadProject() {
  const current = ++projectRequest
  loading.value = true
  missing.value = false
  failed.value = false
  project.value = null
  projectStale.value = false
  projectUpdatedAt.value = null
  try {
    const result = await getProject(props.slug)
    if (current === projectRequest) {
      project.value = result.data
      projectStale.value = result.stale
      projectUpdatedAt.value = result.updatedAt
    }
  } catch (error) {
    if (current === projectRequest) {
      missing.value = error instanceof ApiError && error.status === 404
      failed.value = !missing.value
    }
  } finally {
    if (current === projectRequest) loading.value = false
  }
}

async function loadDocument() {
  const current = ++documentRequest
  const type = currentType.value
  document.value = null
  documentFailed.value = false
  if (!type) {
    documentLoading.value = false
    return
  }
  documentLoading.value = true
  try {
    const result = await getDocument(props.slug, type)
    if (current === documentRequest) document.value = result
  } catch {
    if (current === documentRequest) documentFailed.value = true
  } finally {
    if (current === documentRequest) documentLoading.value = false
  }
}

watch(() => props.slug, loadProject, { immediate: true })
watch([() => props.slug, currentType], loadDocument, { immediate: true })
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
      <p v-if="projectStale" class="document-note" role="status">Projektinformationen · Gespeicherter Stand<span v-if="projectUpdatedAt"> · Abgerufen {{ new Date(projectUpdatedAt).toLocaleString('de-DE') }}</span></p>
      <div class="detail-panel">
        <h2>{{ title }}</h2>
        <template v-if="currentType">
          <p v-if="documentLoading" role="status">Dokument wird geladen …</p>
          <div v-else-if="documentFailed" role="alert">
            <p>Das Dokument konnte nicht geladen werden.</p>
            <Button label="Erneut versuchen" outlined @click="loadDocument" />
          </div>
          <template v-else-if="document?.data.state === 'missing'">
            <p>Für diesen Bereich ist kein Dokument vorhanden.</p>
            <p v-if="document.stale" class="document-note" role="status">Gespeicherter Stand<span v-if="document.updatedAt"> · Abgerufen {{ new Date(document.updatedAt).toLocaleString('de-DE') }}</span></p>
          </template>
          <template v-else-if="document?.data.state === 'available'">
            <p v-if="document.data.sourceType === 'readme' && currentType === 'overview'" class="document-note">Die Übersicht zeigt das README des Projekts.</p>
            <!-- html is generated by renderMarkdown and sanitized before insertion. -->
            <!-- eslint-disable-next-line vue/no-v-html -->
            <div class="markdown" v-html="html"></div>
            <p class="document-note">
              <a v-if="sourceUrl" :href="sourceUrl" target="_blank" rel="noopener noreferrer">Quelldatei auf GitHub</a>
              <span v-if="document.updatedAt"> · Abgerufen {{ new Date(document.updatedAt).toLocaleString('de-DE') }}</span>
              <span v-if="document.stale"> · Gespeicherter Stand</span>
            </p>
          </template>
        </template>
        <HistoryList v-else :slug="slug" :repository-url="project.repositoryUrl" :kind="section === 'patchnotes' ? 'patchnotes' : 'releases'" />
      </div>
      <div v-if="section === 'installation'" class="detail-panel"><h2>Releases und Downloads</h2><HistoryList :slug="slug" :repository-url="project.repositoryUrl" kind="installation" /></div>
      <div v-if="!section || section === 'installation'" class="detail-panel">
        <h2>Projektinformationen</h2>
        <dl class="metadata">
          <div><dt>Repository</dt><dd><a v-if="repositoryUrl" :href="repositoryUrl" target="_blank" rel="noopener noreferrer">Auf GitHub öffnen</a><span v-else>Nicht angegeben</span></dd></div>
          <div><dt>Status</dt><dd>{{ project.status || 'Nicht angegeben' }}</dd></div>
          <div><dt>Kategorie</dt><dd>{{ project.category || 'Nicht angegeben' }}</dd></div>
          <div><dt>Stabiles Release</dt><dd><a v-if="releaseUrl && project.latestStableRelease" :href="releaseUrl" target="_blank" rel="noopener noreferrer">{{ project.latestStableRelease.tag }}</a><span v-else>Nicht angegeben</span></dd></div>
          <div><dt>Spiel</dt><dd>{{ project.compatibility?.game || 'Nicht angegeben' }}</dd></div>
          <div><dt>Spielversionen</dt><dd>{{ project.compatibility?.gameVersions?.length ? project.compatibility.gameVersions.join(', ') : 'Nicht angegeben' }}</dd></div>
          <div><dt>Java-Versionen</dt><dd>{{ project.compatibility?.javaVersions?.length ? project.compatibility.javaVersions.join(', ') : 'Nicht angegeben' }}</dd></div>
        </dl>
        <h3>Abhängigkeiten</h3>
        <p v-if="!project.dependencies">Nicht angegeben.</p>
        <p v-else-if="project.dependencies.length === 0">Keine angegeben.</p>
        <ul v-else>
          <li v-for="dependency in project.dependencies" :key="dependency.project">
            {{ dependency.project }} · {{ dependency.required ? 'Erforderlich' : 'Optional' }} · {{ dependency.versionConstraint || 'Version nicht angegeben' }}<span v-if="!dependency.resolved"> · Nicht im Katalog</span>
          </li>
        </ul>
      </div>
    </section>
  </div>
</template>
