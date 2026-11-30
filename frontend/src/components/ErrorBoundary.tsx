import { Component, type ErrorInfo, type ReactNode } from 'react'

interface Props {
  children: ReactNode
}

interface State {
  hasError: boolean
}

export class ErrorBoundary extends Component<Props, State> {
  state: State = { hasError: false }

  static getDerivedStateFromError(): State {
    return { hasError: true }
  }

  componentDidCatch(error: Error, info: ErrorInfo): void {
    console.error('BARAKA UI error:', error.message, info.componentStack)
  }

  render(): ReactNode {
    if (!this.state.hasError) return this.props.children

    return (
      <main className="grid min-h-screen place-items-center bg-sand-50 px-4 text-center">
        <div className="card-surface max-w-md p-8">
          <p className="text-xs font-bold uppercase tracking-[0.2em] text-clay-600">BARAKA</p>
          <h1 className="mt-3 font-display text-2xl font-semibold">Une erreur est survenue.</h1>
          <p className="mt-3 text-sm text-forest-900/65">La page n’a pas pu s’afficher. Rechargez pour réessayer.</p>
          <button className="btn-primary mt-6" type="button" onClick={() => window.location.reload()}>
            Recharger la page
          </button>
        </div>
      </main>
    )
  }
}
