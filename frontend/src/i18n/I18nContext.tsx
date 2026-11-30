import { useCallback, useEffect, useMemo, useState, type ReactNode } from 'react'
import { dictionaries } from './dictionaries'
import type { Locale } from '../types'
import { I18nContext, type I18nValue } from './i18n-context'

const STORAGE_KEY = 'baraka.locale'

function initialLocale(): Locale {
  const stored = localStorage.getItem(STORAGE_KEY)
  if (stored === 'fr' || stored === 'en' || stored === 'ar') return stored
  const browser = navigator.language.slice(0, 2)
  if (browser === 'fr' || browser === 'en' || browser === 'ar') return browser
  return 'fr'
}

export function I18nProvider({ children }: { children: ReactNode }) {
  const [locale, setLocaleState] = useState<Locale>(initialLocale)

  useEffect(() => {
    localStorage.setItem(STORAGE_KEY, locale)
    document.documentElement.lang = locale
    document.documentElement.dir = locale === 'ar' ? 'rtl' : 'ltr'
  }, [locale])

  const setLocale = useCallback((next: Locale) => setLocaleState(next), [])

  const t = useCallback(
    (key: string, variables?: Record<string, string | number>) => {
      let value = dictionaries[locale][key] ?? dictionaries.fr[key] ?? key
      if (variables) {
        Object.entries(variables).forEach(([name, replacement]) => {
          value = value.replaceAll(`{${name}}`, String(replacement))
        })
      }
      return value
    },
    [locale],
  )

  const formatPrice = useCallback(
    (millimes: number) => {
      const amount = millimes / 1000
      const formatter = new Intl.NumberFormat(locale === 'ar' ? 'ar-TN' : 'fr-TN', {
        style: 'currency',
        currency: 'TND',
        minimumFractionDigits: amount % 1 === 0 ? 0 : 3,
        maximumFractionDigits: 3,
      })
      return formatter.format(amount)
    },
    [locale],
  )

  const formatDate = useCallback(
    (value?: string | null, options?: Intl.DateTimeFormatOptions) => {
      if (!value) return '—'
      const date = new Date(value)
      if (Number.isNaN(date.getTime())) return '—'

      return new Intl.DateTimeFormat(locale === 'ar' ? 'ar-TN' : locale === 'en' ? 'en-GB' : 'fr-TN', {
        day: 'numeric',
        month: 'short',
        hour: '2-digit',
        minute: '2-digit',
        ...options,
      }).format(date)
    },
    [locale],
  )

  const value = useMemo<I18nValue>(
    () => ({ locale, dir: locale === 'ar' ? 'rtl' : 'ltr', setLocale, t, formatPrice, formatDate }),
    [locale, setLocale, t, formatPrice, formatDate],
  )

  return <I18nContext.Provider value={value}>{children}</I18nContext.Provider>
}
