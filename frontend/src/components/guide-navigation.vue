<script setup lang="ts">
import { RouterLink } from 'vue-router'
import NavigationGroup from './navigation-group.vue'
import { guideGroupIds, guideGroups, guidesInGroup } from '../guides/catalog'
import { t } from '../i18n'

defineEmits<{ navigate: [] }>()
</script>

<template>
  <NavigationGroup
    v-for="id in guideGroupIds" :id="`guide-nav-${id}`" :key="id"
    :label="t(guideGroups[id].title)" :to="guideGroups[id].path"
    :initially-open="id === 'gettingStarted'" @navigate="$emit('navigate')"
  >
    <li v-for="item in guidesInGroup(id)" :key="item.path">
      <RouterLink class="sidebar-link" :to="item.path" @click="$emit('navigate')">{{ t(item.title) }}</RouterLink>
      <ul v-if="item.children.length" class="guide-nav-list">
        <li v-for="child in item.children" :key="child.path">
          <RouterLink class="sidebar-link" :to="child.path" @click="$emit('navigate')">{{ t(child.title) }}</RouterLink>
        </li>
      </ul>
    </li>
  </NavigationGroup>
</template>
