<template>
  <header class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <div class="flex items-center gap-2">
      <NavFinanceIcon class="h-4 w-4 shrink-0 text-primary" />
      <h1 class="text-xl font-bold tracking-tight text-text sm:text-2xl">{{ t('finance.title') }}</h1>
    </div>
    <ExchangeRateCard
      v-if="!businessStore.isSingleCurrency"
      :is-editable="rateCtx.isEditable.value"
      :edit-rate-value="rateCtx.editRateValue.value"
      :updating-rate="rateCtx.updatingRate.value"
      :display-rate="rateCtx.displayRate.value"
      @update:edit-rate-value="rateCtx.editRateValue.value = $event"
      @update-rate="rateCtx.handleUpdate"
    />
  </header>

  <!-- Pestañas principales y período, en una sola tarjeta -->
  <section class="mb-4 overflow-hidden rounded-lg border border-border bg-surface">
    <div class="scroll-thin flex gap-1 overflow-x-auto overflow-y-hidden border-b border-border-subtle px-2 sm:px-3" role="tablist" :aria-label="t('finance.tabsAria')">
      <button
        v-for="tab in mainTabs"
        :key="tab.key"
        type="button"
        role="tab"
        :aria-selected="activeTab === tab.key"
        class="relative shrink-0 whitespace-nowrap px-3 py-3 text-sm font-medium transition-colors sm:px-4"
        :class="activeTab === tab.key ? 'text-primary' : 'text-text-secondary hover:text-text'"
        @click="activeTab = tab.key"
      >
        {{ tab.label }}
        <span v-if="activeTab === tab.key" class="absolute inset-x-2 bottom-0 h-0.5 rounded-full bg-primary" />
      </button>
    </div>

    <div class="flex flex-wrap items-center gap-x-3 gap-y-2 px-3 py-2.5 sm:px-4">
      <div class="inline-flex w-full divide-x divide-border overflow-hidden rounded-md border border-border text-xs font-medium sm:w-auto">
        <button v-for="period in periods" :key="period.value" @click="selectedPeriod = period.value" :class="['flex-1 px-3 py-2 text-center transition-colors sm:flex-none', selectedPeriod === period.value ? 'bg-[var(--color-nav-active)] font-semibold text-[var(--color-nav-active-text)]' : 'text-text-secondary hover:bg-bg-secondary hover:text-text']">{{ t(`finance.period.${period.value}` as MessageKey) }}</button>
      </div>

      <div class="flex w-full items-center justify-center gap-1 sm:w-auto sm:justify-start">
        <button v-if="selectedPeriod !== 'custom'" @click="goPrev" class="rounded-md p-2 text-text-muted transition-colors hover:bg-bg-secondary hover:text-text" :title="t('finance.previous')" :aria-label="t('finance.previous')">
          <ArrowLeftIcon class="h-4 w-4" />
        </button>
        <input
          v-if="selectedPeriod === 'day'"
          type="date"
          :value="selectedMonth"
          @change="onDayChange"
          class="w-[140px] rounded-md border border-border bg-surface px-2 py-1.5 text-center text-xs text-text outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/15"
        />
        <input
          v-else-if="selectedPeriod === 'month'"
          v-model="selectedMonth"
          type="month"
          class="w-[140px] rounded-md border border-border bg-surface px-2 py-1.5 text-center text-xs text-text outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/15"
        />
        <template v-else-if="selectedPeriod === 'custom'">
          <input
            type="date"
            :value="customFrom"
            @change="onCustomFromChange"
            class="w-[130px] rounded-md border border-border bg-surface px-2 py-1.5 text-center text-xs text-text outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/15"
          />
          <span class="text-xs text-text-muted">—</span>
          <input
            type="date"
            :value="customTo"
            @change="onCustomToChange"
            class="w-[130px] rounded-md border border-border bg-surface px-2 py-1.5 text-center text-xs text-text outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/15"
          />
        </template>
        <span v-else class="min-w-[130px] px-2 text-center text-xs font-medium text-text">{{ localizeDateText(displayLabel, locale) }}</span>
        <button v-if="selectedPeriod !== 'custom'" @click="goNext" class="rounded-md p-2 text-text-muted transition-colors hover:bg-bg-secondary hover:text-text" :title="t('finance.next')" :aria-label="t('finance.next')">
          <ArrowRightIcon class="h-4 w-4" />
        </button>
        <button type="button" class="ml-1 whitespace-nowrap rounded-md px-3 py-1.5 text-xs font-semibold text-primary transition-theme hover:bg-primary/10" @click="resetToCurrent">{{ selectedPeriod === 'custom' ? t('finance.today') : t('finance.now') }}</button>
      </div>
    </div>
  </section>

  <!-- TAB 1: Resumen -->
  <template v-if="activeTab === 'resumen'">
    <div v-if="!hideFinancialDashboard" class="mb-4">
        <KpiCards :income-total="incomeTotal" :ves-income-total="vesIncomeTotal" :tips-total="summaryCtx.tipsTotal"
          :expense-total="expenseTotal" :net-total="netTotal" :profit-total="profitTotal" :margin="marginTotal"
          :is-tienda="isTienda" :is-staffing="isStaffing" :hide-tips="!hasTips"
          :active-card="activeCard" :is-loading="isStaffing ? staffingFinance.isLoading.value : summaryCtx.isLoading.value"
          @click-income="toggleCard('income')"
          @click-expense="toggleCard('expense')" @click-net="toggleCard('net')" @click-profit="toggleCard('profit')"
          @click-tips="goToAllRecords('propinas')" />
    </div>

    <StaffingManualIncomeSection v-if="isStaffing" :ctx="staffingFinance" class="mb-4" />

    <Transition name="accordion">
      <CurrencyBreakdown v-if="activeBreakdown" :data="activeBreakdown" class="mb-4" @close="activeCard = null" />
    </Transition>
    <RecentTransactionsCard v-if="!isStaffing" :transactions="visibleTransactions" :can-view-all="canViewAllTransactions" @view-all="activeTab = 'ingresos'" />
  </template>

  <!-- TAB 2: Ingresos Detallados -->
  <template v-if="activeTab === 'ingresos'">
    <StaffingFinanzasIngresos v-if="isStaffing" :ctx="staffingFinance" />
    <DetailMovimientos v-else :summary-ctx="summaryCtx" :expenses-ctx="expensesCtx" :selected-period="{ value: selectedPeriod }" :selected-month="{ value: selectedMonth }" :business-id="businessId" :hide-tabs="ingresosHideTabs" :hide-total="hideFinancialDashboard" />
  </template>

  <!-- TAB 3: Egresos, Proveedores y Nómina -->
  <template v-if="activeTab === 'egresos'">
    <DetailMovimientos :summary-ctx="summaryCtx" :expenses-ctx="expensesCtx" :selected-period="{ value: selectedPeriod }" :selected-month="{ value: selectedMonth }" :business-id="businessId" :show-only="'gastos'" />
    <StaffingFinanzasEgresos v-if="isStaffing" :ctx="staffingFinance" class="mt-4" />
    <div v-else class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
      <SupplierPaymentsSection :ctx="supplierPaymentsCtx" />
      <EmployeePaymentsSection :business-id="businessId" :period-dates="periodDates"
        :employee-payments="summaryCtx.employeePayments.value" :employee-earnings-by-employee="summaryCtx.employeeEarningsByEmployee.value"
        :terminology="businessStore.terminology" />
    </div>
  </template>

  <!-- TAB 4: Créditos -->
  <template v-if="activeTab === 'creditos'">
    <CreditosSection :period-dates="periodDates" />
  </template>

  <!-- TAB 5: Propinas directas -->
  <template v-if="activeTab === 'propinas'">
    <PropinasSection :ctx="summaryCtx" />
  </template>

  <!-- TAB 6: Bancos (cuentas para pago movil/transferencia/punto de venta) -->
  <template v-if="activeTab === 'bancos'">
    <BankAccountsSection />
  </template>

  <!-- TAB 7: Cuadre del Día -- todo lo necesario para cuadrar caja en un solo lugar, en vez de
       ir y venir entre Resumen, Ingresos, Créditos y Reportes. -->
  <template v-if="activeTab === 'cuadre'">
    <CuadreDelDiaSection
      :business-id="businessId" :period-dates="periodDates" :branch-id="businessStore.currentBranchId"
      :income-breakdown="incomeBreakdown" :pending-credit-total="pendingCreditTotal"
      :is-strict-admin="isStrictAdmin" @view-creditos="activeTab = 'creditos'"
    />
  </template>

  <ExpenseFormModal :is-open="expensesCtx.showExpenseModal.value" :is-editing="!!expensesCtx.editingExpenseId.value" :form="expensesCtx.expenseForm.value" :save-error="expensesCtx.saveError.value" :form-errors="expensesCtx.formErrors.value" :is-saving="expensesCtx.saveMutation.isPending.value" @close="expensesCtx.closeModal" @save="handleExpenseSave" />
  <EditCobroModal :show="summaryCtx.showEditModal.value" :summary-ctx="summaryCtx" @close="summaryCtx.cancelEdit()" />
  <CobroActionsModal
    :show="cobroActionsShow"
    :cita="cobroActionsCita"
    :payment-data="cobroActionsPayment"
    :transaction-ids="cobroActionsTxIds"
    @close="cobroActionsShow = false"
    @rollback="handleRollbackCobro"
    @delete="handleDeleteCobroAction"
  />
