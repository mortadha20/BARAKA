import { Link } from 'react-router-dom'
import { AtSign, Leaf, Mail, MapPin } from 'lucide-react'
import { useI18n } from '../hooks/useI18n'

const CURRENT_YEAR = new Date().getFullYear()

export function Footer() {
  const { t } = useI18n()
  const year = CURRENT_YEAR
  return (
    <footer className="bg-forest-950 text-sand-100">
      <div className="mx-auto grid max-w-7xl gap-10 px-4 py-14 sm:px-6 md:grid-cols-4 lg:px-8">
        <div>
          <div className="flex items-center gap-2.5">
            <span className="grid h-10 w-10 place-items-center rounded-xl bg-clay-500 text-forest-950">
              <Leaf size={20} />
            </span>
            <span className="font-display text-xl font-bold">BARAKA</span>
          </div>
          <p className="mt-4 max-w-xs text-sm leading-relaxed text-sand-100/65">{t('footer.tagline')}</p>
        </div>
        <div>
          <h3 className="mb-3 text-sm font-bold uppercase tracking-wider text-clay-500">{t('footer.explore')}</h3>
          <ul className="space-y-2 text-sm text-sand-100/70">
            <li><Link className="hover:text-clay-500" to="/paniers">{t('nav.market')}</Link></li>
            <li><Link className="hover:text-clay-500" to="/partenaires">{t('nav.partners')}</Link></li>
            <li><Link className="hover:text-clay-500" to="/impact">{t('nav.impact')}</Link></li>
            <li><Link className="hover:text-clay-500" to="/a-propos">{t('nav.about')}</Link></li>
          </ul>
        </div>
        <div>
          <h3 className="mb-3 text-sm font-bold uppercase tracking-wider text-clay-500">{t('footer.company')}</h3>
          <ul className="space-y-2 text-sm text-sand-100/70">
            <li><Link className="hover:text-clay-500" to="/comment-ca-marche">{t('nav.how')}</Link></li>
            <li><Link className="hover:text-clay-500" to="/contact">{t('nav.contact')}</Link></li>
            <li><Link className="hover:text-clay-500" to="/inscription">{t('nav.register')}</Link></li>
            <li><Link className="hover:text-clay-500" to="/connexion">{t('nav.login')}</Link></li>
          </ul>
        </div>
        <div>
          <h3 className="mb-3 text-sm font-bold uppercase tracking-wider text-clay-500">{t('nav.contact')}</h3>
          <ul className="space-y-3 text-sm text-sand-100/70">
            <li className="flex items-center gap-2"><MapPin size={15} /> Tunis, Tunisie</li>
            <li className="flex items-center gap-2"><Mail size={15} /> bonjour@baraka.tn</li>
            <li className="flex items-center gap-2"><AtSign size={15} /> @baraka.tn</li>
          </ul>
        </div>
      </div>
      <div className="border-t border-white/10 px-4 py-5 text-center text-xs text-sand-100/45">
        <p>{t('footer.legal')}</p>
        <p className="mt-1">{t('footer.rights', { year })}</p>
      </div>
    </footer>
  )
}
