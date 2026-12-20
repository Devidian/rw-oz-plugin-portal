// @vitest-environment jsdom
import { mount } from '@vue/test-utils'
import { createMemoryHistory, createRouter } from 'vue-router'
import { expect, it } from 'vitest'
import NavigationGroup from './navigation-group.vue'

it('öffnet bei Direktaufruf und Unterseitenwechsel nur die passende Gruppe', async () => {
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [{ path: '/plugins/:slug/:section?', component: { template: '<div />' } }],
  })
  await router.push('/plugins/shop/readme')
  const wrapper = mount({
    components: { NavigationGroup },
    template: '<NavigationGroup id="a" label="Shop" to="/plugins/shop" /><NavigationGroup id="b" label="Shopper" to="/plugins/shopper" />',
  }, { global: { plugins: [router] } })
  const state = () => wrapper.findAll('button').map(button => button.attributes('aria-expanded'))
  expect(state()).toEqual(['true', 'false'])
  await wrapper.get('button').trigger('click')
  expect(state()).toEqual(['false', 'false'])
  await router.push('/plugins/shop/releases')
  await router.push('/plugins/shopper')
  expect(state()).toEqual(['true', 'true'])
})
