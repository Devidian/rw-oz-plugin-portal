import { createRouter, createWebHistory } from 'vue-router'

export default createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    { path: '/', name: 'home', component: () => import('../views/home-view.vue') },
    { path: '/plugins/:slug/:section(installation|releases|patchnotes|readme)?', name: 'project', component: () => import('../views/project-view.vue'), props: true },
    { path: '/impressum', name: 'imprint', component: () => import('../views/legal-view.vue'), props: { section: 'imprint' } },
    { path: '/datenschutz', name: 'privacy', component: () => import('../views/legal-view.vue'), props: { section: 'privacy' } },
    { path: '/:pathMatch(.*)*', name: 'not-found', component: () => import('../views/not-found-view.vue') },
  ],
  scrollBehavior: () => ({ top: 0 }),
})
