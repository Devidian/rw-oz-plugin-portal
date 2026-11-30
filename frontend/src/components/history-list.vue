<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import Button from 'primevue/button'
import { ApiError, getHistory } from '../services/api'
import { renderMarkdown, safeProjectUrl } from '../services/markdown'
import type { Page, PatchGroup, ProjectDocument, Release } from '../interfaces/project'

const props = defineProps<{ slug: string, repositoryUrl: string | null, kind: 'installation' | 'releases' | 'patchnotes' }>()
const items = ref<(Release | PatchGroup)[]>([])
const page = ref(0)
const snapshot = ref<string>()
const hasMore = ref(false)
const loading = ref(false)
const error = ref(false)
const expired = ref(false)
const stale = ref(false)
const updatedAt = ref<string | null>(null)
const historyTruncated = ref(false)
let requestNumber = 0

const releases = computed(() => items.value as Release[])
const groups = computed(() => items.value as PatchGroup[])
const resource = computed(() => props.kind === 'patchnotes' ? 'patchnotes' : 'releases')

async function load(reset = false, restarted = false) {
  const current = ++requestNumber
  if (reset) {
    items.value = []
    page.value = 0
    snapshot.value = undefined
    hasMore.value = false
    historyTruncated.value = false
    expired.value = false
  }
  loading.value = true
  error.value = false
  try {
    const result = await getHistory<Release | PatchGroup>(resource.value, props.slug, page.value + 1, snapshot.value)
    if (current !== requestNumber) return
    const data: Page<Release | PatchGroup> = result.data
    items.value.push(...data.items)
    page.value = data.pagination.page
    snapshot.value = data.pagination.snapshot
    hasMore.value = data.pagination.hasMore
    historyTruncated.value ||= data.historyTruncated === true
    stale.value = result.stale
    updatedAt.value = result.updatedAt
    expired.value = restarted
  } catch (reason) {
    if (current !== requestNumber) return
    if (reason instanceof ApiError && reason.status === 409 && !reset) {
      await load(true, true)
      return
    }
    error.value = true
  } finally {
    if (current === requestNumber) loading.value = false
  }
}

function safeUrl(url: string, kind: 'release' | 'asset' | 'commit') {
  return safeProjectUrl(url, props.repositoryUrl, kind)
}

function bodyHtml(body: string) {
  const source: ProjectDocument = {
    requestedType: 'readme', sourceType: null, state: 'available', markdown: body,
    sourceUrl: null, sourcePath: null, ref: null,
  }
  return renderMarkdown(body, source, props.repositoryUrl)
}

function date(value: string) {
  const parsed = new Date(value)
  return Number.isNaN(parsed.getTime()) ? value : parsed.toLocaleDateString('de-DE')
}

watch([() => props.slug, resource], () => load(true), { immediate: true })
</script>

<template>
  <div class="history">
    <p v-if="expired" role="status">Die Ergebnisliste wurde aktualisiert und beginnt wieder auf Seite 1.</p>
    <p v-if="loading && !items.length" role="status">Daten werden geladen …</p>
    <div v-if="error" role="alert">
      <p>Die Daten konnten nicht geladen werden. Bitte später erneut versuchen.</p>
      <Button label="Erneut versuchen" outlined @click="load(page === 0)" />
    </div>
    <template v-if="!error || items.length">
      <p v-if="!loading && !error && !items.length">Keine veröffentlichten {{ kind === 'patchnotes' ? 'Patch Notes' : 'Releases' }} vorhanden.</p>
      <template v-if="kind !== 'patchnotes'">
        <article v-for="release in releases" :key="release.id" class="history-entry">
          <h3><a v-if="safeUrl(release.url, 'release')" :href="safeUrl(release.url, 'release')!" target="_blank" rel="noopener noreferrer">{{ release.name || release.tag }}</a><span v-else>{{ release.name || release.tag }}</span></h3>
          <p class="document-note"><span v-if="release.name && release.name !== release.tag">{{ release.tag }} · </span>{{ date(release.publishedAt) }}<span v-if="release.prerelease"> · Vorabversion</span></p>
          <template v-if="kind === 'releases'">
            <!-- bodyHtml applies the same parser and sanitizer as repository documents. -->
            <!-- eslint-disable-next-line vue/no-v-html -->
            <div v-if="release.bodyMarkdown" class="markdown" v-html="bodyHtml(release.bodyMarkdown)"></div>
            <p v-else>Keine Release Notes angegeben.</p>
          </template>
          <template v-if="kind === 'installation'">
            <ul v-if="release.assets.length">
              <li v-for="asset in release.assets" :key="asset.url">
                <a v-if="safeUrl(asset.url, 'asset')" :href="safeUrl(asset.url, 'asset')!" target="_blank" rel="noopener noreferrer">{{ asset.name }}</a>
                <span v-else>{{ asset.name }} · Download-Link nicht verfügbar</span>
              </li>
            </ul>
            <p v-else>Keine Download-Dateien veröffentlicht.</p>
          </template>
        </article>
      </template>
      <template v-else>
        <article v-for="(group, index) in groups" :key="group.release.tag + '-' + index" class="history-entry">
          <h3><a v-if="safeUrl(group.release.url, 'release')" :href="safeUrl(group.release.url, 'release')!" target="_blank" rel="noopener noreferrer">{{ group.release.tag }}</a><span v-else>{{ group.release.tag }}</span></h3>
          <p class="document-note">{{ date(group.release.publishedAt) }}<span v-if="group.previousTag"> · seit {{ group.previousTag }}</span></p>
          <p v-if="group.continuedFromPrevious">Fortsetzung der vorherigen Seite.</p>
          <p v-if="group.boundaryState === 'unavailable'">Die Release-Grenze konnte nicht ermittelt werden.</p>
          <p v-else-if="group.boundaryState === 'truncated'">Die Commit-Liste ist unvollständig.</p>
          <p v-else-if="!group.commits.length">Keine Commits für diese Release-Grenze.</p>
          <ul v-if="group.commits.length">
            <li v-for="commit in group.commits" :key="commit.sha">
              <a v-if="safeUrl(commit.url, 'commit')" :href="safeUrl(commit.url, 'commit')!" target="_blank" rel="noopener noreferrer">{{ commit.shortSha }}</a><span v-else>{{ commit.shortSha }}</span>
              · {{ commit.title }} · {{ date(commit.date) }}
            </li>
          </ul>
          <p v-if="group.continuesOnNext">Fortsetzung auf der nächsten Seite.</p>
        </article>
      </template>
      <p v-if="historyTruncated">Die verfügbare Historie ist unvollständig.</p>
      <p v-if="stale" class="document-note">Gespeicherter Stand<span v-if="updatedAt"> · Abgerufen {{ date(updatedAt) }}</span></p>
      <Button v-if="hasMore" label="Mehr laden" outlined :loading="loading" :disabled="loading" @click="load()" />
    </template>
  </div>
</template>