</template>

<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { useRouter } from 'vue-router'
import { useAuth } from '../composables/common/useAuth'
import { useCurrency } from '../composables/common/useCurrency'
import { usePeriodSelection } from '../composables/finanzas/usePeriodSelection'
import { useI18n, type MessageKey } from '../i18n'
import { localizeDateText } from '../i18n/dateWords'
import { resolvePeriodDates } from '../lib/periodUtils'
import { useFinancialSummary } from '../composables/finanzas/useFinancialSummary'
import { useExpenses } from '../composables/finanzas/useExpenses'
import { computeSummaryExpenses } from '../business/finanzasExpenses'
import { accumulatePayrollCurrencyTotals } from '../business/payrollMixedPayment'
import { isTiendaNiche } from '../config/niches'
import { useSupplierPayments } from '../composables/suppliers/useSuppliers'
import { useCredits } from '../composables/finanzas/useCredits'
import { useEmployeePayments } from '../composables/empleados/useEmployeePayments'
import { useStaffingFinance } from '../composables/staffing/useStaffingFinance'
import StaffingManualIncomeSection from '../components/staffing/StaffingManualIncomeSection.vue'
import StaffingFinanzasIngresos from '../components/staffing/StaffingFinanzasIngresos.vue'
import StaffingFinanzasEgresos from '../components/staffing/StaffingFinanzasEgresos.vue'
import KpiCards from '../components/finanzas/KpiCards.vue'
import SupplierPaymentsSection from '../components/finanzas/SupplierPaymentsSection.vue'
import EmployeePaymentsSection from '../components/finanzas/EmployeePaymentsSection.vue'
import ExpenseFormModal from '../components/finanzas/ExpenseFormModal.vue'
import CurrencyBreakdown from '../components/finanzas/CurrencyBreakdown.vue'
import RecentTransactionsCard from '../components/finanzas/RecentTransactionsCard.vue'
import DetailMovimientos from '../components/finanzas/DetailMovimientos.vue'
import CreditosSection from '../components/finanzas/CreditosSection.vue'
import PropinasSection from '../components/finanzas/PropinasSection.vue'
import BankAccountsSection from '../components/finanzas/BankAccountsSection.vue'
import CuadreDelDiaSection from '../components/finanzas/CuadreDelDiaSection.vue'
import EditCobroModal from '../components/finanzas/EditCobroModal.vue'
import CobroActionsModal from '../components/finanzas/CobroActionsModal.vue'
import ExchangeRateCard from '../components/finanzas/ExchangeRateCard.vue'
import { useExchangeRate } from '../composables/finanzas/useExchangeRate'
import { useQueryClient } from '@tanstack/vue-query'
import { db } from '../lib/api'
import { APPOINTMENT_SELECT } from '../services/agendaService'
import { type Cita, type PaymentEditContext } from '../types/cita'
import { mapAppointmentToCita } from '../mappers/agendaMapper'
import { translateError } from '../lib/errors'
import { formatMethod } from '../lib/formatters'
import { useNotification } from '../composables/common/useNotification'
import { isAdminPanelRole } from '../constants/roles'
import { useBusinessStore } from '../store/business'
import { ArrowLeftIcon, ArrowRightIcon } from '@solar-icons/vue/linear'
import { NavFinanceIcon } from '../components/layout/navIcons'

