import type { ReactNode } from 'react'
import { Navigate, useLocation } from 'react-router-dom'
import { useAuth } from '../hooks/useAuth'
import { Loading } from './Ui'

export function RequireAuth({ children, role }: { children: ReactNode; role?: string }) {
  const { ready, isAuthenticated, hasRole } = useAuth()
  const location = useLocation()
  if (!ready) return <div className="mx-auto max-w-7xl px-4 py-20"><Loading /></div>
  if (!isAuthenticated) return <Navigate to="/connexion" state={{ from: location.pathname }} replace />
  if (role && !hasRole(role)) return <Navigate to="/mon-espace" replace />
  return <>{children}</>
}
