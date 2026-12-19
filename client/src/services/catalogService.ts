import { apiRequest, apiUpload } from '../lib/api'
import type { Business, CatalogConfig } from '../types/database'

export interface PublicCatalogVariant {
  id: string
  name: string
  unit_price: number
  in_stock: boolean
  max_qty: number
  available_qty: number | null
}

export interface PublicCatalogProduct {
  id: string
  name: string
  description: string | null
  category_id: string | null
  unit: string
  unit_price: number
  tax_exempt: boolean
  image_url: string | null
  in_stock: boolean
  max_qty: number
  available_qty: number | null
  variants: PublicCatalogVariant[]
}

export interface PublicCatalogCategory {
  id: string
  name: string
}

export interface PublicCatalogBranch {
  id: string
  name: string
  address: string | null
  phone: string | null
}

export interface PublicCatalogResponse {
  business: {
    id: string
    name: string
    slug: string
    phone: string | null
    address: string | null
    currency: string
    ves_exchange_rate: number
    tax_enabled: boolean
    tax_rate: number
    logo_url: string | null
    banner_url: string | null
    theme_config: { primaryColor?: string; primary_color?: string; logoUrl?: string | null } | null
    multi_branch_enabled: boolean
    catalog_config: CatalogConfig
  }
  branches: PublicCatalogBranch[]
  active_branch_id: string | null
  categories: PublicCatalogCategory[]
  products: PublicCatalogProduct[]
}

export type CatalogOrderStatus = 'pending' | 'confirmed' | 'ready' | 'completed' | 'cancelled'

export interface CatalogOrderItemRecord {
  id: string
  order_id: string
  product_id: string
  variant_id: string | null
  product_name: string
  variant_name: string | null
  quantity: number
  unit_price: number
  unit_cost: number
  tax_exempt: boolean
  line_subtotal: number
}

export interface CatalogOrderRecord {
  id: string
  business_id: string
  branch_id: string | null
  order_code: string
  status: CatalogOrderStatus
  stock_reserved: boolean
  customer_name: string
  customer_phone: string
  delivery_type: 'pickup' | 'delivery'
  delivery_address: string | null
  payment_method_hint: string | null
  notes: string | null
  subtotal_amount: number
  tax_rate: number
  tax_amount: number
  total_amount: number
  exchange_rate_used: number
  transaction_id: string | null
  confirmed_at: string | null
  completed_at: string | null
  cancelled_at: string | null
  cancel_reason: string | null
  created_at: string
  branch?: { id: string; name: string } | null
  confirmer?: { id: string; full_name: string } | null
  items: CatalogOrderItemRecord[]
}

export interface SubmitPublicOrderPayload {
  branch_id?: string | null
  customer_name: string
  customer_phone: string
  delivery_type: 'pickup' | 'delivery'
  delivery_address?: string | null
  payment_method_hint?: string | null
  notes?: string | null
  items: Array<{
    product_id: string
    variant_id: string | null
    quantity: number
  }>
}

export const fetchPublicCatalog = async (
  slug: string,
  branchId?: string | null,
): Promise<PublicCatalogResponse> => {
  const qs = branchId ? `?branch_id=${encodeURIComponent(branchId)}` : ''
  return apiRequest<PublicCatalogResponse>('GET', `/public/catalog/${encodeURIComponent(slug)}${qs}`)
}

export const submitPublicOrder = async (
  slug: string,
  payload: SubmitPublicOrderPayload,
): Promise<CatalogOrderRecord> => {
  return apiRequest<CatalogOrderRecord>('POST', `/public/catalog/${encodeURIComponent(slug)}/orders`, payload)
}

export const listCatalogOrders = async (params: {
  branchId?: string | null
  status?: string | null
  search?: string | null
}): Promise<CatalogOrderRecord[]> => {
  const qs = new URLSearchParams()
  if (params.branchId) qs.set('branch_id', params.branchId)
  if (params.status && params.status !== 'all') qs.set('status', params.status)
  if (params.search?.trim()) qs.set('search', params.search.trim())
  const suffix = qs.toString() ? `?${qs.toString()}` : ''
  return apiRequest<CatalogOrderRecord[]>('GET', `/catalog-orders${suffix}`)
}

export const getPendingCatalogOrdersCount = async (branchId?: string | null): Promise<{ count: number }> => {
  const qs = branchId ? `?branch_id=${encodeURIComponent(branchId)}` : ''
  return apiRequest<{ count: number }>('GET', `/catalog-orders/pending-count${qs}`)
}

export const getCatalogOrder = async (id: string): Promise<CatalogOrderRecord> => {
  return apiRequest<CatalogOrderRecord>('GET', `/catalog-orders/${id}`)
}

export const confirmCatalogOrder = async (id: string): Promise<CatalogOrderRecord> => {
  return apiRequest<CatalogOrderRecord>('POST', `/catalog-orders/${id}/confirm`)
}

export const markCatalogOrderReady = async (id: string): Promise<CatalogOrderRecord> => {
  return apiRequest<CatalogOrderRecord>('POST', `/catalog-orders/${id}/ready`)
}

export const cancelCatalogOrder = async (id: string, reason?: string | null): Promise<CatalogOrderRecord> => {
  return apiRequest<CatalogOrderRecord>('POST', `/catalog-orders/${id}/cancel`, {
    reason: reason || null,
  })
}

export const uploadBusinessCatalogMedia = async (
  businessId: string,
  type: 'logo' | 'banner',
  file: File,
): Promise<Business> => {
  const fd = new FormData()
  fd.append('image', file)
  return apiUpload<Business>('POST', `/businesses/${businessId}/catalog-media/${type}`, fd)
}

export const deleteBusinessCatalogMedia = async (
  businessId: string,
  type: 'logo' | 'banner',
): Promise<Business> => {
  return apiRequest<Business>('DELETE', `/businesses/${businessId}/catalog-media/${type}`)
}