const { authStore } = useAuth()
const { formatUSD, formatVESInline } = useCurrency()
const router = useRouter()
const { t, locale } = useI18n()
const rateCtx = useExchangeRate()
const businessStore = useBusinessStore()
// Por defecto los encargados no ven los montos totales (KPIs de Resumen) aunque sí puedan
// entrar al módulo de Finanzas -- solo admin/superadmin los ven, salvo que el negocio active
// el permiso "Ver resumen financiero" para encargados desde Configuración.
const hideFinancialDashboard = computed(() => {
  if (authStore.role === 'superadmin' || authStore.role === 'admin') return false
  if (authStore.role === 'encargado' && businessStore.hasFeature('encargados_view_financial_summary')) return false
  return true
})

// Cobros de Citas has nothing to show when the business runs with agenda/calendario/
// servicios all off (tienda niche) — there's no appointment flow to have collected income
// from. Superadmin can re-enable any of the three independently, so all three are checked
// rather than assuming they stay bundled.
const ingresosHideTabs = computed(() => {
  const tabs = ['gastos', 'servicios']
  const { agenda, calendario, servicios } = businessStore.features
  if (!agenda && !calendario && !servicios) tabs.push('cobros')
  return tabs
})

const { selectedPeriod, selectedMonth, customFrom, customTo, resetToCurrent, goPrev, goNext, displayLabel, periods } = usePeriodSelection()
const businessId = computed(() => authStore.businessId)

