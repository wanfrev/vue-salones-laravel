<template>
  <div v-if="isLoading" class="space-y-3 py-2">
    <div class="h-24 animate-pulse rounded-xl bg-bg-secondary" />
    <div class="h-32 animate-pulse rounded-xl bg-bg-secondary" />
  </div>

  <div v-else class="space-y-5">
    <!-- Operational summary bar -->
    <div class="flex flex-wrap items-start justify-between gap-3 rounded-xl border border-border-subtle bg-bg-secondary/35 p-4">
      <div class="min-w-0 space-y-1.5">
        <div class="flex flex-wrap items-center gap-2">
          <p v-if="data?.plan && data.amount_due" class="text-base font-bold tabular-nums text-text">
            {{ formatBillingAmount(data.amount_due, data.plan.currency) }}
            <span class="text-xs font-normal text-text-muted">/ {{ cycleLabel(data.plan.cycle).toLowerCase() }}</span>
          </p>
          <p v-else class="text-sm font-bold text-text">Sin plan de cobro configurado</p>

          <span v-if="statusPill" class="rounded-full px-2 py-0.5 text-[10px] font-bold" :class="statusPill.cls">
            {{ statusPill.label }}
          </span>
        </div>

        <p class="text-[11px]" :class="adminNoticeStatus.cls">
          <span class="font-semibold">Hoy el admin ve:</span>
          {{ adminNoticeStatus.text }}
          <span v-if="isDirty" class="opacity-80"> (según lo guardado)</span>
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <button
          v-if="!data?.plan"
          type="button"
          class="rounded-xl bg-primary px-3 py-2 text-xs font-bold text-white transition-colors hover:bg-primary-hover"
          @click="activateTrialAndOpen"
        >
          Activar mes gratis
        </button>
        <button
          type="button"
          class="rounded-xl border border-border bg-surface px-3 py-2 text-xs font-semibold text-text-secondary transition-colors hover:bg-bg-secondary hover:text-text"
          :aria-expanded="configOpen"
          @click="configOpen = !configOpen"
        >
          {{ configOpen ? 'Ocultar configuración' : 'Configurar plan' }}
        </button>
      </div>
    </div>

    <!-- Payment recording + history (always front and center when a plan exists) -->
    <BillingPaymentsCard
      v-if="data?.plan"
      :payments="data?.payments ?? []"
      :next-due-on="data?.plan?.next_due_on ?? null"
      :cycle="data?.plan?.cycle ?? 'monthly'"
      :is-initial="!!data?.plan?.next_is_initial && (data?.plan?.initial_amount ?? 0) > 0"
      :amount-due="data?.amount_due ?? null"
      :currency="data?.plan?.currency ?? 'USD'"
      :today="data?.today ?? ''"
      :disabled-reason="isDirty ? 'Guarda los cambios del plan antes de registrar un pago.' : ''"
      :recording="isRecording"
      :undoing="isUndoing"
      @record="(input) => recordPayment(input).catch(() => {})"
      @undo="confirmUndo"
    />

    <!-- Collapsible plan configuration form -->
    <section v-if="configOpen" data-testid="billing-config-form" class="rounded-2xl border border-border bg-surface p-5">
      <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div>
          <h3 class="text-sm font-bold text-text">Configuración del plan</h3>
          <p class="text-[11px] text-text-muted">Mes gratis, primer pago, ciclo y recordatorios. Solo lo ve el admin del negocio.</p>
        </div>
        <label class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-text">
          <input v-model="form.enabled" type="checkbox" class="h-4 w-4 accent-primary" />
          Avisos activos
        </label>
      </div>

      <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-primary/20 bg-primary-light/60 px-4 py-2.5">
        <p class="text-xs text-text-secondary">
          <b class="text-text">Mes gratis:</b>
          {{ form.trial_ends_on ? `termina el ${formatDateHuman(form.trial_ends_on)}` : 'sin configurar' }}
        </p>
        <button type="button" class="rounded-lg bg-primary px-3 py-1.5 text-xs font-bold text-white transition-colors hover:bg-primary-hover" @click="startTrial">
          Activar mes gratis desde hoy
        </button>
      </div>

      <div class="grid gap-3 sm:grid-cols-2">
        <label class="block">
          <span :class="labelClass">Fin del mes gratis</span>
          <input v-model="form.trial_ends_on" type="date" :class="inputClass" />
        </label>
        <label class="block">
          <span :class="labelClass">Moneda</span>
          <select v-model="form.currency" :class="inputClass">
            <option value="USD">USD ($)</option>
            <option value="VES">VES (Bs.)</option>
          </select>
        </label>
        <label class="block">
          <span :class="labelClass">{{ form.cycle === 'none' ? 'Monto del pago' : 'Monto del primer pago' }}</span>
          <input v-model.number="form.initial_amount" type="number" min="0" step="0.01"
            :placeholder="form.cycle === 'none' ? '' : 'Vacío = igual al recurrente'" :class="inputClass" />
        </label>
        <label class="block">
          <span :class="labelClass">Ciclo</span>
          <select v-model="form.cycle" :class="inputClass">
            <option v-for="c in CYCLE_OPTIONS" :key="c.value" :value="c.value">{{ c.label }}</option>
          </select>
        </label>
        <label v-if="form.cycle !== 'none'" class="block">
          <span :class="labelClass">Monto de cada {{ cycleLabel(form.cycle).toLowerCase() }}</span>
          <input v-model.number="form.recurring_amount" type="number" min="0" step="0.01" :class="inputClass" />
        </label>
        <label class="block">
          <span :class="labelClass">Próxima fecha de pago</span>
          <input v-model="form.next_due_on" type="date" :class="inputClass" />
        </label>
        <label class="flex items-center gap-2 text-xs text-text-secondary sm:col-span-2">
          <input v-model="form.next_is_initial" type="checkbox" class="h-4 w-4 accent-primary" />
          El próximo pago es el primero (usa el monto del primer pago)
        </label>
      </div>

      <div class="mt-4">
        <span :class="labelClass">Avisar estos días antes del vencimiento</span>
        <div class="flex flex-wrap items-center gap-1.5">
          <button v-for="d in dayChoices" :key="d" type="button"
            class="rounded-full border px-3 py-1 text-xs font-semibold transition-colors"
            :class="form.remind_days_before.includes(d) ? 'border-primary bg-primary text-white' : 'border-border text-text-secondary hover:bg-bg-secondary'"
            @click="toggleDay(d)">
            {{ d }} {{ d === 1 ? 'día' : 'días' }}
          </button>
          <input v-model.number="customDay" type="number" min="1" max="90" placeholder="Otro"
            class="w-20 rounded-full border border-border bg-surface px-3 py-1 text-xs text-text outline-none focus:border-primary"
            @keydown.enter.prevent="addCustomDay" />
          <button type="button" class="text-xs font-semibold text-primary hover:text-primary-hover" @click="addCustomDay">Agregar</button>
        </div>
        <p class="mt-1 text-[11px] text-text-muted">Además avisa el mismo día del vencimiento y todos los días mientras esté vencido.</p>
      </div>

      <div class="mt-4 grid gap-3">
        <label class="block">
          <span :class="labelClass">Cómo pagar (se muestra en «¿Cómo pago?»)</span>
          <textarea v-model="form.payment_instructions" rows="3" maxlength="2000"
            placeholder="Pago móvil: 0102 · V-12345678 · 0414-0000000&#10;Zelle: pagos@ejemplo.com" :class="inputClass" />
        </label>
        <label class="block">
          <span :class="labelClass">Mensaje personalizado (opcional)</span>
          <input v-model="form.custom_message" type="text" maxlength="500" placeholder="¡Gracias por confiar en Luma!" :class="inputClass" />
        </label>
      </div>

      <div v-if="schedule.length" class="mt-4 border-t border-border-subtle pt-4">
        <p class="mb-2 text-[11px] font-semibold text-text-muted">Próximos cobros proyectados</p>
        <ul class="grid gap-1.5 sm:grid-cols-2">
          <li v-for="s in schedule" :key="s.date" class="flex items-center justify-between rounded-lg border border-border-subtle px-3 py-1.5 text-xs">
            <span class="text-text-secondary">{{ formatDateHuman(s.date) }} <span class="text-text-muted">· {{ s.label }}</span></span>
            <span class="font-bold tabular-nums text-text">{{ formatBillingAmount(s.amount, form.currency) }}</span>
          </li>
        </ul>
      </div>

      <div class="mt-5 flex flex-wrap items-center justify-end gap-2">
        <span v-if="isDirty" class="text-[11px] font-semibold text-warning">Cambios sin guardar</span>
        <button type="button" :disabled="isSaving || !isDirty"
          class="rounded-xl bg-primary px-4 py-2 text-xs font-bold text-white transition-colors hover:bg-primary-hover disabled:cursor-not-allowed disabled:opacity-50"
          @click="save">
          {{ isSaving ? 'Guardando…' : 'Guardar plan' }}
        </button>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
