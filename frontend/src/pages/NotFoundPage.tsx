import { Link } from 'react-router-dom'
import { PageShell } from '../components/Ui'
import { useI18n } from '../hooks/useI18n'

export function NotFoundPage() {
  const { t } = useI18n()
  return (
    <PageShell className="max-w-xl py-24 text-center">
      <p className="font-display text-7xl font-bold text-clay-500">404</p>
      <h1 className="mt-4 font-display text-3xl font-semibold">{t('notfound.title')}</h1>
      <p className="mt-3 text-forest-900/60">{t('notfound.text')}</p>
      <Link to="/" className="btn-primary mt-7">{t('notfound.back')}</Link>
    </PageShell>
  )
}
