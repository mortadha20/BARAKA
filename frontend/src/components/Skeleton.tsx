export function SkeletonGrid({ count = 4 }: { count?: number }) {
  return (
    <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-4" aria-hidden="true">
      {Array.from({ length: count }, (_, index) => (
        <div key={index} className="card-surface space-y-3 p-6">
          <div className="skeleton h-3 w-1/2 rounded-full" />
          <div className="skeleton h-8 w-2/3 rounded-full" />
          <div className="skeleton h-3 w-full rounded-full" />
        </div>
      ))}
    </div>
  )
}
