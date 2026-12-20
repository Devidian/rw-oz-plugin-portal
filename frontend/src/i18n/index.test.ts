// @vitest-environment jsdom
import { describe, expect, it } from 'vitest'
import { nextTick } from 'vue'
import { language, t, toggleLanguage } from './index'

describe('Sprache', () => {
  it('übersetzt, setzt das Dokumentattribut und speichert die Auswahl', async () => {
    language.value = 'de'
    toggleLanguage()
    await nextTick()
    expect(t('projects')).toBe('Git Plugin Projects')
    expect(document.documentElement.lang).toBe('en')
    expect(localStorage.getItem('oz-portal-language')).toBe('en')
    toggleLanguage()
    await nextTick()
    expect(document.documentElement.lang).toBe('de')
  })
})
