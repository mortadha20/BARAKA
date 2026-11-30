import { useContext } from 'react'
import { ToastContext, type ToastValue } from '../components/toast-context'

export function useToast(): ToastValue {
  const context = useContext(ToastContext)
  if (!context) throw new Error('useToast must be used inside ToastProvider')
  return context
}
