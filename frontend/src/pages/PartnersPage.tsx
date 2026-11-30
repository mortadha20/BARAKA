import { useState, type FormEvent } from 'react'
import { useQuery } from '@tanstack/react-query'
import { BusinessCard } from '../components/Cards'
import { EmptyState, ErrorState, Loading, PageShell, SectionHeading } from '../components/Ui'
import { api } from '../api/endpoints'
import { useI18n } from '../hooks/useI18n'

export function PartnersPage() {
  const { t } = useI18n()
  const [search, setSearch] = useState('')
  const [query, setQuery] = useState('')
  const businesses = useQuery({ queryKey: ['businesses', query], queryFn: () => api.businesses({ q: query, limit: 48 }) })

  const submit = (event: FormEvent) => {
    event.preventDefault()
    setQuery(search)
  }

  return (
    <PageShell>
      <SectionHeading eyebrow="BARAKA" title={t('business.title')} subtitle={t('business.subtitle')} />
      <form onSubmit={submit} className="mb-8 flex max-w-xl gap-2">
        <input className="field" value={search} onChange={(e) => setSearch(e.target.value)} placeholder={t('market.search')} />
        <button className="btn-primary !px-5">{t('common.search')}</button>
      </form>
      {businesses.isPending ? (
        <Loading />
      ) : businesses.isError ? (
        <ErrorState retry={() => businesses.refetch()} />
      ) : businesses.data?.items.length ? (
        <div className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
          {businesses.data.items.map((business) => <BusinessCard key={business.id} business={business} />)}
        </div>
      ) : (
        <EmptyState />
      )}
    </PageShell>
  )
}
