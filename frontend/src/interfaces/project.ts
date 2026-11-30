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
  example: boolean
}

export interface Project extends ProjectSummary {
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
