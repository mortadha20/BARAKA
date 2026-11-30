import { renderHook } from '@testing-library/react'
import type { ReactNode } from 'react'
import { describe, expect, it } from 'vitest'
import { I18nProvider } from '../i18n/I18nContext'
import { useI18n } from '../hooks/useI18n'

describe('formatDate', () => {
  it('returns a placeholder for missing or invalid dates', () => {
    const wrapper = ({ children }: { children: ReactNode }) => <I18nProvider>{children}</I18nProvider>
    const { result } = renderHook(() => useI18n(), { wrapper })

    expect(result.current.formatDate()).toBe('—')
    expect(result.current.formatDate(null)).toBe('—')
    expect(result.current.formatDate('not-a-date')).toBe('—')
  })
})
