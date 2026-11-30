import { useState, type FormEvent } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Link, useSearchParams } from 'react-router-dom'
import { Bell, CalendarDays, Heart, Store, UserRound } from 'lucide-react'
import { api } from '../api/endpoints'
import { ApiClientError } from '../api/client'
import { useAuth } from '../hooks/useAuth'
import { useToast } from '../hooks/useToast'
import { EmptyState, ErrorState, Loading, PageShell, StatusBadge } from '../components/Ui'
import { useI18n } from '../hooks/useI18n'

type Tab = 'reservations' | 'favorites' | 'notifications' | 'profile' | 'merchant'

export function DashboardPage() {
  const { t, formatPrice, formatDate, locale } = useI18n()
  const { user, refreshUser } = useAuth()
  const toast = useToast()
  const queryClient = useQueryClient()
  const [searchParams] = useSearchParams()
  const validTabs: Tab[] = ['reservations', 'favorites', 'notifications', 'profile', 'merchant']
  const requestedTab = searchParams.get('tab') as Tab | null
  const [tab, setTab] = useState<Tab>(requestedTab && validTabs.includes(requestedTab) ? requestedTab : 'reservations')
  const [profile, setProfile] = useState({ firstName: '', lastName: '', phone: '', bio: '', city: '', locale })
  const [merchant, setMerchant] = useState({ companyName: '', city: '', phone: '', taxId: '', message: '' })

  const reservations = useQuery({ queryKey: ['myReservations'], queryFn: api.myReservations, enabled: tab === 'reservations' })
  const favorites = useQuery({ queryKey: ['favorites'], queryFn: api.favorites, enabled: tab === 'favorites' })
  const notifications = useQuery({ queryKey: ['notifications'], queryFn: api.notifications, enabled: tab === 'notifications' })

  const cancel = useMutation({
    mutationFn: (reference: string) => api.cancelReservation(reference),
    onSuccess: () => { toast.success(t('common.saved')); void queryClient.invalidateQueries({ queryKey: ['myReservations'] }) },
    onError: (error) => toast.error(error instanceof ApiClientError ? error.data.message : t('common.error')),
  })
  const markRead = useMutation({
    mutationFn: (id: number) => api.markNotificationRead(id),
    onSuccess: () => void queryClient.invalidateQueries({ queryKey: ['notifications'] }),
  })
  const saveProfile = useMutation({
    mutationFn: () => api.updateProfile(profile),
    onSuccess: () => toast.success(t('common.saved')),
    onError: (error) => toast.error(error instanceof ApiClientError ? error.data.message : t('common.error')),
  })
  const merchantRequest = useMutation({
    mutationFn: () => api.merchantRegister(merchant),
    onSuccess: async () => { toast.success(t('auth.requestSent')); await refreshUser() },
    onError: (error) => toast.error(error instanceof ApiClientError ? error.data.message : t('common.error')),
  })

  const merchantStatus = user?.merchant?.status ?? null
  const merchantStatusText = merchantStatus === 'APPROVED'
    ? t('dashboard.merchantApproved')
    : merchantStatus === 'REJECTED'
      ? t('dashboard.merchantRejected')
      : merchantStatus === 'SUSPENDED'
        ? t('dashboard.merchantSuspended')
        : t('dashboard.merchantPending')

  const tabs: { value: Tab; label: string; icon: typeof Bell }[] = [
    { value: 'reservations', label: t('dashboard.reservations'), icon: CalendarDays },
    { value: 'favorites', label: t('dashboard.favorites'), icon: Heart },
    { value: 'notifications', label: t('dashboard.notifications'), icon: Bell },
    { value: 'profile', label: t('dashboard.profile'), icon: UserRound },
    { value: 'merchant', label: t('nav.merchant'), icon: Store },
  ]

  return (
    <PageShell>
      <div className="mb-8">
        <p className="text-xs font-bold uppercase tracking-[0.2em] text-clay-600">BARAKA</p>
        <h1 className="mt-2 font-display text-3xl font-semibold md:text-4xl">{t('dashboard.title')}</h1>
        <p className="mt-2 text-sm text-forest-900/60">{t('dashboard.subtitle')}</p>
      </div>

      <div className="mb-7 flex gap-2 overflow-x-auto pb-2">
        {tabs.map((item) => (
          <button key={item.value} type="button" onClick={() => setTab(item.value)} className={`inline-flex shrink-0 items-center gap-2 rounded-full px-4 py-2.5 text-sm font-bold ${tab === item.value ? 'bg-forest-900 text-white' : 'bg-white text-forest-800'}`}>
            <item.icon size={15} /> {item.label}
          </button>
        ))}
      </div>

      {tab === 'reservations' && (
        reservations.isPending ? <Loading /> : reservations.data?.length ? (
          <div className="grid gap-5 lg:grid-cols-2">
            {reservations.data.map((reservation) => (
              <div key={reservation.id} className="card-surface flex gap-4 p-5">
                <img src={reservation.basket?.imagePath || '/brand/favicon.svg'} alt="" className="h-24 w-24 shrink-0 rounded-xl object-cover" />
                <div className="min-w-0 flex-1">
                  <div className="flex items-start justify-between gap-3">
                    <h2 className="font-display text-lg font-semibold">{reservation.basket?.title ?? t('nav.market')}</h2>
                    <StatusBadge status={reservation.status} />
                  </div>
                  <p className="mt-1 text-xs text-forest-900/55">{reservation.reference}</p>
                  <div className="mt-3 grid grid-cols-2 gap-2 text-sm">
                    <p><span className="text-forest-900/50">{t('dashboard.total')} : </span><strong>{formatPrice(reservation.totalAmount)}</strong></p>
                    <p><span className="text-forest-900/50">{t('dashboard.code')} : </span><strong>{reservation.pickupCode}</strong></p>
                    <p className="col-span-2 text-xs text-forest-900/55">{formatDate(reservation.pickupStart)}</p>
                  </div>
                  {['PENDING', 'CONFIRMED'].includes(reservation.status) && (
                    <button className="mt-3 text-xs font-bold text-red-700 hover:underline" onClick={() => cancel.mutate(reservation.reference)}>{t('dashboard.cancel')}</button>
                  )}
                </div>
              </div>
            ))}
          </div>
        ) : <EmptyState title={t('dashboard.noReservations')} action={<Link className="btn-primary" to="/paniers">{t('hero.cta')}</Link>} />
      )}

      {tab === 'favorites' && (
        favorites.isPending ? <Loading /> : favorites.data?.length ? (
          <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">{favorites.data.map((business) => (
            <Link key={business.id} to={`/partenaires/${business.id}`} className="card-surface p-5 font-semibold hover:shadow-lg">{business.name}</Link>
          ))}</div>
        ) : <EmptyState title={t('dashboard.noFavorites')} />
      )}

      {tab === 'notifications' && (
        notifications.isPending ? <Loading /> : notifications.data?.length ? (
          <div className="space-y-3">{notifications.data.map((item) => (
            <div key={item.id} className={`card-surface flex items-start justify-between gap-4 p-5 ${item.isRead ? 'opacity-60' : ''}`}>
              <div><h3 className="font-semibold">{item.title}</h3><p className="mt-1 text-sm text-forest-900/65">{item.body}</p><p className="mt-1 text-[11px] text-forest-900/40">{formatDate(item.createdAt)}</p></div>
              {!item.isRead && <button className="btn-outline !px-3 !py-1.5 text-xs" onClick={() => markRead.mutate(item.id)}>{t('dashboard.markRead')}</button>}
            </div>
          ))}</div>
        ) : <EmptyState title={t('dashboard.noNotifications')} />
      )}

      {tab === 'profile' && (
        <form className="card-surface max-w-2xl space-y-4 p-7" onSubmit={(event: FormEvent) => { event.preventDefault(); saveProfile.mutate() }}>
          <div className="grid gap-4 sm:grid-cols-2">
            <label><span className="label">{t('auth.firstName')}</span><input className="field" value={profile.firstName} onChange={(e) => setProfile({ ...profile, firstName: e.target.value })} /></label>
            <label><span className="label">{t('auth.lastName')}</span><input className="field" value={profile.lastName} onChange={(e) => setProfile({ ...profile, lastName: e.target.value })} /></label>
          </div>
          <label className="block"><span className="label">{t('auth.phone')}</span><input className="field" value={profile.phone} onChange={(e) => setProfile({ ...profile, phone: e.target.value })} /></label>
          <label className="block"><span className="label">{t('dashboard.bio')}</span><textarea className="field min-h-24" value={profile.bio} onChange={(e) => setProfile({ ...profile, bio: e.target.value })} /></label>
          <label className="block"><span className="label">{t('dashboard.city')}</span><input className="field" value={profile.city} onChange={(e) => setProfile({ ...profile, city: e.target.value })} /></label>
          <label className="block"><span className="label">{t('dashboard.locale')}</span><select className="field" value={profile.locale} onChange={(e) => setProfile({ ...profile, locale: e.target.value as typeof locale })}><option value="fr">Français</option><option value="en">English</option><option value="ar">العربية</option></select></label>
          <button className="btn-primary" disabled={saveProfile.isPending}>{t('common.save')}</button>
        </form>
      )}

      {tab === 'merchant' && (
        merchantStatus ? (
          <div className="card-surface max-w-2xl space-y-4 p-7">
            <div className="flex flex-wrap items-center justify-between gap-3">
              <h2 className="font-display text-2xl font-semibold">{user?.merchant?.companyName ?? t('auth.merchantTitle')}</h2>
              <StatusBadge status={merchantStatus} />
            </div>
            <p className="text-sm text-forest-900/65">{merchantStatusText}</p>
            {merchantStatus === 'APPROVED' && (
              <Link to="/espace-commercant" className="btn-primary inline-flex">{t('dashboard.openMerchantSpace')}</Link>
            )}
          </div>
        ) : (
          <form className="card-surface max-w-2xl space-y-4 p-7" onSubmit={(event: FormEvent) => { event.preventDefault(); merchantRequest.mutate() }}>
            <h2 className="font-display text-2xl font-semibold">{t('auth.merchantTitle')}</h2>
            <p className="text-sm text-forest-900/60">{t('how.forMerchants.text')}</p>
            <label className="block"><span className="label">{t('auth.company')} *</span><input className="field" required value={merchant.companyName} onChange={(e) => setMerchant({ ...merchant, companyName: e.target.value })} /></label>
            <label className="block"><span className="label">{t('dashboard.city')} *</span><input className="field" required minLength={2} maxLength={120} value={merchant.city} onChange={(e) => setMerchant({ ...merchant, city: e.target.value })} /></label>
            <label className="block"><span className="label">{t('auth.phone')} *</span><input className="field" type="tel" autoComplete="tel" required minLength={8} maxLength={30} value={merchant.phone} onChange={(e) => setMerchant({ ...merchant, phone: e.target.value })} /></label>
            <label className="block"><span className="label">{t('auth.taxId')}</span><input className="field" value={merchant.taxId} onChange={(e) => setMerchant({ ...merchant, taxId: e.target.value })} /></label>
            <label className="block"><span className="label">{t('auth.message')}</span><textarea className="field min-h-28" value={merchant.message} onChange={(e) => setMerchant({ ...merchant, message: e.target.value })} /></label>
            <button className="btn-primary" disabled={merchantRequest.isPending}>{t('auth.sendRequest')}</button>
          </form>
        )
      )}
      {reservations.isError && <div className="mt-6"><ErrorState retry={() => reservations.refetch()} /></div>}
    </PageShell>
  )
}
