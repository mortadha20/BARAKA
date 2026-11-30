import { useState, type FormEvent } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import { ArrowRight, BadgeCheck, Ban, CalendarDays, CheckCircle2, Package, Plus, Store, Trash2 } from 'lucide-react'
import { api } from '../api/endpoints'
import { ApiClientError } from '../api/client'
import { useToast } from '../hooks/useToast'
import { EmptyState, ErrorState, Loading, PageShell, StatusBadge } from '../components/Ui'
import { ImageUpload } from '../components/ImageUpload'
import { useI18n } from '../hooks/useI18n'
import type { Business } from '../types'
import { imageUrl, tndToMillimes } from '../utils'

type Tab = 'overview' | 'businesses' | 'baskets' | 'newBusiness' | 'newBasket' | 'reservations'
type UploadField = 'coverPath' | 'logoPath' | 'imagePath'

interface BusinessForm {
  name: string
  description: string
  categoryId: string
  cityId: string
  address: string
  phone: string
  logoPath: string
  coverPath: string
  pickupInstructions: string
  latitude: string
  longitude: string
}

interface SlotForm {
  startsAt: string
  endsAt: string
  capacity: string
}

interface BasketForm {
  businessId: string
  title: string
  description: string
  originalPrice: string
  price: string
  quantityTotal: string
  pickupStart: string
  pickupEnd: string
  imagePath: string
  isActive: boolean
  slots: SlotForm[]
}

const emptyBusiness: BusinessForm = {
  name: '', description: '', categoryId: '', cityId: '', address: '', phone: '',
  logoPath: '', coverPath: '', pickupInstructions: '', latitude: '', longitude: '',
}