function onDayChange(e: Event) {
  selectedMonth.value = (e.target as HTMLInputElement).value
}
function onCustomFromChange(e: Event) {
  customFrom.value = (e.target as HTMLInputElement).value
}
function onCustomToChange(e: Event) {
  customTo.value = (e.target as HTMLInputElement).value
}

const isTienda = computed(() => isTiendaNiche(businessStore.nicheType) || (!businessStore.features.agenda && !businessStore.features.calendario && !businessStore.features.servicios))
const isTiendaEmployee = computed(() => isTienda.value && !isAdminPanelRole(authStore.role ?? undefined))
const isStaffing = computed(() => businessStore.hasCapability('staffing.timesheets'))
const hasTips = computed(() => businessStore.hasCapability('pos.standalone_tips'))
// Gestionar la lista de bancos (cuentas para pago movil/transferencia/punto de venta) es
// configuracion financiera del negocio -- solo la dueña, no un encargado de sucursal.
const isStrictAdmin = computed(() => authStore.role === 'admin' || authStore.role === 'superadmin')

type FinanzasTab = 'resumen' | 'ingresos' | 'egresos' | 'creditos' | 'propinas' | 'bancos' | 'cuadre'
const activeTab = ref<FinanzasTab>('resumen')
const mainTabs = computed<{ key: FinanzasTab; label: string }[]>(() => {
  const tabs: { key: FinanzasTab; label: string }[] = [
    { key: 'resumen', label: t('finance.tab.resumen') },
    { key: 'ingresos', label: t('finance.tab.ingresos') },
  ]
  if (!isTiendaEmployee.value) {
    tabs.push({ key: 'egresos', label: t('finance.tab.egresos') })
    if (!isStaffing.value) {
      tabs.push({ key: 'creditos', label: t('finance.tab.creditos') })
    }
    if (hasTips.value) {
      tabs.push({ key: 'propinas', label: t('finance.tab.propinas') })
    }
  }
  if (isStrictAdmin.value && !isStaffing.value) {
    tabs.push({ key: 'bancos', label: t('finance.tab.bancos') })
  }
  // Cuadre de caja no aplica a staffing (no tiene punto de venta ni métodos de pago) -- mismo
  // criterio que Bancos, pero visible para encargado también (cuadrar caja es su trabajo del
  // día a día; solo la sección "Por Persona" adentro queda oculta para ese rol).
  if (!isTiendaEmployee.value && !isStaffing.value) {
    tabs.push({ key: 'cuadre', label: t('finance.tab.cuadre') })
  }
  return tabs
})

watch(
  [activeTab, isTiendaEmployee, isStaffing],
  ([tab, hideEgresos, staffing]) => {
    if (hideEgresos && (tab === 'egresos' || tab === 'creditos' || tab === 'propinas' || tab === 'cuadre')) {
      activeTab.value = 'resumen'
    }
    if (tab === 'bancos' && (!isStrictAdmin.value || staffing)) {
      activeTab.value = 'resumen'
    }
    if ((tab === 'cuadre' || tab === 'creditos') && staffing) {
      activeTab.value = 'resumen'
    }
    if (tab === 'propinas' && !hasTips.value) {
      activeTab.value = 'resumen'
    }
  },
  { immediate: true },
)

const periodDates = computed(() => {
  const key = selectedPeriod.value === 'custom' ? customFrom.value : selectedMonth.value
  return resolvePeriodDates(selectedPeriod.value, key, customTo.value)
})

const expensesCtx = useExpenses(businessId, selectedPeriod, selectedMonth, customFrom, customTo)
const expenses = expensesCtx.expenses
const supplierPaymentsCtx = useSupplierPayments(businessId, selectedPeriod, selectedMonth, customTo)
// Misma fuente que la pestaña Créditos, para que "pendiente por cobrar" nunca se desincronice
// entre esa pestaña y la línea de crédito del Desglose de Ingresos.
const { pendingTotal: pendingCreditTotal } = useCredits(periodDates)
const employeePaymentsCtx = useEmployeePayments(businessId, periodDates)
const summaryCtx = useFinancialSummary(businessId, selectedPeriod, expenses, selectedMonth, customTo)

const staffingFinance = useStaffingFinance(
  businessId,
  computed(() => periodDates.value.start),
  computed(() => periodDates.value.end),
  isStaffing,
)

const localIncomeTotal = summaryCtx.localIncomeTotal
const vesIncomeTotal = summaryCtx.vesIncomeTotal
const consumptionsTotal = summaryCtx.consumptionsTotal
const cogsTotal = summaryCtx.cogsTotal

