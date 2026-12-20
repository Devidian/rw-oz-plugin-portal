/* eslint-disable no-control-regex -- Reject control characters in untrusted URLs. */
import MarkdownIt from 'markdown-it'
import DOMPurify from 'dompurify'
import type { ProjectDocument } from '../interfaces/project'

const allowedHosts = new Set(['github.com', 'raw.githubusercontent.com', 'user-images.githubusercontent.com', 'avatars.githubusercontent.com'])

/** Validate a complete URL before using it in an HTML attribute. */
export function safeExternalUrl(value: string | null | undefined): string | null {
  if (!value || /[\\\u0000-\u0020\u007f]/.test(value)) return null
  try {
    const url = new URL(value)
    if (url.protocol !== 'https:' || !allowedHosts.has(url.hostname) || url.username || url.password || url.port) return null
    return url.href
  } catch {
    return null
  }
}

export function repositoryPath(repositoryUrl: string | null): string | null {
  const safe = safeExternalUrl(repositoryUrl)
  if (!safe) return null
  const url = new URL(safe)
  const match = url.hostname === 'github.com' && /^\/([A-Za-z0-9_.-]+)\/([A-Za-z0-9_.-]+)\/?$/.exec(url.pathname)
  if (!match || [match[1], match[2]].some((part) => part === '.' || part === '..') || url.search || url.hash) return null
  return `${match[1]}/${match[2]}`
}

function documentUrl(value: string, document: ProjectDocument, repositoryUrl: string | null, image: boolean): string | null {
  if (!value || /[\\\u0000-\u001f\u007f]/.test(value) || /%5c|%2f|%00/i.test(value)) return null
  if (value.startsWith('#') && !image) return value
  if (/^[a-z][a-z0-9+.-]*:/i.test(value)) return safeExternalUrl(value)
  if (value.startsWith('//')) return null

  const repository = repositoryPath(repositoryUrl)
  const ref = document.ref
  const path = document.sourcePath
  if (!repository || !ref || !/^[a-f0-9]{40,64}$/i.test(ref) || !path || path.startsWith('/') || path.split('/').some((part) => !part || part === '.' || part === '..') || /[\\?#%\u0000-\u001f]/.test(path)) return null

  try {
    const base = new URL(`https://relative.invalid/repository/${path}`)
    const resolved = new URL(value, base)
    if (resolved.origin !== base.origin || !resolved.pathname.startsWith('/repository/')) return null
    const relative = resolved.pathname.slice('/repository/'.length)
    const prefix = image ? `https://raw.githubusercontent.com/${repository}/${ref}/` : `https://github.com/${repository}/blob/${ref}/`
    return `${prefix}${relative}${resolved.search}${resolved.hash}`
  } catch {
    return null
  }
}

/** Only normalized link and image targets are passed to the sanitizer. */
export function renderMarkdown(markdown: string, document: ProjectDocument, repositoryUrl: string | null): string {
  return renderWithLinks(markdown, (target, image) => documentUrl(target, document, repositoryUrl, image))
}

/** Bundled portal guides may link to local routes and public HTTPS references. */
export function renderGuideMarkdown(markdown: string, newTab = false): string {
  return renderWithLinks(markdown, (target, image) => {
    if (/[\\\u0000-\u0020\u007f]/.test(target) || /%5c|%2f|%00/i.test(target)) return null
    if (image) return /^\/guide-assets\/[a-z\d][a-z\d.-]*\.(?:png|webp|svg)$/.test(target) ? target : null
    if (target.startsWith('#') || /^\/(?!\/)/.test(target)) return target
    try {
      const url = new URL(target)
      return url.protocol === 'https:' && !url.username && !url.password && !url.port ? url.href : null
    } catch {
      return null
    }
  }, newTab)
}

function renderWithLinks(markdown: string, normalize: (target: string, image: boolean) => string | null, newTab = false): string {
  const parser = new MarkdownIt({ html: false, linkify: false })
  const tokens = parser.parse(markdown, {})
  for (const block of tokens) {
    for (const token of block.children ?? []) {
      const image = token.type === 'image'
      if (image || token.type === 'link_open') {
        const name = image ? 'src' : 'href'
        const target = token.attrGet(name)
        const safe = typeof target === 'string' ? normalize(target, image) : null
        if (safe) {
          token.attrSet(name, safe)
          if (newTab && !image && !safe.startsWith('#')) {
            token.attrSet('target', '_blank')
            token.attrSet('rel', 'noopener noreferrer')
          }
        } else {
          const index = token.attrIndex(name)
          if (index !== -1) token.attrs?.splice(index, 1)
        }
      }
    }
  }
  return DOMPurify.sanitize(parser.renderer.render(tokens, parser.options, {}), {
    ADD_ATTR: newTab ? ['target'] : [],
    USE_PROFILES: { html: true },
    FORBID_TAGS: ['style', 'form', 'input'],
    FORBID_ATTR: ['style'],
  })
}

/** Only release, asset and commit URLs from the configured repository are clickable. */
export function safeProjectUrl(value: string, repositoryUrl: string | null, kind: 'release' | 'asset' | 'commit'): string | null {
  const safe = safeExternalUrl(value)
  const repository = repositoryPath(repositoryUrl)
  if (!safe || !repository) return null
  const url = new URL(safe)
  if (url.hostname !== 'github.com' || url.search || url.hash) return null
  const prefix = kind === 'release' ? 'releases/tag/' : kind === 'asset' ? 'releases/download/' : 'commit/'
  const pathPrefix = `/${repository}/${prefix}`
  if (!url.pathname.startsWith(pathPrefix) || url.pathname.length === pathPrefix.length) return null
  return safe
}
