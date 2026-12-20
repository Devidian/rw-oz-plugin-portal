<script setup lang="ts">
import { ref, watch } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { t } from '../i18n'

const props = defineProps<{ id: string, label: string, to: string, initiallyOpen?: boolean }>()
defineEmits<{ navigate: [] }>()
const route = useRoute()
const expanded = ref(Boolean(props.initiallyOpen))
watch(() => route.path, path => {
  if (path === props.to || path.startsWith(props.to + '/')) expanded.value = true
}, { immediate: true })
</script>

<template>
  <div class="guide-navigation">
    <div class="guide-nav-row">
      <RouterLink class="sidebar-link guide-group-link" :to="to" @click="expanded = true; $emit('navigate')">
        {{ label }}
      </RouterLink>
      <button
        class="sidebar-link guide-disclosure"
        type="button"
        :aria-label="`${t(expanded ? 'collapseSection' : 'expandSection')} – ${label}`"
        :aria-expanded="expanded"
        :aria-controls="id"
        @click="expanded = !expanded"
      >
        <svg viewBox="0 0 16 16" aria-hidden="true" focusable="false">
          <path d="m6 3 5 5-5 5" fill="none" stroke="currentColor" stroke-width="1.5" />
        </svg>
      </button>
    </div>
    <ul v-show="expanded" :id="id" class="guide-nav-list">
      <slot />
    </ul>
  </div>
</template>
