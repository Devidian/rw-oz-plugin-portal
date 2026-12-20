<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import { guideGroups, guides, guidesInGroup, type GuideGroup, type GuideId } from '../guides/catalog'
import { language, t } from '../i18n'
import { renderGuideMarkdown } from '../services/markdown'

defineOptions({ inheritAttrs: false })
const props = defineProps<{ guide?: GuideId, group?: GuideGroup }>()
const markdown = import.meta.glob<string>('../guides/*.md', { query: '?raw', import: 'default', eager: true })
const entry = computed(() => props.guide ? guides[props.guide] : null)
const group = computed(() => entry.value?.group ?? props.group ?? 'gettingStarted')
const groupInfo = computed(() => guideGroups[group.value])
const content = computed(() => {
  if (!props.guide) return ''
  const source = markdown[`../guides/${props.guide}.${language.value}.md`]
  return source ? renderGuideMarkdown(source, props.guide === 'ecosystem-apis') : ''
})
</script>

<template>
  <article class="page guide-page">
    <RouterLink v-if="entry" class="back-link" :to="groupInfo.path">← {{ t(groupInfo.title) }}</RouterLink>
    <h1>{{ t(entry?.title ?? groupInfo.title) }}</h1>
    <!-- eslint-disable-next-line vue/no-v-html -- renderGuideMarkdown sanitizes all HTML. -->
    <div v-if="content" class="markdown guide-content" v-html="content" />
    <p v-else-if="entry" class="state">{{ t('pageUnavailable') }}</p>
    <nav v-else :aria-label="t('guideTopics')">
      <ul class="guide-index">
        <li v-for="item in guidesInGroup(group)" :key="item.path">
          <RouterLink :to="item.path">{{ t(item.title) }}</RouterLink>
          <ul v-if="item.children.length" class="guide-index-child">
            <li v-for="child in item.children" :key="child.path">
              <RouterLink :to="child.path">{{ t(child.title) }}</RouterLink>
            </li>
          </ul>
        </li>
      </ul>
    </nav>
  </article>
</template>

<style scoped>
.guide-content { max-width: 82ch; margin-top: 24px; }
.guide-content :deep(h2) { margin-top: 2rem; }
.guide-content :deep(h3) { margin-top: 1.5rem; }
.guide-content :deep(li + li) { margin-top: .35rem; }
.guide-index { padding-inline-start: 1.25rem; line-height: 2; }
.guide-index-child { padding-inline-start: 1.25rem; }
</style>
