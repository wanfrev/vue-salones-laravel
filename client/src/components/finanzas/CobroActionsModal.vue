<script setup lang="ts">
import { ref, computed, watch, onUnmounted } from 'vue'
import { useCurrency } from '../../composables/common/useCurrency'
import { useBusinessStore } from '../../store/business'
import { db } from '../../lib/api'
import { formatMethod } from '../../lib/formatters'
import SectionCard from '../common/SectionCard.vue'
import { DualAmount } from '../common'
import { listCitaGroupMembers } from '../../services/agendaService'
import { printReceipt as printThermalReceipt, type ReceiptData } from '../../lib/receiptPrinter'
import type { Cita, PaymentEditContext, AppointmentProduct } from '../../types/cita'
import type { PaymentBreakdownItem } from '../../types/pos'

const props = defineProps<{
  show: boolean
  cita: Cita | null
  paymentData: PaymentEditContext | null
  transactionIds: string[]
}>()

const emit = defineEmits<{
  close: []
  rollback: [payload: {
    transactionIds: string[]
    appointmentId?: string
    prefill: {
      paymentMethod: string
      paymentAmount: number
      paymentCurrency: 'USD' | 'VES'
      exchangeRate: number
      tipAmount: number
      notes: string | null
      breakdown: PaymentBreakdownItem[] | null
      products: { productId: string; productName: string; quantity: number; unitCost: number }[] | null
    } | null
    reason: string | null
  }]
  delete: [transactionIds: string[], reason: string | null]
}>()

const { formatUSD, formatSecondary, exchangeRate } = useCurrency()
const businessStore = useBusinessStore()
const t = computed(() => businessStore.terminology)

const mode = ref<'actions' | 'factura'>('actions')
const appointmentProducts = ref<AppointmentProduct[]>([])
const groupMembers = ref<Cita[]>([])
const grupoLoading = ref(false)

const appointmentProductsTotal = computed(() =>
  appointmentProducts.value.reduce((s, p) => s + p.quantity * p.unitCost, 0),
)

const reasonText = ref('')
watch(() => props.show, (visible) => {
  if (typeof window !== 'undefined') {
    if (visible) window.addEventListener('keydown', onKeydown)
    else window.removeEventListener('keydown', onKeydown)
  }
  if (visible) { mode.value = 'actions'; groupMembers.value = []; reasonText.value = '' }
})

const onKeydown = (e: KeyboardEvent) => {
  if (e.key === 'Escape' && props.show) {
    e.stopPropagation()
    emit('close')
  }
}

onUnmounted(() => {
  if (typeof window !== 'undefined') {
    window.removeEventListener('keydown', onKeydown)
  }
})

watch(() => props.paymentData, (data) => {
  appointmentProducts.value = []
  if (data?.invoiceProducts && data.invoiceProducts.length > 0) {
    appointmentProducts.value = data.invoiceProducts
    return
  }
  if (data?.appointmentId) {
    db
      .from('inventory_movements')
      .select('id, product_id, products(name, unit_price), quantity, unit_cost')
      .eq('appointment_id', data.appointmentId)
      .eq('reference_type', 'service')
      .then(({ data: items }: any) => {
        appointmentProducts.value = (items ?? []).map((m: any) => {
          const price = Number(m.products?.unit_price ?? 0)
          return {
            movementId: m.id,
            productId: m.product_id,
            productName: m.products?.name ?? m.product_id,
            quantity: Math.abs(m.quantity),
            unitCost: price > 0 ? price : Number(m.unit_cost ?? 0),
          }
        })
      })
      .catch(() => { appointmentProducts.value = [] })
  } else if (data?.transactionId) {
    db
      .from('inventory_movements')
      .select('id, product_id, products(name, unit_price), quantity, unit_cost')
      .in('reference_type', ['invoice', 'direct'])
      .eq('reference_id', data.transactionId)
      .then(({ data: items }: any) => {
        appointmentProducts.value = (items ?? []).map((m: any) => {
          const price = Number(m.products?.unit_price ?? 0)
          return {
            movementId: m.id,
            productId: m.product_id,
            productName: m.products?.name ?? m.product_id,
            quantity: Math.abs(m.quantity),
            unitCost: price > 0 ? price : Number(m.unit_cost ?? 0),
          }
        })
      })
      .catch(() => { appointmentProducts.value = [] })
  }
}, { immediate: true, deep: true })

