import { apiDelete, apiGet, apiPatch, apiPost, queryString } from './client'
import type {
  AdminOverview,
  Address,
  AuditEvent,
  Basket,
  Business,
  Category,
  City,
  Config,
  Governorate,
  Impact,
  MerchantProfile,
  MerchantStats,
  Notification,
  Paginated,
  Payment,
  Reservation,
  Review,
  User,
} from '../types'

export interface BasketFilters {
  q?: string
  category?: string
  city?: string
  minPrice?: number
  maxPrice?: number
  minDiscount?: number
  sort?: string
  page?: number
  limit?: number
}

export const api = {
  config: () => apiGet<Config>('/api/config'),
  categories: () => apiGet<Category[]>('/api/catalog/categories'),
  governorates: () => apiGet<Governorate[]>('/api/catalog/governorates'),
  cities: () => apiGet<City[]>('/api/catalog/cities'),
  impact: () => apiGet<Impact>('/api/impact'),

  baskets: (filters: BasketFilters = {}) =>
    apiGet<Paginated<Basket>>(`/api/baskets${queryString({ ...filters })}`),
  basket: (id: number) => apiGet<Basket>(`/api/baskets/${id}`),
  businesses: (filters: { q?: string; category?: string; city?: string; page?: number; limit?: number } = {}) =>
    apiGet<Paginated<Business>>(`/api/businesses${queryString({ ...filters })}`),
  business: (id: number) => apiGet<Business>(`/api/businesses/${id}`),
  reviews: (businessId: number) => apiGet<Review[]>(`/api/businesses/${businessId}/reviews`),

  login: (email: string, password: string) =>
    apiPost<{ accessToken: string; expiresAt: string; user: User }>(
      '/api/auth/login',
      { email, password },
      { retry: false },
    ),
  register: (data: {
    firstName: string
    lastName: string
    email: string
    password: string
    phone?: string
    locale: string
  }) => apiPost<{ message: string; verificationToken?: string }>('/api/auth/register', data),
  verifyEmail: (token: string) => apiPost<{ message: string; user: User }>('/api/auth/verify-email', { token }),
  resendVerification: (email: string) =>
    apiPost<{ message: string; verificationToken?: string }>('/api/auth/resend-verification', { email }),
  forgotPassword: (email: string) => apiPost<{ message: string; resetToken?: string }>('/api/auth/forgot-password', { email }),
  resetPassword: (token: string, password: string) =>
    apiPost<{ message: string }>('/api/auth/reset-password', { token, password }),
  me: () => apiGet<User>('/api/auth/me', { auth: true }),
  updateProfile: (data: Partial<User> & { bio?: string; city?: string }) =>
    apiPatch<{ message: string; user: User }>('/api/auth/me', data, { auth: true }),
  changePassword: (currentPassword: string, newPassword: string) =>
    apiPost<{ message: string }>('/api/auth/change-password', { currentPassword, newPassword }, { auth: true }),
  logout: () => apiPost<{ message: string }>('/api/auth/logout', undefined, { auth: true }),
  googleStart: (link = false) =>
    apiGet<{ authorizationUrl: string }>(`/api/auth/google/start${queryString({ link: link ? '1' : undefined })}`, { auth: link }),
  googleExchange: (code: string) =>
    apiPost<{ accessToken: string; expiresAt: string; user: User }>('/api/auth/google/exchange', { code }, { retry: false }),
  merchantRegister: (data: { companyName: string; city: string; phone: string; taxId?: string; message?: string }) =>
    apiPost<{ message: string; status: string }>('/api/merchant/register', data, { auth: true }),

  createReservation: (data: {
    basketId: number
    quantity: number
    pickupSlotId?: number | null
    customerName: string
    customerCity: string
    customerPhone: string
  }) => apiPost<Reservation>('/api/reservations', data, { auth: true }),
  myReservations: () => apiGet<Reservation[]>('/api/me/reservations', { auth: true }),
  reservation: (reference: string) => apiGet<Reservation>(`/api/reservations/${reference}`, { auth: true }),
  cancelReservation: (reference: string) =>
    apiPost<{ message: string }>(`/api/reservations/${reference}/cancel`, undefined, { auth: true }),
  favorites: () => apiGet<Business[]>('/api/me/favorites', { auth: true }),
  toggleFavorite: (id: number, active: boolean) =>
    active
      ? apiDelete<{ message: string }>(`/api/me/favorites/${id}`, { auth: true })
      : apiPost<{ message: string }>(`/api/me/favorites/${id}`, undefined, { auth: true }),
  notifications: () => apiGet<Notification[]>('/api/me/notifications', { auth: true }),
  markNotificationRead: (id: number) =>
    apiPatch<{ message: string }>(`/api/me/notifications/${id}/read`, undefined, { auth: true }),
  addresses: () => apiGet<Address[]>('/api/me/addresses', { auth: true }),
  addAddress: (data: { label: string; street: string; cityId: number; isDefault?: boolean }) =>
    apiPost<Address>('/api/me/addresses', data, { auth: true }),

  contact: (data: { name: string; email: string; subject?: string; body: string; locale: string }) =>
    apiPost<{ message: string }>('/api/contact', data),
  subscribe: (email: string, locale: string) =>
    apiPost<{ message: string }>('/api/newsletter', { email, locale }),

  uploadImage: (file: File, directory = 'baskets') => {
    const data = new FormData()
    data.append('file', file)
    data.append('directory', directory)
    return apiPost<{ path: string }>('/api/uploads', data, { auth: true })
  },

  merchantMe: () => apiGet<MerchantProfile>('/api/merchant/me', { auth: true }),
  merchantBusinesses: () => apiGet<Business[]>('/api/merchant/businesses', { auth: true }),
  merchantBaskets: () => apiGet<Basket[]>('/api/merchant/baskets', { auth: true }),
  merchantReservations: () => apiGet<Reservation[]>('/api/merchant/reservations', { auth: true }),
  merchantStats: () => apiGet<MerchantStats>('/api/merchant/stats', { auth: true }),
  createBusiness: (data: Record<string, unknown>) =>
    apiPost<Business>('/api/merchant/businesses', data, { auth: true }),
  createBasket: (data: Record<string, unknown>) =>
    apiPost<Basket>('/api/merchant/baskets', data, { auth: true }),
  deactivateBasket: (id: number) =>
    apiDelete<{ message: string }>(`/api/merchant/baskets/${id}`, { auth: true }),
  markReservationReady: (id: number) =>
    apiPost<{ message: string }>(`/api/merchant/reservations/${id}/ready`, undefined, { auth: true }),
  markReservationComplete: (id: number) =>
    apiPost<{ message: string }>(`/api/merchant/reservations/${id}/complete`, undefined, { auth: true }),

  adminOverview: () => apiGet<AdminOverview>('/api/admin/overview', { auth: true }),
  adminUsers: (filters: { q?: string; status?: string; role?: string; page?: number; limit?: number } = {}) =>
    apiGet<Paginated<User>>(`/api/admin/users${queryString(filters)}`, { auth: true }),
  adminAuditLogs: (filters: { action?: string; page?: number; limit?: number } = {}) =>
    apiGet<Paginated<AuditEvent>>(`/api/admin/audit-logs${queryString(filters)}`, { auth: true }),
  adminAuthEvents: (filters: { page?: number; limit?: number } = {}) =>
    apiGet<Paginated<AuditEvent>>(`/api/admin/auth-events${queryString(filters)}`, { auth: true }),
  adminMerchants: () => apiGet<MerchantProfile[]>('/api/admin/merchants', { auth: true }),
  adminBusinesses: () => apiGet<Business[]>('/api/admin/businesses', { auth: true }),
  adminBaskets: () => apiGet<Basket[]>('/api/admin/baskets', { auth: true }),
  adminReservations: () => apiGet<Reservation[]>('/api/admin/reservations', { auth: true }),
  adminPayments: () => apiGet<Payment[]>('/api/admin/payments', { auth: true }),
  adminReviews: () => apiGet<Review[]>('/api/admin/reviews', { auth: true }),
  adminMessages: () => apiGet<unknown[]>('/api/admin/messages', { auth: true }),
  reviewMerchant: (id: number, decision: string, note?: string) =>
    apiPost<{ message: string }>(`/api/admin/merchants/${id}/review`, { decision, note }, { auth: true }),
  moderateReview: (id: number, status: string) =>
    apiPatch<{ message: string }>(`/api/admin/reviews/${id}`, { status }, { auth: true }),
  toggleBusiness: (id: number, isActive: boolean) =>
    apiPatch<{ message: string }>(`/api/admin/businesses/${id}`, { isActive }, { auth: true }),
  toggleUser: (id: number, status: string) =>
    apiPatch<{ message: string }>(`/api/admin/users/${id}`, { status }, { auth: true }),
}
