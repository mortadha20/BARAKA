import type { ReactNode } from 'react'
import { LoaderCircle, SearchX } from 'lucide-react'
import { useI18n } from '../hooks/useI18n'

export function Loading({ label }: { label?: string }) {
  const { t } = useI18n()
  return (
    <div className="flex min-h-40 items-center justify-center gap-3 text-forest-700">
      <LoaderCircle className="animate-spin" size={22} />
      <span>{label ?? t('common.loading')}</span>
    </div>
  )
}

export function EmptyState({ title, text, action }: { title?: string; text?: string; action?: ReactNode }) {
  const { t } = useI18n()
  return (
    <div className="card-surface flex flex-col items-center px-6 py-14 text-center">
      <div className="mb-4 rounded-full bg-forest-100 p-4 text-forest-700">
        <SearchX size={26} />
      </div>
      <h3 className="font-display text-xl font-semibold">{title ?? t('common.empty')}</h3>
      {text && <p className="mt-2 max-w-md text-sm text-forest-900/65">{text}</p>}
      {action && <div className="mt-5">{action}</div>}
    </div>
  )
}

export function ErrorState({ message, retry }: { message?: string; retry?: () => void }) {
  const { t } = useI18n()
  return (
    <div className="rounded-2xl border border-red-200 bg-red-50 p-5 text-sm text-red-800">
      <p>{message ?? t('common.error')}</p>
      {retry && (
        <button type="button" className="btn-outline mt-3 !border-red-400 !text-red-800" onClick={retry}>
          {t('common.retry')}
        </button>
      )}
    </div>
  )
}

export function SectionHeading({
  eyebrow,
  title,
  subtitle,
  action,
  center = false,
}: {
  eyebrow?: string
  title: string
  subtitle?: string
  action?: ReactNode
  center?: boolean
}) {
  return (
    <div className={`mb-9 ${center ? 'text-center' : 'flex flex-wrap items-end justify-between gap-6'}`}>
      <div className={center ? 'mx-auto max-w-2xl' : 'max-w-2xl'}>
        {eyebrow && <p className="mb-2 text-xs font-bold uppercase tracking-[0.18em] text-clay-600">{eyebrow}</p>}
        <h2 className="font-display text-3xl font-semibold leading-tight text-forest-950 md:text-4xl">{title}</h2>
        {subtitle && <p className="mt-3 text-sm leading-relaxed text-forest-900/65 md:text-base">{subtitle}</p>}
      </div>
      {action && <div className={center ? 'mt-6 flex justify-center' : ''}>{action}</div>}
    </div>
  )
}

export function StatusBadge({ status }: { status: string }) {
  const normalized = status.toUpperCase()
  const palette =
    normalized.includes('CONFIRM') || normalized.includes('PAID') || normalized.includes('APPROVED') || normalized.includes('COMPLETED')
      ? 'bg-leaf-100 text-forest-800'
      : normalized.includes('PENDING') || normalized.includes('UNPAID')
        ? 'bg-clay-100 text-clay-600'
        : normalized.includes('CANCEL') || normalized.includes('REJECT') || normalized.includes('REFUND')
          ? 'bg-red-100 text-red-800'
          : 'bg-forest-100 text-forest-800'
  return <span className={`badge ${palette}`}>{normalized.replaceAll('_', ' ')}</span>
}

export function PageShell({ children, className = '' }: { children: ReactNode; className?: string }) {
  return <main className={`mx-auto w-full max-w-7xl px-4 py-10 sm:px-6 lg:px-8 lg:py-14 ${className}`}>{children}</main>
}
