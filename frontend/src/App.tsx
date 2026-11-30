import { lazy, Suspense } from 'react'
import { Outlet, Route, Routes } from 'react-router-dom'
import { Layout } from './components/Layout'
import { Loading } from './components/Ui'
import { RequireAuth } from './components/RequireAuth'
import { AboutPage } from './pages/AboutPage'
import { AuthPage } from './pages/AuthPage'
import { BasketDetailPage } from './pages/BasketDetailPage'
import { BusinessDetailPage } from './pages/BusinessDetailPage'
import { ContactPage } from './pages/ContactPage'
import { DashboardPage } from './pages/DashboardPage'
import { GoogleCallbackPage } from './pages/GoogleCallbackPage'
import { HomePage } from './pages/HomePage'
import { HowItWorksPage } from './pages/HowItWorksPage'
import { ImpactPage } from './pages/ImpactPage'
import { MarketplacePage } from './pages/MarketplacePage'
import { NotFoundPage } from './pages/NotFoundPage'
import { PartnerPage } from './pages/PartnerPage'
import { PartnersPage } from './pages/PartnersPage'

const AdminDashboardPage = lazy(() => import('./pages/AdminDashboardPage').then((module) => ({ default: module.AdminDashboardPage })))
const MerchantDashboardPage = lazy(() => import('./pages/MerchantDashboardPage').then((module) => ({ default: module.MerchantDashboardPage })))

export default function App() {
  return (
    <Suspense fallback={<div className="mx-auto max-w-7xl px-4 py-20"><Loading /></div>}>
      <Routes>
        <Route element={<Layout />}>
          <Route index element={<HomePage />} />
          <Route path="paniers" element={<MarketplacePage />} />
          <Route path="paniers/:id" element={<BasketDetailPage />} />
          <Route path="partenaires" element={<PartnersPage />} />
          <Route path="partenaires/:id" element={<BusinessDetailPage />} />
          <Route path="devenir-partenaire" element={<PartnerPage />} />
          <Route path="comment-ca-marche" element={<HowItWorksPage />} />
          <Route path="a-propos" element={<AboutPage />} />
          <Route path="impact" element={<ImpactPage />} />
          <Route path="contact" element={<ContactPage />} />
          <Route path="connexion" element={<AuthPage />} />
          <Route path="inscription" element={<AuthPage />} />
          <Route path="verify-email" element={<AuthPage />} />
          <Route path="reset-password" element={<AuthPage />} />
          <Route path="auth/google/callback" element={<GoogleCallbackPage />} />
          <Route element={<RequireAuth><Outlet /></RequireAuth>}>
            <Route path="mon-espace" element={<DashboardPage />} />
            <Route element={<RequireAuth role="ROLE_MERCHANT"><Outlet /></RequireAuth>}>
              <Route path="espace-commercant" element={<MerchantDashboardPage />} />
            </Route>
            <Route element={<RequireAuth role="ROLE_ADMIN"><Outlet /></RequireAuth>}>
              <Route path="administration" element={<AdminDashboardPage />} />
            </Route>
          </Route>
          <Route path="*" element={<NotFoundPage />} />
        </Route>
      </Routes>
    </Suspense>
  )
}