const summaryExpenses = computed(() => computeSummaryExpenses({
  nicheType: businessStore.nicheType,
  operationalExpenses: expensesCtx.expenseTotal.value,
  supplierPayments: supplierPaymentsCtx.paymentTotal.value,
  employeePaymentsMade: employeePaymentsCtx.paymentsMade.value ?? [],
  employeeCommissions: summaryCtx.employeeCommissionsTotal.value,
}))

// Staffing: Ingresos = paid invoices (staffingFinance.invoiceTotal — 'paid' invoices in full,
// 'partial' ones for what's been abonado) + manual entries. Gastos = employer cost (net paid to
// employees + taxes + fees — adjustments already folded into net) + "otros gastos" (the weekly
// per-company free-entry field) + the normal manual "Gastos Operativos" ledger. Ganancia =
// ingresos - gastos, same shape as the non-staffing formula below. No separate "ganancia neta"
// for this niche (see KpiCards' isStaffing prop).
const incomeTotal = computed(() => isStaffing.value ? staffingFinance.incomeTotal.value : summaryCtx.incomeTotal.value)
const expenseTotal = computed(() => isStaffing.value
  ? staffingFinance.employerCost.value + staffingFinance.otherExpenses.value + expensesCtx.expenseTotal.value
  : summaryExpenses.value.totalExpenses)

const profitTotal = computed(() => isStaffing.value
  ? incomeTotal.value - expenseTotal.value
  : incomeTotal.value - (expenseTotal.value + consumptionsTotal.value))
const netTotal = computed(() => profitTotal.value - cogsTotal.value)
const marginTotal = computed(() => (incomeTotal.value > 0 ? (netTotal.value / incomeTotal.value) * 100 : 0))

const activeCard = ref<'income' | 'expense' | 'net' | 'profit' | null>(null)
const toggleCard = (card: 'income' | 'expense' | 'net' | 'profit') => { activeCard.value = activeCard.value === card ? null : card }

const staffingIncomeBreakdown = computed(() => ({
  title: t('finance.breakdown.income'), usdTotal: incomeTotal.value, vesTotal: 0,
  usdItems: [
    { label: t('finance.breakdown.paidInvoices'), amount: staffingFinance.invoiceTotal.value },
    { label: t('finance.breakdown.manualIncome'), amount: staffingFinance.manualIncomeTotal.value },
  ].filter(i => i.amount > 0),
  vesItems: [],
  usdLabel: t('finance.breakdown.concept'), vesLabel: t('finance.breakdown.concept'),
}))

const staffingExpenseBreakdown = computed(() => ({
  title: t('finance.breakdown.expenses'), usdTotal: expenseTotal.value, vesTotal: 0,
  usdItems: [
    { label: t('finance.breakdown.payrollCost'), amount: staffingFinance.employerCost.value },
    { label: t('finance.breakdown.otherWeekly'), amount: staffingFinance.otherExpenses.value },
    { label: t('finance.breakdown.operating'), amount: expensesCtx.expenseTotal.value },
  ].filter(i => i.amount > 0),
  vesItems: [],
  usdLabel: t('finance.breakdown.concept'), vesLabel: t('finance.breakdown.concept'),
}))

const staffingProfitBreakdown = computed(() => ({
  title: t('finance.breakdown.profit'), usdTotal: profitTotal.value, vesTotal: 0,
  usdItems: [
    { label: t('finance.breakdown.paidInvoicesPlus'), amount: staffingFinance.invoiceTotal.value },
    { label: t('finance.breakdown.manualIncomePlus'), amount: staffingFinance.manualIncomeTotal.value },
    { label: t('finance.breakdown.payrollCostMinus'), amount: -staffingFinance.employerCost.value },
    { label: t('finance.breakdown.otherMinus'), amount: -staffingFinance.otherExpenses.value },
    { label: t('finance.breakdown.operatingMinus'), amount: -expensesCtx.expenseTotal.value },
  ].filter(i => i.amount !== 0),
  vesItems: [],
  usdLabel: t('finance.breakdown.concept'), vesLabel: t('finance.breakdown.concept'),
}))

