import { useQuery } from '@tanstack/react-query'
import { Cloud, Store, Users, UtensilsCrossed } from 'lucide-react'
import { api } from '../api/endpoints'
import { ErrorState, Loading, PageShell } from '../components/Ui'
import { useI18n } from '../hooks/useI18n'

export function ImpactPage() {
  const { t } = useI18n()
  const impact = useQuery({ queryKey: ['impact'], queryFn: api.impact })

  if (impact.isPending) return <PageShell><Loading /></PageShell>
  if (impact.isError || !impact.data) return <PageShell><ErrorState retry={() => impact.refetch()} /></PageShell>

  const cards = [
    { icon: UtensilsCrossed, value: new Intl.NumberFormat().format(impact.data.mealsSaved), label: t('impact.meals') },
    { icon: Store, value: new Intl.NumberFormat().format(impact.data.activeBusinesses), label: t('impact.businesses') },
    { icon: Users, value: new Intl.NumberFormat().format(impact.data.activeCustomers), label: t('impact.customers') },
    { icon: Cloud, value: new Intl.NumberFormat().format(impact.data.co2SavedKg), label: t('impact.co2') },
  ]

  return (
    <>
      <section className="bg-forest-900 py-20 text-white">
        <PageShell>
          <p className="text-xs font-bold uppercase tracking-[0.2em] text-clay-500">BARAKA</p>
          <h1 className="mt-3 font-display text-4xl font-semibold md:text-5xl">{t('impact.title')}</h1>
          <p className="mt-5 max-w-2xl text-white/70">{t('impact.subtitle')}</p>
        </PageShell>
      </section>
      <PageShell>
        <div className="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
          {cards.map((card) => (
            <div key={card.label} className="card-surface p-8">
              <span className="grid h-12 w-12 place-items-center rounded-2xl bg-forest-100 text-forest-800"><card.icon size={22} /></span>
              <p className="mt-6 font-display text-4xl font-bold text-forest-900">{card.value}</p>
              <p className="mt-2 text-sm text-forest-900/60">{card.label}</p>
            </div>
          ))}
        </div>
        <p className="mt-8 text-center text-xs text-forest-900/50">{t('impact.note')}</p>
        <div className="mt-12 grid overflow-hidden rounded-[2rem] md:grid-cols-2">
          <img src="/images/produce.jpg" alt="Fruits et légumes" className="h-80 w-full object-cover" />
          <div className="flex flex-col justify-center bg-clay-100 p-10">
            <h2 className="font-display text-3xl font-semibold">Une économie circulaire, locale et humaine.</h2>
            <p className="mt-4 text-sm leading-relaxed text-forest-900/70">
              Chaque partenaire BARAKA publie ses surplus, fixe un créneau de retrait et donne une seconde vie à des produits encore bons. Les consommateurs y gagnent du pouvoir d’achat, les commerçants y gagnent de la visibilité, et la planète y gagne un peu de répit.
            </p>
          </div>
        </div>
      </PageShell>
    </>
  )
}
