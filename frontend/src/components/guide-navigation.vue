<script setup lang="ts">
import { reactive, watch } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { guideGroupIds, guideGroups, guidesInGroup, type GuideGroup } from '../guides/catalog'
import { t } from '../i18n'

defineEmits<{ navigate: [] }>()
const route = useRoute()
const expanded = reactive<Record<GuideGroup, boolean>>({ gettingStarted: true, infrastructure: false })
watch(() => route.path, () => {
  const group = route.meta.guideGroup
  if (group) expanded[group] = true
}, { immediate: true })
</script>

<template>
  <div v-for="id in guideGroupIds" :key="id" class="guide-navigation">
    <div class="guide-nav-row">
      <RouterLink class="sidebar-link guide-group-link" :to="guideGroups[id].path" @click="expanded[id] = true; $emit('navigate')">
        {{ t(guideGroups[id].title) }}
      </RouterLink>
      <button
        class="sidebar-link guide-disclosure"
        type="button"
        :aria-label="`${t(expanded[id] ? 'collapseSection' : 'expandSection')} – ${t(guideGroups[id].title)}`"
        :aria-expanded="expanded[id]"
        :aria-controls="`guide-nav-${id}`"
        @click="expanded[id] = !expanded[id]"
      >
        <svg viewBox="0 0 16 16" aria-hidden="true" focusable="false">
          <path d="m6 3 5 5-5 5" fill="none" stroke="currentColor" stroke-width="1.5" />
        </svg>
      </button>
    </div>
    <ul v-show="expanded[id]" :id="`guide-nav-${id}`" class="guide-nav-list">
      <li v-for="item in guidesInGroup(id)" :key="item.path">
        <RouterLink class="sidebar-link" :to="item.path" @click="$emit('navigate')">{{ t(item.title) }}</RouterLink>
        <ul v-if="item.children.length" class="guide-nav-list">
          <li v-for="child in item.children" :key="child.path">
            <RouterLink class="sidebar-link" :to="child.path" @click="$emit('navigate')">{{ t(child.title) }}</RouterLink>
          </li>
        </ul>
      </li>
    </ul>
  </div>
</template>
