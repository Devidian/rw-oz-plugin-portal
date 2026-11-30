// @vitest-environment jsdom
import { mount } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { nextTick } from 'vue'
import ThemeSelect from './theme-select.vue'

let onSystemChange: (() => void) | undefined
let media: { matches: boolean, addEventListener: ReturnType<typeof vi.fn>, removeEventListener: ReturnType<typeof vi.fn> }

beforeEach(() => {
  localStorage.clear()
  document.documentElement.classList.remove('app-dark')
  media = {
    matches: false,
    addEventListener: vi.fn((_event: string, listener: () => void) => { onSystemChange = listener }),
    removeEventListener: vi.fn(),
  }
  vi.stubGlobal('matchMedia', vi.fn(() => media))
})

afterEach(() => {
  vi.unstubAllGlobals()
  document.documentElement.classList.remove('app-dark')
  document.documentElement.style.removeProperty('color-scheme')
})

describe('Darstellung', () => {
  it('folgt der Systemeinstellung und reagiert auf Änderungen', () => {
    const wrapper = mount(ThemeSelect)
    expect(wrapper.get('select').element.value).toBe('system')
    expect(document.documentElement.classList.contains('app-dark')).toBe(false)
    media.matches = true
    onSystemChange?.()
    expect(document.documentElement.classList.contains('app-dark')).toBe(true)
    wrapper.unmount()
    expect(media.removeEventListener).toHaveBeenCalled()
  })

  it('speichert die Auswahl und setzt sie beim nächsten Aufruf wieder ein', async () => {
    const wrapper = mount(ThemeSelect)
    await wrapper.get('select').setValue('dark')
    expect(localStorage.getItem('oz-portal-theme')).toBe('dark')
    expect(document.documentElement.classList.contains('app-dark')).toBe(true)
    wrapper.unmount()

    const again = mount(ThemeSelect)
    await nextTick()
    expect(again.get('select').element.value).toBe('dark')
    await again.get('select').setValue('light')
    media.matches = true
    onSystemChange?.()
    expect(document.documentElement.classList.contains('app-dark')).toBe(false)
    again.unmount()
  })

  it('funktioniert bei blockiertem Browser-Speicher', async () => {
    vi.spyOn(Storage.prototype, 'getItem').mockImplementation(() => { throw new Error('blocked') })
    vi.spyOn(Storage.prototype, 'setItem').mockImplementation(() => { throw new Error('blocked') })
    const wrapper = mount(ThemeSelect)
    await wrapper.get('select').setValue('dark')
    expect(document.documentElement.classList.contains('app-dark')).toBe(true)
    wrapper.unmount()
    vi.restoreAllMocks()
  })
})
