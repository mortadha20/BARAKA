import { useEffect, useRef, useState, type ReactNode } from 'react'

function shouldStartVisible(): boolean {
  if (typeof window === 'undefined' || !('IntersectionObserver' in window)) return true
  return window.matchMedia('(prefers-reduced-motion: reduce)').matches
}

export function Reveal({ children, className = '', delay = 0 }: { children: ReactNode; className?: string; delay?: number }) {
  const ref = useRef<HTMLDivElement>(null)
  const [visible, setVisible] = useState(shouldStartVisible)

  useEffect(() => {
    if (visible || !ref.current) return
    const observer = new IntersectionObserver((entries) => {
      if (entries.some((entry) => entry.isIntersecting)) {
        setVisible(true)
        observer.disconnect()
      }
    }, { threshold: 0.12, rootMargin: '0px 0px -40px' })
    observer.observe(ref.current)
    return () => observer.disconnect()
  }, [visible])

  return (
    <div ref={ref} className={`${visible ? 'reveal' : 'opacity-0'} ${className}`} style={visible ? { animationDelay: `${delay}ms` } : undefined}>
      {children}
    </div>
  )
}
