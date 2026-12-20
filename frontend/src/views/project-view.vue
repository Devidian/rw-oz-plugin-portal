<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import Button from 'primevue/button'
import HistoryList from '../components/history-list.vue'
import { guides, relatedGuides, type GuideId } from '../guides/catalog'
import { locale, projectSummary, t } from '../i18n'
import { ApiError, getDocument, getProject } from '../services/api'
import { renderMarkdown, repositoryPath, safeExternalUrl, safeProjectUrl } from '../services/markdown'
import type { ApiResponse, DocumentType, Project, ProjectDocument, ProjectSummary } from '../interfaces/project'

const props = defineProps<{ slug: string, section?: string, projects?: ProjectSummary[] }>()
const catalogProject = computed(() => props.projects?.find((item) => item.slug === props.slug))
const projectGuides = computed(() => {
  const ids = new Set<GuideId>(relatedGuides[props.slug] ?? [])
  if (props.section === 'installation') {
    ids.add('plugin-installation')
    ids.add('plugin-updates')
  }
  return [...ids].map(id => guides[id])
})
const project = ref<Project | null>(null)
const visibleProject = computed<Project | null>(() => project.value ?? (catalogProject.value ? {
  ...catalogProject.value,
  repositoryUrl: null,
  status: null,
  category: null,
  compatibility: null,
  dependencies: null,
  latestStableRelease: null,
} : null))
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
}[props.section ?? ''] ?? t('overview')))
const html = computed(() => document.value?.data.markdown
  ? renderMarkdown(document.value.data.markdown, document.value.data, project.value?.repositoryUrl ?? null)
  : '')
