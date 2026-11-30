import type { ApiResponse, DocumentType, Project, ProjectDocument, ProjectSummary } from '../interfaces/project'

export class ApiError extends Error {
  constructor(public readonly status: number) {
    super('Die Projektdaten konnten nicht geladen werden.')
  }
}

async function request<T>(parameters: URLSearchParams): Promise<ApiResponse<T>> {
  const response = await fetch(`/php/rest.php?${parameters.toString()}`, {
    headers: { Accept: 'application/json' },
  })
  if (!response.ok) throw new ApiError(response.status)
  const payload = await response.json() as ApiResponse<T>
  if (!payload || payload.apiVersion !== 1 || !('data' in payload)) {
    throw new Error('Die Antwort der Schnittstelle ist ungültig.')
  }
  return payload
}

export async function getProjects(): Promise<ProjectSummary[]> {
  return (await request<ProjectSummary[]>(new URLSearchParams({ resource: 'projects' }))).data
}

export async function getProject(slug: string): Promise<Project> {
  return (await request<Project>(new URLSearchParams({ resource: 'project', slug }))).data
}

export function getDocument(slug: string, type: DocumentType): Promise<ApiResponse<ProjectDocument>> {
  return request<ProjectDocument>(new URLSearchParams({ resource: 'document', slug, type }))
}

export function getHistory<T>(resource: 'releases' | 'patchnotes', slug: string, page: number, snapshot?: string): Promise<ApiResponse<import('../interfaces/project').Page<T>>> {
  const parameters = new URLSearchParams({ resource, slug, page: String(page) })
  if (snapshot) parameters.set('snapshot', snapshot)
  return request(parameters)
}
