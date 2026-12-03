<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { RouterLink, RouterView, useRoute } from 'vue-router'
import Menu from 'primevue/menu'
import Button from 'primevue/button'
import ThemeSelect from './components/theme-select.vue'
import GuideNavigation from './components/guide-navigation.vue'
import { language, t, toggleLanguage } from './i18n'
import { getProjects } from './services/api'
import type { ProjectSummary } from './interfaces/project'

const route = useRoute()
const projects = ref<ProjectSummary[]>([])
const loading = ref(true)
const failed = ref(false)
const navigationOpen = ref(false)

async function loadProjects() {
  loading.value = true
  failed.value = false
  try {
    projects.value = await getProjects()
  } catch {
    failed.value = true
  } finally {
    loading.value = false
  }
}

const sections = computed(() => [
  { label: t('overview'), section: undefined },
  { label: 'Installation', section: 'installation' },
  { label: 'Release Notes', section: 'releases' },
  { label: 'Patch Notes', section: 'patchnotes' },
  { label: 'README', section: 'readme' },
])

const menuItems = computed(() => projects.value.flatMap((project) => {
  const active = route.params.slug === project.slug
  const projectItem = {
    label: project.example ? `${project.displayName} (${t('example')})` : project.displayName,
    route: { name: 'project', params: { slug: project.slug } },
    active,
    child: false,
  }
  if (!active) return [projectItem]
  return [projectItem, ...sections.value.map(({ label, section }) => ({
    label,
    route: { name: 'project', params: { slug: project.slug, section } },
    active: (route.params.section || undefined) === section,
    child: true,
  }))]
}))

watch([route, projects, language], () => {
  const title = route.meta.title ?? (route.name === 'imprint' || route.name === 'privacy' ? route.name : undefined)
  const project = projects.value.find((item) => item.slug === route.params.slug)
  const section = sections.value.find((item) => item.section === route.params.section)
  const parts = [title && t(title), project?.displayName, project && section?.label, 'OZ Plugin Portal'].filter(Boolean)
  globalThis.document.title = parts.join(' · ')
}, { immediate: true })

onMounted(loadProjects)
</script>

<template>
  <a class="skip-link" href="#main-content">{{ t('skip') }}</a>
  <div class="app-shell">
    <header class="mobile-header">
      <RouterLink class="mobile-brand" to="/">OZ Plugin Portal</RouterLink>
      <Button :label="t(navigationOpen ? 'closeMenu' : 'openMenu')" severity="secondary" outlined :aria-expanded="navigationOpen" aria-controls="sidebar" @click="navigationOpen = !navigationOpen" />
    </header>
    <aside id="sidebar" class="sidebar" :class="{ 'sidebar-open': navigationOpen }">
      <RouterLink class="brand" to="/" @click="navigationOpen = false">
        <img class="brand-mark" :src="'/portal-logo.webp'" alt="">
        <span><strong>Plugin Portal</strong><small>Rising World</small></span>
      </RouterLink>
      <div class="display-controls">
        <ThemeSelect />
        <button class="display-button language-button" type="button" :lang="language === 'de' ? 'en' : 'de'" :aria-label="t('switchLanguage')" :title="t('switchLanguage')" @click="toggleLanguage">
          <span aria-hidden="true">{{ language === 'de' ? '🇬🇧' : '🇩🇪' }}</span><span aria-hidden="true">{{ language === 'de' ? 'EN' : 'DE' }}</span>
        </button>
      </div>
      <nav :aria-label="t('navigation')">
        <RouterLink class="sidebar-link home-link" to="/" @click="navigationOpen = false">{{ t('overview') }}</RouterLink>
        <GuideNavigation @navigate="navigationOpen = false" />
        <h2 class="nav-heading">{{ t('projects') }}</h2>
        <p v-if="loading" class="nav-message" role="status">{{ t('loadingProjects') }}</p>
        <div v-else-if="failed" class="nav-message" role="alert">
          <p>{{ t('projectsFailed') }}</p>
          <Button :label="t('retry')" size="small" outlined @click="loadProjects" />
        </div>
        <p v-else-if="projects.length === 0" class="nav-message">{{ t('noProjects') }}</p>
        <Menu v-else :model="menuItems" :aria-label="t('projects')" class="project-menu">
          <template #item="{ item, label, props: itemProps }">
            <RouterLink v-slot="{ href, navigate }" :to="item.route" custom>
              <a :href="href" v-bind="itemProps.action" class="sidebar-link" :class="{ 'project-child': item.child, 'project-parent': item.active && !item.child }" :aria-current="item.active && item.child ? 'page' : undefined" @click="navigationOpen = false; navigate($event)">{{ label }}</a>
            </RouterLink>
          </template>
        </Menu>
      </nav>
    </aside>
    <div class="content-column">
      <main id="main-content" class="main-content" tabindex="-1">
        <RouterView v-slot="{ Component }">
          <component :is="Component" :projects="projects" :loading="loading" :failed="failed" @retry="loadProjects" />
        </RouterView>
      </main>
      <footer class="legal-footer">
        <nav :aria-label="t('legalNavigation')">
          <RouterLink :to="{ name: 'imprint' }">{{ t('imprint') }}</RouterLink>
          <RouterLink :to="{ name: 'privacy' }">{{ t('privacy') }}</RouterLink>
        </nav>
      </footer>
    </div>
  </div>
</template>
