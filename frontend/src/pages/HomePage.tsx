import { Link } from 'react-router-dom'
import { useQuery } from '@tanstack/react-query'
import { motion } from 'framer-motion'
import { ArrowRight, Leaf, Recycle, Sprout, Users } from 'lucide-react'
import { api } from '../api/endpoints'
import { BasketCard, BusinessCard } from '../components/Cards'
import { Loading, SectionHeading } from '../components/Ui'
import { useI18n } from '../hooks/useI18n'

export function HomePage() {
  const { t } = useI18n()
  const baskets = useQuery({ queryKey: ['baskets', 'home'], queryFn: () => api.baskets({ limit: 3 }) })
  const businesses = useQuery({ queryKey: ['businesses', 'home'], queryFn: () => api.businesses({ limit: 4 }) })
  const impact = useQuery({ queryKey: ['impact'], queryFn: api.impact })

  const stats = [
    { value: baskets.data?.total ?? '—', label: t('hero.stat.baskets') },
    { value: businesses.data?.total ?? '—', label: t('hero.stat.partners') },
    { value: impact.data ? new Intl.NumberFormat().format(impact.data.mealsSaved) : '—', label: t('hero.stat.meals') },
  ]

  const steps = [
    { icon: Leaf, title: t('home.value.one.title'), text: t('home.value.one.text') },
    { icon: Sprout, title: t('home.value.two.title'), text: t('home.value.two.text') },
    { icon: Recycle, title: t('home.value.three.title'), text: t('home.value.three.text') },
  ]

  return (
    <>
      <section className="relative overflow-hidden bg-forest-950 text-white">
        <div className="absolute inset-0 opacity-25">
          <img src="/images/hero-table.jpg" alt="" className="h-full w-full object-cover" />
        </div>
        <div className="hero-grain absolute inset-0 opacity-40" />
        <div className="relative mx-auto grid max-w-7xl gap-12 px-4 py-20 sm:px-6 lg:grid-cols-[1.05fr_0.95fr] lg:items-center lg:px-8 lg:py-28">
          <motion.div initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} transition={{ duration: 0.7 }}>
            <p className="mb-5 text-xs font-bold uppercase tracking-[0.22em] text-clay-500">{t('hero.eyebrow')}</p>
            <h1 className="font-display text-4xl font-semibold leading-[1.08] md:text-6xl lg:text-7xl">
              {t('hero.title')}
            </h1>
            <p className="mt-6 max-w-xl text-base leading-relaxed text-white/75 md:text-lg">{t('hero.description')}</p>
            <div className="mt-9 flex flex-wrap gap-3">
              <Link to="/paniers" className="btn-primary">
                {t('hero.cta')} <ArrowRight size={17} />
              </Link>
              <Link to="/comment-ca-marche" className="btn-outline !border-white/60 !text-white hover:!bg-white hover:!text-forest-900">
                {t('hero.secondary')}
              </Link>
            </div>
            <div className="mt-12 grid max-w-lg grid-cols-3 gap-5 border-t border-white/15 pt-6">
              {stats.map((stat) => (
                <div key={stat.label}>
                  <p className="font-display text-2xl font-semibold text-clay-500 md:text-3xl">{stat.value}</p>
                  <p className="mt-1 text-[11px] leading-snug text-white/60">{stat.label}</p>
                </div>
              ))}
            </div>
            {impact.data?.isDemo && <p className="mt-4 text-[11px] text-white/40">{t('hero.demo')}</p>}
          </motion.div>

          <motion.div
            initial={{ opacity: 0, scale: 0.95 }}
            animate={{ opacity: 1, scale: 1 }}
            transition={{ duration: 0.8, delay: 0.15 }}
            className="relative hidden lg:block"
          >
            <div className="float-slow relative mx-auto aspect-[4/5] w-full max-w-md overflow-hidden rounded-[2.5rem] border border-white/20 shadow-2xl">
              <img src="/images/hero-bowl.jpg" alt="Un bol de nourriture sauvée" className="h-full w-full object-cover" />
            </div>
            <div className="absolute -bottom-5 -left-6 rotate-[-4deg] rounded-2xl bg-clay-500 px-5 py-4 text-forest-950 shadow-xl">
              <p className="font-display text-2xl font-bold">
                {impact.data ? new Intl.NumberFormat().format(impact.data.co2SavedKg) : '—'}
              </p>
              <p className="text-[11px] font-semibold uppercase tracking-wide">{t('impact.co2')}</p>
            </div>
          </motion.div>
        </div>
      </section>

      <section className="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8 lg:py-24">
        <SectionHeading eyebrow="BARAKA" title={t('home.value.title')} subtitle={t('home.value.subtitle')} center />
        <div className="grid gap-6 md:grid-cols-3">
          {steps.map((step, index) => (
            <motion.div
              key={step.title}
              initial={{ opacity: 0, y: 18 }}
              whileInView={{ opacity: 1, y: 0 }}
              viewport={{ once: true }}
              transition={{ delay: index * 0.1 }}
              className="card-surface p-7"
            >
              <span className="grid h-12 w-12 place-items-center rounded-2xl bg-forest-100 text-forest-800">
                <step.icon size={23} />
              </span>
              <h3 className="mt-5 font-display text-xl font-semibold">{step.title}</h3>
              <p className="mt-2 text-sm leading-relaxed text-forest-900/65">{step.text}</p>
            </motion.div>
          ))}
        </div>
      </section>

      <section className="bg-white py-16 lg:py-24">
        <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
          <SectionHeading
            eyebrow={t('home.nearby.title')}
            title={t('home.nearby.title')}
            subtitle={t('home.nearby.subtitle')}
            action={<Link to="/paniers" className="btn-outline text-sm">{t('common.viewAll')}</Link>}
          />
          {baskets.isPending ? (
            <Loading />
          ) : baskets.data?.items.length ? (
            <div className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
              {baskets.data.items.map((basket) => <BasketCard key={basket.id} basket={basket} />)}
            </div>
          ) : (
            <p className="text-sm text-forest-900/60">{t('common.empty')}</p>
          )}
        </div>
      </section>

      <section className="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8 lg:py-24">
        <SectionHeading
          eyebrow={t('nav.partners')}
          title={t('home.partners.title')}
          subtitle={t('home.partners.subtitle')}
          action={<Link to="/partenaires" className="btn-outline text-sm">{t('common.viewAll')}</Link>}
        />
        {businesses.isPending ? (
          <Loading />
        ) : (
          <div className="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            {businesses.data?.items.map((business) => <BusinessCard key={business.id} business={business} />)}
          </div>
        )}
      </section>

      <section className="bg-forest-900 py-16 text-white lg:py-20">
        <div className="mx-auto grid max-w-7xl items-center gap-10 px-4 sm:px-6 lg:grid-cols-2 lg:px-8">
          <div>
            <p className="mb-3 text-xs font-bold uppercase tracking-[0.2em] text-clay-500">{t('nav.impact')}</p>
            <h2 className="font-display text-3xl font-semibold md:text-4xl">{t('home.impact.title')}</h2>
            <p className="mt-4 max-w-lg text-white/70">{t('home.impact.subtitle')}</p>
            <Link to="/impact" className="btn-primary mt-7">{t('common.details')}</Link>
          </div>
          <div className="grid grid-cols-2 gap-4">
            {[
              [impact.data ? new Intl.NumberFormat().format(impact.data.mealsSaved) : '—', t('impact.meals')],
              [impact.data?.activeBusinesses ?? '—', t('impact.businesses')],
              [impact.data?.activeCustomers ?? '—', t('impact.customers')],
              [impact.data ? new Intl.NumberFormat().format(impact.data.co2SavedKg) : '—', t('impact.co2')],
            ].map(([value, label]) => (
              <div key={String(label)} className="rounded-2xl border border-white/10 bg-white/5 p-6">
                <p className="font-display text-3xl font-bold text-clay-500">{value}</p>
                <p className="mt-2 text-xs text-white/60">{label}</p>
              </div>
            ))}
          </div>
        </div>
      </section>

      <section className="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8 lg:py-24">
        <div className="relative overflow-hidden rounded-[2rem] bg-clay-100 px-6 py-14 text-center md:px-16">
          <div className="absolute -end-16 -top-16 h-56 w-56 rounded-full bg-clay-500/20" />
          <span className="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-[0.18em] text-clay-600">
            <Users size={15} /> {t('home.cta.title')}
          </span>
          <h2 className="mx-auto mt-4 max-w-2xl font-display text-3xl font-semibold md:text-4xl">{t('home.cta.text')}</h2>
          <Link to="/inscription" className="btn-dark mt-7">
            {t('home.cta.button')} <ArrowRight size={17} />
          </Link>
        </div>
      </section>
    </>
  )
}