const incomeBreakdown = computed(() => {
  if (isStaffing.value) return staffingIncomeBreakdown.value

  const usdByMethod: Record<string, number> = {}
  const vesByMethod: Record<string, number> = {}
  // Solo para pago_movil/transfer/punto_venta -- a qué banco entró cada monto, cuando la
  // transacción original guardó un bank_name (ver PaymentBreakdownItem en types/pos.ts).
  const BANK_METHODS = ['pago_movil', 'transfer', 'punto_venta']
  const usdBankByMethod: Record<string, Record<string, number>> = {}
  const vesBankByMethod: Record<string, Record<string, number>> = {}
  let totalUSD = 0
  let totalVES = 0

  const addIncome = (method: string, usdAmt: number, vesAmt: number, bankName?: string | null) => {
    if (usdAmt > 0) {
      totalUSD += usdAmt
      usdByMethod[method] = (usdByMethod[method] ?? 0) + usdAmt
      if (bankName && BANK_METHODS.includes(method)) {
        usdBankByMethod[method] ??= {}
        usdBankByMethod[method][bankName] = (usdBankByMethod[method][bankName] ?? 0) + usdAmt
      }
    }
    if (vesAmt > 0) {
      totalVES += vesAmt
      vesByMethod[method] = (vesByMethod[method] ?? 0) + vesAmt
      if (bankName && BANK_METHODS.includes(method)) {
        vesBankByMethod[method] ??= {}
        vesBankByMethod[method][bankName] = (vesBankByMethod[method][bankName] ?? 0) + vesAmt
      }
    }
  }

  for (const tx of summaryCtx.transactionsAll.value) {
    if (tx.breakdown && tx.breakdown.length > 0) {
      for (const item of tx.breakdown) {
        // Una venta a crédito todavía no es dinero cobrado -- no cuenta como ingreso aquí
        // (su abono, cuando llegue, sí aparece con su propio método real). Lo pendiente de
        // cobrar se muestra aparte (pendingCreditTotal, más abajo) tomado de la pestaña
        // Créditos -- no de aquí -- porque un crédito emitido hoy puede haberse abonado
        // el mismo día, y contarlo aquí de nuevo lo duplicaría con su abono real.
        // Una cortesía tampoco es dinero cobrado -- el servicio se regaló, aunque el
        // empleado sí haya ganado su comisión sobre ella (ver PosService::processSale).
        if (item.method === 'credito' || item.method === 'cortesia') continue
        if (item.currency === 'VES') {
          addIncome(item.method, 0, item.inputAmount, item.bank_name)
        } else {
          // Ventas mixtas guardadas antes de que se corrigiera usePOSPayment.ts nunca
          // calcularon `amount` (equivalente en USD) -- se quedó en 0 aunque inputAmount
          // (lo que realmente se cobró) sea correcto. Sin este respaldo, esa plata real
          // desaparece del desglose. Mismo criterio que ya usa el backend en
          // DailyReportPosSummaryService::usdEquivalent().
          addIncome(item.method, item.amount > 0 ? item.amount : item.inputAmount, 0, item.bank_name)
        }
      }
    } else {
      const method = tx.rawMethod as string
      if (method === 'credito' || method === 'cortesia') continue
      const isVesMethod = ['cash_ves', 'transfer', 'pago_movil', 'punto_venta'].includes(method)
      if (isVesMethod) {
        addIncome(tx.rawMethod, 0, tx.amount * (tx.exchangeRateUsed || 1))
      } else {
        addIncome(tx.rawMethod, tx.amount, 0)
      }
    }
  }

  const toItems = (byMethod: Record<string, number>, bankByMethod: Record<string, Record<string, number>>) =>
    Object.entries(byMethod).map(([method, amount]) => {
      let subItems: { label: string; amount: number }[] | undefined
      if (bankByMethod[method]) {
        subItems = Object.entries(bankByMethod[method]).map(([bank, amt]) => ({ label: bank, amount: amt })).sort((a, b) => b.amount - a.amount)
        // Lo cobrado sin banco guardado (ventas viejas, abonos de antes de poder elegirlo) no
        // debe desaparecer: sin esta línea los bancos no suman el total del método y parece
        // que falta plata.
        const withoutBank = amount - subItems.reduce((s, i) => s + i.amount, 0)
        if (withoutBank > 0.01) subItems.push({ label: 'Sin banco especificado', amount: withoutBank })
      }
      return { label: formatMethod(method), amount, subItems }
    }).sort((a, b) => b.amount - a.amount)

  return {
    title: 'Desglose de Ingresos', usdTotal: totalUSD, vesTotal: totalVES,
    usdItems: toItems(usdByMethod, usdBankByMethod),
    vesItems: toItems(vesByMethod, vesBankByMethod),
    usdLabel: 'Método de pago', vesLabel: 'Método de pago',
    pendingCredit: pendingCreditTotal.value,
  }
})

