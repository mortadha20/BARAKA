import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import {
  ApiClientError,
  apiGet,
  apiPost,
  clearSession,
  getAccessToken,
  isSafeRedirect,
  queryString,
  refreshAccess,
  setAccessToken,
} from '../api/client'

function json(body: unknown, status = 200): Response {
  return new Response(JSON.stringify(body), {
    status,
    headers: { 'Content-Type': 'application/json' },
  })
}

function clearCsrfCookie(): void {
  document.cookie = 'baraka_csrf=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/'
}

describe('api client', () => {
  beforeEach(() => {
    clearSession()
    clearCsrfCookie()
    vi.stubGlobal('fetch', vi.fn())
  })

  afterEach(() => {
    clearSession()
    clearCsrfCookie()
    vi.unstubAllGlobals()
  })

  it('builds query strings without empty values', () => {
    expect(queryString({ q: 'pain', page: 2, city: '', limit: undefined })).toBe('?q=pain&page=2')
    expect(queryString({})).toBe('')
  })

  it('always exposes a usable error message', () => {
    const error = new ApiClientError(422, { violations: { email: ['Invalid'] } })
    expect(error.data.message).toBe('Request failed with status 422')
    expect(error.data.violations).toEqual({ email: ['Invalid'] })
  })

  it('keeps the access token in memory and sends it only on authenticated requests', async () => {
    setAccessToken('access-123')
    vi.mocked(fetch).mockImplementation(() => Promise.resolve(json({ ok: true })))

    await apiGet('/api/config')
    await apiGet('/api/auth/me', { auth: true })

    const calls = vi.mocked(fetch).mock.calls
    expect(calls).toHaveLength(2)
    const publicHeaders = calls[0][1]?.headers as Headers
    const privateHeaders = calls[1][1]?.headers as Headers
    expect(publicHeaders.get('Authorization')).toBeNull()
    expect(privateHeaders.get('Authorization')).toBe('Bearer access-123')
    expect(getAccessToken()).toBe('access-123')
  })

  it('adds the CSRF header to cookie-authenticated state changes', async () => {
    document.cookie = 'baraka_csrf=csrf-123; path=/'
    vi.mocked(fetch).mockImplementation(() => Promise.resolve(json({ message: 'ok' })))

    await apiPost('/api/auth/logout')

    const init = vi.mocked(fetch).mock.calls[0][1]
    const headers = init?.headers as Headers
    expect(headers.get('X-CSRF-Token')).toBe('csrf-123')
    expect(init?.credentials).toBe('include')
  })

  it('restores a session from the refresh cookie and rotates the in-memory token', async () => {
    document.cookie = 'baraka_csrf=csrf-123; path=/'
    vi.mocked(fetch).mockImplementation(() => Promise.resolve(json({ accessToken: 'new-token', user: { id: 7 } })))

    await expect(refreshAccess()).resolves.toBe(true)

    expect(getAccessToken()).toBe('new-token')
    const [url, initValue] = vi.mocked(fetch).mock.calls[0]
    expect(url).toBe('/api/auth/refresh')
    expect(initValue).toBeDefined()
    const init = initValue as RequestInit
    expect(init.method).toBe('POST')
    expect((init.headers as Headers).get('X-CSRF-Token')).toBe('csrf-123')
  })

  it('retries once after refreshing an expired access token', async () => {
    vi.mocked(fetch)
      .mockResolvedValueOnce(json({ error: 'expired' }, 401))
      .mockResolvedValueOnce(json({ accessToken: 'rotated' }))
      .mockResolvedValueOnce(json({ id: 7 }))

    setAccessToken('expired-token')
    await expect(apiGet('/api/auth/me', { auth: true })).resolves.toEqual({ id: 7 })
    expect(fetch).toHaveBeenCalledTimes(3)
    expect(getAccessToken()).toBe('rotated')
  })

  it('rejects redirects that could leave the application origin', () => {
    expect(isSafeRedirect('/mon-espace?tab=reservations')).toBe('/mon-espace?tab=reservations')
    expect(isSafeRedirect('https://evil.test/steal')).toBeNull()
    expect(isSafeRedirect('//evil.test/steal')).toBeNull()
    expect(isSafeRedirect('/\\evil.test')).toBeNull()
    expect(isSafeRedirect('/safe\ninjected: header')).toBeNull()
    expect(isSafeRedirect(undefined)).toBeNull()
  })
})