const loadGroupMembers = async () => {
  if (!props.cita?.groupId) return
  grupoLoading.value = true
  try {
    const members = await listCitaGroupMembers(props.cita.groupId)
    groupMembers.value = members.map((m: any) => ({
      id: m.id,
      clientName: props.cita?.clientName ?? '',
      service: m.service?.name ?? m.services?.name ?? 'Servicio',
      serviceId: m.service_id,
      employee: m.employee_profile?.full_name ?? m.profiles?.full_name ?? 'Empleado',
      employeeId: m.employee_id,
      assistantName: m.assistant_profile?.full_name ?? null,
      assistantId: m.assistant_employee_id ?? undefined,
      assistantPercentage: Number(m.assistant_percentage ?? 0),
      employeePercentageOverride: m.employee_percentage_override != null ? Number(m.employee_percentage_override) : undefined,
      date: '',
      time: '',
      duration: m.duration_override != null ? Number(m.duration_override) : Number(m.service?.duration_minutes ?? m.services?.duration_minutes ?? 30),
      price: m.price_override != null ? Number(m.price_override) : Number(m.service?.price ?? m.services?.price ?? 0),
      status: 'confirmed' as const,
    }))
  } catch {
    groupMembers.value = []
  } finally {
    grupoLoading.value = false
  }
}

watch(() => mode.value, (m) => { if (m === 'factura') loadGroupMembers() })


const onRollback = () => {
  const pd = props.paymentData
  const apptId = pd?.appointmentId || props.cita?.id
  const prefill = pd ? {
    paymentMethod: pd.method,
    paymentAmount: pd.amount,
    paymentCurrency: pd.currency,
    exchangeRate: pd.exchangeRate,
    tipAmount: pd.tipAmount ?? 0,
    notes: pd.notes ?? null,
    breakdown: pd.breakdown ?? null,
    products: appointmentProducts.value.map(p => ({
      productId: p.productId,
      productName: p.productName,
      quantity: p.quantity,
      unitCost: p.unitCost,
    })),
  } : null
  emit('rollback', { transactionIds: props.transactionIds, appointmentId: apptId, prefill, reason: reasonText.value.trim() || null })
}

const onDelete = () => {
  emit('delete', props.transactionIds, reasonText.value.trim() || null)
}

const printReceipt = async () => {
  const pd = props.paymentData
  if (!pd) return
  
  let txId = pd.transactionId || props.transactionIds[0]

  const data: ReceiptData = {
    businessName: businessStore.business?.name ?? 'Negocio',
    receiptNumber: pd.receipt_code || (txId ? txId.substring(0, 8).toUpperCase() : undefined),
    date: props.cita ? `${props.cita.date} ${props.cita.time}` : new Date().toLocaleString('es-VE'),
    clientName: props.cita?.clientName || pd.clientName || undefined,
    employeeName: props.cita?.employee || pd.employeeName || undefined,
    services: allServices.value.length > 0 ? allServices.value.map(s => ({ name: s.service, qty: 1, price: s.price })) : undefined,
    products: appointmentProducts.value.length > 0 ? appointmentProducts.value.map(p => ({ name: p.productName, qty: p.quantity, price: p.unitCost })) : undefined,
    subtotal: pd.amount - (pd.tipAmount || 0),
    tip: pd.tipAmount > 0 ? pd.tipAmount : undefined,
    total: pd.amount,
    method: pd.method,
    currency: 'VES',
    exchangeRate: pd.exchangeRate || exchangeRate.value
  }
  
  await printThermalReceipt(data, `Factura_${data.receiptNumber ?? Date.now()}.txt`)
}

const paymentMethodOptions: { value: string; label: string }[] = [
  { value: 'cash', label: 'Efectivo ($)' },
  { value: 'cash_ves', label: 'Efectivo (Bs)' },
  { value: 'card', label: 'Tarjeta' },
  { value: 'transfer', label: 'Transferencia' },
  { value: 'zelle', label: 'Zelle' },
  { value: 'pago_movil', label: 'Pago Móvil' },
  { value: 'punto_venta', label: 'Punto de Venta (Bs)' },
  { value: 'mixed', label: 'Mixto' },
  { value: 'other', label: 'Otro' },
]