const expenseBreakdown = computed(() => {
  if (isStaffing.value) return staffingExpenseBreakdown.value

  let totalUSD = 0
  let totalVES = 0
  const usdItems: { label: string; amount: number }[] = []
  const vesItems: { label: string; amount: number }[] = []

  let opUSD = 0, opVES = 0
  for (const exp of expenses.value) {
    if (exp.currency === 'VES') { opVES += exp.originalAmount; totalVES += exp.originalAmount }
    else { opUSD += exp.amount; totalUSD += exp.amount }
  }

  let supUSD = 0, supVES = 0
  for (const pay of supplierPaymentsCtx.payments.value) {
    if (pay.currency === 'VES') { supVES += pay.originalAmount; totalVES += pay.originalAmount }
    else { supUSD += pay.amount; totalUSD += pay.amount }
  }

  const empTotals = accumulatePayrollCurrencyTotals(summaryExpenses.value.payrollPayments)
  const empUSD = empTotals.usd
  const empVES = empTotals.ves
  totalUSD += empUSD
  totalVES += empVES

  const commUSD = summaryExpenses.value.commissionsTotal
  if (commUSD > 0) {
    totalUSD += commUSD
    const empLabel = businessStore.terminology.employeePlural || 'Empleados'
    usdItems.push({ label: `Comisiones ${empLabel} (%) (USD)`, amount: commUSD })
  }

  if (opUSD > 0) usdItems.push({ label: 'Gastos Operativos (USD)', amount: opUSD })
  if (supUSD > 0) usdItems.push({ label: 'Abonos a Proveedores (USD)', amount: supUSD })
  if (empUSD > 0) usdItems.push({ label: 'Pagos de Nómina (USD)', amount: empUSD })

  if (opVES > 0) vesItems.push({ label: 'Gastos Operativos (Bs)', amount: opVES })
  if (supVES > 0) vesItems.push({ label: 'Abonos a Proveedores (Bs)', amount: supVES })
  if (empVES > 0) vesItems.push({ label: 'Pagos de Nómina (Bs)', amount: empVES })

  return {
    title: 'Desglose de Gastos', usdTotal: totalUSD, vesTotal: totalVES,
    usdItems, vesItems,
    usdLabel: 'Categoría de Egreso', vesLabel: 'Categoría de Egreso',
  }
})

const profitBreakdown = computed(() => {
  if (isStaffing.value) return staffingProfitBreakdown.value

  const usdItems: { label: string; amount: number }[] = []
  const vesItems: { label: string; amount: number }[] = []

  const incUsd = incomeBreakdown.value.usdTotal
  const incVes = incomeBreakdown.value.vesTotal
  if (incUsd > 0) usdItems.push({ label: 'Ingresos (+)', amount: incUsd })
  if (incVes > 0) vesItems.push({ label: 'Ingresos (+)', amount: incVes })

  const expLabel = summaryExpenses.value.commissionsTotal > 0
    ? 'Egresos (Comisiones, Nómina, Gastos, Proveedores) (-)'
    : 'Egresos (Nómina, Gastos, Proveedores) (-)'
  const expUsd = expenseBreakdown.value.usdTotal
  const expVes = expenseBreakdown.value.vesTotal
  if (expUsd > 0) usdItems.push({ label: expLabel, amount: -expUsd })
  if (expVes > 0) vesItems.push({ label: expLabel, amount: -expVes })

  if (consumptionsTotal.value > 0) {
    usdItems.push({ label: 'Consumos de Empleados (-)', amount: -consumptionsTotal.value })
  }

  return {
    title: 'Desglose de Ganancia',
    usdTotal: Math.max(0, profitTotal.value),
    vesTotal: 0,
    usdItems,
    vesItems,
    usdLabel: 'Concepto',
    vesLabel: 'Concepto',
  }
})

const netBreakdown = computed(() => {
  const usdItems: { label: string; amount: number }[] = []
  const vesItems: { label: string; amount: number }[] = []

  const incUsd = incomeBreakdown.value.usdTotal
  const incVes = incomeBreakdown.value.vesTotal
  if (incUsd > 0) usdItems.push({ label: 'Ingresos (+)', amount: incUsd })
  if (incVes > 0) vesItems.push({ label: 'Ingresos (+)', amount: incVes })

  const expLabel = summaryExpenses.value.commissionsTotal > 0
    ? 'Egresos (Comisiones, Nómina, Gastos, Proveedores) (-)'
    : 'Egresos (Nómina, Gastos, Proveedores) (-)'
  const expUsd = expenseBreakdown.value.usdTotal
  const expVes = expenseBreakdown.value.vesTotal
  if (expUsd > 0) usdItems.push({ label: expLabel, amount: -expUsd })
  if (expVes > 0) vesItems.push({ label: expLabel, amount: -expVes })

  if (consumptionsTotal.value > 0) {
    usdItems.push({ label: 'Consumos de Empleados (-)', amount: -consumptionsTotal.value })
  }

  if (cogsTotal.value > 0) {
    usdItems.push({ label: 'Costo de Productos Vendidos (COGS) (-)', amount: -cogsTotal.value })
  }

  return {
    title: 'Desglose de Ganancia Neta',
    usdTotal: Math.max(0, netTotal.value),
    vesTotal: 0,
    usdItems,
    vesItems,
    usdLabel: 'Concepto',
    vesLabel: 'Concepto',
  }
})

