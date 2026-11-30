import { useEffect } from 'react'
import { Outlet, useLocation } from 'react-router-dom'
import { Footer } from './Footer'
import { Header } from './Header'

const pageTitles: Record<string, string> = {
  '/': 'Accueil',
  '/paniers': 'Paniers',
  '/partenaires': 'Partenaires',
  '/devenir-partenaire': 'Devenir partenaire',
  '/comment-ca-marche': 'Comment ça marche',
  '/a-propos': 'À propos',
  '/impact': 'Impact',
  '/contact': 'Contact',
  '/connexion': 'Connexion',
  '/inscription': 'Inscription',
  '/mon-espace': 'Mon espace',
  '/espace-commercant': 'Espace commerçant',
  '/administration': 'Administration',
}

export function Layout() {
  const { pathname } = useLocation()
  useEffect(() => {
    window.scrollTo({ top: 0, behavior: 'instant' })
    const section = pageTitles[pathname] ?? (pathname.startsWith('/auth/google/callback') ? 'Connexion Google' : 'BARAKA')
    document.title = `${section} — BARAKA`
  }, [pathname])
  return (
    <div className="flex min-h-screen flex-col bg-sand-50">
      <Header />
      <div className="flex-1">
        <Outlet />
      </div>
      <Footer />
    </div>
  )
}
