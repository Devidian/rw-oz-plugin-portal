// @vitest-environment jsdom
import { describe, expect, it } from 'vitest'
import { renderMarkdown, safeExternalUrl } from './markdown'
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
