import { Link } from 'react-router-dom'
import { motion } from 'framer-motion'
import { ArrowRight, CheckCircle2, Store } from 'lucide-react'
import { PageShell, SectionHeading } from '../components/Ui'
import { useI18n } from '../hooks/useI18n'

export function HowItWorksPage() {
  const { t } = useI18n()
  const steps = [
    { number: '01', title: t('how.step1.title'), text: t('how.step1.text'), image: '/images/produce.jpg' },
    { number: '02', title: t('how.step2.title'), text: t('how.step2.text'), image: '/images/bakery.jpg' },
    { number: '03', title: t('how.step3.title'), text: t('how.step3.text'), image: '/images/hero-bowl.jpg' },
  ]
  return (
    <>
      <section className="bg-forest-900 py-20 text-white">
        <PageShell>
          <p className="text-xs font-bold uppercase tracking-[0.2em] text-clay-500">BARAKA</p>
          <h1 className="mt-3 max-w-3xl font-display text-4xl font-semibold md:text-5xl">{t('how.title')}</h1>
          <p className="mt-5 max-w-2xl text-white/70">{t('how.subtitle')}</p>
        </PageShell>
      </section>
      <PageShell>
        <div className="grid gap-8 lg:grid-cols-3">
          {steps.map((step, index) => (
            <motion.div key={step.number} initial={{ opacity: 0, y: 20 }} whileInView={{ opacity: 1, y: 0 }} viewport={{ once: true }} transition={{ delay: index * 0.1 }} className="card-surface overflow-hidden">
              <img src={step.image} alt="" className="h-48 w-full object-cover" />
              <div className="p-7">
                <span className="font-display text-4xl font-bold text-clay-500/50">{step.number}</span>
                <h2 className="mt-2 font-display text-2xl font-semibold">{step.title}</h2>
                <p className="mt-3 text-sm leading-relaxed text-forest-900/65">{step.text}</p>
              </div>
            </motion.div>
          ))}
        </div>
        <SectionHeading title={t('how.forMerchants.title')} subtitle={t('how.forMerchants.text')} />
        <div className="grid gap-8 md:grid-cols-2">
          <div className="rounded-[2rem] bg-clay-100 p-8">
            <Store className="text-clay-600" size={30} />
            <h3 className="mt-5 font-display text-2xl font-semibold">{t('home.cta.title')}</h3>
            <p className="mt-3 text-sm text-forest-900/70">{t('home.cta.text')}</p>
            <Link to="/inscription" className="btn-dark mt-6">{t('home.cta.button')}</Link>
          </div>
          <div className="card-surface p-8">
            <h3 className="font-display text-2xl font-semibold">Ce que nous garantissons</h3>
            <ul className="mt-5 space-y-3 text-sm text-forest-900/70">
              {['Validation humaine de chaque compte commerçant', 'Paiement sécurisé et traçable', 'Créneaux de retrait clairs', 'Données de démonstration clairement identifiées'].map((item) => (
                <li key={item} className="flex items-start gap-2"><CheckCircle2 size={17} className="mt-0.5 shrink-0 text-forest-700" /> {item}</li>
              ))}
            </ul>
            <Link to="/contact" className="mt-6 inline-flex items-center gap-1 text-sm font-bold text-forest-800 hover:text-clay-600">
              {t('nav.contact')} <ArrowRight size={15} />
            </Link>
          </div>
        </div>
      </PageShell>
    </>
  )
}
