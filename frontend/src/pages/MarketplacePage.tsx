import { useEffect, useState, type FormEvent } from 'react'
import { useQuery } from '@tanstack/react-query'
import { useSearchParams } from 'react-router-dom'
import { SlidersHorizontal } from 'lucide-react'
import { api, type BasketFilters } from '../api/endpoints'
import { BasketCard } from '../components/Cards'
import { EmptyState, ErrorState, Loading, PageShell, SectionHeading } from '../components/Ui'
import { useI18n } from '../hooks/useI18n'
import { tndToMillimes } from '../utils'

export function MarketplacePage() {
  const { t } = useI18n()
  const [params, setParams] = useSearchParams()
  const [search, setSearch] = useState(params.get('q') ?? '')
  const [category, setCategory] = useState(params.get('category') ?? '')
  const [city, setCity] = useState(params.get('city') ?? '')
  const [sort, setSort] = useState(params.get('sort') ?? 'newest')
  const [minPrice, setMinPrice] = useState(params.get('minPrice') ?? '')
  const [maxPrice, setMaxPrice] = useState(params.get('maxPrice') ?? '')
  const [minDiscount, setMinDiscount] = useState(params.get('minDiscount') ?? '')

  const filters: BasketFilters = {
    q: params.get('q') ?? undefined,
    category: params.get('category') ?? undefined,
    city: params.get('city') ?? undefined,
    sort: params.get('sort') ?? undefined,
    minPrice: params.get('minPrice') ? tndToMillimes(Number(params.get('minPrice'))) : undefined,
    maxPrice: params.get('maxPrice') ? tndToMillimes(Number(params.get('maxPrice'))) : undefined,
    minDiscount: params.get('minDiscount') ? Number(params.get('minDiscount')) : undefined,
    page: params.get('page') ? Number(params.get('page')) : 1,
    limit: 12,
  }

  const baskets = useQuery({ queryKey: ['baskets', filters], queryFn: () => api.baskets(filters) })
  const categories = useQuery({ queryKey: ['categories'], queryFn: api.categories })
  const cities = useQuery({ queryKey: ['cities'], queryFn: api.cities })

  useEffect(() => {
    let active = true
    queueMicrotask(() => {
      if (!active) return
      setSearch(params.get('q') ?? '')
      setCategory(params.get('category') ?? '')
      setCity(params.get('city') ?? '')
      setSort(params.get('sort') ?? 'newest')
      setMinPrice(params.get('minPrice') ?? '')
      setMaxPrice(params.get('maxPrice') ?? '')
      setMinDiscount(params.get('minDiscount') ?? '')
    })
    return () => { active = false }
  }, [params])

  const update = (next: Record<string, string | number>) => {
    const updated = new URLSearchParams(params)
    Object.entries(next).forEach(([key, value]) => {
      if (value === '' || value === 0) updated.delete(key)
      else updated.set(key, String(value))
    })
    if (!('page' in next)) updated.delete('page')
    setParams(updated)
  }

  const submit = (event: FormEvent) => {
    event.preventDefault()
    update({ q: search, category, city, sort, minPrice, maxPrice, minDiscount: Number(minDiscount) })
  }

  const reset = () => setParams(new URLSearchParams())

  return (
    <PageShell>
      <SectionHeading eyebrow="BARAKA" title={t('market.title')} subtitle={t('market.subtitle')} />

      <form onSubmit={submit} className="card-surface mb-8 grid gap-4 p-4 md:grid-cols-3 lg:grid-cols-6">
        <label className="md:col-span-3 lg:col-span-2">
          <span className="label">{t('common.search')}</span>
          <input className="field" value={search} onChange={(e) => setSearch(e.target.value)} placeholder={t('market.search')} />
        </label>
        <label>
          <span className="label">{t('market.category')}</span>
          <select className="field" value={category} onChange={(e) => { setCategory(e.target.value); update({ category: e.target.value }) }}>
            <option value="">{t('common.all')}</option>
            {categories.data?.map((item) => <option key={item.id} value={item.slug}>{item.name}</option>)}
          </select>
        </label>
        <label>
          <span className="label">{t('market.city')}</span>
          <select className="field" value={city} onChange={(e) => { setCity(e.target.value); update({ city: e.target.value }) }}>
            <option value="">{t('common.all')}</option>
            {cities.data?.map((item) => <option key={item.id} value={item.slug}>{item.name}</option>)}
          </select>
        </label>
        <label>
          <span className="label">{t('market.sort')}</span>
          <select className="field" value={sort} onChange={(e) => { setSort(e.target.value); update({ sort: e.target.value }) }}>
            <option value="newest">{t('market.sort.newest')}</option>
            <option value="price_asc">{t('market.sort.priceAsc')}</option>
            <option value="price_desc">{t('market.sort.priceDesc')}</option>
            <option value="popular">{t('market.sort.popular')}</option>
          </select>
        </label>
        <div className="flex items-end gap-2 lg:col-span-1">
          <button type="submit" className="btn-primary h-[44px] flex-1 !px-3 text-sm">
            <SlidersHorizontal size={15} /> {t('common.search')}
          </button>
        </div>
        <label className="md:col-span-1">
          <span className="label">{t('market.maxPrice')}</span>
          <input className="field" type="number" min={0} step="0.001" value={maxPrice} onChange={(e) => setMaxPrice(e.target.value)} placeholder="50.000" />
        </label>
        <label>
          <span className="label">{t('market.minPrice')}</span>
          <input className="field" type="number" min={0} step="0.001" value={minPrice} onChange={(e) => setMinPrice(e.target.value)} placeholder="1.000" />
        </label>
        <label>
          <span className="label">{t('market.minDiscount')} %</span>
          <input className="field" type="number" min={0} max={100} value={minDiscount} onChange={(e) => setMinDiscount(e.target.value)} placeholder="30" />
        </label>
        <div className="flex items-end md:col-span-1">
          <button type="button" className="btn-outline h-[44px] w-full !px-3 text-sm" onClick={reset}>
            {t('market.reset')}
          </button>
        </div>
      </form>

      {baskets.isPending ? (
        <Loading />
      ) : baskets.isError ? (
        <ErrorState retry={() => baskets.refetch()} />
      ) : baskets.data?.items.length ? (
        <>
          <p className="mb-5 text-sm font-semibold text-forest-900/60">
            {t('market.results', { count: baskets.data.total })}
          </p>
          <div className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            {baskets.data.items.map((basket) => <BasketCard key={basket.id} basket={basket} />)}
          </div>
          {baskets.data.pages > 1 && (
            <div className="mt-10 flex items-center justify-center gap-2">
              {Array.from({ length: baskets.data.pages }, (_, index) => index + 1).map((page) => (
                <button
                  key={page}
                  type="button"
                  onClick={() => update({ page })}
                  className={`h-10 w-10 rounded-full text-sm font-bold ${page === baskets.data?.page ? 'bg-forest-900 text-white' : 'bg-white text-forest-800'}`}
                >
                  {page}
                </button>
              ))}
            </div>
          )}
        </>
      ) : (
        <EmptyState action={<button className="btn-outline" onClick={reset}>{t('market.reset')}</button>} />
      )}
    </PageShell>
  )
}
