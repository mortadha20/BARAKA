import type { ApiError } from '../types'

export class ApiClientError extends Error {
  status: number
  data: ApiError & { message: string }

  constructor(status: number, data: ApiError) {
    const message = data.message || data.error || `Request failed with status ${status}`
    super(message)
    this.name = 'ApiClientError'
    this.status = status
    this.data = { ...data, message }
  }
}

let accessToken: string | null = null
let currentUser: unknown = null

export function getAccessToken(): string | null {
  return accessToken
}

export function setAccessToken(token: string | null): void {
  accessToken = token
}

export function getStoredUser<T>(): T | null {
  return currentUser as T | null
}

export function setStoredUser<T>(user: T | null): void {
  currentUser = user
}

export function clearSession(): void {
  accessToken = null
  currentUser = null
}

export function readCookie(name: string): string | null {
  if (typeof document === 'undefined') return null
  const prefix = `${encodeURIComponent(name)}=`
  for (const part of document.cookie.split(';')) {
    const cookie = part.trim()
    if (cookie.startsWith(prefix)) return decodeURIComponent(cookie.slice(prefix.length))
  }
  return null
}

export function isSafeRedirect(path: string | null | undefined): string | null {
  if (!path || !path.startsWith('/') || path.startsWith('//') || path.includes('\\') || /[\r\n]/.test(path)) {
    return null
  }
  try {
    const base = typeof window === 'undefined' ? 'http://localhost' : window.location.origin
    const url = new URL(path, base)
    if (url.origin !== base) return null
    return `${url.pathname}${url.search}${url.hash}`
  } catch {
    return null
  }
}

export function queryString(params: Record<string, string | number | undefined | null>): string {
  const search = new URLSearchParams()
  Object.entries(params).forEach(([key, value]) => {
    if (value !== undefined && value !== null && value !== '') {
      search.set(key, String(value))
    }
  })
  const result = search.toString()
  return result ? `?${result}` : ''
}

async function parse<T>(response: Response): Promise<T> {
  const text = await response.text()
  if (!text) return undefined as T
  try {
    return JSON.parse(text) as T
  } catch {
    throw new ApiClientError(response.status, { message: 'Réponse serveur invalide.' })
  }
}

export async function refreshAccess(): Promise<boolean> {
  const csrf = readCookie('baraka_csrf')
  const headers = new Headers({ Accept: 'application/json' })
  if (csrf) headers.set('X-CSRF-Token', csrf)
  try {
    const response = await fetch('/api/auth/refresh', {
      method: 'POST',
      credentials: 'include',
      headers,
    })
    if (!response.ok) return false
    const data = await parse<{ accessToken: string; user?: unknown }>(response)
    setAccessToken(data.accessToken)
    if (data.user) setStoredUser(data.user)
    return true
  } catch {
    return false
  }
}

export interface RequestOptions extends Omit<RequestInit, 'body'> {
  auth?: boolean
  retry?: boolean
  body?: unknown
}

export async function apiRequest<T>(path: string, options: RequestOptions = {}): Promise<T> {
  const { auth = false, retry = true, headers, body, ...rest } = options
  const requestHeaders = new Headers(headers)
  requestHeaders.set('Accept', 'application/json')
  if (body !== undefined && !(body instanceof FormData)) {
    requestHeaders.set('Content-Type', 'application/json')
  }
  const token = getAccessToken()
  if (auth && token) {
    requestHeaders.set('Authorization', `Bearer ${token}`)
  }
  const csrf = readCookie('baraka_csrf')
  const method = (rest.method ?? 'GET').toUpperCase()
  if (csrf && ['POST', 'PATCH', 'PUT', 'DELETE'].includes(method)) {
    requestHeaders.set('X-CSRF-Token', csrf)
  }

  const response = await fetch(path, {
    ...rest,
    credentials: 'include',
    headers: requestHeaders,
    body: body instanceof FormData ? body : body !== undefined ? JSON.stringify(body) : undefined,
  })

  if (!response.ok) {
    const data = await parse<ApiError>(response)
    if (response.status === 401 && retry && auth && !path.includes('/refresh')) {
      const refreshed = await refreshAccess()
      if (refreshed) {
        return apiRequest<T>(path, { ...options, retry: false })
      }
    }
    if (response.status === 401 && auth && path !== '/api/auth/login') {
      clearSession()
    }
    throw new ApiClientError(response.status, data)
  }

  return parse<T>(response)
}

export function apiGet<T>(path: string, options: RequestOptions = {}): Promise<T> {
  return apiRequest<T>(path, { ...options, method: 'GET' })
}

export function apiPost<T>(path: string, body?: unknown, options: RequestOptions = {}): Promise<T> {
  return apiRequest<T>(path, { ...options, method: 'POST', body })
}

export function apiPatch<T>(path: string, body?: unknown, options: RequestOptions = {}): Promise<T> {
  return apiRequest<T>(path, { ...options, method: 'PATCH', body })
}

export function apiDelete<T>(path: string, options: RequestOptions = {}): Promise<T> {
  return apiRequest<T>(path, { ...options, method: 'DELETE' })
}
