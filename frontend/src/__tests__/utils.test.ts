import { describe, expect, it } from 'vitest'
import { clamp, imageUrl, initials, slugToTitle, tndToMillimes } from '../utils'

describe('utils', () => {
  it('normalizes image paths', () => {
    expect(imageUrl(null)).toBe('/brand/favicon.svg')
    expect(imageUrl('basket.jpg')).toBe('/uploads/basket.jpg')
    expect(imageUrl('/images/hero.jpg')).toBe('/images/hero.jpg')
    expect(imageUrl('https://example.com/a.jpg')).toBe('https://example.com/a.jpg')
    expect(imageUrl('//evil.example/a.jpg')).toBe('/brand/favicon.svg')
    expect(imageUrl('/uploads/../secret.jpg')).toBe('/brand/favicon.svg')
  })

  it('builds initials with a brand fallback', () => {
    expect(initials('Amel', 'Benali')).toBe('AB')
    expect(initials()).toBe('B')
  })

  it('clamps values', () => {
    expect(clamp(12, 0, 10)).toBe(10)
    expect(clamp(-3, 0, 10)).toBe(0)
    expect(clamp(5, 0, 10)).toBe(5)
  })

  it('converts Tunisian dinars to integer millimes', () => {
    expect(tndToMillimes(12.5)).toBe(12500)
    expect(tndToMillimes(0.125)).toBe(125)
  })

  it('turns slugs into titles', () => {
    expect(slugToTitle('paniers-du-jour')).toBe('Paniers Du Jour')
  })
})
