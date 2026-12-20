// @vitest-environment jsdom
import { describe, expect, it } from 'vitest'
import { renderGuideMarkdown, renderMarkdown, safeExternalUrl } from './markdown'
import type { ProjectDocument } from '../interfaces/project'

const ref = '0123456789abcdef0123456789abcdef01234567'
const document: ProjectDocument = {
  requestedType: 'readme',
  sourceType: 'readme',
  state: 'available',
  markdown: '',
  sourceUrl: null,
  sourcePath: 'docs/readme.md',
  ref,
}
const repository = 'https://github.com/Example/project'

describe('Markdown-Darstellung', () => {
  it('beschränkt die erweiterten Linkregeln auf mitgelieferte Leitfäden', () => {
    const markdown = '[Portal](/guides/plugin-updates) [Quelle](https://example.org/docs) [Unsicher](//example.org/docs) ![Extern](https://example.org/icon.png)'
    const root = globalThis.document.createElement('div')
    root.innerHTML = renderGuideMarkdown(markdown)
    expect([...root.querySelectorAll('a')].map(link => link.getAttribute('href'))).toEqual([
      '/guides/plugin-updates', 'https://example.org/docs', null,
    ])
    expect(root.querySelector('img')?.hasAttribute('src')).toBe(false)
    expect(renderMarkdown(markdown, document, repository)).not.toContain('example.org')
  })
  it('öffnet nur freigegebene Seitenlinks im neuen Tab, wenn angefordert', () => {
    const source = '[API](https://github.com/Example/project) [Portal](/developers/optional-oz) [Hier](#anker) [Unsicher](//example.org)'
    const root = globalThis.document.createElement('div')
    root.innerHTML = renderGuideMarkdown(source, true)
    const links = [...root.querySelectorAll('a')]
    expect(links.map(link => link.target)).toEqual(['_blank', '_blank', '', ''])
    expect(links.slice(0, 2).every(link => link.rel === 'noopener noreferrer')).toBe(true)
    expect(renderGuideMarkdown(source)).not.toContain('target=')
    expect(renderMarkdown(source, document, repository)).not.toContain('target=')
  })

  it('bindet relative Links und Bilder an Repository und Commit', () => {
    const html = renderMarkdown('[Anleitung](../installation.md) ![Bild](images/picture.png)', document, repository)
    expect(html).toContain(`href="https://github.com/Example/project/blob/${ref}/installation.md"`)
    expect(html).toContain(`src="https://raw.githubusercontent.com/Example/project/${ref}/docs/images/picture.png"`)
  })

  it('rendert Roh-HTML als Text und entfernt unsichere Ziele', () => {
    const html = renderMarkdown('<script>bad()</script> [intern](//example.invalid/a) ![Bild](https://example.invalid/a.png)', document, repository)
    expect(html).not.toContain('<script>')
    expect(html).toContain('&lt;script&gt;')
    expect(html).not.toContain('example.invalid')
    const root = globalThis.document.createElement('div')
    root.innerHTML = html
    expect(root.querySelector('a')?.hasAttribute('href')).toBe(false)
    expect(root.querySelector('img')?.hasAttribute('src')).toBe(false)
  })

  it.each([
    '//example.invalid/a',
    'https://github.com.example.invalid/a',
    'https://github.com@evil.invalid/a',
    'https://github.com\\@evil.invalid/a',
    '../../outside.md',
    '%2e%2e/%2e%2e/outside.md',
    '%5c%5cexample.invalid/a',
    'http://github.com/Example/project',
    'data:text/plain,hello',
  ])('verwirft unerlaubtes Ziel %s', (target) => {
    const html = renderMarkdown(`[Link](<${target}>)`, document, repository)
    const root = globalThis.document.createElement('div')
    root.innerHTML = html
    expect(root.querySelector('a')?.hasAttribute('href') ?? false).toBe(false)
  })

  it('verwendet keine relativen Ressourcen ohne gültigen Commit und Repository', () => {
    const html = renderMarkdown('[Link](file.md) ![Bild](a.png)', { ...document, ref: 'main' }, repository)
    const root = globalThis.document.createElement('div')
    root.innerHTML = html
    expect(root.querySelector('a')?.hasAttribute('href')).toBe(false)
    expect(root.querySelector('img')?.hasAttribute('src')).toBe(false)
    expect(safeExternalUrl('https://github.com.evil.invalid/a')).toBeNull()
    expect(safeExternalUrl('https://github.com/Example/project')).toBe('https://github.com/Example/project')
  })
})
