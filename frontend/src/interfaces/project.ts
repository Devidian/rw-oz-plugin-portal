export interface Project {
  slug: string
  displayName: string
  summary: string | null
  example: boolean
}

export interface ApiResponse<T> {
  apiVersion: 1
  data: T
  updatedAt: string | null
  stale: boolean
}
