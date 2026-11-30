import type { ApiResponse, Project } from '../interfaces/project'

export class ApiError extends Error {
  constructor(public readonly status: number) {
    super('Die Projektdaten konnten nicht geladen werden.')
  }
}

async function request<T>(parameters: URLSearchParams): Promise<T> {
  const response = await fetch(`/php/rest.php?${parameters.toString()}`, {
    headers: { Accept: 'application/json' },
  })
  if (!response.ok) throw new ApiError(response.status)
  const payload = await response.json() as ApiResponse<T>
  if (payload.apiVersion !== 1 || !('data' in payload)) {
    throw new Error('Die Antwort der Schnittstelle ist ungültig.')
  }
  return payload.data
}

export function getProjects(): Promise<Project[]> {
  return request<Project[]>(new URLSearchParams({ resource: 'projects' }))
}

export function getProject(slug: string): Promise<Project> {
  return request<Project>(new URLSearchParams({ resource: 'project', slug }))
}
