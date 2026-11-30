import { useQuery } from '@tanstack/react-query'
import { Link, useParams } from 'react-router-dom'
import { Clock3, MapPin, Phone, Star } from 'lucide-react'
import { api } from '../api/endpoints'
import { BasketCard } from '../components/Cards'
import { ErrorState, Loading, PageShell, SectionHeading } from '../components/Ui'
import { useI18n } from '../hooks/useI18n'
import { imageUrl } from '../utils'

export function BusinessDetailPage() {
  const { id } = useParams()
  const businessId = Number(id)
  const { t, formatDate } = useI18n()
  const business = useQuery({ queryKey: ['business', businessId], queryFn: () => api.business(businessId), enabled: Number.isFinite(businessId) })
  const reviews = useQuery({ queryKey: ['reviews', businessId], queryFn: () => api.reviews(businessId), enabled: Number.isFinite(businessId) })

  if (business.isPending) return <PageShell><Loading /></PageShell>
  if (business.isError || !business.data) return <PageShell><ErrorState retry={() => business.refetch()} /></PageShell>

  const data = business.data
  return (
    <>
      <section className="relative h-[320px] overflow-hidden bg-forest-900">
        <img src={imageUrl(data.coverPath)} alt={data.name} className="h-full w-full object-cover opacity-70" />
        <div className="absolute inset-0 bg-gradient-to-t from-forest-950 via-forest-950/30 to-transparent" />
        <div className="absolute inset-x-0 bottom-0 mx-auto max-w-7xl px-4 pb-8 sm:px-6 lg:px-8">
          <p className="text-xs font-bold uppercase tracking-[0.2em] text-clay-500">{data.category?.name}</p>
          <h1 className="mt-2 font-display text-4xl font-semibold text-white">{data.name}</h1>
          <div className="mt-3 flex flex-wrap gap-4 text-sm text-white/75">
            <span className="inline-flex items-center gap-1.5"><MapPin size={15} /> {data.city?.name}{data.address ? ` · ${data.address}` : ''}</span>
            {data.phone && <span className="inline-flex items-center gap-1.5"><Phone size={15} /> {data.phone}</span>}
            <span className="inline-flex items-center gap-1.5"><Star size={15} className="fill-clay-500 text-clay-500" /> {Number(data.ratingAvg ?? 0).toFixed(1)} ({data.ratingCount ?? 0})</span>
          </div>
        </div>
      </section>

      <PageShell>
        <div className="grid gap-10 lg:grid-cols-[1.4fr_0.6fr]">
          <div>
            <h2 className="font-display text-2xl font-semibold">BARAKA</h2>
            <p className="mt-3 leading-relaxed text-forest-900/70">{data.description}</p>
            {data.baskets && data.baskets.length > 0 && (
              <div className="mt-10">
                <SectionHeading title={t('nav.market')} />
                <div className="grid gap-6 sm:grid-cols-2">
                  {data.baskets.filter((basket) => basket.isActive !== false).map((basket) => (
                    <BasketCard key={basket.id} basket={basket} />
                  ))}
                </div>
              </div>
            )}
          </div>
          <aside className="space-y-5">
            {data.pickupInstructions && (
              <div className="card-surface p-6">
                <h3 className="flex items-center gap-2 font-display text-lg font-semibold"><Clock3 size={18} /> {t('business.pickupInfo')}</h3>
                <p className="mt-3 text-sm leading-relaxed text-forest-900/65">{data.pickupInstructions}</p>
              </div>
            )}
            <div className="card-surface p-6">
              <h3 className="font-display text-lg font-semibold">{t('business.reviews')}</h3>
              {reviews.isPending ? <p className="mt-3 text-sm text-forest-900/50">{t('common.loading')}</p> : reviews.data?.length ? (
                <div className="mt-4 space-y-4">
                  {reviews.data.map((review) => (
                    <div key={review.id} className="border-b border-sand-200 pb-4 last:border-0">
                      <div className="flex items-center justify-between">
                        <p className="text-sm font-bold">{(review.user?.fullName ?? `${review.user?.firstName ?? ''} ${review.user?.lastName ?? ''}`.trim()) || 'Client'}</p>
                        <span className="text-xs text-clay-600">{'★'.repeat(review.rating)}</span>
                      </div>
                      <p className="mt-1 text-sm text-forest-900/65">{review.comment}</p>
                      <p className="mt-1 text-[11px] text-forest-900/40">{formatDate(review.createdAt)}</p>
                    </div>
                  ))}
                </div>
              ) : (
                <p className="mt-3 text-sm text-forest-900/55">{t('business.noReviews')}</p>
              )}
            </div>
            <Link to="/paniers" className="btn-outline w-full">{t('common.viewAll')}</Link>
          </aside>
        </div>
      </PageShell>
    </>
  )
}
