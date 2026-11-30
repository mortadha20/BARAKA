import { useRef } from 'react'
import { ImagePlus } from 'lucide-react'
import { imageUrl } from '../utils'

interface ImageUploadProps {
  label: string
  value: string
  onFile: (file: File) => void
  hint?: string
  busy?: boolean
  buttonLabel?: string
}

export function ImageUpload({ label, value, onFile, hint, busy = false, buttonLabel = 'Choisir une image' }: ImageUploadProps) {
  const inputRef = useRef<HTMLInputElement>(null)

  return (
    <div>
      <span className="label">{label}</span>
      <div className="mt-2 flex items-center gap-4">
        <div className="h-20 w-20 shrink-0 overflow-hidden rounded-xl border border-sand-200 bg-sand-100">
          {value ? (
            <img src={imageUrl(value)} alt="" className="h-full w-full object-cover" />
          ) : (
            <span className="grid h-full w-full place-items-center text-forest-900/35"><ImagePlus size={24} /></span>
          )}
        </div>
        <div>
          <input
            ref={inputRef}
            type="file"
            accept="image/jpeg,image/png,image/webp"
            className="hidden"
            onChange={(event) => {
              const file = event.target.files?.[0]
              if (file) onFile(file)
              event.target.value = ''
            }}
          />
          <button
            type="button"
            disabled={busy}
            onClick={() => inputRef.current?.click()}
            className="btn-outline !px-3 !py-2 text-xs disabled:opacity-60"
          >
            {busy ? '…' : buttonLabel}
          </button>
          {hint && <p className="mt-1 text-xs text-forest-900/50">{hint}</p>}
        </div>
      </div>
    </div>
  )
}
