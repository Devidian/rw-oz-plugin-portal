<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { RouterLink, RouterView } from 'vue-router'
import Menu from 'primevue/menu'
import Button from 'primevue/button'
import { getProjects } from './services/api'
import type { Project } from './interfaces/project'

const projects = ref<Project[]>([])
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

const menuItems = computed(() => projects.value.map((project) => ({
  label: project.example ? `${project.displayName} (Beispiel)` : project.displayName,
  route: { name: 'project', params: { slug: project.slug } },
})))

onMounted(loadProjects)
</script>

<template>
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
            <RouterLink v-slot="{ href, navigate, isActive }" :to="item.route" custom>
              <a :href="href" v-bind="itemProps.action" :class="{ 'project-link-active': isActive }" :aria-current="isActive ? 'page' : undefined" @click="navigationOpen = false; navigate($event)">{{ label }}</a>
            </RouterLink>
          </template>
        </Menu>
      </nav>
    </aside>
    <main id="main-content" class="main-content">
      <RouterView v-slot="{ Component }">
        <component :is="Component" :projects="projects" :loading="loading" :failed="failed" @retry="loadProjects" />
      </RouterView>
    </main>
  </div>
</template>
