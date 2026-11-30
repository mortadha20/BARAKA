export type Locale = 'fr' | 'en' | 'ar'

export interface ApiError {
  error?: string
  message?: string
  violations?: Record<string, string[]>
}

export interface Config {
  currency: string
  locales: Locale[]
  paymentMethods: string[]
  sandbox: boolean
  googleEnabled?: boolean
}

export interface User {
  id: number
  email: string
  roles: string[]
  firstName: string
  lastName: string
  fullName?: string
  phone?: string | null
  locale: Locale
  status?: string
  emailVerifiedAt?: string | null
  emailVerified?: boolean
  profile?: { bio?: string | null; avatarPath?: string | null; city?: string | null } | null
  merchant?: { id: number; companyName: string; status: string } | null
}

export interface Category {
  id: number
  name: string
  nameEn?: string
  nameAr?: string
  slug: string
  icon?: string
  position?: number
}

export interface Governorate {
  id: number
  name: string
  nameEn?: string
  nameAr?: string
  code?: string
}

export interface City {
  id: number
  name: string
  nameEn?: string
  nameAr?: string
  slug: string
  governorate?: Governorate
}

export interface BasketImage {
  id?: number
  path: string
  alt?: string | null
  position?: number
}

export interface PickupSlot {
  id: number
  startsAt: string
  endsAt: string
  capacity?: number
  quantityAvailable?: number
}

export interface BusinessSummary {
  id: number
  name: string
  slug?: string
  city?: string | City
  logoPath?: string | null
  coverPath?: string | null
  address?: string
  ratingAvg?: number
  ratingCount?: number
}

export interface Basket {
  id: number
  title: string
  description?: string | null
  originalPrice: number
  price: number
  quantityTotal: number
  quantityAvailable: number
  pickupStart: string
  pickupEnd: string
  imagePath?: string | null
  isActive?: boolean
  discountPercent?: number
  businessSummary?: BusinessSummary
  business?: Business
  category?: Category
  city?: City
  images?: BasketImage[]
  slots?: PickupSlot[]
}

export interface Business {
  id: number
  name: string
  slug: string
  description?: string
  address?: string
  latitude?: number | null
  longitude?: number | null
  logoPath?: string | null
  coverPath?: string | null
  pickupInstructions?: string | null
  phone?: string | null
  isActive?: boolean
  verifiedAt?: string | null
  ratingAvg?: number
  ratingCount?: number
  category?: Category
  city?: City
  baskets?: Basket[]
}

export interface Review {
  id: number
  rating: number
  comment?: string
  status?: string
  createdAt: string
  user?: { id: number; firstName: string; lastName: string; fullName?: string }
}

export interface Payment {
  id: number
  reference: string
  amount: number
  currency: string
  method: string
  status: string
  gatewayReference?: string | null
  reservationReference?: string
}

export interface Reservation {
  id: number
  reference: string
  customerName?: string | null
  customerCity?: string | null
  customerPhone?: string | null
  quantity: number
  unitPrice: number
  totalAmount: number
  status: string
  paymentMethod: string
  pickupCode: string
  pickupStart: string
  pickupEnd: string
  expiresAt?: string | null
  createdAt: string
  updatedAt?: string | null
  basket?: Basket
  slot?: PickupSlot | null
  payment?: Payment | null
}

export interface Notification {
  id: number
  title: string
  body: string
  type: string
  isRead: boolean
  createdAt: string
}

export interface Address {
  id: number
  label: string
  street: string
  latitude?: number | null
  longitude?: number | null
  isDefault: boolean
  city?: City
}

export interface Impact {
  mealsSaved: number
  activeBusinesses: number
  activeCustomers: number
  co2SavedKg: number
  label?: string | null
  recordedAt: string
  isDemo?: boolean
}

export interface Paginated<T> {
  items: T[]
  total: number
  page: number
  limit?: number
  pages: number
}

export interface MerchantProfile {
  id: number
  companyName: string
  city?: string | null
  phone?: string | null
  status: string
  businesses?: number
  user?: User
}

export interface AuditEvent {
  id: number
  action: string
  subjectType?: string | null
  subjectId?: string | null
  context?: Record<string, string | number | boolean | null>
  ip?: string | null
  createdAt: string
  actor?: { id: number; email?: string; fullName?: string } | null
}

export interface AdminOverview {
  users: number
  merchantsPending: number
  businesses: number
  baskets: number
  reservations: number
  revenue: number
  contactMessages: number
}

export interface MerchantStats {
  [key: string]: number | string
}
