import { useCallback, useEffect, useMemo, useState, type ReactNode } from 'react'
import { api } from '../api/endpoints'
import { clearSession, getAccessToken, refreshAccess, setAccessToken, setStoredUser } from '../api/client'
import type { User } from '../types'
import { AuthContext, type AuthValue } from './auth-context'

export function AuthProvider({ children }: { children: ReactNode }) {
  const [user, setUser] = useState<User | null>(null)
  const [ready, setReady] = useState(false)

  const refreshUser = useCallback(async () => {
    try {
      if (!getAccessToken() && !(await refreshAccess())) {
        clearSession()
        setUser(null)
        return
      }
      const next = await api.me()
      setStoredUser(next)
      setUser(next)
    } catch {
      clearSession()
      setUser(null)
    } finally {
      setReady(true)
    }
  }, [])

  useEffect(() => {
    void Promise.resolve().then(refreshUser)
  }, [refreshUser])

  const login = useCallback(async (email: string, password: string) => {
    const result = await api.login(email, password)
    setAccessToken(result.accessToken)
    setStoredUser(result.user)
    setUser(result.user)
    return result.user
  }, [])

  const loginWithGoogleCode = useCallback(async (code: string) => {
    const result = await api.googleExchange(code)
    setAccessToken(result.accessToken)
    setStoredUser(result.user)
    setUser(result.user)
    return result.user
  }, [])

  const logout = useCallback(async () => {
    try {
      if (getAccessToken()) await api.logout()
    } catch {
      // Local logout still applies when the network or token has expired.
    }
    clearSession()
    setUser(null)
  }, [])

  const hasRole = useCallback((role: string) => Boolean(user?.roles.includes(role)), [user])

  const value = useMemo<AuthValue>(
    () => ({
      user,
      ready,
      isAuthenticated: Boolean(user && getAccessToken()),
      login,
      loginWithGoogleCode,
      logout,
      refreshUser,
      hasRole,
    }),
    [user, ready, login, loginWithGoogleCode, logout, refreshUser, hasRole],
  )

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>
}
