import { useCallback, useMemo, useState, type ReactNode } from 'react'
import { CheckCircle2, CircleAlert, X } from 'lucide-react'
import { useI18n } from '../hooks/useI18n'
import { ToastContext, type ToastValue } from './toast-context'

type ToastKind = 'success' | 'error'

interface Toast {
  id: number
  message: string
  kind: ToastKind
}

export function ToastProvider({ children }: { children: ReactNode }) {
  const [toasts, setToasts] = useState<Toast[]>([])
  const { t } = useI18n()

  const push = useCallback((message: string, kind: ToastKind) => {
    const id = Date.now() + Math.random()
    setToasts((current) => [...current, { id, message, kind }])
    window.setTimeout(() => setToasts((current) => current.filter((item) => item.id !== id)), 5000)
  }, [])

  const value = useMemo<ToastValue>(
    () => ({
      success: (message) => push(message, 'success'),
      error: (message) => push(message || t('common.error'), 'error'),
    }),
    [push, t],
  )

  return (
    <ToastContext.Provider value={value}>
      {children}
      <div className="fixed bottom-5 left-1/2 z-[100] flex w-[min(92vw,420px)] -translate-x-1/2 flex-col gap-2">
        {toasts.map((toast) => (
          <div
            key={toast.id}
            className={`flex items-start gap-3 rounded-2xl border p-3.5 text-sm shadow-xl ${
              toast.kind === 'success'
                ? 'border-leaf-400/50 bg-forest-900 text-white'
                : 'border-red-300 bg-white text-red-800'
            }`}
          >
            {toast.kind === 'success' ? <CheckCircle2 size={18} /> : <CircleAlert size={18} />}
            <span className="flex-1">{toast.message}</span>
            <button
              type="button"
              aria-label={t('common.close')}
              onClick={() => setToasts((current) => current.filter((item) => item.id !== toast.id))}
            >
              <X size={16} />
            </button>
          </div>
        ))}
      </div>
    </ToastContext.Provider>
  )
}
