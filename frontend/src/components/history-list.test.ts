// @vitest-environment jsdom
import { flushPromises, mount } from '@vue/test-utils'
import PrimeVue from 'primevue/config'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { ApiError, getHistory } from '../services/api'
import HistoryList from './history-list.vue'

vi.mock('../services/api', async (importOriginal) => {
  const original = await importOriginal<typeof import('../services/api')>()
  return { ...original, getHistory: vi.fn() }
})

const repo = 'https://github.com/Devidian/project'
const release = {
  id: '1', tag: 'v1', name: null, publishedAt: '2026-01-01T00:00:00Z', prerelease: true,
  bodyMarkdown: 'Notes [relative](file.md)',
  url: `${repo}/releases/tag/v1`,
  assets: [{ name: 'plugin.zip', url: `${repo}/releases/download/v1/plugin.zip`, sizeBytes: 5, contentType: null }],
}
function response(items: unknown[], page: number, hasMore: boolean, historyTruncated = false) {
  return { apiVersion: 1 as const, updatedAt: null, stale: false, data: { items, pagination: { page, pageSize: 1, hasMore, snapshot: 'snapshot' }, historyTruncated } }
}
function mountHistory(kind: 'installation' | 'releases' | 'patchnotes') {
  return mount(HistoryList, { props: { slug: 'project', repositoryUrl: repo, kind }, global: { plugins: [PrimeVue] } })
}

beforeEach(() => vi.mocked(getHistory).mockReset())

describe('Release- und Patch-Historie', () => {
  it('zeigt nur offizielle Assets und markiert Vorabversionen', async () => {
    vi.mocked(getHistory).mockResolvedValue(response([release, { ...release, id: '2', assets: [{ ...release.assets[0], url: 'https://github.com/other/repo/releases/download/v1/fake.zip' }] }], 1, false))
    const wrapper = mountHistory('installation')
    await flushPromises()
    expect(wrapper.text()).toContain('Vorabversion')
    expect(wrapper.findAll('a').map((a) => a.attributes('href'))).toContain(release.assets[0].url)
    expect(wrapper.text()).toContain('Download-Link nicht verfügbar')
  })

  it('rendert Release Notes sicher und entfernt relative Links ohne verifizierten Commit', async () => {
    vi.mocked(getHistory).mockResolvedValue(response([release], 1, false))
    const wrapper = mountHistory('releases')
    await flushPromises()
    expect(wrapper.text()).toContain('Notes')
    expect(wrapper.find('.markdown a').attributes('href')).toBeUndefined()
  })

  it('setzt bei abgelaufenem Snapshot zurück und lädt die erste Seite erneut', async () => {
    vi.mocked(getHistory)
      .mockResolvedValueOnce(response([release], 1, true))
      .mockRejectedValueOnce(new ApiError(409))
      .mockResolvedValueOnce(response([{ ...release, id: '2', tag: 'v2' }], 1, false))
    const wrapper = mountHistory('releases')
    await flushPromises()
    await wrapper.get('button').trigger('click')
    await flushPromises()
    expect(vi.mocked(getHistory).mock.calls[1]).toEqual(['releases', 'project', 2, 'snapshot'])
    expect(vi.mocked(getHistory).mock.calls[2]).toEqual(['releases', 'project', 1, undefined])
    expect(wrapper.text()).toContain('beginnt wieder auf Seite 1')
    expect(wrapper.text()).toContain('v2')
    expect(wrapper.text()).not.toContain('v1')
  })

  it('zeigt nach gescheitertem Snapshot-Neustart nur den Ladefehler', async () => {
    vi.mocked(getHistory)
      .mockResolvedValueOnce(response([release], 1, true))
      .mockRejectedValueOnce(new ApiError(409))
      .mockRejectedValueOnce(new ApiError(503))
    const wrapper = mountHistory('releases')
    await flushPromises()

    await wrapper.get('button').trigger('click')
    await flushPromises()

    expect(wrapper.get('[role="alert"]').text()).toContain('nicht geladen')
    expect(wrapper.text()).not.toContain('Ergebnisliste wurde aktualisiert')
    expect(vi.mocked(getHistory)).toHaveBeenCalledTimes(3)
  })

  it('kennzeichnet unvollständige Historie und Fortsetzungen', async () => {
    vi.mocked(getHistory).mockResolvedValue(response([{
      release: { tag: 'v1', publishedAt: release.publishedAt, url: release.url }, previousTag: null,
      boundaryState: 'truncated', commits: [], continuedFromPrevious: true, continuesOnNext: true,
    }], 1, false, true))
    const wrapper = mountHistory('patchnotes')
    await flushPromises()
    expect(wrapper.text()).toContain('Commit-Liste ist unvollständig')
    expect(wrapper.text()).toContain('Fortsetzung der vorherigen Seite')
    expect(wrapper.text()).toContain('Fortsetzung auf der nächsten Seite')
    expect(wrapper.text()).toContain('verfügbare Historie ist unvollständig')
  })

  it('bietet bei einem Upstream-Ausfall erneuten Versuch an', async () => {
    vi.mocked(getHistory).mockRejectedValueOnce(new ApiError(503)).mockResolvedValueOnce(response([], 1, false))
    const wrapper = mountHistory('releases')
    await flushPromises()
    expect(wrapper.get('[role="alert"]').text()).toContain('nicht geladen')
    await wrapper.get('button').trigger('click')
    await flushPromises()
    expect(wrapper.text()).toContain('Keine veröffentlichten Releases vorhanden')
  })
  it('kennzeichnet eine gespeicherte leere Release-Liste', async () => {
    vi.mocked(getHistory).mockResolvedValue({ ...response([], 1, false), stale: true, updatedAt: '2026-11-30T07:00:00Z' })
    const wrapper = mountHistory('releases')
    await flushPromises()
    expect(wrapper.text()).toContain('Keine veröffentlichten Releases vorhanden')
    expect(wrapper.text()).toContain('Gespeicherter Stand')
    expect(wrapper.text()).toContain('Abgerufen')
  })

})