const displayMethodLabel = computed(() => {
  const pd = props.paymentData
  if (!pd) return ''
  const hasBreakdown = pd.breakdown && pd.breakdown.length > 1
  if (hasBreakdown) {
    return pd.breakdown!
      .map((b) => {
        const label = paymentMethodOptions.find(o => o.value === b.method)?.label ?? formatMethod(b.method)
        const amt = b.currency === 'VES'
          ? `${b.inputAmount.toLocaleString('es-VE', { minimumFractionDigits: 2 })} Bs`
          : `$${b.inputAmount.toFixed(2)}`
        return `${label} ${amt}`
      })
      .join(' + ')
  }
  return paymentMethodOptions.find(o => o.value === pd.method)?.label ?? formatMethod(pd.method)
})

const allServices = computed(() => {
  const primary = props.cita ? [{
    id: props.cita.id,
    service: props.cita.service,
    employee: props.cita.employee,
    employeePercentage: props.cita.employeePercentageOverride ?? null,
    assistantName: props.cita.assistantName ?? null,
    assistantPercentage: props.cita.assistantPercentage ?? 0,
    price: props.cita.price,
    duration: props.cita.duration,
  }] : []
  if (groupMembers.value.length === 0) return primary
  const memberEntries = groupMembers.value
    .filter(m => m.id !== props.cita?.id)
    .map(m => ({
      id: m.id,
      service: m.service,
      employee: m.employee,
      employeePercentage: m.employeePercentageOverride ?? null,
      assistantName: m.assistantName ?? null,
      assistantPercentage: m.assistantPercentage ?? 0,
      price: m.price,
      duration: m.duration,
    }))
  return [...primary, ...memberEntries]
})

const totalServicios = computed(() => allServices.value.reduce((s, svc) => s + svc.price, 0))

const displayReceiptCode = computed(() => props.paymentData?.receipt_code || null)
</script>