import { computed, ref, toRef, watch } from 'vue'
import { formatDateHuman } from '../../lib/formatters'
import {
  CYCLE_OPTIONS, addMonthsISO, billingDueState, billingNoticeText, cycleLabel, formatBillingAmount, type BillingPlan,
} from '../../lib/billing'
import { useBusinessBilling } from '../../composables/superadmin/useBusinessBilling'
import BillingPaymentsCard from './BillingPaymentsCard.vue'

const props = defineProps<{ businessId: string }>()

const { data, isLoading, savePlan, isSaving, recordPayment, isRecording, undoPayment, isUndoing } =
  useBusinessBilling(toRef(props, 'businessId'))

const labelClass = 'mb-1 block text-[11px] font-semibold text-text-muted'
const inputClass = 'w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm text-text outline-none transition-all focus:border-primary focus:ring-2 focus:ring-primary/10'

const emptyPlan = (): BillingPlan => ({
  enabled: false, currency: 'USD', trial_ends_on: null, initial_amount: null, cycle: 'monthly',
  recurring_amount: null, next_due_on: null, next_is_initial: true, remind_days_before: [5, 3, 1],
  payment_instructions: null, custom_message: null,
})

const form = ref<BillingPlan>(emptyPlan())
const configOpen = ref(false)

