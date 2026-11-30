import { Link } from 'react-router-dom'
import { HeartHandshake, Leaf, Sparkles } from 'lucide-react'
import { PageShell } from '../components/Ui'
import { useI18n } from '../hooks/useI18n'

export function AboutPage() {
  const { t } = useI18n()
  const values = [
    { icon: Leaf, label: t('about.value1') },
    { icon: HeartHandshake, label: t('about.value2') },
    { icon: Sparkles, label: t('about.value3') },
  ]
  return (
    <>
      <section className="relative overflow-hidden bg-forest-950 py-24 text-white">
        <img src="/images/hero-table.jpg" alt="" className="absolute inset-0 h-full w-full object-cover opacity-20" />
        <div className="relative mx-auto max-w-4xl px-4 text-center sm:px-6">
          <p className="text-xs font-bold uppercase tracking-[0.22em] text-clay-500">BARAKA · Tunisie</p>
          <h1 className="mt-4 font-display text-4xl font-semibold md:text-6xl">{t('about.title')}</h1>
          <p className="mx-auto mt-6 max-w-2xl text-lg leading-relaxed text-white/75">{t('about.lead')}</p>
        </div>
      </section>
      <PageShell>
        <div className="mx-auto max-w-3xl space-y-6 text-base leading-[1.9] text-forest-900/75">
          <p>{t('about.p1')}</p>
          <p>{t('about.p2')}</p>
          <p>{t('about.p3')}</p>
        </div>
        <div className="mt-14 grid gap-6 md:grid-cols-3">
          {values.map((value) => (
            <div key={value.label} className="card-surface p-8 text-center">
              <span className="mx-auto grid h-14 w-14 place-items-center rounded-full bg-forest-100 text-forest-800"><value.icon size={24} /></span>
              <h2 className="mt-5 font-display text-xl font-semibold">{value.label}</h2>
            </div>
          ))}
        </div>
        <div className="mt-14 flex flex-wrap justify-center gap-3">
          <Link to="/paniers" className="btn-primary">{t('hero.cta')}</Link>
          <Link to="/contact" className="btn-outline">{t('nav.contact')}</Link>
        </div>
      </PageShell>
    </>
  )
}
