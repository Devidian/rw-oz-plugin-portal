// @vitest-environment jsdom
import { mount } from '@vue/test-utils'
import PrimeVue from 'primevue/config'
import { describe, expect, it } from 'vitest'
import { language } from '../i18n'
import type { ProjectSummary } from '../interfaces/project'
import HomeView from './home-view.vue'

const sample = { slug: 'beispiel-plugin', displayName: 'Beispiel-Plugin', summary: null, example: true }

function mountHome(props: { projects: ProjectSummary[], loading: boolean, failed: boolean }) {
  return mount(HomeView, {
    props,
    global: { plugins: [PrimeVue], stubs: { RouterLink: { template: '<a><slot /></a>' } } },
  })
}

describe('Projektübersicht', () => {
  it('kennzeichnet Beispiele und zeigt Suchergebnisse', async () => {
    const wrapper = mountHome({ projects: [sample], loading: false, failed: false })
    expect(wrapper.text()).toContain('Beispiel-Plugin')
    expect(wrapper.text()).toContain('Beispiel')
    await wrapper.get('input').setValue('unbekannt')
    expect(wrapper.text()).toContain('Keine Projekte für diese Suche gefunden')
  })

  it('bietet bei Fehler einen erneuten Versuch an', async () => {
    const wrapper = mountHome({ projects: [], loading: false, failed: true })
    expect(wrapper.get('[role="alert"]').text()).toContain('nicht verfügbar')
    await wrapper.get('button').trigger('click')
    expect(wrapper.emitted('retry')).toHaveLength(1)
  })

  it('unterscheidet Laden und leeren Katalog', async () => {
    const wrapper = mountHome({ projects: [], loading: true, failed: false })
    expect(wrapper.get('[role="status"]').text()).toContain('geladen')
    await wrapper.setProps({ loading: false })
    expect(wrapper.text()).toContain('Noch keine Projekte verfügbar')
  })

  it('übersetzt Kurzbeschreibungen und durchsucht die sichtbare Fassung', async () => {
    const wrapper = mountHome({
      projects: [
        { slug: 'oz-gps', displayName: 'OZ GPS', summary: 'Schnellreise zu Wegpunkten', summaryEn: 'Fast travel to waypoints', example: false },
        { ...sample, summary: 'Beschreibung ohne Übersetzung' },
      ],
      loading: false,
      failed: false,
    })
    expect(wrapper.text()).toContain('Schnellreise zu Wegpunkten')
    try {
      language.value = 'en'
      await wrapper.vm.$nextTick()
      expect(wrapper.text()).toContain('Fast travel to waypoints')
      expect(wrapper.text()).toContain('Beschreibung ohne Übersetzung')
      await wrapper.get('input').setValue('WAYPOINTS')
      expect(wrapper.findAll('.project-card')).toHaveLength(1)
      expect(wrapper.get('.project-card').text()).toContain('OZ GPS')
    } finally {
      language.value = 'de'
      wrapper.unmount()
    }
  })
})
