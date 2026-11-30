import { createRouter, createWebHistory } from 'vue-router'

export default createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    { path: '/', name: 'home', component: () => import('../views/home-view.vue') },
    { path: '/plugins/:slug/:section(installation|releases|patchnotes|readme)?', name: 'project', component: () => import('../views/project-view.vue'), props: true },
    { path: '/:pathMatch(.*)*', name: 'not-found', component: () => import('../views/not-found-view.vue') },
  ],
  scrollBehavior: () => ({ top: 0 }),
})
