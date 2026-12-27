import { computed, ref, type Ref } from 'vue'
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { useNotification } from '../common/useNotification'
import { translateError } from '../../lib/errors'
import {
  createStaffingManualIncome,
  deleteStaffingManualIncome,
  getStaffingFinanceSummary,
  listStaffingManualIncomes,
  type StaffingManualIncomeFormData,
} from '../../services/staffing/staffingService'

/**
 * Finanzas > Resumen for the staffing niche. Ingresos = paid invoices (staffing_invoices with
 * status 'paid' counted in full, 'partial' counted for what's been abonado so far — billed but
 * unpaid 'sent' invoices don't count) plus manual entries. Gastos = what running payroll
 * actually cost the agency (employer_cost: net paid to employees + taxes + fees, adjustments
 * already folded into net) plus "otros gastos" (the weekly per-company free-entry field) plus
 * the business's normal manual "Gastos Operativos" ledger (passed in from useExpenses, not
 * duplicated here). Ganancia = ingresos - gastos, computed by the caller (Finanzas.vue) from
 * incomeTotal/employerCost/otherExpenses below — this composable no longer exposes a separate
 * "nómina margin" as the profit figure; see `margin` if the billed-hours-only number is needed
 * elsewhere (e.g. Reportes).
 */
export function useStaffingFinance(
  businessId: Ref<string | null>,
  periodStart: Ref<string>,
  periodEnd: Ref<string>,
  enabled?: Ref<boolean>,
) {
  const queryClient = useQueryClient()
  const { success, error: showError } = useNotification()
  const saveError = ref('')

  const queryEnabled = computed(() => (enabled?.value ?? true) && !!businessId.value && !!periodStart.value && !!periodEnd.value)

  const summaryKey = computed(() => ['staffing-finance-summary', businessId.value, periodStart.value, periodEnd.value] as const)
  const { data: summary, isLoading: summaryLoading } = useQuery({
    queryKey: summaryKey,
    queryFn: () => getStaffingFinanceSummary(periodStart.value, periodEnd.value),
    enabled: queryEnabled,
    staleTime: 0,
  })

  const incomesKey = computed(() => ['staffing-manual-incomes', businessId.value, periodStart.value, periodEnd.value] as const)
  const { data: manualIncomes, isLoading: incomesLoading } = useQuery({
    queryKey: incomesKey,
    queryFn: () => listStaffingManualIncomes(periodStart.value, periodEnd.value),
    enabled: queryEnabled,
    staleTime: 0,
  })

  const invoiceTotal = computed(() => summary.value?.invoiceTotal ?? 0)
  const employerCost = computed(() => summary.value?.employerCost ?? 0)
  const otherExpenses = computed(() => summary.value?.otherExpenses ?? 0)
  const nominaMargin = computed(() => summary.value?.margin ?? 0)
  const paidInvoices = computed(() => summary.value?.paidInvoices ?? [])
  const payrollWeeks = computed(() => summary.value?.payrollWeeks ?? [])
  const weeklyExpenses = computed(() => summary.value?.weeklyExpenses ?? [])
  const manualIncomeTotal = computed(() => (manualIncomes.value ?? []).reduce((acc, i) => acc + i.amount, 0))
  const incomeTotal = computed(() => invoiceTotal.value + manualIncomeTotal.value)

  const isLoading = computed(() => summaryLoading.value || incomesLoading.value)

  const createMutation = useMutation({
    mutationFn: (form: StaffingManualIncomeFormData) => createStaffingManualIncome(form),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: incomesKey.value, exact: false })
      success('Ingreso registrado')
    },
    onError: (err) => {
      saveError.value = translateError(err)
      showError(saveError.value)
    },
  })

  const deleteMutation = useMutation({
    mutationFn: (id: string) => deleteStaffingManualIncome(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: incomesKey.value, exact: false })
      success('Ingreso eliminado')
    },
    onError: (err) => showError(translateError(err)),
  })

  const addManualIncome = async (form: StaffingManualIncomeFormData) => {
    saveError.value = ''
    try {
      await createMutation.mutateAsync(form)
      return true
    } catch {
      return false
    }
  }

  return {
    invoiceTotal,
    employerCost,
    otherExpenses,
    nominaMargin,
    paidInvoices,
    payrollWeeks,
    weeklyExpenses,
    manualIncomes: computed(() => manualIncomes.value ?? []),
    manualIncomeTotal,
    incomeTotal,
    isLoading,
    saveError,
    createMutation,
    addManualIncome,
    removeManualIncome: (id: string) => deleteMutation.mutate(id),
  }
}
