import { useState } from 'react'
import { Link, NavLink, useNavigate } from 'react-router-dom'
import { Leaf, LogOut, Menu, UserRound, X } from 'lucide-react'
import { useAuth } from '../hooks/useAuth'
import { useI18n } from '../hooks/useI18n'
import type { Locale } from '../types'

const locales: { value: Locale; label: string }[] = [
  { value: 'fr', label: 'FR' },
  { value: 'en', label: 'EN' },
  { value: 'ar', label: 'ع' },
]

function LanguageSwitcher() {
  const { locale, setLocale } = useI18n()
  return (
    <div className="flex items-center rounded-full border border-sand-200 bg-white p-0.5" aria-label="Language">
      {locales.map((item) => (
        <button
          key={item.value}
          type="button"
          onClick={() => setLocale(item.value)}
          aria-pressed={locale === item.value}
          className={`rounded-full px-2 py-1 text-[11px] font-bold transition ${
            locale === item.value ? 'bg-forest-900 text-white' : 'text-forest-800/70 hover:bg-sand-100'
          }`}
        >
          {item.label}
        </button>
      ))}
    </div>
  )
}

export function Header() {
  const [open, setOpen] = useState(false)
  const { user, isAuthenticated, logout, hasRole } = useAuth()
  const { t } = useI18n()
  const navigate = useNavigate()

  const links = [
    ['/', t('nav.home')],
    ['/paniers', t('nav.market')],
    ['/partenaires', t('nav.partners')],
    ['/devenir-partenaire', t('nav.becomePartner')],
    ['/comment-ca-marche', t('nav.how')],
    ['/a-propos', t('nav.about')],
    ['/impact', t('nav.impact')],
    ['/contact', t('nav.contact')],
  ]

  const close = () => setOpen(false)

  return (
    <header className="sticky top-0 z-50 border-b border-sand-200/80 bg-sand-50/95 backdrop-blur">
      <div className="mx-auto flex h-[72px] max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
        <Link to="/" className="flex items-center gap-2.5" onClick={close}>
          <span className="grid h-10 w-10 place-items-center rounded-xl bg-forest-900 text-white">
            <Leaf size={20} />
          </span>
          <span>
            <span className="block font-display text-xl font-bold leading-none tracking-tight">BARAKA</span>
            <span className="block text-[9px] font-semibold uppercase tracking-[0.18em] text-clay-600">Tunisie</span>
          </span>
        </Link>

        <nav className="hidden items-center gap-5 xl:flex">
          {links.map(([to, label]) => (
            <NavLink
              key={to}
              to={to}
              end={to === '/'}
              className={({ isActive }) =>
                `text-sm font-semibold transition hover:text-clay-600 ${isActive ? 'text-clay-600' : 'text-forest-900/75'}`
              }
            >
              {label}
            </NavLink>
          ))}
        </nav>

        <div className="hidden items-center gap-3 xl:flex">
          <LanguageSwitcher />
          {isAuthenticated ? (
            <>
              <Link to="/mon-espace" className="btn-outline !px-4 !py-2 text-sm">
                <UserRound size={15} /> {user?.firstName ?? t('nav.dashboard')}
              </Link>
              {hasRole('ROLE_MERCHANT') && (
                <Link to="/espace-commercant" className="text-sm font-semibold text-forest-800 hover:text-clay-600">
                  {t('nav.merchant')}
                </Link>
              )}
              {hasRole('ROLE_ADMIN') && (
                <Link to="/administration" className="text-sm font-semibold text-forest-800 hover:text-clay-600">
                  {t('nav.admin')}
                </Link>
              )}
              <button
                type="button"
                aria-label={t('nav.logout')}
                onClick={() => void logout().then(() => navigate('/'))}
                className="rounded-full p-2 text-forest-800 hover:bg-sand-100"
              >
                <LogOut size={17} />
              </button>
            </>
          ) : (
            <>
              <Link to="/connexion" className="btn-outline !px-4 !py-2 text-sm">
                {t('nav.login')}
              </Link>
              <Link to="/inscription" className="btn-primary !px-4 !py-2 text-sm">
                {t('nav.register')}
              </Link>
            </>
          )}
        </div>

        <button
          type="button"
          className="rounded-xl p-2 text-forest-900 xl:hidden"
          aria-label="Menu"
          onClick={() => setOpen((value) => !value)}
        >
          {open ? <X size={24} /> : <Menu size={24} />}
        </button>
      </div>

      {open && (
        <div className="border-t border-sand-200 bg-white px-4 py-4 xl:hidden">
          <div className="mb-4 flex items-center justify-between">
            <LanguageSwitcher />
            {isAuthenticated && (
              <button
                type="button"
                className="inline-flex items-center gap-2 text-sm font-semibold text-forest-800"
                onClick={() => void logout().then(() => { navigate('/'); close() })}
              >
                <LogOut size={15} /> {t('nav.logout')}
              </button>
            )}
          </div>
          <nav className="grid gap-1">
            {links.map(([to, label]) => (
              <NavLink
                key={to}
                to={to}
                end={to === '/'}
                onClick={close}
                className={({ isActive }) =>
                  `rounded-xl px-3 py-2.5 text-sm font-semibold ${isActive ? 'bg-forest-100 text-forest-900' : 'text-forest-900/75'}`
                }
              >
                {label}
              </NavLink>
            ))}
            {isAuthenticated ? (
              <>
                <NavLink to="/mon-espace" onClick={close} className="rounded-xl px-3 py-2.5 text-sm font-semibold">
                  {t('nav.dashboard')}
                </NavLink>
                {hasRole('ROLE_MERCHANT') && (
                  <NavLink to="/espace-commercant" onClick={close} className="rounded-xl px-3 py-2.5 text-sm font-semibold">
                    {t('nav.merchant')}
                  </NavLink>
                )}
                {hasRole('ROLE_ADMIN') && (
                  <NavLink to="/administration" onClick={close} className="rounded-xl px-3 py-2.5 text-sm font-semibold">
                    {t('nav.admin')}
                  </NavLink>
                )}
              </>
            ) : (
              <div className="mt-2 grid grid-cols-2 gap-2">
                <Link to="/connexion" onClick={close} className="btn-outline text-sm">
                  {t('nav.login')}
                </Link>
                <Link to="/inscription" onClick={close} className="btn-primary text-sm">
                  {t('nav.register')}
                </Link>
              </div>
            )}
          </nav>
        </div>
      )}
    </header>
  )
}
