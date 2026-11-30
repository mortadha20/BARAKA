import { createContext } from 'react'

export interface ToastValue {
  success: (message: string) => void
  error: (message: string) => void
}

export const ToastContext = createContext<ToastValue | null>(null)