const sourceUrl = computed(() => safeExternalUrl(document.value?.data.sourceUrl))
const repositoryUrl = computed(() => {
  const path = repositoryPath(project.value?.repositoryUrl ?? null)
  return path && `https://github.com/${path}`
})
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
    <RouterLink class="back-link" to="/">{{ t('allProjects') }}</RouterLink>
    <p v-if="loading && !visibleProject" class="state" role="status">{{ t('loadingProject') }}</p>
    <div v-else-if="missing" class="state"><h1>{{ t('projectMissing') }}</h1><p>{{ t('projectNotInCatalog') }}</p></div>
    <div v-else-if="failed && !visibleProject" class="state" role="alert"><h1>{{ t('projectUnavailable') }}</h1><p>{{ t('projectFailed') }}</p><Button :label="t('retry')" outlined @click="loadProject" /></div>
    <section v-else-if="visibleProject">
      <p v-if="loading" class="state" role="status">{{ t('loadingProject') }}</p>
      <p class="eyebrow">{{ t('project') }} <span v-if="visibleProject.example">· {{ t('example') }}</span></p>
      <h1>{{ visibleProject.displayName }}</h1>
      <div v-if="repositoryUrl" class="repository-actions">
        <a :href="repositoryUrl" target="_blank" rel="noopener noreferrer">{{ t('githubRepo') }} ↗</a>
        <a v-if="project?.hasIssues === true" :href="`${repositoryUrl}/issues`" target="_blank" rel="noopener noreferrer">GitHub Issues ↗</a>
        <a v-if="project?.hasDiscussions === true" :href="`${repositoryUrl}/discussions`" target="_blank" rel="noopener noreferrer">GitHub Discussions ↗</a>
      </div>
      <p class="intro">{{ projectSummary(catalogProject) || projectSummary(visibleProject) || t('noSummary') }}</p>
      <nav v-if="projectGuides.length" class="project-guides" :aria-label="t('relatedGuides')">
        <ul>
          <li v-for="guide in projectGuides" :key="guide.path">
            <RouterLink :to="guide.path">{{ t(guide.title) }}</RouterLink>
          </li>
        </ul>
      </nav>
      <div v-if="failed" class="state" role="alert">
        <p>{{ t('projectFailed') }}</p>
        <Button :label="t('retry')" outlined @click="loadProject" />
      </div>
      <p v-if="projectStale" class="document-note" role="status">{{ t('projectInfo') }} · {{ t('cached') }}<span v-if="projectUpdatedAt"> · {{ t('retrieved') }} {{ new Date(projectUpdatedAt).toLocaleString(locale()) }}</span></p>
      <div v-if="section === 'installation'" class="detail-panel">
        <h2>{{ t('installSteps') }}</h2>
        <ol><li>{{ t('install1') }}</li><li>{{ t('install2') }}</li><li>{{ t('install3') }}</li><li>{{ t('install4') }}</li></ol>
        <RouterLink :to="{ name: 'project', params: { slug, section: 'readme' } }">{{ t('installReadme') }}</RouterLink>
      </div>
      <div class="detail-panel">
        <h2>{{ title }}</h2>
        <template v-if="currentType">
          <p v-if="documentLoading" role="status">{{ t('loadingDocument') }}</p>
          <div v-else-if="documentFailed" role="alert">
            <p>{{ t('documentFailed') }}</p>
            <Button :label="t('retry')" outlined @click="loadDocument" />
          </div>
          <template v-else-if="document?.data.state === 'missing'">
            <p>{{ t(currentType === 'installation' ? 'installGuideMissing' : 'documentMissing') }}</p>
            <p v-if="document.stale" class="document-note" role="status">{{ t('cached') }}<span v-if="document.updatedAt"> · {{ t('retrieved') }} {{ new Date(document.updatedAt).toLocaleString(locale()) }}</span></p>
          </template>
          <template v-else-if="document?.data.state === 'available'">
            <p v-if="document.data.sourceType === 'readme' && currentType === 'overview'" class="document-note">{{ t('readmeFallback') }}</p>
            <!-- html is generated by renderMarkdown and sanitized before insertion. -->
            <!-- eslint-disable-next-line vue/no-v-html -->
            <div class="markdown" v-html="html"></div>
            <p class="document-note">
              <a v-if="sourceUrl" :href="sourceUrl" target="_blank" rel="noopener noreferrer">{{ t('githubSource') }}</a>
              <span v-if="document.updatedAt"> · {{ t('retrieved') }} {{ new Date(document.updatedAt).toLocaleString(locale()) }}</span>
              <span v-if="document.stale"> · {{ t('cached') }}</span>
            </p>
          </template>
        </template>
        <HistoryList v-else :slug="slug" :repository-url="visibleProject.repositoryUrl" :kind="section === 'patchnotes' ? 'patchnotes' : 'releases'" />
      </div>
      <div v-if="section === 'installation'" class="detail-panel"><h2>{{ t('downloads') }}</h2><HistoryList :slug="slug" :repository-url="visibleProject.repositoryUrl" kind="installation" /></div>
      <div v-if="project && (!section || section === 'installation')" class="detail-panel">
        <h2>{{ t('projectInfo') }}</h2>
        <dl class="metadata">
          <div><dt>Status</dt><dd>{{ visibleProject.status || t('unspecified') }}</dd></div>
          <div><dt>{{ t('category') }}</dt><dd>{{ visibleProject.category || t('unspecified') }}</dd></div>
          <div><dt>{{ t('stableRelease') }}</dt><dd><a v-if="releaseUrl && visibleProject.latestStableRelease" :href="releaseUrl" target="_blank" rel="noopener noreferrer">{{ visibleProject.latestStableRelease.tag }}</a><span v-else>{{ t('unspecified') }}</span></dd></div>
          <div><dt>{{ t('game') }}</dt><dd>{{ visibleProject.compatibility?.game || t('unspecified') }}</dd></div>
          <div><dt>{{ t('gameVersions') }}</dt><dd>{{ visibleProject.compatibility?.gameVersions?.length ? visibleProject.compatibility.gameVersions.join(', ') : t('unspecified') }}</dd></div>
          <div><dt>{{ t('javaVersions') }}</dt><dd>{{ visibleProject.compatibility?.javaVersions?.length ? visibleProject.compatibility.javaVersions.join(', ') : t('unspecified') }}</dd></div>
        </dl>
        <h3>{{ t('dependencies') }}</h3>
        <p v-if="!visibleProject.dependencies">{{ t('unspecified') }}</p>
        <p v-else-if="visibleProject.dependencies.length === 0">{{ t('noDependencies') }}</p>
        <ul v-else>
          <li v-for="dependency in visibleProject.dependencies" :key="dependency.project">
            {{ dependency.project }} · {{ t(dependency.required ? 'required' : 'optional') }} · {{ dependency.versionConstraint || t('noVersion') }}<span v-if="!dependency.resolved"> · {{ t('outsideCatalog') }}</span>
          </li>
        </ul>
      </div>
    </section>
  </div>
</template>
