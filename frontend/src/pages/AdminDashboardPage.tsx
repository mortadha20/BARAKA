import { useDeferredValue, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { ChevronLeft, ChevronRight } from 'lucide-react'
import { api } from '../api/endpoints'
import { ApiClientError } from '../api/client'
import { ConfirmDialog } from '../components/ConfirmDialog'
import { Reveal } from '../components/Reveal'
import { SkeletonGrid } from '../components/Skeleton'
import { useToast } from '../hooks/useToast'
import { EmptyState, ErrorState, Loading, PageShell, StatusBadge } from '../components/Ui'
import { useI18n } from '../hooks/useI18n'
import type { AuditEvent } from '../types'

type Tab = 'overview' | 'users' | 'merchants' | 'businesses' | 'baskets' | 'reservations' | 'payments' | 'reviews' | 'messages' | 'audit' | 'security'

type Confirmation =
  | { kind: 'user'; id: number; status: 'ACTIVE' | 'SUSPENDED'; label: string }
  | { kind: 'business'; id: number; isActive: boolean; label: string }
  | { kind: 'merchant'; id: number; status: 'APPROVED' | 'REJECTED'; label: string }
  | null

export function AdminDashboardPage() {
  const { t, formatPrice, formatDate } = useI18n()
  const toast = useToast()
  const queryClient = useQueryClient()
  const [tab, setTab] = useState<Tab>('overview')
  const [confirmation, setConfirmation] = useState<Confirmation>(null)
  const [userFilters, setUserFilters] = useState({ q: '', status: '', role: '' })
  const deferredQuery = useDeferredValue(userFilters.q)
  const [userPage, setUserPage] = useState(1)
  const [auditAction, setAuditAction] = useState('')
  const [auditPage, setAuditPage] = useState(1)
  const [authPage, setAuthPage] = useState(1)
  const limit = 20

  const overview = useQuery({ queryKey: ['adminOverview'], queryFn: api.adminOverview, enabled: tab === 'overview' })
  const merchants = useQuery({ queryKey: ['adminMerchants'], queryFn: api.adminMerchants, enabled: tab === 'merchants' })
  const users = useQuery({
    queryKey: ['adminUsers', userPage, deferredQuery, userFilters.status, userFilters.role],
    queryFn: () => api.adminUsers({ q: deferredQuery || undefined, status: userFilters.status || undefined, role: userFilters.role || undefined, page: userPage, limit }),
    enabled: tab === 'users',
  })
  const businesses = useQuery({ queryKey: ['adminBusinesses'], queryFn: api.adminBusinesses, enabled: tab === 'businesses' })
  const baskets = useQuery({ queryKey: ['adminBaskets'], queryFn: api.adminBaskets, enabled: tab === 'baskets' })
  const reservations = useQuery({ queryKey: ['adminReservations'], queryFn: api.adminReservations, enabled: tab === 'reservations' })
  const payments = useQuery({ queryKey: ['adminPayments'], queryFn: api.adminPayments, enabled: tab === 'payments' })
  const reviews = useQuery({ queryKey: ['adminReviews'], queryFn: api.adminReviews, enabled: tab === 'reviews' })
  const messages = useQuery({ queryKey: ['adminMessages'], queryFn: api.adminMessages, enabled: tab === 'messages' })
  const audit = useQuery({
    queryKey: ['adminAudit', auditPage, auditAction],
    queryFn: () => api.adminAuditLogs({ action: auditAction || undefined, page: auditPage, limit }),
    enabled: tab === 'audit',
  })
  const authEvents = useQuery({
    queryKey: ['adminAuthEvents', authPage],
    queryFn: () => api.adminAuthEvents({ page: authPage, limit }),
    enabled: tab === 'security',
  })

  const merchantAction = useMutation({
    mutationFn: ({ id, status }: { id: number; status: string }) => api.reviewMerchant(id, status),
    onSuccess: () => { toast.success(t('common.saved')); void queryClient.invalidateQueries({ queryKey: ['adminMerchants'] }); void queryClient.invalidateQueries({ queryKey: ['adminOverview'] }); void queryClient.invalidateQueries({ queryKey: ['adminAudit'] }) },
    onError: (error) => toast.error(error instanceof ApiClientError ? error.data.message : t('common.error')),
  })
  const reviewAction = useMutation({
    mutationFn: ({ id, status }: { id: number; status: string }) => api.moderateReview(id, status),
    onSuccess: () => { toast.success(t('common.saved')); void queryClient.invalidateQueries({ queryKey: ['adminReviews'] }) },
    onError: (error) => toast.error(error instanceof ApiClientError ? error.data.message : t('common.error')),
  })
  const businessAction = useMutation({
    mutationFn: ({ id, isActive }: { id: number; isActive: boolean }) => api.toggleBusiness(id, isActive),
    onSuccess: () => { toast.success(t('common.saved')); void queryClient.invalidateQueries({ queryKey: ['adminBusinesses'] }) },
    onError: (error) => toast.error(error instanceof ApiClientError ? error.data.message : t('common.error')),
  })
  const userAction = useMutation({
    mutationFn: ({ id, status }: { id: number; status: string }) => api.toggleUser(id, status),
    onSuccess: () => { toast.success(t('common.saved')); void queryClient.invalidateQueries({ queryKey: ['adminUsers'] }); void queryClient.invalidateQueries({ queryKey: ['adminAuthEvents'] }) },
    onError: (error) => toast.error(error instanceof ApiClientError ? error.data.message : t('common.error')),
  })

  const tabs: { value: Tab; label: string }[] = [
    { value: 'overview', label: t('admin.overview') },
    { value: 'users', label: t('admin.users') },
    { value: 'merchants', label: t('admin.merchants') },
    { value: 'businesses', label: t('admin.businesses') },
    { value: 'baskets', label: t('admin.baskets') },
    { value: 'reservations', label: t('admin.reservations') },
    { value: 'payments', label: t('admin.payments') },
    { value: 'reviews', label: t('admin.reviews') },
    { value: 'messages', label: t('admin.messages') },
    { value: 'audit', label: t('admin.audit') },
    { value: 'security', label: t('admin.authEvents') },
  ]

  const confirmLabel = confirmation
    ? confirmation.kind === 'user'
      ? confirmation.status === 'SUSPENDED' ? t('admin.suspend') : t('admin.activate')
      : confirmation.kind === 'business'
        ? confirmation.isActive ? t('admin.publish') : t('admin.hide')
        : confirmation.status === 'APPROVED' ? t('admin.approve') : t('admin.reject')
    : ''
  const confirmTitle = confirmation ? `${confirmLabel} ?` : ''
  const confirmMessage = confirmation
    ? `${confirmation.label} — ${t('admin.confirmHint')}`
    : ''
  const actionPending = userAction.isPending || businessAction.isPending || merchantAction.isPending

  const runConfirmed = () => {
    if (!confirmation) return
    if (confirmation.kind === 'user') userAction.mutate({ id: confirmation.id, status: confirmation.status })
    if (confirmation.kind === 'business') businessAction.mutate({ id: confirmation.id, isActive: confirmation.isActive })
    if (confirmation.kind === 'merchant') merchantAction.mutate({ id: confirmation.id, status: confirmation.status })
    setConfirmation(null)
  }

  return (
    <PageShell>
      <div className="mb-8">
        <p className="text-xs font-bold uppercase tracking-[0.2em] text-clay-600">BARAKA</p>
        <h1 className="mt-2 font-display text-3xl font-semibold md:text-4xl">{t('admin.title')}</h1>
        <p className="mt-2 text-sm text-forest-900/60">{t('admin.subtitle')}</p>
      </div>
      <div className="mb-7 flex gap-2 overflow-x-auto pb-2" role="tablist" aria-label={t('admin.title')}>
        {tabs.map((item) => (
          <button
            key={item.value}
            type="button"
            role="tab"
            aria-selected={tab === item.value}
            onClick={() => setTab(item.value)}
            className={`shrink-0 rounded-full px-4 py-2.5 text-sm font-bold transition ${tab === item.value ? 'bg-forest-900 text-white shadow-md' : 'bg-white text-forest-800 hover:bg-forest-100'}`}
          >
            {item.label}
          </button>
        ))}
      </div>

      {tab === 'overview' && (
        overview.isPending ? <SkeletonGrid /> : overview.isError ? <ErrorState retry={() => overview.refetch()} /> : (
          <Reveal>
            <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
              {overview.data && Object.entries(overview.data).map(([key, value], index) => (
                <div key={key} className="card-surface p-6 transition hover:-translate-y-0.5 hover:shadow-lg">
                  <p className="text-xs uppercase tracking-wide text-forest-900/50">{key === 'revenue' ? t('admin.revenue') : key.replaceAll('_', ' ')}</p>
                  <p className="mt-2 font-display text-3xl font-bold">{typeof value === 'number' && key === 'revenue' ? formatPrice(value) : typeof value === 'number' ? new Intl.NumberFormat().format(value) : String(value)}</p>
                  <span className="mt-3 block text-[11px] text-forest-900/35">0{index + 1}</span>
                </div>
              ))}
            </div>
          </Reveal>
        )
      )}

      {tab === 'users' && (
        <Reveal>
          <div className="card-surface mb-5 grid gap-3 p-4 sm:grid-cols-[1fr_auto_auto]">
            <input className="field" type="search" placeholder={t('admin.search')} value={userFilters.q} onChange={(event) => { setUserPage(1); setUserFilters({ ...userFilters, q: event.target.value }) }} />
            <select className="field" value={userFilters.status} onChange={(event) => { setUserPage(1); setUserFilters({ ...userFilters, status: event.target.value }) }} aria-label={t('admin.active')}>
              <option value="">{t('admin.all')}</option>
              <option value="ACTIVE">{t('admin.active')}</option>
              <option value="SUSPENDED">{t('admin.suspended')}</option>
            </select>
            <select className="field" value={userFilters.role} onChange={(event) => { setUserPage(1); setUserFilters({ ...userFilters, role: event.target.value }) }} aria-label={t('admin.role')}>
              <option value="">{t('admin.all')}</option>
              <option value="ROLE_USER">{t('admin.users')}</option>
              <option value="ROLE_MERCHANT">{t('admin.merchants')}</option>
              <option value="ROLE_ADMIN">{t('nav.admin')}</option>
            </select>
          </div>
          {users.isPending ? <Loading /> : users.isError ? <ErrorState retry={() => users.refetch()} /> : users.data?.items.length ? (
            <div className="space-y-3">
              {users.data.items.map((user) => {
                const privileged = user.roles.includes('ROLE_ADMIN') || user.roles.includes('ROLE_SUPER_ADMIN')
                return (
                  <div key={user.id} className="card-surface flex flex-wrap items-center justify-between gap-4 p-5">
                    <div>
                      <p className="font-semibold">{user.firstName} {user.lastName}</p>
                      <p className="text-xs text-forest-900/55">{user.email} · {user.roles.join(', ')}</p>
                    </div>
                    <StatusBadge status={user.status ?? 'ACTIVE'} />
                    {!privileged && (
                      <button
                        className="btn-outline !px-3 !py-1.5 text-xs"
                        onClick={() => setConfirmation({ kind: 'user', id: user.id, status: user.status === 'SUSPENDED' ? 'ACTIVE' : 'SUSPENDED', label: user.email })}
                      >
                        {user.status === 'SUSPENDED' ? t('admin.activate') : t('admin.suspend')}
                      </button>
                    )}
                  </div>
                )
              })}
              <Pager page={users.data.page} pages={users.data.pages} total={users.data.total} onPage={setUserPage} />
            </div>
          ) : <EmptyState />}
        </Reveal>
      )}

      {tab === 'merchants' && (
        merchants.isPending ? <Loading /> : merchants.isError ? <ErrorState retry={() => merchants.refetch()} /> : merchants.data?.length ? (
          <div className="space-y-3">{merchants.data.map((merchant) => (
            <div key={merchant.id} className="card-surface flex flex-wrap items-center justify-between gap-4 p-5">
              <div><p className="font-semibold">{merchant.companyName}</p><p className="text-xs text-forest-900/55">{merchant.user?.email}</p><p className="text-xs text-forest-900/55">{t('dashboard.city')}: {merchant.city || '—'} · {t('auth.phone')}: {merchant.phone || '—'}</p></div>
              <StatusBadge status={merchant.status} />
              <div className="flex gap-2">
                {merchant.status !== 'APPROVED' && <button className="btn-primary !px-3 !py-1.5 text-xs" onClick={() => setConfirmation({ kind: 'merchant', id: merchant.id, status: 'APPROVED', label: merchant.companyName })}>{t('admin.approve')}</button>}
                {merchant.status !== 'REJECTED' && <button className="btn-outline !px-3 !py-1.5 text-xs" onClick={() => setConfirmation({ kind: 'merchant', id: merchant.id, status: 'REJECTED', label: merchant.companyName })}>{t('admin.reject')}</button>}
              </div>
            </div>
          ))}</div>
        ) : <EmptyState />
      )}

      {tab === 'businesses' && (
        businesses.isPending ? <Loading /> : businesses.data?.length ? (
          <div className="space-y-3">{businesses.data.map((business) => (
            <div key={business.id} className="card-surface flex flex-wrap items-center justify-between gap-4 p-5">
              <div><p className="font-semibold">{business.name}</p><p className="text-xs text-forest-900/55">{business.city?.name} · {business.category?.name}</p></div>
              <StatusBadge status={business.isActive ? 'ACTIVE' : 'INACTIVE'} />
              <button className="btn-outline !px-3 !py-1.5 text-xs" onClick={() => setConfirmation({ kind: 'business', id: business.id, isActive: !business.isActive, label: business.name })}>{business.isActive ? t('admin.hide') : t('admin.publish')}</button>
            </div>
          ))}</div>
        ) : <EmptyState />
      )}

      {tab === 'baskets' && (
        baskets.isPending ? <Loading /> : baskets.data?.length ? (
          <div className="space-y-3">{baskets.data.map((basket) => (
            <div key={basket.id} className="card-surface flex flex-wrap items-center justify-between gap-4 p-5">
              <div><p className="font-semibold">{basket.title}</p><p className="text-xs text-forest-900/55">{formatDate(basket.pickupStart)} · {basket.quantityAvailable}/{basket.quantityTotal}</p></div>
              <strong>{formatPrice(basket.price)}</strong>
            </div>
          ))}</div>
        ) : <EmptyState />
      )}

      {tab === 'reservations' && (
        reservations.isPending ? <Loading /> : reservations.data?.length ? (
          <div className="space-y-3">{reservations.data.map((reservation) => (
            <div key={reservation.id} className="card-surface flex flex-wrap items-center justify-between gap-4 p-5">
              <div><p className="font-semibold">{reservation.reference}</p><p className="text-xs text-forest-900/55">{reservation.basket?.title} · x{reservation.quantity}</p></div>
              <StatusBadge status={reservation.status} />
              <strong>{formatPrice(reservation.totalAmount)}</strong>
            </div>
          ))}</div>
        ) : <EmptyState />
      )}

      {tab === 'payments' && (
        payments.isPending ? <Loading /> : payments.data?.length ? (
          <div className="space-y-3">{payments.data.map((payment) => (
            <div key={payment.id} className="card-surface flex flex-wrap items-center justify-between gap-4 p-5">
              <div><p className="font-semibold">{payment.reference || payment.gatewayReference || `Payment ${payment.id}`}</p><p className="text-xs text-forest-900/55">{payment.method}</p></div>
              <StatusBadge status={payment.status} />
              <strong>{formatPrice(payment.amount)}</strong>
            </div>
          ))}</div>
        ) : <EmptyState />
      )}

      {tab === 'reviews' && (
        reviews.isPending ? <Loading /> : reviews.data?.length ? (
          <div className="space-y-3">{reviews.data.map((review) => (
            <div key={review.id} className="card-surface flex flex-wrap items-center justify-between gap-4 p-5">
              <div><p className="font-semibold">{'★'.repeat(review.rating)}</p><p className="mt-1 text-sm text-forest-900/65">{review.comment}</p></div>
              {review.status !== 'APPROVED' && <button className="btn-outline !px-3 !py-1.5 text-xs" onClick={() => reviewAction.mutate({ id: review.id, status: 'APPROVED' })}>{t('admin.approve')}</button>}
            </div>
          ))}</div>
        ) : <EmptyState />
      )}

      {tab === 'messages' && (
        messages.isPending ? <Loading /> : messages.data?.length ? (
          <div className="space-y-3">{messages.data.map((message, index) => (
            <pre key={index} className="card-surface overflow-x-auto p-5 text-xs">{JSON.stringify(message, null, 2)}</pre>
          ))}</div>
        ) : <EmptyState />
      )}

      {tab === 'audit' && (
        <Reveal>
          <div className="card-surface mb-5 p-4">
            <input className="field" type="search" placeholder={t('admin.action')} value={auditAction} onChange={(event) => { setAuditPage(1); setAuditAction(event.target.value) }} />
          </div>
          {audit.isPending ? <Loading /> : audit.isError ? <ErrorState retry={() => audit.refetch()} /> : audit.data?.items.length ? (
            <div className="space-y-3">
              <EventList events={audit.data.items} />
              <Pager page={audit.data.page} pages={audit.data.pages} total={audit.data.total} onPage={setAuditPage} />
            </div>
          ) : <EmptyState />}
        </Reveal>
      )}

      {tab === 'security' && (
        <Reveal>
          {authEvents.isPending ? <Loading /> : authEvents.isError ? <ErrorState retry={() => authEvents.refetch()} /> : authEvents.data?.items.length ? (
            <div className="space-y-3">
              <EventList events={authEvents.data.items} />
              <Pager page={authEvents.data.page} pages={authEvents.data.pages} total={authEvents.data.total} onPage={setAuthPage} />
            </div>
          ) : <EmptyState />}
        </Reveal>
      )}

      <ConfirmDialog
        open={Boolean(confirmation)}
        title={confirmTitle}
        message={confirmMessage}
        confirmLabel={confirmLabel}
        pending={actionPending}
        onConfirm={runConfirmed}
        onCancel={() => setConfirmation(null)}
      />
    </PageShell>
  )
}

function EventList({ events }: { events: AuditEvent[] }) {
  const { t, formatDate } = useI18n()
  return (
    <div className="card-surface divide-y divide-sand-200">
      <div className="grid gap-2 px-5 py-3 text-[11px] font-bold uppercase tracking-wide text-forest-900/45 sm:grid-cols-[1.2fr_1fr_1fr_0.8fr]">
        <span>{t('admin.action')}</span>
        <span>{t('admin.actor')}</span>
        <span>{t('admin.when')}</span>
        <span>IP</span>
      </div>
      {events.map((event) => (
        <div key={event.id} className="grid gap-2 px-5 py-4 text-sm sm:grid-cols-[1.2fr_1fr_1fr_0.8fr]">
          <div>
            <code className="rounded-md bg-forest-100 px-2 py-1 text-xs font-semibold text-forest-800">{event.action}</code>
            {event.subjectType && <p className="mt-1 text-xs text-forest-900/50">{event.subjectType} #{event.subjectId}</p>}
          </div>
          <span className="text-xs text-forest-900/70">{event.actor?.email ?? event.actor?.fullName ?? '—'}</span>
          <span className="text-xs text-forest-900/70">{formatDate(event.createdAt)}</span>
          <span className="font-mono text-xs text-forest-900/50">{event.ip ?? '—'}</span>
        </div>
      ))}
    </div>
  )
}

function Pager({ page, pages, total, onPage }: { page: number; pages: number; total: number; onPage: (page: number) => void }) {
  const { t } = useI18n()
  return (
    <div className="flex flex-wrap items-center justify-between gap-3 pt-2 text-xs text-forest-900/60">
      <span>{total} · {t('admin.page', { page, pages })}</span>
      <div className="flex gap-2">
        <button type="button" className="btn-outline !px-3 !py-1.5 text-xs" disabled={page <= 1} onClick={() => onPage(page - 1)}>
          <ChevronLeft size={14} /> {t('admin.previous')}
        </button>
        <button type="button" className="btn-outline !px-3 !py-1.5 text-xs" disabled={page >= pages} onClick={() => onPage(page + 1)}>
          {t('admin.next')} <ChevronRight size={14} />
        </button>
      </div>
    </div>
  )
}
