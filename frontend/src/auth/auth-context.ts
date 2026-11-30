import { createContext } from 'react'
import type { User } from '../types'

export interface AuthValue {
  user: User | null
  ready: boolean
  isAuthenticated: boolean
  login: (email: string, password: string) => Promise<User>
  loginWithGoogleCode: (code: string) => Promise<User>
  logout: () => Promise<void>
  refreshUser: () => Promise<void>
  hasRole: (role: string) => boolean
}

export const AuthContext = createContext<AuthValue | null>(null)
