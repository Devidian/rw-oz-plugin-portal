import { afterEach, describe, expect, it, vi } from 'vitest'
import { ApiError, getProject, getProjects } from './api'

afterEach(() => vi.unstubAllGlobals())

describe('Katalog-API', () => {
  it('liefert die Projektliste aus dem Erfolgsformat', async () => {
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(new Response(JSON.stringify({
      apiVersion: 1, data: [], updatedAt: null, stale: false,
    }), { status: 200 })))
    await expect(getProjects()).resolves.toEqual([])
  })

  it('kodiert Slugs und meldet unbekannte Projekte', async () => {
    const fetchMock = vi.fn().mockResolvedValue(new Response('{}', { status: 404 }))
    vi.stubGlobal('fetch', fetchMock)
    await expect(getProject('unbekannt/../test')).rejects.toBeInstanceOf(ApiError)
    expect(fetchMock.mock.calls[0][0]).toContain('slug=unbekannt%2F..%2Ftest')
  })

  it('weist Antworten mit unbekannter Vertragsversion zurück', async () => {
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(new Response(JSON.stringify({
      apiVersion: 2, data: [],
    }), { status: 200 })))
    await expect(getProjects()).rejects.toThrow('ungültig')
  })
})