function toLocalInput(date: Date): string {
  const pad = (value: number) => String(value).padStart(2, '0')
  return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`
}

function defaultBasket(businessId = ''): BasketForm {
  const start = new Date(Date.now() + 86_400_000)
  start.setHours(10, 0, 0, 0)
  const end = new Date(start)
  end.setHours(12, 0, 0, 0)
  return {
    businessId, title: '', description: '', originalPrice: '', price: '', quantityTotal: '5',
    pickupStart: toLocalInput(start), pickupEnd: toLocalInput(end), imagePath: '',
    isActive: true, slots: [],
  }
}

export function MerchantDashboardPage() {
  const { t, formatPrice, formatDate } = useI18n()
  const toast = useToast()
  const queryClient = useQueryClient()
  const [tab, setTab] = useState<Tab>('overview')
  const [businessForm, setBusinessForm] = useState<BusinessForm>(emptyBusiness)
  const [basketForm, setBasketForm] = useState<BasketForm>(() => defaultBasket())

  const profile = useQuery({ queryKey: ['merchantMe'], queryFn: api.merchantMe })
  const businesses = useQuery({ queryKey: ['merchantBusinesses'], queryFn: api.merchantBusinesses })
  const baskets = useQuery({ queryKey: ['merchantBaskets'], queryFn: api.merchantBaskets })
  const reservations = useQuery({
    queryKey: ['merchantReservations'],
    queryFn: api.merchantReservations,
    enabled: tab === 'reservations',
    refetchInterval: 15_000,
  })
  const categories = useQuery({ queryKey: ['categories'], queryFn: api.categories })
  const cities = useQuery({ queryKey: ['cities'], queryFn: api.cities })

  const errorText = (error: unknown) => error instanceof ApiClientError ? error.data.message : t('common.error')

  const upload = useMutation({
    mutationFn: (variables: { file: File; directory: string; field: UploadField }) =>
      api.uploadImage(variables.file, variables.directory),
    onSuccess: ({ path }, variables) => {
      if (variables.field === 'imagePath') setBasketForm((current) => ({ ...current, imagePath: path }))
      else setBusinessForm((current) => ({ ...current, [variables.field]: path }))
      toast.success(t('merchant.imageUploaded'))
    },
    onError: (error) => toast.error(errorText(error)),
  })

  const createBusiness = useMutation({
    mutationFn: (data: Record<string, unknown>) => api.createBusiness(data),
    onSuccess: (business: Business) => {
      setBusinessForm(emptyBusiness)
      setBasketForm(defaultBasket(String(business.id)))
      setTab('newBasket')
      toast.success(t('merchant.businessCreated'))
      void queryClient.invalidateQueries({ queryKey: ['merchantBusinesses'] })
      void queryClient.invalidateQueries({ queryKey: ['merchantMe'] })
    },
    onError: (error) => toast.error(errorText(error)),
  })

  const createBasket = useMutation({
    mutationFn: (data: Record<string, unknown>) => api.createBasket(data),
    onSuccess: () => {
      setBasketForm((current) => ({ ...defaultBasket(current.businessId), title: '', description: '', imagePath: '' }))
      setTab('baskets')
      toast.success(t('merchant.basketCreated'))
      void queryClient.invalidateQueries({ queryKey: ['merchantBaskets'] })
    },
    onError: (error) => toast.error(errorText(error)),
  })

  const deactivate = useMutation({
    mutationFn: (id: number) => api.deactivateBasket(id),
    onSuccess: () => void queryClient.invalidateQueries({ queryKey: ['merchantBaskets'] }),
    onError: (error) => toast.error(errorText(error)),
  })

  const markReady = useMutation({
    mutationFn: (id: number) => api.markReservationReady(id),
    onSuccess: () => void queryClient.invalidateQueries({ queryKey: ['merchantReservations'] }),
    onError: (error) => toast.error(errorText(error)),
  })

  const markComplete = useMutation({
    mutationFn: (id: number) => api.markReservationComplete(id),
    onSuccess: () => void queryClient.invalidateQueries({ queryKey: ['merchantReservations'] }),
    onError: (error) => toast.error(errorText(error)),
  })

  const submitBusiness = (event: FormEvent) => {
    event.preventDefault()
    createBusiness.mutate({
      name: businessForm.name,
      description: businessForm.description,
      categoryId: Number(businessForm.categoryId),
      cityId: Number(businessForm.cityId),
      address: businessForm.address,
      phone: businessForm.phone,
      logoPath: businessForm.logoPath || null,
      coverPath: businessForm.coverPath || null,
      pickupInstructions: businessForm.pickupInstructions,
      latitude: businessForm.latitude ? Number(businessForm.latitude) : null,
      longitude: businessForm.longitude ? Number(businessForm.longitude) : null,
      isActive: true,
    })
  }

  const submitBasket = (event: FormEvent) => {
    event.preventDefault()
    const original = Number(basketForm.originalPrice)
    const price = Number(basketForm.price)
    if (!basketForm.businessId || !basketForm.title || !basketForm.description.trim() || original <= 0 || price <= 0 || price >= original || Number(basketForm.quantityTotal) < 1) {
      toast.error(t('common.error'))
      return
    }
    createBasket.mutate({
      businessId: Number(basketForm.businessId),
      title: basketForm.title,
      description: basketForm.description,
      originalPrice: tndToMillimes(original),
      price: tndToMillimes(price),
      quantityTotal: Number(basketForm.quantityTotal),
      pickupStart: new Date(basketForm.pickupStart).toISOString(),
      pickupEnd: new Date(basketForm.pickupEnd).toISOString(),
      imagePath: basketForm.imagePath || null,
      isActive: basketForm.isActive,
      slots: basketForm.slots
        .filter((slot) => slot.startsAt && slot.endsAt)
        .map((slot) => ({
          startsAt: new Date(slot.startsAt).toISOString(),
          endsAt: new Date(slot.endsAt).toISOString(),
          capacity: Number(slot.capacity) || Number(basketForm.quantityTotal),
        })),
    })
  }

  const discount = Number(basketForm.originalPrice) > 0 && Number(basketForm.price) > 0
    ? Math.max(0, Math.round((1 - Number(basketForm.price) / Number(basketForm.originalPrice)) * 100))
    : 0

  if (profile.isPending || businesses.isPending || baskets.isPending) return <PageShell><Loading /></PageShell>
  if (profile.isError || businesses.isError || baskets.isError) {
    return <PageShell><ErrorState message={errorText(profile.error ?? businesses.error ?? baskets.error)} retry={() => { void profile.refetch(); void businesses.refetch(); void baskets.refetch() }} /></PageShell>
  }

  const merchantData = profile.data as { companyName?: string; status?: string; businesses?: number }
  const businessList = businesses.data ?? []
  const basketList = baskets.data ?? []
  const reservationList = reservations.data ?? []

  const tabs: { value: Tab; label: string; icon: typeof Store }[] = [
    { value: 'overview', label: t('merchant.overview'), icon: Store },
    { value: 'businesses', label: t('merchant.businesses'), icon: Store },
    { value: 'baskets', label: t('merchant.baskets'), icon: Package },
    { value: 'newBusiness', label: t('merchant.newBusiness'), icon: Plus },
    { value: 'newBasket', label: t('merchant.publishBasket'), icon: Plus },
    { value: 'reservations', label: t('merchant.reservations'), icon: CalendarDays },
  ]

  return (
    <PageShell>
      <div className="flex flex-wrap items-end justify-between gap-4">
        <div>
          <p className="text-xs font-bold uppercase tracking-[0.18em] text-clay-600">BARAKA · PRO</p>
          <h1 className="mt-2 font-display text-3xl font-semibold text-forest-950 md:text-4xl">{t('merchant.title')}</h1>
          <p className="mt-2 text-sm text-forest-900/65">{merchantData.companyName} · {merchantData.status}</p>
        </div>
        <button type="button" className="btn-primary" onClick={() => setTab('newBasket')}>
          <Plus size={16} /> {t('merchant.publishBasket')}
        </button>
      </div>

      <div className="mt-8 flex gap-2 overflow-x-auto border-b border-sand-200 pb-px">
        {tabs.map(({ value, label, icon: Icon }) => (
          <button
            key={value}
            type="button"
            onClick={() => setTab(value)}
            className={`flex shrink-0 items-center gap-2 border-b-2 px-4 py-3 text-sm font-semibold transition ${tab === value ? 'border-clay-500 text-clay-600' : 'border-transparent text-forest-900/60 hover:text-forest-900'}`}
          >
            <Icon size={16} /> {label}
          </button>
        ))}
      </div>

      <div className="mt-8">
        {tab === 'overview' && (
          <div className="grid gap-6 md:grid-cols-3">
            {[
              { label: t('merchant.businesses'), value: businessList.length, icon: Store },
              { label: t('merchant.baskets'), value: basketList.length, icon: Package },
              { label: t('merchant.reservations'), value: reservationList.length, icon: CalendarDays },
            ].map((stat) => (
              <div key={stat.label} className="card-surface p-6">
                <stat.icon className="text-forest-700" size={22} />
                <p className="mt-4 font-display text-3xl font-semibold">{stat.value}</p>
                <p className="mt-1 text-sm text-forest-900/60">{stat.label}</p>
              </div>
            ))}
            <div className="card-surface p-6 md:col-span-3">
              <h2 className="font-display text-xl font-semibold">{t('partner.cardTitle')}</h2>
              <p className="mt-2 text-sm text-forest-900/65">{t('partner.stepsSubtitle')}</p>
              <div className="mt-5 flex flex-wrap gap-3">
                <button type="button" className="btn-outline" onClick={() => setTab('newBusiness')}><Plus size={16} /> {t('merchant.newBusiness')}</button>
                <button type="button" className="btn-primary" onClick={() => setTab('newBasket')}><Plus size={16} /> {t('merchant.publishBasket')}</button>
                <Link to="/paniers" className="btn-outline items-center gap-2">{t('common.viewAll')} <ArrowRight size={16} /></Link>
              </div>
            </div>
          </div>
        )}

        {tab === 'businesses' && (
          businessList.length === 0 ? (
            <EmptyState
              title={t('merchant.noBusinesses')}
              action={<button type="button" className="btn-primary" onClick={() => setTab('newBusiness')}><Plus size={16} /> {t('merchant.newBusiness')}</button>}
            />
          ) : (
            <div className="grid gap-5 md:grid-cols-2">
              {businessList.map((business) => (
                <div key={business.id} className="card-surface overflow-hidden">
                  <div className="h-36 bg-sand-100">
                    {business.coverPath && <img src={imageUrl(business.coverPath)} alt="" className="h-full w-full object-cover" />}
                  </div>
                  <div className="p-5">
                    <div className="flex items-start justify-between gap-3">
                      <h3 className="font-display text-xl font-semibold">{business.name}</h3>
                      {business.verifiedAt && <BadgeCheck size={18} className="text-forest-700" />}
                    </div>
                    <p className="mt-1 text-xs text-forest-900/55">{[business.city?.name, business.address].filter(Boolean).join(' · ')}</p>
                    <p className="mt-3 line-clamp-2 text-sm text-forest-900/65">{business.description}</p>
                    <button
                      type="button"
                      className="btn-outline mt-5 !px-3 !py-2 text-xs"
                      onClick={() => { setBasketForm(defaultBasket(String(business.id))); setTab('newBasket') }}
                    >
                      {t('merchant.continueToBasket')}
                    </button>
                  </div>
                </div>
              ))}
            </div>
          )
        )}

        {tab === 'baskets' && (
          basketList.length === 0 ? (
            <EmptyState
              title={t('common.empty')}
              action={<button type="button" className="btn-primary" onClick={() => setTab('newBasket')}><Plus size={16} /> {t('merchant.publishBasket')}</button>}
            />
          ) : (
            <div className="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
              {basketList.map((basket) => (
                <div key={basket.id} className="card-surface overflow-hidden">
                  <div className="h-40 bg-sand-100">
                    {basket.imagePath && <img src={imageUrl(basket.imagePath)} alt="" className="h-full w-full object-cover" />}
                  </div>
                  <div className="p-5">
                    <div className="flex items-start justify-between gap-3">
                      <h3 className="font-display text-lg font-semibold">{basket.title}</h3>
                      <StatusBadge status={basket.isActive ? 'ACTIVE' : 'INACTIVE'} />
                    </div>
                    <p className="mt-2 text-sm font-bold text-clay-600">{formatPrice(basket.price)} <span className="font-normal text-forest-900/45 line-through">{formatPrice(basket.originalPrice)}</span></p>
                    <p className="mt-2 text-xs text-forest-900/60">{formatDate(basket.pickupStart)} → {formatDate(basket.pickupEnd)}</p>
                    <p className="mt-1 text-xs text-forest-900/60">{basket.quantityAvailable}/{basket.quantityTotal} · {t('basket.quantity')}</p>
                    <div className="mt-4 flex flex-wrap gap-2">
                      <Link to={`/paniers/${basket.id}`} className="btn-outline !px-3 !py-2 text-xs">{t('common.details')}</Link>
                      {basket.isActive && (
                        <button type="button" disabled={deactivate.isPending} className="btn-outline !px-3 !py-2 text-xs" onClick={() => deactivate.mutate(basket.id)}>
                          <Ban size={14} /> {t('merchant.deactivate')}
                        </button>
                      )}
                    </div>
                  </div>
                </div>
              ))}
            </div>
          )
        )}

        {tab === 'reservations' && (
          reservations.isPending ? <Loading /> : reservationList.length === 0 ? (
            <EmptyState title={t('common.empty')} />
          ) : (
            <div className="space-y-4">
              {reservationList.map((reservation) => (
                <div key={reservation.id} className="card-surface flex flex-wrap items-center justify-between gap-4 p-5">
                  <div>
                    <p className="font-semibold">{reservation.reference}</p>
                    <p className="mt-1 text-xs text-forest-900/60">{reservation.basket?.title} · {reservation.quantity} × {formatPrice(reservation.unitPrice)}</p>
                    <p className="mt-1 text-sm font-semibold">{reservation.customerName ?? '—'} · {reservation.customerCity ?? '—'}</p>
                    {reservation.customerPhone && <a href={`tel:${reservation.customerPhone.replace(/[^\d+]/g, '')}`} className="mt-1 inline-block text-sm font-semibold text-forest-700 hover:underline">{reservation.customerPhone}</a>}
                    <p className="mt-1 font-mono text-xs text-clay-600">{reservation.pickupCode}</p>
                  </div>
                  <div className="flex flex-wrap items-center gap-2">
                    <StatusBadge status={reservation.status} />
                    {['PENDING', 'CONFIRMED'].includes(reservation.status) && (
                      <button type="button" className="btn-outline !px-3 !py-2 text-xs" onClick={() => markReady.mutate(reservation.id)}>{t('merchant.ready')}</button>
                    )}
                    {reservation.status === 'READY_FOR_PICKUP' && (
                      <button type="button" className="btn-primary !px-3 !py-2 text-xs" onClick={() => markComplete.mutate(reservation.id)}>{t('merchant.complete')}</button>
                    )}
                  </div>
                </div>
              ))}
            </div>
          )
        )}

        {tab === 'newBusiness' && (
          <form onSubmit={submitBusiness} className="card-surface mx-auto max-w-4xl space-y-5 p-6 md:p-8">
            <div>
              <h2 className="font-display text-2xl font-semibold">{t('merchant.createBusinessTitle')}</h2>
              <p className="mt-1 text-sm text-forest-900/60">{t('auth.merchantText')}</p>
            </div>
            <div className="grid gap-4 sm:grid-cols-2">
              <div className="sm:col-span-2">
                <label className="label" htmlFor="business-name">{t('merchant.businessName')}</label>
                <input id="business-name" required minLength={2} maxLength={180} className="field" value={businessForm.name} onChange={(e) => setBusinessForm({ ...businessForm, name: e.target.value })} />
              </div>
              <div className="sm:col-span-2">
                <label className="label" htmlFor="business-description">{t('merchant.description')}</label>
                <textarea id="business-description" required minLength={20} maxLength={5000} rows={4} className="field" value={businessForm.description} onChange={(e) => setBusinessForm({ ...businessForm, description: e.target.value })} />
              </div>
              <div>
                <label className="label" htmlFor="business-category">{t('merchant.category')}</label>
                <select id="business-category" required className="field" value={businessForm.categoryId} onChange={(e) => setBusinessForm({ ...businessForm, categoryId: e.target.value })}>
                  <option value="">{t('merchant.selectCategory')}</option>
                  {categories.data?.map((category) => <option key={category.id} value={category.id}>{category.name}</option>)}
                </select>
              </div>
              <div>
                <label className="label" htmlFor="business-city">{t('merchant.city')}</label>
                <select id="business-city" required className="field" value={businessForm.cityId} onChange={(e) => setBusinessForm({ ...businessForm, cityId: e.target.value })}>
                  <option value="">{t('merchant.selectCity')}</option>
                  {cities.data?.map((city) => <option key={city.id} value={city.id}>{city.name}</option>)}
                </select>
              </div>
              <div className="sm:col-span-2">
                <label className="label" htmlFor="business-address">{t('merchant.address')}</label>
                <input id="business-address" required minLength={3} maxLength={255} className="field" value={businessForm.address} onChange={(e) => setBusinessForm({ ...businessForm, address: e.target.value })} />
              </div>
              <div>
                <label className="label" htmlFor="business-phone">{t('merchant.phone')}</label>
                <input id="business-phone" maxLength={30} className="field" value={businessForm.phone} onChange={(e) => setBusinessForm({ ...businessForm, phone: e.target.value })} />
              </div>
              <div>
                <label className="label" htmlFor="business-instructions">{t('merchant.pickupInstructions')}</label>
                <input id="business-instructions" maxLength={500} className="field" value={businessForm.pickupInstructions} onChange={(e) => setBusinessForm({ ...businessForm, pickupInstructions: e.target.value })} />
              </div>
              <div>
                <label className="label" htmlFor="business-latitude">{t('merchant.latitude')}</label>
                <input id="business-latitude" type="number" step="any" className="field" value={businessForm.latitude} onChange={(e) => setBusinessForm({ ...businessForm, latitude: e.target.value })} />
              </div>
              <div>
                <label className="label" htmlFor="business-longitude">{t('merchant.longitude')}</label>
                <input id="business-longitude" type="number" step="any" className="field" value={businessForm.longitude} onChange={(e) => setBusinessForm({ ...businessForm, longitude: e.target.value })} />
              </div>
            </div>
            <div className="grid gap-5 sm:grid-cols-2">
              <ImageUpload label={t('merchant.cover')} buttonLabel={t('merchant.chooseImage')} hint={t('merchant.imageHint')} value={businessForm.coverPath} busy={upload.isPending && upload.variables?.field === 'coverPath'} onFile={(file) => upload.mutate({ file, directory: 'businesses', field: 'coverPath' })} />
              <ImageUpload label={t('merchant.logo')} buttonLabel={t('merchant.chooseImage')} hint={t('merchant.imageHint')} value={businessForm.logoPath} busy={upload.isPending && upload.variables?.field === 'logoPath'} onFile={(file) => upload.mutate({ file, directory: 'businesses', field: 'logoPath' })} />
            </div>
            <button type="submit" disabled={createBusiness.isPending} className="btn-primary disabled:opacity-60">
              {createBusiness.isPending ? '…' : t('merchant.createBusiness')}
            </button>
          </form>
        )}

        {tab === 'newBasket' && (
          businessList.length === 0 ? (
            <EmptyState title={t('merchant.noBusiness')} action={<button type="button" className="btn-primary" onClick={() => setTab('newBusiness')}><Plus size={16} /> {t('merchant.newBusiness')}</button>} />
          ) : (
            <form onSubmit={submitBasket} className="card-surface mx-auto max-w-4xl space-y-5 p-6 md:p-8">
              <div>
                <h2 className="font-display text-2xl font-semibold">{t('merchant.createBasketTitle')}</h2>
                <p className="mt-1 text-sm text-forest-900/60">{t('partner.cardItems').split('|').join(' · ')}</p>
              </div>
              <div className="grid gap-4 sm:grid-cols-2">
                <div className="sm:col-span-2">
                  <label className="label" htmlFor="basket-business">{t('merchant.business')}</label>
                  <select id="basket-business" required className="field" value={basketForm.businessId} onChange={(e) => setBasketForm({ ...basketForm, businessId: e.target.value })}>
                    <option value="">{t('merchant.selectBusiness')}</option>
                    {businessList.map((business) => <option key={business.id} value={business.id}>{business.name}</option>)}
                  </select>
                </div>
                <div className="sm:col-span-2">
                  <label className="label" htmlFor="basket-title">{t('merchant.titleField')}</label>
                  <input id="basket-title" required className="field" value={basketForm.title} onChange={(e) => setBasketForm({ ...basketForm, title: e.target.value })} />
                </div>
                <div className="sm:col-span-2">
                  <label className="label" htmlFor="basket-description">{t('merchant.description')}</label>
                  <textarea id="basket-description" required maxLength={2000} rows={3} className="field" value={basketForm.description} onChange={(e) => setBasketForm({ ...basketForm, description: e.target.value })} />
                  <p className="mt-1 text-xs text-forest-900/60">{t('merchant.itemsHint')}</p>
                </div>
                <div>
                  <label className="label" htmlFor="basket-original">{t('merchant.originalPrice')}</label>
                  <input id="basket-original" required type="number" min={0.001} step="0.001" className="field" value={basketForm.originalPrice} onChange={(e) => setBasketForm({ ...basketForm, originalPrice: e.target.value })} />
                </div>
                <div>
                  <label className="label" htmlFor="basket-price">{t('merchant.price')}</label>
                  <input id="basket-price" required type="number" min={0.001} step="0.001" max={basketForm.originalPrice || undefined} className="field" value={basketForm.price} onChange={(e) => setBasketForm({ ...basketForm, price: e.target.value })} />
                  <p className="mt-1 text-xs text-clay-600">{t('merchant.discountPreview')} : -{discount}%</p>
                </div>
                <div>
                  <label className="label" htmlFor="basket-quantity">{t('merchant.quantity')}</label>
                  <input id="basket-quantity" required type="number" min={1} className="field" value={basketForm.quantityTotal} onChange={(e) => setBasketForm({ ...basketForm, quantityTotal: e.target.value })} />
                </div>
                <div className="flex items-end gap-3 pb-2">
                  <input id="basket-active" type="checkbox" className="h-4 w-4 accent-forest-700" checked={basketForm.isActive} onChange={(e) => setBasketForm({ ...basketForm, isActive: e.target.checked })} />
                  <label htmlFor="basket-active" className="text-sm font-semibold text-forest-900/75">{t('merchant.active')}</label>
                </div>
                <div>
                  <label className="label" htmlFor="basket-start">{t('merchant.pickupStart')}</label>
                  <input id="basket-start" required type="datetime-local" className="field" value={basketForm.pickupStart} onChange={(e) => setBasketForm({ ...basketForm, pickupStart: e.target.value })} />
                </div>
                <div>
                  <label className="label" htmlFor="basket-end">{t('merchant.pickupEnd')}</label>
                  <input id="basket-end" required type="datetime-local" className="field" value={basketForm.pickupEnd} onChange={(e) => setBasketForm({ ...basketForm, pickupEnd: e.target.value })} />
                </div>
              </div>

              <ImageUpload label={t('merchant.image')} buttonLabel={t('merchant.chooseImage')} hint={t('merchant.imageHint')} value={basketForm.imagePath} busy={upload.isPending && upload.variables?.field === 'imagePath'} onFile={(file) => upload.mutate({ file, directory: 'baskets', field: 'imagePath' })} />

              <div className="rounded-2xl border border-sand-200 p-5">
                <div className="flex flex-wrap items-center justify-between gap-3">
                  <div>
                    <h3 className="font-semibold">{t('merchant.slots')}</h3>
                    <p className="mt-1 text-xs text-forest-900/55">{t('basket.slot')}</p>
                  </div>
                  <button
                    type="button"
                    className="btn-outline !px-3 !py-2 text-xs"
                    onClick={() => setBasketForm((current) => ({
                      ...current,
                      slots: [...current.slots, { startsAt: current.pickupStart, endsAt: current.pickupEnd, capacity: current.quantityTotal || '1' }],
                    }))}
                  >
                    <Plus size={14} /> {t('merchant.addSlot')}
                  </button>
                </div>
                {basketForm.slots.length === 0 ? (
                  <p className="mt-4 text-xs text-forest-900/50">{t('common.optional')}</p>
                ) : (
                  <div className="mt-4 space-y-3">
                    {basketForm.slots.map((slot, index) => (
                      <div key={index} className="grid gap-3 sm:grid-cols-[1fr_1fr_0.5fr_auto] sm:items-end">
                        <div>
                          <span className="label">{t('merchant.pickupStart')}</span>
                          <input type="datetime-local" required className="field" value={slot.startsAt} onChange={(e) => setBasketForm((current) => ({ ...current, slots: current.slots.map((item, i) => i === index ? { ...item, startsAt: e.target.value } : item) }))} />
                        </div>
                        <div>
                          <span className="label">{t('merchant.pickupEnd')}</span>
                          <input type="datetime-local" required className="field" value={slot.endsAt} onChange={(e) => setBasketForm((current) => ({ ...current, slots: current.slots.map((item, i) => i === index ? { ...item, endsAt: e.target.value } : item) }))} />
                        </div>
                        <div>
                          <span className="label">{t('merchant.capacity')}</span>
                          <input type="number" min={1} required className="field" value={slot.capacity} onChange={(e) => setBasketForm((current) => ({ ...current, slots: current.slots.map((item, i) => i === index ? { ...item, capacity: e.target.value } : item) }))} />
                        </div>
                        <button type="button" aria-label={t('merchant.removeSlot')} className="btn-outline !px-3 !py-3" onClick={() => setBasketForm((current) => ({ ...current, slots: current.slots.filter((_, i) => i !== index) }))}>
                          <Trash2 size={16} />
                        </button>
                      </div>
                    ))}
                  </div>
                )}
              </div>

              <div className="flex flex-wrap gap-3">
                <button type="submit" disabled={createBasket.isPending || upload.isPending} className="btn-primary disabled:opacity-60">
                  {createBasket.isPending ? '…' : t('merchant.createBasket')} <CheckCircle2 size={16} />
                </button>
                {businessList.length > 0 && (
                  <button type="button" className="btn-outline" onClick={() => setTab('businesses')}>{t('merchant.businesses')}</button>
                )}
              </div>
            </form>
          )
        )}
      </div>
    </PageShell>
  )
}
