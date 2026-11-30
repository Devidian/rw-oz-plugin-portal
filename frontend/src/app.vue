<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { RouterLink, RouterView, useRoute } from 'vue-router'
import Menu from 'primevue/menu'
import Button from 'primevue/button'
import ThemeSelect from './components/theme-select.vue'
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

const sections = [
  { label: 'Übersicht', section: undefined },
  { label: 'Installation', section: 'installation' },
  { label: 'Release Notes', section: 'releases' },
  { label: 'Patch Notes', section: 'patchnotes' },
  { label: 'README', section: 'readme' },
]

const menuItems = computed(() => projects.value.flatMap((project) => {
  const active = route.params.slug === project.slug
  const projectItem = {
    label: project.example ? `${project.displayName} (Beispiel)` : project.displayName,
    route: { name: 'project', params: { slug: project.slug } },
    active,
    child: false,
  }
  if (!active) return [projectItem]
  return [projectItem, ...sections.map(({ label, section }) => ({
    label,
    route: { name: 'project', params: { slug: project.slug, section } },
    active: (route.params.section || undefined) === section,
    child: true,
  }))]
}))

watch([route, projects], () => {
  const project = projects.value.find((item) => item.slug === route.params.slug)
  const section = sections.find((item) => item.section === route.params.section)
  const parts = [project?.displayName, project && section?.label, 'OZ Plugin Portal'].filter(Boolean)
  globalThis.document.title = parts.join(' · ')
}, { immediate: true })

onMounted(loadProjects)
</script>

<template>
  <a class="skip-link" href="#main-content">Zum Inhalt springen</a>
  <div class="app-shell">
    <header class="mobile-header">
      <RouterLink class="mobile-brand" to="/">OZ Plugin Portal</RouterLink>
      <Button :label="navigationOpen ? 'Menü schließen' : 'Menü öffnen'" severity="secondary" outlined :aria-expanded="navigationOpen" aria-controls="sidebar" @click="navigationOpen = !navigationOpen" />
    </header>
    <aside id="sidebar" class="sidebar" :class="{ 'sidebar-open': navigationOpen }">
      <RouterLink class="brand" to="/" @click="navigationOpen = false">
        <span class="brand-mark" aria-hidden="true">OZ</span>
        <span><strong>Plugin Portal</strong><small>Rising World</small></span>
      </RouterLink>
      <nav aria-label="Hauptnavigation">
        <RouterLink class="home-link" to="/" @click="navigationOpen = false">Übersicht</RouterLink>
        <h2 class="nav-heading">Projekte</h2>
        <p v-if="loading" class="nav-message" role="status">Projekte werden geladen …</p>
        <div v-else-if="failed" class="nav-message" role="alert">
          <p>Projekte konnten nicht geladen werden.</p>
          <Button label="Erneut versuchen" size="small" outlined @click="loadProjects" />
        </div>
        <p v-else-if="projects.length === 0" class="nav-message">Noch keine Projekte verfügbar.</p>
        <Menu v-else :model="menuItems" aria-label="Projekte" class="project-menu">
          <template #item="{ item, label, props: itemProps }">
            <RouterLink v-slot="{ href, navigate }" :to="item.route" custom>
              <a :href="href" v-bind="itemProps.action" :class="{ 'project-link-active': item.active && item.child, 'project-child': item.child, 'project-parent': item.active && !item.child }" :aria-current="item.active && item.child ? 'page' : undefined" @click="navigationOpen = false; navigate($event)">{{ label }}</a>
            </RouterLink>
          </template>
        </Menu>
      </nav>
      <ThemeSelect />
    </aside>
    <main id="main-content" class="main-content" tabindex="-1">
      <RouterView v-slot="{ Component }">
        <component :is="Component" :projects="projects" :loading="loading" :failed="failed" @retry="loadProjects" />
      </RouterView>
    </main>
  </div>
</template>
