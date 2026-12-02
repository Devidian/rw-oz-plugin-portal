<script setup lang="ts">
import { computed, ref } from 'vue'
import { RouterLink } from 'vue-router'
import InputText from 'primevue/inputtext'
import Button from 'primevue/button'
import { locale, projectSummary, t } from '../i18n'
import type { ProjectSummary } from '../interfaces/project'

const props = defineProps<{ projects: ProjectSummary[], loading: boolean, failed: boolean }>()
defineEmits<{ retry: [] }>()
const search = ref('')
const filteredProjects = computed(() => {
  const searchLocale = locale()
  const query = search.value.trim().toLocaleLowerCase(searchLocale)
  return props.projects.filter((project) =>
    `${project.displayName} ${projectSummary(project) ?? ''}`.toLocaleLowerCase(searchLocale).includes(query),
  )
})
</script>

<template>
  <div class="page">
    <header class="overview-hero">
      <img class="hero-banner" src="/portal-banner.webp" width="1800" height="600" alt="">
      <div class="hero-copy">
        <p class="eyebrow">Rising World</p>
        <h1>OZ Plugin Portal</h1>
        <p class="intro">{{ t('intro') }}</p>
      </div>
    </header>
    <section class="catalog" aria-labelledby="catalog-heading">
      <div class="section-heading">
        <div><h2 id="catalog-heading">{{ t('projects') }}</h2><p>{{ t('catalogIntro') }}</p></div>
        <label class="search-label">
          <span class="sr-only">{{ t('search') }}</span>
          <InputText v-model="search" :placeholder="t('search')" type="search" />
        </label>
      </div>
      <p v-if="loading" class="state" role="status">{{ t('loadingProjects') }}</p>
      <div v-else-if="failed" class="state" role="alert">
        <p>{{ t('listFailed') }}</p>
        <Button :label="t('retry')" outlined @click="$emit('retry')" />
      </div>
      <p v-else-if="projects.length === 0" class="state">{{ t('noProjects') }}</p>
      <p v-else-if="filteredProjects.length === 0" class="state">{{ t('noResults') }}</p>
      <div v-else class="project-grid">
        <RouterLink v-for="project in filteredProjects" :key="project.slug" class="project-card" :to="{ name: 'project', params: { slug: project.slug } }">
          <span class="card-top"><strong>{{ project.displayName }}</strong><span v-if="project.example" class="example">{{ t('example') }}</span></span>
          <span>{{ projectSummary(project) || t('noSummary') }}</span>
          <span class="card-action">{{ t('openProject') }} <span aria-hidden="true">→</span></span>
        </RouterLink>
      </div>
    </section>
  </div>
</template>
