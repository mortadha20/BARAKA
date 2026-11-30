import { Link } from 'react-router-dom'
import { ArrowRight, BadgeCheck, Camera, ClipboardList, Store } from 'lucide-react'
import { PageShell, SectionHeading } from '../components/Ui'
import { useAuth } from '../hooks/useAuth'
import { useI18n } from '../hooks/useI18n'

const TARGET = '/mon-espace?tab=merchant'

export function PartnerPage() {
  const { t } = useI18n()
  const { user, isAuthenticated } = useAuth()
  const target = user?.merchant?.status === 'APPROVED' ? '/espace-commercant' : TARGET
  const steps = [
    { icon: ClipboardList, title: t('partner.step1'), text: t('partner.step1Text') },
    { icon: BadgeCheck, title: t('partner.step2'), text: t('partner.step2Text') },
    { icon: Camera, title: t('partner.step3'), text: t('partner.step3Text') },
  ]

  return (
    <>
      <section className="relative overflow-hidden bg-forest-950 py-20 text-white">
        <img src="/images/hero-table.jpg" alt="" className="absolute inset-0 h-full w-full object-cover opacity-20" />
        <div className="relative mx-auto grid max-w-7xl gap-10 px-4 sm:px-6 lg:grid-cols-[1.2fr_0.8fr] lg:px-8">
          <div>
            <p className="text-xs font-bold uppercase tracking-[0.22em] text-clay-500">BARAKA · {t('partner.eyebrow')}</p>
            <h1 className="mt-4 font-display text-4xl font-semibold md:text-6xl">{t('partner.title')}</h1>
            <p className="mt-6 max-w-2xl text-lg leading-relaxed text-white/75">{t('partner.lead')}</p>
            <div className="mt-8 flex flex-wrap gap-3">
              <Link
                to={isAuthenticated ? target : '/inscription'}
                state={isAuthenticated ? undefined : { from: target }}
                className="btn-primary"
              >
                <Store size={17} /> {t('partner.cta')} <ArrowRight size={16} />
              </Link>
              <Link to="/comment-ca-marche" className="btn-outline !border-white/30 !bg-white/10 !text-white">
                {t('nav.how')}
              </Link>
            </div>
          </div>
          <div className="card-surface self-center p-8 text-forest-900">
            <h2 className="font-display text-2xl font-semibold">{t('partner.cardTitle')}</h2>
            <ul className="mt-5 space-y-4 text-sm text-forest-900/70">
              {t('partner.cardItems').split('|').map((item) => <li key={item} className="flex gap-2"><BadgeCheck size={17} className="mt-0.5 shrink-0 text-forest-700" /> {item}</li>)}
            </ul>
          </div>
        </div>
      </section>

      <PageShell>
        <SectionHeading eyebrow="BARAKA" title={t('partner.stepsTitle')} subtitle={t('partner.stepsSubtitle')} center />
        <div className="grid gap-6 md:grid-cols-3">
          {steps.map((step, index) => (
            <div key={step.title} className="card-surface p-7">
              <span className="font-display text-4xl font-bold text-clay-500/50">0{index + 1}</span>
              <step.icon className="mt-4 text-forest-800" size={24} />
              <h3 className="mt-4 font-display text-xl font-semibold">{step.title}</h3>
              <p className="mt-2 text-sm leading-relaxed text-forest-900/65">{step.text}</p>
            </div>
          ))}
        </div>
      </PageShell>
    </>
  )
}
