// @vitest-environment jsdom
import { mount, RouterLinkStub } from '@vue/test-utils'
import PrimeVue from 'primevue/config'
import { afterEach, describe, expect, it, vi } from 'vitest'

async function mountLegal(section: 'imprint' | 'privacy', enabled = 'true') {
  vi.resetModules()
  vi.stubEnv('VITE_PROJECT_SUPPORT_ENABLED', enabled)
  const { default: LegalView } = await import('./legal-view.vue')
  return mount(LegalView, { props: { section }, global: { plugins: [PrimeVue], stubs: { RouterLink: RouterLinkStub } } })
}

afterEach(() => vi.unstubAllEnvs())

describe('Projektunterstützung', () => {
  it('rendert den PayPal-Link erst nach beiden Schritten', async () => {
    const wrapper = await mountLegal('imprint')
    const paypal = 'a[href="https://www.paypal.com/paypalme/devidian"]'
    expect(wrapper.find(paypal).exists()).toBe(false)
    expect(wrapper.findAll('button')).toHaveLength(1)

    await wrapper.get('button').trigger('click')
    expect(wrapper.get('button').attributes('aria-expanded')).toBe('true')
    expect(wrapper.find(paypal).exists()).toBe(false)
    expect(wrapper.findAll('button')).toHaveLength(2)

    await wrapper.findAll('button')[1].trigger('click')
    expect(wrapper.findAll('button').map(button => button.attributes('aria-expanded'))).toEqual(['true', 'true'])
    expect(wrapper.get(paypal).attributes()).toMatchObject({
      target: '_blank', rel: 'noopener noreferrer', referrerpolicy: 'no-referrer',
    })
  })

  it.each([['privacy', 'true'], ['imprint', 'false']] as const)(
    'blendet den Abschnitt auf %s bei Einstellung %s aus',
    async (section, enabled) => {
      const wrapper = await mountLegal(section, enabled)
      expect(wrapper.find('.project-support').exists()).toBe(false)
      expect(wrapper.find('address').exists()).toBe(true)
    },
  )
})
