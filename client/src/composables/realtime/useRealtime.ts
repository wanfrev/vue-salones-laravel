import { onUnmounted, watch } from 'vue'
import { useQueryClient } from '@tanstack/vue-query'
import { echoClient } from '../../lib/echo'
import { useAuthStore } from '../../store/auth'

type EntityChangedPayload = {
  businessId: string
  entity: string
  action: 'created' | 'updated' | 'deleted'
  entityId?: string | null
}

export function useRealtime() {
  const queryClient = useQueryClient()
  const authStore = useAuthStore()

  let debounceTimer: ReturnType<typeof setTimeout> | null = null
  const pendingPrefixes = new Set<string>()

  const flushInvalidations = () => {
    const prefixes = Array.from(pendingPrefixes)
    pendingPrefixes.clear()
    const businessId = authStore.businessId
    if (!businessId) return
    Promise.allSettled(
      prefixes.map(prefix =>
        queryClient.invalidateQueries({ queryKey: [prefix], exact: false })
      )
    )
  }

  const handleEntityChange = (payload: EntityChangedPayload) => {
    const businessId = authStore.businessId
    if (!businessId || payload.businessId !== businessId) return

    const queryKeyMap: Record<string, string[]> = {
      profile: ['equipo', 'profiles', 'appointments', 'employee-payments', 'employee-earnings', 'finanzas-transactions', 'staffing-company-employees', 'staffing-companies', 'staffing-recruiters', 'staffing-recruitment-workers', 'staffing-recruiter-commissions'],
      staffing_timesheet: ['staffing-timesheets', 'staffing-recruiter-commissions', 'staffing-my-recruiter-commissions'],
      staffing_recruitment: ['staffing-recruitments', 'staffing-recruiters', 'staffing-recruitment-workers', 'staffing-recruiter-commissions', 'staffing-my-recruiter-commissions'],
      staffing_recruiter_payout: ['staffing-recruiter-commissions', 'staffing-my-recruiter-commissions'],
      employee_payment: ['employee-payments', 'employee-earnings', 'finanzas-transactions', 'financial-summary', 'inventario-movements'],
      branch: ['branches'],
      business: ['businesses'],
      appointment: ['appointments', 'finanzas-transactions', 'financial-summary', 'employee-earnings', 'pos-pending', 'invitaciones-pendientes', 'clinical-follow-up', 'clinical-enrollments', 'clinical-appointment-program', 'client-visits', 'service-history', 'client-item-matches', 'inventario-movements'],
      transaction: ['finanzas-transactions', 'financial-summary', 'employee-earnings', 'pos-pending', 'client-visits', 'product-sales-history', 'service-history', 'client-item-matches'],
      client: ['clientes', 'clients', 'appointments', 'client-visits', 'product-sales-history', 'service-history', 'client-item-matches'],
      service: ['servicios', 'services', 'appointments', 'financial-summary', 'service-history', 'client-item-matches'],
      product: ['productos', 'products', 'inventario', 'pos-products'],
      product_category: ['productos', 'product-categories'],
      expense: ['expenses', 'financial-summary'],
      supplier: ['suppliers', 'proveedores'],
      supplier_payment: ['supplier-payments', 'suppliers', 'financial-summary'],
      credit: ['credits', 'finanzas-transactions', 'financial-summary', 'pos-pending'],
      catalog_order: ['catalog-orders', 'catalog-orders-pending-count', 'inventario', 'pos-products'],
      inventory: ['inventario', 'productos', 'products', 'pos-products', 'inventario-movements'],
      inventory_stock: ['inventario', 'productos', 'products', 'pos-products', 'inventario-movements'],
      inventory_movement: ['inventario', 'finanzas-product-sales', 'productos', 'products', 'pos-products', 'client-visits', 'product-sales-history', 'client-item-matches', 'inventario-movements'],
      notification: ['notifications'],
      // Cobrar o quitar el pago de una gift card mueve el Cuadre del Día (resumen y desglose por banco / cajera).
      gift_card: ['gift-cards', 'daily-reports', 'daily-reports-dashboard'],
      employee_schedule: ['equipo', 'schedules'],
      employee_balance: ['employee-balance', 'employee-earnings'],
      daily_report: ['daily-reports'],
      daily_reports: ['daily-reports'],
      billing_plan: ['billing-notice'],
      // Módulo clínico (nicho psicologia): el nombre de la entidad difiere de la clave de query.
      clinical_intake: ['clinical-intake'],
      clinical_session_note: ['clinical-session-notes', 'clinical-case-notes', 'clinical-joint-notes', 'clinical-follow-up'],
      clinical_treatment_plan: ['clinical-treatment-plans', 'clinical-case-plans', 'clinical-joint-plans'],
      clinical_informed_consent: ['clinical-consents'],
      clinical_assessment: ['clinical-assessments'],
      clinical_case: ['clinical-cases', 'clinical-case', 'clinical-client-cases', 'clinical-follow-up'],
      clinical_attachment: ['clinical-attachments'],
      clinical_diagram: ['clinical-diagram'],
      clinical_program: ['clinical-programs'],
      clinical_enrollment: ['clinical-enrollments', 'clinical-appointment-program', 'appointments', 'pos-pending'],
    }

    const prefixes = queryKeyMap[payload.entity] || [payload.entity]
    prefixes.forEach(p => pendingPrefixes.add(p))

    if (debounceTimer) clearTimeout(debounceTimer)
    debounceTimer = setTimeout(flushInvalidations, 150)
  }

  let channel: any = null
  let subscribedBizId: string | null = null

  const leaveCurrentChannel = () => {
    if (channel && subscribedBizId) {
      echoClient.leave(`business.${subscribedBizId}`)
    }
    channel = null
    subscribedBizId = null
  }

  watch(
    () => authStore.businessId,
    (bizId) => {
      if (bizId === subscribedBizId) return
      leaveCurrentChannel()
      if (!bizId) return

      try {
        subscribedBizId = bizId
        channel = echoClient
          .private(`business.${bizId}`)
          .listen('.entity.changed', (payload: EntityChangedPayload) => {
            handleEntityChange(payload)
          })
      } catch (e) {
        subscribedBizId = null
        console.warn('[Realtime] Failed to subscribe to channel:', e)
      }
    },
    { immediate: true },
  )

  onUnmounted(() => {
    if (debounceTimer) {
      clearTimeout(debounceTimer)
      debounceTimer = null
    }
    leaveCurrentChannel()
  })

  return { handleEntityChange }
}