const saved = computed<BillingPlan>(() => data.value?.plan ?? emptyPlan())
watch(saved, (p) => { form.value = { ...p, remind_days_before: [...p.remind_days_before] } }, { immediate: true })

// Al cambiar de negocio o terminar de cargar: abierto solo si aún no tiene plan configurado.
watch(
  () => [props.businessId, isLoading.value, !!data.value?.plan] as const,
  ([, loading, hasPlan]) => {
    if (!loading) configOpen.value = !hasPlan
  },
  { immediate: true },
)

function normalized(p: BillingPlan): BillingPlan {
  const num = (v: unknown) => (v === '' || v === null || v === undefined || Number.isNaN(Number(v)) ? null : Number(v))
  return {
    ...p,
    trial_ends_on: p.trial_ends_on || null,
    next_due_on: p.next_due_on || null,
    initial_amount: num(p.initial_amount),
    recurring_amount: num(p.recurring_amount),
    remind_days_before: [...new Set(p.remind_days_before)].sort((a, b) => b - a),
    payment_instructions: p.payment_instructions?.trim() || null,
    custom_message: p.custom_message?.trim() || null,
  }
}
const isDirty = computed(() => JSON.stringify(normalized(form.value)) !== JSON.stringify(normalized(saved.value)))

const dayChoices = computed(() => [...new Set([10, 7, 5, 3, 2, 1, ...form.value.remind_days_before])].sort((a, b) => b - a))
const customDay = ref<number | null>(null)
function toggleDay(d: number) {
  const days = form.value.remind_days_before
  form.value.remind_days_before = days.includes(d) ? days.filter(x => x !== d) : [...days, d]
}
function addCustomDay() {
  const d = Math.round(Number(customDay.value))
  if (d >= 1 && d <= 90 && !form.value.remind_days_before.includes(d)) form.value.remind_days_before = [...form.value.remind_days_before, d]
  customDay.value = null
}

function startTrial() {
  const today = data.value?.today
  if (!today) return
  const end = addMonthsISO(today, 1)
  form.value = { ...form.value, enabled: true, trial_ends_on: end, next_due_on: end, next_is_initial: true }
}

function activateTrialAndOpen() {
  startTrial()
  configOpen.value = true
}

const statusPill = computed(() => {
  const due = data.value?.plan?.next_due_on
  const today = data.value?.today
  if (!data.value?.plan?.enabled) return { label: 'Avisos apagados', cls: 'bg-bg-secondary text-text-muted' }
  if (!due || !today) return null
  const state = billingDueState(due, today)
  if (state.status === 'overdue') {
    return { label: state.days === 1 ? 'Vencido hace 1 día' : `Vencido hace ${state.days} días`, cls: 'bg-danger/10 text-danger' }
  }
  if (state.status === 'due_today') return { label: 'Vence hoy', cls: 'bg-warning/10 text-warning' }
  return { label: `Próximo: ${formatDateHuman(due)}`, cls: 'bg-success/10 text-success' }
})

const adminNoticeStatus = computed(() => {
  const n = data.value?.notice_today ?? null
  if (n) {
    const text = billingNoticeText(n).title
    if (n.status === 'overdue') return { text, cls: 'text-danger' }
    if (n.status === 'due_today') return { text, cls: 'text-warning' }
    return { text, cls: 'text-primary-dark' }
  }
  if (data.value?.plan?.enabled) return { text: 'ningún aviso (al día)', cls: 'text-success' }
  return { text: 'ningún aviso (avisos desactivados)', cls: 'text-text-muted' }
})

const schedule = computed(() => {
  const p = normalized(form.value)
  if (!p.next_due_on) return []
  const months = CYCLE_OPTIONS.find(c => c.value === p.cycle)?.months ?? 0
  const out: { date: string; amount: number; label: string }[] = []
  let date = p.next_due_on
  let first = p.next_is_initial && (p.initial_amount ?? 0) > 0
  for (let i = 0; i < 4; i++) {
    const amount = first ? p.initial_amount! : p.recurring_amount ?? 0
    if (amount > 0) out.push({ date, amount, label: first ? 'Primer pago' : cycleLabel(p.cycle) })
    if (!months) break
    date = addMonthsISO(date, months)
    first = false
  }
  return out
})

async function save() {
  try {
    await savePlan(normalized(form.value))
    configOpen.value = false
  } catch { /* el toast ya lo muestra el composable */ }
}

function confirmUndo(paymentId: string) {
  if (!window.confirm('¿Deshacer el último pago? La próxima fecha volverá al vencimiento que ese pago cubría.')) return
  undoPayment(paymentId).catch(() => {})
}
</script>
