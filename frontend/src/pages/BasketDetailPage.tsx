import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Link, useNavigate, useParams } from 'react-router-dom'
import { CalendarDays, CheckCircle2, Heart, MapPin, Minus, Phone, Plus, Users } from 'lucide-react'
import { api } from '../api/endpoints'
import { ApiClientError } from '../api/client'
import { useAuth } from '../hooks/useAuth'
import { useToast } from '../hooks/useToast'
import { ErrorState, Loading, PageShell } from '../components/Ui'
import { useI18n } from '../hooks/useI18n'
import { imageUrl } from '../utils'
import type { Business } from '../types'

export function BasketDetailPage() {
  const { id } = useParams()
  const basketId = Number(id)
  const { t, formatPrice, formatDate } = useI18n()
  const { isAuthenticated, user } = useAuth()
  const toast = useToast()
  const navigate = useNavigate()
  const queryClient = useQueryClient()
  const [quantity, setQuantity] = useState(1)
  const [slotId, setSlotId] = useState<number | null>(null)
  const [customerName, setCustomerName] = useState(user?.fullName ?? `${user?.firstName ?? ''} ${user?.lastName ?? ''}`.trim())
  const [customerCity, setCustomerCity] = useState(user?.profile?.city ?? '')
  const [customerPhone, setCustomerPhone] = useState(user?.phone ?? '')
  const [successCode, setSuccessCode] = useState<string | null>(null)

  const basketQuery = useQuery({
    queryKey: ['basket', basketId],
    queryFn: () => api.basket(basketId),
    enabled: Number.isFinite(basketId),
  })

  const reserve = useMutation({
    mutationFn: () => api.createReservation({
      basketId,
      quantity,
      pickupSlotId: slotId,
      customerName,
      customerCity,
      customerPhone,
    }),
    onSuccess: (reservation) => {
      setSuccessCode(reservation.pickupCode)
      toast.success(t('basket.success'))
      void queryClient.invalidateQueries({ queryKey: ['myReservations'] })
    },
    onError: (error) => {
      toast.error(error instanceof ApiClientError ? error.data.message : t('common.error'))
    },
  })

  const favorite = useMutation({
    mutationFn: () => api.toggleFavorite(Number(basketQuery.data?.business?.id ?? basketQuery.data?.businessSummary?.id), false),
    onSuccess: () => toast.success(t('common.saved')),
    onError: (error) => toast.error(error instanceof ApiClientError ? error.data.message : t('common.error')),
  })

  if (basketQuery.isPending) return <PageShell><Loading /></PageShell>
  if (basketQuery.isError || !basketQuery.data) return <PageShell><ErrorState retry={() => basketQuery.refetch()} /></PageShell>

  const basket = basketQuery.data
  const business = (basket.business ?? basket.businessSummary) as Business | undefined
  const discount = basket.discountPercent ?? Math.round((1 - basket.price / basket.originalPrice) * 100)

  return (
    <PageShell>
      <div className="mb-8 flex flex-wrap items-center gap-2 text-xs text-forest-900/55">
        <Link to="/paniers" className="hover:text-clay-600">{t('nav.market')}</Link>
        <span>/</span>
        <span>{basket.title}</span>
      </div>

      <div className="grid gap-10 lg:grid-cols-[1.05fr_0.95fr]">
        <div>
          <div className="overflow-hidden rounded-[2rem] bg-sand-100">
            <img src={imageUrl(basket.imagePath)} alt={basket.title} className="aspect-[4/3] h-full w-full object-cover" />
          </div>
          {basket.images && basket.images.length > 1 && (
            <div className="mt-3 grid grid-cols-4 gap-3">
              {basket.images.map((image, index) => (
                <img key={index} src={imageUrl(image.path)} alt={image.alt ?? ''} className="aspect-square w-full rounded-xl object-cover" />
              ))}
            </div>
          )}
        </div>

        <div>
          <span className="badge bg-clay-100 text-clay-600">{t('common.discount', { percent: discount })}</span>
          <h1 className="mt-4 font-display text-3xl font-semibold leading-tight md:text-4xl">{basket.title}</h1>
          {business && (
            <Link to={`/partenaires/${business.id}`} className="mt-3 inline-flex items-center gap-2 text-sm font-semibold text-forest-700 hover:text-clay-600">
              <MapPin size={15} /> {business.name}
            </Link>
          )}
          <p className="mt-5 leading-relaxed text-forest-900/70">{basket.description}</p>

          <div className="mt-6 grid grid-cols-2 gap-3">
            <div className="rounded-2xl bg-white p-4">
              <p className="text-xs text-forest-900/55">{t('basket.pickup')}</p>
              <p className="mt-1 flex items-center gap-1.5 text-sm font-bold"><CalendarDays size={15} /> {formatDate(basket.pickupStart)}</p>
              <p className="mt-1 text-xs text-forest-900/55">{formatDate(basket.pickupEnd)}</p>
            </div>
            <div className="rounded-2xl bg-white p-4">
              <p className="text-xs text-forest-900/55">{t('basket.quantity')}</p>
              <p className="mt-1 flex items-center gap-1.5 text-sm font-bold"><Users size={15} /> {basket.quantityAvailable}</p>
              <p className="mt-1 text-xs text-forest-900/55">{basket.quantityTotal} au total</p>
            </div>
          </div>

          {business && (
            <section className="card-surface mt-6 space-y-3 p-5">
              <h2 className="font-display text-lg font-semibold">{t('basket.partnerContact')}</h2>
              <p className="flex items-start gap-2 text-sm text-forest-900/70">
                <MapPin size={16} className="mt-0.5 shrink-0" />
                <span>{business.city && typeof business.city !== 'string' ? `${business.city.name} · ` : ''}{business.address || t('basket.addressUnavailable')}</span>
              </p>
              {business.phone && (
                <a href={`tel:${business.phone.replace(/[^\d+]/g, '')}`} className="btn-outline w-full">
                  <Phone size={16} /> {t('basket.callPartner')} · {business.phone}
                </a>
              )}
              {business.address && (
                <a
                  href={`https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(`${business.address}, ${typeof business.city === 'object' ? business.city?.name ?? '' : business.city ?? ''}`)}`}
                  target="_blank"
                  rel="noreferrer"
                  className="text-sm font-semibold text-forest-700 hover:underline"
                >
                  {t('basket.openMap')}
                </a>
              )}
              {business.pickupInstructions && <p className="text-xs text-forest-900/60">{business.pickupInstructions}</p>}
            </section>
          )}

          <div className="mt-6 flex items-end justify-between rounded-2xl bg-forest-900 p-5 text-white">
            <div>
              <p className="text-xs text-white/60">Prix BARAKA</p>
              <p className="font-display text-3xl font-bold text-clay-500">{formatPrice(basket.price)}</p>
              <p className="text-sm text-white/45 line-through">{formatPrice(basket.originalPrice)}</p>
            </div>
            <button
              type="button"
              onClick={() => (isAuthenticated ? favorite.mutate() : navigate('/connexion'))}
              className="rounded-full border border-white/25 p-3 hover:bg-white/10"
              aria-label="Favori"
            >
              <Heart size={19} />
            </button>
          </div>

          {isAuthenticated ? (
            <div className="card-surface mt-6 p-6">
              <h2 className="font-display text-xl font-semibold">{t('basket.reserveTitle')}</h2>
              <p className="mt-1 text-sm text-forest-900/60">{t('basket.reserveText')}</p>

              <div className="mt-5 grid gap-4 sm:grid-cols-2">
                <label className="sm:col-span-2">
                  <span className="label">{t('basket.customerName')}</span>
                  <input required maxLength={180} className="field" autoComplete="name" value={customerName} onChange={(event) => setCustomerName(event.target.value)} />
                </label>
                <label>
                  <span className="label">{t('basket.customerCity')}</span>
                  <input required maxLength={120} className="field" autoComplete="address-level2" value={customerCity} onChange={(event) => setCustomerCity(event.target.value)} />
                </label>
                <label>
                  <span className="label">{t('basket.customerPhone')}</span>
                  <input required type="tel" minLength={8} maxLength={30} className="field" autoComplete="tel" value={customerPhone} onChange={(event) => setCustomerPhone(event.target.value)} />
                </label>
                <div>
                  <span className="label">{t('basket.quantityLabel')}</span>
                  <div className="inline-flex items-center rounded-full border border-sand-200 bg-white">
                    <button type="button" className="p-2.5" onClick={() => setQuantity((value) => Math.max(1, value - 1))}><Minus size={16} /></button>
                    <span className="w-8 text-center font-bold">{quantity}</span>
                    <button type="button" className="p-2.5" onClick={() => setQuantity((value) => Math.min(basket.quantityAvailable, value + 1))}><Plus size={16} /></button>
                  </div>
                </div>
                <div>
                  <span className="label">{t('basket.slot')}</span>
                  <select className="field" value={slotId ?? ''} onChange={(e) => setSlotId(e.target.value ? Number(e.target.value) : null)}>
                    <option value="">{formatDate(basket.pickupStart)} — {formatDate(basket.pickupEnd)}</option>
                    {basket.slots?.map((slot) => (
                      <option key={slot.id} value={slot.id}>{formatDate(slot.startsAt)} — {formatDate(slot.endsAt)}</option>
                    ))}
                  </select>
                </div>
              </div>

              <button className="btn-primary mt-6 w-full" disabled={reserve.isPending || basket.quantityAvailable < 1} onClick={() => reserve.mutate()}>
                {reserve.isPending ? t('common.loading') : `${t('common.reserve')} — ${formatPrice(basket.price * quantity)}`}
              </button>
              <p className="mt-3 text-center text-xs text-forest-900/55">{t('basket.noOnlinePayment')}</p>
            </div>
          ) : (
            <div className="card-surface mt-6 flex flex-wrap items-center justify-between gap-4 p-6">
              <p className="text-sm text-forest-900/70">Connectez-vous pour réserver ce panier.</p>
              <Link to="/connexion" className="btn-primary text-sm">{t('nav.login')}</Link>
            </div>
          )}
        </div>
      </div>

      {successCode && (
        <div className="fixed inset-0 z-[90] grid place-items-center bg-forest-950/70 p-4" onClick={() => setSuccessCode(null)}>
          <div className="card-surface w-full max-w-md p-8 text-center" onClick={(e) => e.stopPropagation()}>
            <CheckCircle2 className="mx-auto text-forest-700" size={52} />
            <h2 className="mt-4 font-display text-2xl font-semibold">{t('basket.success')}</h2>
            <p className="mt-2 text-sm text-forest-900/65">{t('basket.successText', { code: successCode })}</p>
            {business?.phone && <a href={`tel:${business.phone.replace(/[^\d+]/g, '')}`} className="btn-outline mt-4 w-full"><Phone size={16} /> {t('basket.callPartner')} · {business.phone}</a>}
            {business?.address && <p className="mt-3 text-sm text-forest-900/65">{business.city && typeof business.city !== 'string' ? `${business.city.name} · ` : ''}{business.address}</p>}
            <div className="mt-5 flex flex-col gap-2">
              <button className="btn-primary" onClick={() => navigate('/mon-espace')}>{t('basket.myReservations')}</button>
              <button className="btn-outline" onClick={() => setSuccessCode(null)}>{t('common.close')}</button>
            </div>
          </div>
        </div>
      )}
    </PageShell>
  )
}
