import { Link } from 'react-router-dom'
import { Clock3, MapPin, Star, Users } from 'lucide-react'
import { useI18n } from '../hooks/useI18n'
import { imageUrl } from '../utils'
import type { Basket, Business } from '../types'

function cityName(business?: Business | null): string {
  if (!business?.city) return 'Tunisie'
  if (typeof business.city === 'string') return business.city
  return business.city.nameAr || business.city.name || 'Tunisie'
}

export function BasketCard({ basket }: { basket: Basket }) {
  const { t, formatPrice, formatDate, locale } = useI18n()
  const business = basket.business ?? basket.businessSummary as Business | undefined
  const discount = basket.discountPercent ?? Math.round((1 - basket.price / basket.originalPrice) * 100)

  return (
    <Link
      to={`/paniers/${basket.id}`}
      className="group card-surface flex h-full flex-col overflow-hidden transition duration-300 hover:-translate-y-1 hover:shadow-2xl"
    >
      <div className="relative aspect-[4/3] overflow-hidden bg-sand-100">
        <img
          src={imageUrl(basket.imagePath || business?.coverPath)}
          alt={locale === 'ar' ? basket.title : basket.title}
          loading="lazy"
          className="h-full w-full object-cover transition duration-500 group-hover:scale-105"
        />
        <span className="absolute start-3 top-3 badge bg-clay-500 text-forest-950">
          {t('common.discount', { percent: discount })}
        </span>
        {business && (
          <span className="absolute bottom-3 start-3 inline-flex items-center gap-1 rounded-full bg-white/95 px-2.5 py-1 text-xs font-semibold text-forest-800">
            <MapPin size={12} /> {cityName(business)}
          </span>
        )}
      </div>
      <div className="flex flex-1 flex-col p-4">
        {business && (
          <p className="mb-1 text-xs font-semibold uppercase tracking-wide text-clay-600">{business.name}</p>
        )}
        <h3 className="font-display text-lg font-semibold leading-snug text-forest-950">{basket.title}</h3>
        <div className="mt-3 flex items-end gap-2">
          <span className="text-xl font-bold text-forest-900">{formatPrice(basket.price)}</span>
          <span className="pb-0.5 text-sm text-forest-900/45 line-through">{formatPrice(basket.originalPrice)}</span>
        </div>
        <div className="mt-4 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-forest-900/65">
          <span className="inline-flex items-center gap-1">
            <Clock3 size={13} /> {formatDate(basket.pickupStart)}
          </span>
          <span className="inline-flex items-center gap-1">
            <Users size={13} /> {basket.quantityAvailable} {t('basket.quantity')}
          </span>
        </div>
      </div>
    </Link>
  )
}

export function BusinessCard({ business }: { business: Business }) {
  const { t } = useI18n()
  return (
    <Link to={`/partenaires/${business.id}`} className="group card-surface overflow-hidden transition hover:-translate-y-1 hover:shadow-xl">
      <div className="relative h-36 overflow-hidden bg-forest-100">
        <img
          src={imageUrl(business.coverPath || business.logoPath)}
          alt={business.name}
          loading="lazy"
          className="h-full w-full object-cover transition duration-500 group-hover:scale-105"
        />
      </div>
      <div className="p-4">
        <div className="flex items-start justify-between gap-3">
          <div>
            <h3 className="font-display text-lg font-semibold">{business.name}</h3>
            <p className="mt-1 flex items-center gap-1 text-xs text-forest-900/60">
              <MapPin size={12} /> {cityName(business)}
            </p>
          </div>
          <span className="inline-flex shrink-0 items-center gap-1 rounded-full bg-sand-100 px-2 py-1 text-xs font-bold">
            <Star size={12} className="fill-clay-500 text-clay-500" />
            {Number(business.ratingAvg ?? 0).toFixed(1)}
          </span>
        </div>
        {business.category && (
          <p className="mt-3 text-xs font-semibold uppercase tracking-wide text-clay-600">{business.category.name}</p>
        )}
        <p className="mt-3 line-clamp-2 text-sm text-forest-900/65">{business.description}</p>
        <span className="mt-4 inline-block text-sm font-bold text-forest-800 group-hover:underline">
          {t('common.details')} →
        </span>
      </div>
    </Link>
  )
}
