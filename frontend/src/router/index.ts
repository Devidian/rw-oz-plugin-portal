import { createRouter, createWebHistory } from 'vue-router'
import { guideGroupIds, guideGroups, guideIds, guides, type GuideGroup } from '../guides/catalog'
import type { MessageKey } from '../i18n'

declare module 'vue-router' {
  interface RouteMeta {
    guideGroup?: GuideGroup
    title?: MessageKey
  }
}

const guideView = () => import('../views/guide-view.vue')

export default createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    { path: '/', name: 'home', component: () => import('../views/home-view.vue') },
    ...guideGroupIds.map(group => ({
      path: guideGroups[group].path,
      name: group,
      component: guideView,
      props: { group },
      meta: { guideGroup: group, title: guideGroups[group].title },
    })),
    ...guideIds.map(guide => ({
      path: guides[guide].path,
      name: guide,
      component: guideView,
      props: { guide },
      meta: { guideGroup: guides[guide].group, title: guides[guide].title },
    })),
    { path: '/plugins/:slug/:section(installation|releases|patchnotes|readme)?', name: 'project', component: () => import('../views/project-view.vue'), props: true },
    { path: '/impressum', name: 'imprint', component: () => import('../views/legal-view.vue'), props: { section: 'imprint' } },
    { path: '/datenschutz', name: 'privacy', component: () => import('../views/legal-view.vue'), props: { section: 'privacy' } },
    { path: '/:pathMatch(.*)*', name: 'not-found', component: () => import('../views/not-found-view.vue') },
  ],
  scrollBehavior: () => ({ top: 0 }),
})