const activeBreakdown = computed(() => {
  if (activeCard.value === 'income') return incomeBreakdown.value
  if (activeCard.value === 'expense') return expenseBreakdown.value
  if (activeCard.value === 'profit') return profitBreakdown.value
  if (activeCard.value === 'net') return netBreakdown.value
  return null
})

const visibleTransactions = computed(() => summaryCtx.transactions.value.slice(0, 5))
const canViewAllTransactions = computed(() => summaryCtx.transactions.value.length > 5)

const goToAllRecords = (tipo: string) => {
  router.push({ name: 'admin-finanzas-registros', params: { tipo }, query: { period: selectedPeriod.value, month: selectedMonth.value } })
}

const handleExpenseSave = async () => {
  try { await expensesCtx.handleSave() }
  catch { /* handled by composable */ }
}

const originalStartEdit = summaryCtx.startEdit
summaryCtx.startEdit = (tx: any) => {
  if (tx.appointmentId || tx.appointment_id || tx.source === 'product_sale' || tx.items) {
    openCobroActions(tx)
  } else {
    originalStartEdit(tx)
  }
}

const cobroActionsShow = ref(false)
const cobroActionsCita = ref<Cita | null>(null)
const cobroActionsPayment = ref<PaymentEditContext | null>(null)
const cobroActionsTxIds = ref<string[]>([])

const queryClientFin = useQueryClient()
const { success: successFin, error: showErrorFin } = useNotification()

const openCobroActions = async (tx: any) => {
  const appointmentId = tx.appointmentId || tx.appointment_id
  let cita = null
  if (appointmentId) {
    const { data: citaRaw } = await db
      .from('appointments')
      .select(APPOINTMENT_SELECT)
      .eq('id', appointmentId)
      .maybeSingle()
    if (citaRaw) {
      cita = mapAppointmentToCita(citaRaw)
    }
  }
  const isInvoice = 'items' in tx && Array.isArray(tx.items)
  const hasMixed = tx.breakdown && tx.breakdown.length > 1
  const paymentData: PaymentEditContext = {
    transactionId: tx.id,
    method: hasMixed ? 'mixed' : (isInvoice ? tx.paymentMethod : (tx.rawMethod || tx.method)),
    amount: isInvoice ? tx.total : tx.amount,
    currency: hasMixed ? 'USD' : (isInvoice ? (tx.currency || 'USD') : (tx.primaryCurrency || 'USD')),
    exchangeRate: tx.exchangeRateUsed || 1,
    tipAmount: tx.tipAmount || 0,
    notes: tx.notes || undefined,
    breakdown: tx.breakdown || undefined,
    appointmentId,
    clientName: tx.clientName,
    employeeName: isInvoice ? tx.employeeName : tx.employee,
    invoiceProducts: isInvoice ? (tx.items || []).map((item: any) => ({
      movementId: item.id,
      productId: item.id,
      productName: item.product,
      quantity: item.quantity,
      unitCost: item.unitPrice,
    })) : undefined,
    receipt_code: tx.receiptCode || undefined,
  }

  cobroActionsCita.value = cita
  cobroActionsPayment.value = paymentData
  cobroActionsTxIds.value = tx.transactionIds && tx.transactionIds.length > 0 ? tx.transactionIds : [tx.id]
  cobroActionsShow.value = true
}

const handleRollbackCobro = async (payload: { transactionIds: string[]; appointmentId?: string; prefill: any; reason: string | null }) => {
  cobroActionsShow.value = false
  try {
    await summaryCtx.deleteTransactions(payload.transactionIds, payload.reason)
    await Promise.allSettled([
      queryClientFin.invalidateQueries({ queryKey: ['pos-pending'], exact: false }),
    ])
    if (payload.prefill) {
      sessionStorage.setItem('posPrefill', JSON.stringify(payload.prefill))
    }
    const queryParams: any = {}
    if (payload.appointmentId) queryParams.appointmentId = payload.appointmentId
    router.push({ name: 'admin-pos', query: queryParams })
  } catch (err) {
    showErrorFin(translateError(err, 'Error al eliminar cobro'))
  }
}

const handleDeleteCobroAction = async (transactionIds: string[], reason: string | null) => {
  cobroActionsShow.value = false
  try {
    await summaryCtx.deleteTransactions(transactionIds, reason)
  } catch (err) {
    showErrorFin(translateError(err, 'Error al eliminar cobro'))
  }
}
</script>

<style>
.accordion-enter-active,
.accordion-leave-active {
  transition: all 0.3s ease;
  overflow: hidden;
}
.accordion-enter-from,
.accordion-leave-to {
  opacity: 0;
  max-height: 0;
  margin-bottom: 0;
}
.accordion-enter-to,
.accordion-leave-from {
  opacity: 1;
  max-height: 600px;
}
</style>
