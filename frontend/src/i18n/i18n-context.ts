import { createContext } from 'react'
import type { Locale } from '../types'

export interface I18nValue {
  locale: Locale
  dir: 'ltr' | 'rtl'
  setLocale: (locale: Locale) => void
  t: (key: string, variables?: Record<string, string | number>) => string
  formatPrice: (millimes: number) => string
  formatDate: (value?: string | null, options?: Intl.DateTimeFormatOptions) => string
}

export const I18nContext = createContext<I18nValue | null>(null)