<template>
  <Teleport to="body">
    <!-- SCREEN 1: Action buttons -->
    <div
      v-if="show && mode === 'actions'"
      class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-4"
      @click.self="emit('close')"
    >
      <div role="dialog" aria-modal="true" aria-label="Opciones del cobro" class="w-full max-w-sm rounded-2xl border border-border bg-surface p-6 shadow-xl">
        <div class="mb-5 text-center">
          <h2 class="text-lg font-bold text-text">Opciones del cobro</h2>
          <p class="mt-1 text-sm text-text-muted line-clamp-1">
            <template v-if="cita">{{ cita.clientName }} · {{ cita.service }} <span v-if="displayReceiptCode" class="font-mono text-[11px] text-text-secondary ml-1">#{{ displayReceiptCode }}</span></template>
            <template v-else>Factura de Venta <span v-if="displayReceiptCode" class="font-mono text-[11px] text-text-secondary ml-1">#{{ displayReceiptCode }}</span></template>
          </p>
        </div>

        <div class="space-y-2.5">
          <button
            type="button"
            @click="mode = 'factura'"
            class="flex w-full items-center gap-3 rounded-xl border border-border bg-surface p-3.5 text-left transition-theme hover:border-primary/40 hover:bg-primary/[0.03]"
          >
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
              <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
              </svg>
            </div>
            <div>
              <p class="text-sm font-semibold text-text">Ver Factura</p>
              <p class="text-xs text-text-muted">Consultar los detalles del cobro</p>
            </div>
          </button>

          <button
            type="button"
            @click="onRollback"
            class="flex w-full items-center gap-3 rounded-xl border border-border bg-surface p-3.5 text-left transition-theme hover:border-warning/40 hover:bg-warning/[0.03]"
          >
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-warning/10 text-warning">
              <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M11 15l-3-3m0 0l3-3m-3 3h8M3 12a9 9 0 1118 0 9 9 0 01-18 0z" />
              </svg>
            </div>
            <div>
              <p class="text-sm font-semibold text-text">Volver a Punto de Venta</p>
              <p class="text-xs text-text-muted">Eliminar cobro y recargar en POS</p>
            </div>
          </button>

          <button
            type="button"
            @click="onDelete"
            class="flex w-full items-center gap-3 rounded-xl border border-border bg-surface p-3.5 text-left transition-theme hover:border-danger/40 hover:bg-danger/[0.03]"
          >
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-danger/10 text-danger">
              <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
              </svg>
            </div>
            <div>
              <p class="text-sm font-semibold text-text">Eliminar cobro</p>
              <p class="text-xs text-text-muted">Regresar la cita a pendiente</p>
            </div>
          </button>
        </div>

        <div class="mt-3">
          <label class="mb-1 block text-xs font-medium text-text-muted" for="cobro-reason">Motivo (opcional)</label>
          <input id="cobro-reason" v-model="reasonText" type="text" maxlength="500"
            placeholder="Ej: cliente pidió cambiar el método de pago"
            class="w-full rounded-xl border border-border bg-surface-elevated px-3.5 py-2 text-base sm:text-sm text-text outline-none transition-theme placeholder:text-text-muted focus:border-primary" />
          <p class="mt-1 text-[11px] text-text-muted">Si vuelves a Punto de Venta o eliminas el cobro, esto queda guardado en el historial de correcciones.</p>
        </div>

        <button
          type="button"
          @click="emit('close')"
          class="mt-4 w-full rounded-lg border border-border px-4 py-2 text-sm font-medium text-text-secondary transition-theme hover:bg-bg-secondary"
        >
          Cancelar
        </button>
      </div>
    </div>

    <!-- SCREEN 2: Factura (read-only invoice) -->
    <div
      v-if="show && mode === 'factura'"
      class="fixed inset-0 z-[60] flex items-center justify-center bg-black/50 px-4"
      @click.self="emit('close')"
    >
      <div role="dialog" aria-modal="true" aria-label="Factura" class="w-full max-w-xl rounded-2xl border border-border bg-surface shadow-xl max-h-[90dvh] overflow-y-auto scroll-thin">
        <div class="sticky top-0 z-10 flex items-center justify-between border-b border-border bg-surface px-6 py-4 rounded-t-2xl">
          <div class="flex items-center gap-3">
            <button
              type="button"
              @click="mode = 'actions'"
              class="rounded-lg p-1.5 text-text-muted transition-theme hover:bg-bg-secondary hover:text-text"
              title="Volver a opciones"
              aria-label="Volver"
            >
              <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
              </svg>
            </button>
            <div>
              <h2 class="text-lg font-bold text-text">Factura</h2>
              <p class="text-xs text-text-muted">
                <template v-if="cita">{{ cita.date }} · {{ cita.time }} <span v-if="displayReceiptCode" class="font-mono text-[11px] text-text-secondary ml-1">#{{ displayReceiptCode }}</span></template>
                <template v-else>Factura de Venta <span v-if="displayReceiptCode" class="font-mono text-[11px] text-text-secondary ml-1">#{{ displayReceiptCode }}</span></template>
              </p>
            </div>
          </div>
          <div class="flex items-center gap-2">
            <button
              type="button"
              @click="printReceipt"
              class="rounded-lg bg-primary/10 px-3 py-1.5 text-xs font-semibold text-primary transition-theme hover:bg-primary hover:text-text-inverse flex items-center gap-1.5"
              title="Imprimir formato Ticket (58mm)"
            >
              <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
              </svg>
              Imprimir
            </button>
            <button
              type="button"
              @click="emit('close')"
              class="rounded-lg p-1.5 text-text-muted transition-theme hover:bg-bg-secondary hover:text-text"
              title="Cerrar"
              aria-label="Cerrar"
            >
              <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
              </svg>
            </button>
          </div>
        </div>

        <div class="p-6 space-y-5">
          <!-- Client & Employee for Direct Sales -->
          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <SectionCard title="Cliente" icon="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" :no-padding="true">
              <div class="p-3 space-y-1">
                <p class="font-medium text-text">{{ cita?.clientName || paymentData?.clientName || '—' }}</p>
                <p v-if="cita?.clientPhone" class="text-sm text-text-secondary">{{ cita?.clientPhone }}</p>
              </div>
            </SectionCard>

            <SectionCard v-if="!cita && paymentData?.employeeName" title="Empleado" icon="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" :no-padding="true">
              <div class="p-3 space-y-1">
                <p class="font-medium text-text">{{ paymentData.employeeName }}</p>
              </div>
            </SectionCard>
          </div>

          <!-- Services -->
          <SectionCard v-if="allServices.length > 0" title="Servicios" icon="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" :no-padding="true">
            <div class="divide-y divide-border-subtle">
              <div v-if="grupoLoading" class="p-3 text-sm text-text-muted">Cargando servicios...</div>
              <div v-else v-for="svc in allServices" :key="svc.id" class="p-3 space-y-1">
                <p class="font-medium text-text">{{ svc.service }}</p>
                <p class="text-sm text-text-secondary">
                  {{ t.employee }}: {{ svc.employee }}
                  <span v-if="svc.employeePercentage != null" class="text-primary font-medium">({{ svc.employeePercentage }}%)</span>
                </p>
                <p v-if="svc.assistantName" class="text-sm text-text-secondary">
                  Asistente: {{ svc.assistantName }}
                  <span v-if="svc.assistantPercentage > 0">({{ svc.assistantPercentage }}%)</span>
                </p>
                <div class="flex items-center gap-4 text-sm text-text-secondary pt-0.5">
                  <span>{{ formatUSD(svc.price) }}</span>
                  <span v-if="svc.duration" class="text-text-muted">· {{ svc.duration }} min</span>
                </div>
              </div>
              <div v-if="allServices.length > 1" class="flex items-center justify-between px-3 py-2 text-sm font-semibold">
                <span class="text-text-muted">Total servicios</span>
                <span class="text-text">{{ formatUSD(totalServicios) }}</span>
              </div>
            </div>
          </SectionCard>

          <!-- Products -->
          <SectionCard v-if="appointmentProducts.length > 0" title="Productos vendidos" icon="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" :no-padding="true">
            <div class="divide-y divide-border-subtle">
              <div v-for="p in appointmentProducts" :key="p.movementId" class="flex items-center justify-between px-3 py-2 text-sm">
                <span class="text-text">{{ p.productName }}</span>
                <span class="text-text-muted">{{ p.quantity }} &times; {{ formatUSD(p.unitCost) }}</span>
              </div>
              <div class="flex items-center justify-between px-3 py-2 text-sm font-semibold">
                <span class="text-text-muted">Total productos</span>
                <span class="text-text">{{ formatUSD(appointmentProductsTotal) }}</span>
              </div>
            </div>
          </SectionCard>

          <!-- Payment -->
          <SectionCard title="Cobro" icon="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" :no-padding="true">
            <div class="p-3 space-y-2">
              <div class="flex items-center justify-between text-sm">
                <span class="text-text-muted">Método</span>
                <span class="font-medium text-text text-right max-w-[60%]">{{ displayMethodLabel }}</span>
              </div>
              <div class="flex items-center justify-between text-sm">
                <span class="text-text-muted">Moneda</span>
                <span class="text-text">{{ paymentData?.currency ?? 'USD' }}</span>
              </div>
              <div class="flex items-center justify-between text-sm">
                <span class="text-text-muted">Monto</span>
                <div class="text-right">
                  <span class="font-semibold text-success">{{ formatUSD(paymentData?.amount ?? 0) }}</span>
                  <span class="text-xs text-text-muted ml-1">{{ formatSecondary(paymentData?.amount ?? 0, paymentData?.exchangeRate ?? 1) }}</span>
                </div>
              </div>
              <div v-if="(paymentData?.tipAmount ?? 0) > 0" class="flex items-center justify-between text-sm">
                <span class="text-text-muted">Propina</span>
                <span class="font-semibold text-primary">${{ (paymentData?.tipAmount ?? 0).toFixed(2) }}</span>
              </div>
              <div v-if="paymentData?.notes" class="flex items-start justify-between text-sm gap-3">
                <span class="text-text-muted shrink-0">Notas</span>
                <span class="text-text text-right">{{ paymentData?.notes }}</span>
              </div>
            </div>
          </SectionCard>

          <!-- Total -->
          <div class="flex items-center justify-between rounded-xl bg-primary/5 px-4 py-3">
            <span class="text-sm font-semibold text-text">Total</span>
            <DualAmount :amount="paymentData?.amount ?? 0" orientation="inline" size="sm" primary-class="text-primary font-semibold" />
          </div>
        </div>
      </div>
    </div>
  </Teleport>
</template>
