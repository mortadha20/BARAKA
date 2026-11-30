import { useState, type FormEvent } from 'react'
import { useMutation } from '@tanstack/react-query'
import { Mail, MapPin, Send } from 'lucide-react'
import { api } from '../api/endpoints'
import { ApiClientError } from '../api/client'
import { useToast } from '../hooks/useToast'
import { ErrorState, PageShell } from '../components/Ui'
import { useI18n } from '../hooks/useI18n'

export function ContactPage() {
  const { t, locale } = useI18n()
  const toast = useToast()
  const [form, setForm] = useState({ name: '', email: '', subject: '', body: '' })
  const [newsletterEmail, setNewsletterEmail] = useState('')
  const [error, setError] = useState('')

  const contact = useMutation({
    mutationFn: () => api.contact({ ...form, locale }),
    onSuccess: () => {
      toast.success(t('contact.success'))
      setForm({ name: '', email: '', subject: '', body: '' })
      setError('')
    },
    onError: (err) => setError(err instanceof ApiClientError ? err.data.message : t('common.error')),
  })

  const subscribe = useMutation({
    mutationFn: () => api.subscribe(newsletterEmail, locale),
    onSuccess: () => {
      toast.success(t('newsletter.success'))
      setNewsletterEmail('')
    },
    onError: (err) => toast.error(err instanceof ApiClientError ? err.data.message : t('common.error')),
  })

  const submit = (event: FormEvent) => {
    event.preventDefault()
    contact.mutate()
  }

  return (
    <PageShell>
      <div className="grid gap-12 lg:grid-cols-[0.8fr_1.2fr]">
        <div>
          <p className="text-xs font-bold uppercase tracking-[0.2em] text-clay-600">BARAKA</p>
          <h1 className="mt-3 font-display text-4xl font-semibold">{t('contact.title')}</h1>
          <p className="mt-4 text-forest-900/65">{t('contact.subtitle')}</p>
          <div className="mt-8 space-y-4 text-sm text-forest-900/70">
            <p className="flex items-center gap-2"><MapPin size={17} className="text-clay-600" /> Tunis, Tunisie</p>
            <p className="flex items-center gap-2"><Mail size={17} className="text-clay-600" /> bonjour@baraka.tn</p>
          </div>
          <div className="mt-10 rounded-[1.75rem] bg-forest-900 p-7 text-white">
            <h2 className="font-display text-2xl font-semibold">{t('newsletter.title')}</h2>
            <p className="mt-2 text-sm text-white/65">{t('newsletter.text')}</p>
            <form
              className="mt-5 flex flex-col gap-2 sm:flex-row"
              onSubmit={(event) => { event.preventDefault(); subscribe.mutate() }}
            >
              <input className="field !border-white/20 !bg-white/10 !text-white placeholder:text-white/40" type="email" required value={newsletterEmail} onChange={(e) => setNewsletterEmail(e.target.value)} placeholder={t('newsletter.placeholder')} />
              <button className="btn-primary shrink-0" disabled={subscribe.isPending}>{t('newsletter.subscribe')}</button>
            </form>
          </div>
        </div>
        <form onSubmit={submit} className="card-surface p-7 md:p-10">
          {error && <div className="mb-5"><ErrorState message={error} /></div>}
          <div className="grid gap-5 sm:grid-cols-2">
            <label>
              <span className="label">{t('contact.name')} *</span>
              <input className="field" required minLength={2} value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} />
            </label>
            <label>
              <span className="label">{t('contact.email')} *</span>
              <input className="field" type="email" required value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} />
            </label>
          </div>
          <label className="mt-5 block">
            <span className="label">{t('contact.subject')} ({t('common.optional')})</span>
            <input className="field" value={form.subject} onChange={(e) => setForm({ ...form, subject: e.target.value })} />
          </label>
          <label className="mt-5 block">
            <span className="label">{t('contact.message')} *</span>
            <textarea className="field min-h-40" required minLength={10} value={form.body} onChange={(e) => setForm({ ...form, body: e.target.value })} />
          </label>
          <button className="btn-primary mt-6" disabled={contact.isPending}>
            <Send size={16} /> {contact.isPending ? t('common.loading') : t('contact.send')}
          </button>
        </form>
      </div>
    </PageShell>
  )
}
