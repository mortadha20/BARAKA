export function imageUrl(path?: string | null): string {
  if (!path || path.includes('..') || path.startsWith('//')) return '/brand/favicon.svg'
  if (path.startsWith('http://') || path.startsWith('https://') || path.startsWith('/')) return path
  return `/uploads/${path}`
}

export function initials(first?: string, last?: string): string {
  return `${first?.[0] ?? ''}${last?.[0] ?? ''}`.toUpperCase() || 'B'
}

export function clamp(value: number, min: number, max: number): number {
  return Math.min(max, Math.max(min, value))
}

export function tndToMillimes(amount: number): number {
  return Math.round(amount * 1000)
}

export function slugToTitle(value: string): string {
  return value.replaceAll('-', ' ').replace(/\b\w/g, (letter) => letter.toUpperCase())
}
