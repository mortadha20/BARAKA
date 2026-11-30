import { useEffect, useRef, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { useAuth } from '../hooks/useAuth'
import { ErrorState, Loading, PageShell } from '../components/Ui'
import { isSafeRedirect } from '../api/client'
import { useI18n } from '../hooks/useI18n'

function initialFailure(): { code: string; failed: boolean } {
  if (typeof window === 'undefined') return { code: '', failed: true }
  const params = new URLSearchParams(window.location.search)
  return { code: params.get('code') ?? '', failed: Boolean(params.get('error')) || '' === (params.get('code') ?? '') }
}

export function GoogleCallbackPage() {
  const { t, locale } = useI18n()
  const { loginWithGoogleCode } = useAuth()
  const navigate = useNavigate()
  const started = useRef(false)
  const [initial] = useState(initialFailure)
  const [failed, setFailed] = useState(initial.failed)
  const [message, setMessage] = useState('Finalisation de la connexion...')

  useEffect(() => {
    if (started.current) return
    started.current = true
    const stored = sessionStorage.getItem('baraka:postLoginRedirect') ?? ''
    sessionStorage.removeItem('baraka:postLoginRedirect')
    if (failed) return
    const safeRedirect = isSafeRedirect(stored)
    const fallback = (userRoles: string[]) => userRoles.includes('ROLE_ADMIN')
      ? '/administration'
      : userRoles.includes('ROLE_MERCHANT') ? '/espace-commercant' : '/mon-espace'

    void loginWithGoogleCode(initial.code)
      .then((user) => navigate(safeRedirect ?? fallback(user.roles), { replace: true }))
      .catch(() => { setMessage(''); setFailed(true) })
  }, [failed, initial.code, loginWithGoogleCode, navigate])

  return (
    <PageShell>
      <div className="mx-auto max-w-lg">
        {failed ? (
          <ErrorState message={t('auth.googleError')} retry={() => window.location.assign('/connexion')} />
        ) : (
          <Loading label={locale === 'en' ? 'Signing you in...' : message} />
        )}
      </div>
    </PageShell>
  )
}
