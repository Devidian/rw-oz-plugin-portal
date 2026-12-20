// @vitest-environment jsdom
import { flushPromises, mount } from '@vue/test-utils'
import PrimeVue from 'primevue/config'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { getDocument, getProject } from '../services/api'
import ProjectView from './project-view.vue'
import { language } from '../i18n'

vi.mock('../services/api', async (importOriginal) => {
  const original = await importOriginal<typeof import('../services/api')>()
  return { ...original, getProject: vi.fn(), getDocument: vi.fn() }
})

const project = {
  slug: 'example', displayName: 'Beispiel', summary: null, example: true,
  repositoryUrl: null, status: null, category: null, compatibility: null,
  dependencies: null, latestStableRelease: null,
}
const missingDocument = {
  requestedType: 'overview' as const, sourceType: null, state: 'missing' as const,
  markdown: null, sourceUrl: null, sourcePath: null, ref: null,
}
function mountProject() {
  return mount(ProjectView, {
    props: { slug: 'example' },
    global: { plugins: [PrimeVue], stubs: { RouterLink: { template: '<a><slot /></a>' } } },
  })
}
beforeEach(() => {
  vi.mocked(getProject).mockReset()
  vi.mocked(getDocument).mockReset()
})

describe('Aktualität der Projektansicht', () => {
  it('kennzeichnet gespeicherte Projektmetadaten und bestätigt fehlende Dokumente', async () => {
    vi.mocked(getProject).mockResolvedValue({ apiVersion: 1, data: project, stale: true, updatedAt: '2026-11-30T07:00:00Z' })
    vi.mocked(getDocument).mockResolvedValue({ apiVersion: 1, data: missingDocument, stale: true, updatedAt: '2026-11-29T07:00:00Z' })
    const wrapper = mountProject()
    await flushPromises()
    expect(wrapper.text()).toContain('Projektinformationen · Gespeicherter Stand')
    expect(wrapper.text()).toContain('Für diesen Bereich ist kein Dokument vorhanden.')
    expect(wrapper.findAll('[role="status"]').map((item) => item.text())).toHaveLength(2)
    expect(wrapper.findAll('[role="status"]')[1].text()).toContain('Gespeicherter Stand')
  })

  it('zeigt bei frischen Daten keinen Hinweis auf einen gespeicherten Stand', async () => {
    vi.mocked(getProject).mockResolvedValue({ apiVersion: 1, data: project, stale: false, updatedAt: null })
    vi.mocked(getDocument).mockResolvedValue({ apiVersion: 1, data: missingDocument, stale: false, updatedAt: null })
    const wrapper = mountProject()
    await flushPromises()
    expect(wrapper.text()).not.toContain('Gespeicherter Stand')
    expect(wrapper.text()).toContain('Für diesen Bereich ist kein Dokument vorhanden.')
  })
  it('zeigt Katalogdaten bereits während die Projektabfrage läuft', () => {
    vi.mocked(getProject).mockReturnValue(new Promise(() => {}))
    vi.mocked(getDocument).mockReturnValue(new Promise(() => {}))
    const wrapper = mount(ProjectView, {
      props: { slug: 'example', projects: [project] },
      global: { plugins: [PrimeVue], stubs: { RouterLink: { template: '<a><slot /></a>' } } },
    })
    expect(wrapper.get('h1').text()).toBe('Beispiel')
    expect(wrapper.get('[role="status"]').text()).toContain('geladen')
  })

  it('zeigt die allgemeinen Installationsschritte auf Englisch', async () => {
    language.value = 'en'
    vi.mocked(getProject).mockResolvedValue({ apiVersion: 1, data: project, stale: false, updatedAt: null })
    vi.mocked(getDocument).mockResolvedValue({ apiVersion: 1, data: missingDocument, stale: false, updatedAt: null })
    const wrapper = mount(ProjectView, {
      props: { slug: 'example', section: 'installation' },
      global: { plugins: [PrimeVue], stubs: { RouterLink: { template: '<a><slot /></a>' }, HistoryList: true } },
    })
    await flushPromises()
    expect(wrapper.text()).toContain('General installation')
    expect(wrapper.text()).toContain('Plugins/')
    expect(wrapper.text()).toContain('keep those files and subdirectories together')
    expect(wrapper.text()).toContain('View the project README')
    language.value = 'de'
  })

})

it.each([
  [true, false, ['/issues']],
  [false, true, ['/discussions']],
  [true, true, ['/issues', '/discussions']],
  [undefined, undefined, []],
] as const)('zeigt nur bestätigte GitHub-Funktionen %s/%s', async (hasIssues, hasDiscussions, paths) => {
  const repositoryUrl = 'https://github.com/Owner/Example'
  vi.mocked(getProject).mockResolvedValue({
    apiVersion: 1, stale: false, updatedAt: null, data: { ...project, repositoryUrl, hasIssues, hasDiscussions },
  })
  vi.mocked(getDocument).mockResolvedValue({ apiVersion: 1, stale: false, updatedAt: null, data: missingDocument })
  const wrapper = mountProject()
  await flushPromises()
  expect(wrapper.findAll('.repository-actions a').map(link => link.attributes('href')))
    .toEqual(['', ...paths].map(path => repositoryUrl + path))
})
