import { useEffect, useRef, useState, type FormEvent } from 'react'
import { useMutation, useQuery } from '@tanstack/react-query'
import { Link, useLocation, useNavigate } from 'react-router-dom'
import { ArrowRight, MailCheck } from 'lucide-react'
import { api } from '../api/endpoints'
import { ApiClientError, isSafeRedirect } from '../api/client'
import { useAuth } from '../hooks/useAuth'
import { GoogleButton } from '../components/GoogleButton'
import { useToast } from '../hooks/useToast'
import { ErrorState, PageShell } from '../components/Ui'
import { useI18n } from '../hooks/useI18n'

type Mode = 'login' | 'register' | 'verify' | 'forgot' | 'reset'

export function AuthPage() {
  const { t, locale } = useI18n()
  const auth = useAuth()
  const toast = useToast()
  const navigate = useNavigate()
  const location = useLocation()
  const isVerifyLink = location.pathname.includes('verify-email')
  const isResetLink = location.pathname.includes('reset-password')
  const linkToken = new URLSearchParams(location.search).get('token') ?? ''
  const autoSubmitted = useRef(false)
  const [redirectTo] = useState(() => isSafeRedirect((location.state as { from?: string } | null)?.from))
  const [mode, setMode] = useState<Mode>(isVerifyLink ? 'verify' : isResetLink ? 'reset' : location.pathname.includes('inscription') ? 'register' : 'login')
  const [error, setError] = useState('')
  const [form, setForm] = useState({
    firstName: '', lastName: '', email: '', password: '', phone: '', token: linkToken,
  })

  const config = useQuery({ queryKey: ['config'], queryFn: api.config, staleTime: Infinity })

  const googleErrorFromUrl = new URLSearchParams(location.search).get('error')
  const [googleError, setGoogleError] = useState(() => {
    if ('google_access_denied' === googleErrorFromUrl) return 'Connexion Google annulée.'
    if (googleErrorFromUrl) return 'La connexion Google a échoué. Réessayez.'
    return ''
  })

  const google = useMutation({
    mutationFn: () => api.googleStart(),
    onSuccess: ({ authorizationUrl }) => {
      if (!authorizationUrl.startsWith('https://accounts.google.com/o/oauth2/v2/auth?')) {
        setGoogleError(t('auth.googleError'))
        return
      }
      sessionStorage.setItem('baraka:postLoginRedirect', redirectTo ?? '')
      window.location.assign(authorizationUrl)
    },
    onError: (err) => {
      setGoogleError(err instanceof ApiClientError && err.status === 503 ? t('auth.googleUnavailable') : t('auth.googleError'))
    },
  })

  const mutation = useMutation({
    mutationFn: async () => {
      if (mode === 'login') return auth.login(form.email, form.password)
      if (mode === 'register') return api.register({ ...form, locale })
      if (mode === 'verify') return api.verifyEmail(form.token)
      if (mode === 'forgot') return api.forgotPassword(form.email)
      return api.resetPassword(form.token, form.password)
    },
    onSuccess: async (result) => {
      setError('')
      if (mode === 'login') {
        const user = result as Awaited<ReturnType<typeof auth.login>>
        const target = redirectTo ?? (user.roles.includes('ROLE_ADMIN')
          ? '/administration'
          : user.roles.includes('ROLE_MERCHANT') ? '/espace-commercant' : '/mon-espace')
        navigate(target, { replace: true })
      } else if (mode === 'register') {
        const payload = result as { verificationToken?: string }
        if (payload.verificationToken) setForm((current) => ({ ...current, token: payload.verificationToken ?? '' }))
        setMode('verify')
        toast.success(payload.verificationToken ? t('auth.demoTokenReady') : 'Compte créé. Consultez votre e-mail.')
      } else if (mode === 'forgot') {
        const payload = result as { resetToken?: string }
        if (payload.resetToken) {
          setForm((current) => ({ ...current, token: payload.resetToken ?? '' }))
          setMode('reset')
          toast.success(t('auth.demoTokenReady'))
        } else {
          toast.success((result as { message?: string })?.message ?? t('common.saved'))
        }
      } else {
        toast.success((result as { message?: string })?.message ?? t('common.saved'))
        if (mode === 'verify' && redirectTo) navigate(redirectTo, { replace: true })
        else if (mode === 'reset' || mode === 'verify') setMode('login')
      }
    },
    onError: (err) => setError(err instanceof ApiClientError ? err.data.message : t('common.error')),
  })

  const resend = useMutation({
    mutationFn: (email: string) => api.resendVerification(email),
    onSuccess: (result) => {
      if (result.verificationToken) setForm((current) => ({ ...current, token: result.verificationToken ?? '' }))
      toast.success(result.verificationToken ? t('auth.demoTokenReady') : t('auth.requestSent'))
    },
    onError: (err) => setError(err instanceof ApiClientError ? err.data.message : t('common.error')),
  })

  useEffect(() => {
    if (isVerifyLink && mode === 'verify' && form.token && !autoSubmitted.current) {
      autoSubmitted.current = true
      mutation.mutate()
    }
  }, [form.token, isVerifyLink, mode, mutation])

  const submit = (event: FormEvent) => {
    event.preventDefault()
    mutation.mutate()
  }

  const titles: Record<Mode, string> = {
    login: t('auth.loginTitle'),
    register: t('auth.registerTitle'),
    verify: t('auth.verify'),
    forgot: t('auth.forgot'),
    reset: t('auth.reset'),
  }
  const subtitles: Record<Mode, string> = {
    login: t('auth.loginSubtitle'),
    register: t('auth.registerSubtitle'),
    verify: t('auth.verifyText'),
    forgot: 'Nous vous enverrons un lien de réinitialisation.',
    reset: 'Choisissez un nouveau mot de passe.',
  }
  const separator = locale === 'en' ? 'or' : locale === 'ar' ? 'أو' : 'ou'

  return (
    <PageShell className="max-w-6xl">
      <div className="grid overflow-hidden rounded-[2rem] border border-sand-200 bg-white lg:grid-cols-2">
        <div className="relative hidden min-h-[520px] lg:block">
          <img src="/images/hero-bowl.jpg" alt="" className="h-full w-full object-cover" />
          <div className="absolute inset-0 bg-gradient-to-t from-forest-950 via-forest-950/20 to-transparent" />
          <div className="absolute inset-x-0 bottom-0 p-10 text-white">
            <span className="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-[0.2em] text-clay-500"><MailCheck size={15} /> BARAKA</span>
            <p className="mt-4 font-display text-3xl font-semibold">{t('brand.tagline')}</p>
          </div>
        </div>
        <div className="p-7 md:p-12">
          <div className="mb-7 flex flex-wrap gap-2">
            {(['login', 'register'] as Mode[]).map((item) => (
              <button
                key={item}
                type="button"
                onClick={() => { setMode(item); setError(''); setGoogleError('') }}
                className={`rounded-full px-4 py-2 text-sm font-bold ${mode === item || (item === 'login' && ['verify', 'forgot', 'reset'].includes(mode)) ? 'bg-forest-900 text-white' : 'bg-sand-100 text-forest-800'}`}
              >
                {item === 'login' ? t('nav.login') : t('nav.register')}
              </button>
            ))}
          </div>
          <h1 className="font-display text-3xl font-semibold">{titles[mode]}</h1>
          <p className="mt-2 text-sm text-forest-900/60">{subtitles[mode]}</p>

          {(error || googleError) && <div className="mt-5"><ErrorState message={error || googleError} /></div>}

          <form onSubmit={submit} className="mt-7 space-y-4">
            {mode === 'register' && (
              <div className="grid gap-4 sm:grid-cols-2">
                <label><span className="label">{t('auth.firstName')}</span><input className="field" required minLength={2} value={form.firstName} onChange={(e) => setForm({ ...form, firstName: e.target.value })} /></label>
                <label><span className="label">{t('auth.lastName')}</span><input className="field" required minLength={2} value={form.lastName} onChange={(e) => setForm({ ...form, lastName: e.target.value })} /></label>
              </div>
            )}
            {(mode === 'login' || mode === 'register' || mode === 'forgot') && (
              <label className="block"><span className="label">{t('auth.email')}</span><input className="field" type="email" required value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} /></label>
            )}
            {mode === 'register' && (
              <label className="block"><span className="label">{t('auth.phone')} ({t('common.optional')})</span><input className="field" value={form.phone} onChange={(e) => setForm({ ...form, phone: e.target.value })} /></label>
            )}
            {['login', 'register', 'reset'].includes(mode) && (
              <label className="block"><span className="label">{t('auth.password')}</span><input className="field" type="password" required minLength={8} value={form.password} onChange={(e) => setForm({ ...form, password: e.target.value })} /></label>
            )}
            {['verify', 'reset'].includes(mode) && (
              <label className="block"><span className="label">{t('auth.token')}</span><input className="field" required value={form.token} onChange={(e) => setForm({ ...form, token: e.target.value })} /></label>
            )}
            {['verify', 'reset'].includes(mode) && form.token && (
              <div className="rounded-xl bg-sand-100 p-3 text-xs text-forest-900/65">
                <p className="font-bold text-clay-600">{t('auth.demoToken')}</p>
                <code className="mt-1 block break-all font-mono">{form.token}</code>
              </div>
            )}
            {mode === 'verify' && form.email && (
              <button type="button" disabled={resend.isPending} className="text-xs font-bold text-forest-800 hover:text-clay-600 disabled:opacity-60" onClick={() => resend.mutate(form.email)}>
                {t('auth.resendToken')}
              </button>
            )}
            <button className="btn-primary w-full" disabled={mutation.isPending}>
              {mutation.isPending ? t('common.loading') : titles[mode]} <ArrowRight size={16} />
            </button>
          </form>

          {config.data?.googleEnabled && ['login', 'register'].includes(mode) && (
            <div className="mt-6">
              <div className="mb-4 flex items-center gap-3 text-xs uppercase tracking-wide text-forest-900/45">
                <span className="h-px flex-1 bg-sand-200" />{separator}<span className="h-px flex-1 bg-sand-200" />
              </div>
              <GoogleButton onClick={() => google.mutate()} disabled={google.isPending} label={t('auth.google')} />
            </div>
          )}

          <div className="mt-6 flex flex-wrap items-center justify-between gap-3 text-sm">
            {mode === 'login' ? (
              <>
                <Link to="/inscription" className="font-semibold text-forest-800 hover:text-clay-600">{t('auth.noAccount')}</Link>
                <button className="font-semibold text-forest-800 hover:text-clay-600" onClick={() => setMode('forgot')}>{t('auth.forgot')}</button>
              </>
            ) : (
              <button className="font-semibold text-forest-800 hover:text-clay-600" onClick={() => setMode('login')}>{t('auth.hasAccount')}</button>
            )}
          </div>

          {import.meta.env.DEV && (
            <div className="mt-8 rounded-2xl bg-sand-100 p-4 text-xs text-forest-900/65">
              <p className="font-bold text-forest-900">{t('auth.demoAccounts')}</p>
              <p className="mt-1">client@demo.baraka.tn · amel@demo.baraka.tn</p>
              <p>{t('auth.demoHint')}</p>
              <p className="mt-2">Langue / Language / اللغة : {locale.toUpperCase()}</p>
            </div>
          )}
        </div>
      </div>
    </PageShell>
  )
}
