export interface Compatibility {
  game: string | null
  gameVersions: string[] | null
  javaVersions: string[] | null
}

export interface Dependency {
  project: string
  versionConstraint: string | null
  required: boolean
  resolved: boolean
}

export interface ProjectSummary {
  slug: string
  displayName: string
  summary: string | null
  summaryEn?: string
  example: boolean
}

export interface Project extends ProjectSummary {
  hasIssues?: boolean
  hasDiscussions?: boolean
  repositoryUrl: string | null
  status: string | null
  category: string | null
  compatibility: Compatibility | null
  dependencies: Dependency[] | null
  latestStableRelease: { tag: string, publishedAt: string, url: string } | null
}

export type DocumentType = 'overview' | 'installation' | 'readme'

export interface ProjectDocument {
  requestedType: DocumentType
  sourceType: DocumentType | null
  state: 'available' | 'missing'
  markdown: string | null
  sourceUrl: string | null
  sourcePath: string | null
  ref: string | null
}

export interface ApiResponse<T> {
  apiVersion: 1
  data: T
  updatedAt: string | null
  stale: boolean
}

export interface ReleaseSummary {
  tag: string
  publishedAt: string
  url: string
}

export interface Release extends ReleaseSummary {
  id: string
  name: string | null
  prerelease: boolean
  bodyMarkdown: string | null
  assets: { name: string, url: string, sizeBytes: number, contentType: string | null }[]
}

export interface PatchGroup {
  release: ReleaseSummary
  previousTag: string | null
  boundaryState: 'complete' | 'unavailable' | 'truncated'
  commits: { sha: string, shortSha: string, title: string, date: string, url: string }[]
  continuedFromPrevious: boolean
  continuesOnNext: boolean
}

export interface Page<T> {
  items: T[]
  pagination: { page: number, pageSize: number, hasMore: boolean, snapshot: string }
  historyTruncated?: boolean
}
