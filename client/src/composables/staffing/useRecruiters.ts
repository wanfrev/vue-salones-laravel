import { computed, type Ref } from 'vue'
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { useNotification } from '../common/useNotification'
import { translateError } from '../../lib/errors'
import {
  createRecruitment,
  deleteRecruitment,
  getMyRecruiterCommissions,
  getRecruiterCommissions,
  listRecruiters,
  listRecruitmentCompanies,
  listRecruitments,
  listRecruitmentWorkers,
  markRecruiterCommissionPaid,
  recruiterCommissionKeys,
  recruiterKeys,
  recruitmentKeys,
  undoRecruiterCommissionPayout,
  updateRecruitment,
  type RecruitmentInput,
} from '../../services/staffing/staffingRecruitersService'

/** Admin CRM sidebar roster for recruiters — empty for non-admin callers, enforced server-side. */
export function useRecruiters(businessId: Ref<string | null>) {
  const queryClient = useQueryClient()
  const queryKey = computed(() => recruiterKeys.all(businessId.value))

  const { data, isLoading } = useQuery({
    queryKey,
    queryFn: () => listRecruiters(),
    enabled: computed(() => !!businessId.value),
    staleTime: 0,
  })

  return {
    recruiters: computed(() => data.value ?? []),
    isLoading,
    refetch: () => queryClient.invalidateQueries({ queryKey: ['staffing-recruiters'], exact: false }),
  }
}

export function useRecruitments(businessId: Ref<string | null>) {
  const queryClient = useQueryClient()
  const { success, error: showError } = useNotification()

  const invalidateAll = () => {
    queryClient.invalidateQueries({ queryKey: ['staffing-recruitments'], exact: false })
    queryClient.invalidateQueries({ queryKey: ['staffing-recruiters'], exact: false })
    queryClient.invalidateQueries({ queryKey: ['staffing-recruitment-workers'], exact: false })
    queryClient.invalidateQueries({ queryKey: ['staffing-recruiter-commissions'], exact: false })
    queryClient.invalidateQueries({ queryKey: ['staffing-my-recruiter-commissions'], exact: false })
  }

  const listQuery = useQuery({
    queryKey: computed(() => recruitmentKeys.all(businessId.value)),
    queryFn: () => listRecruitments(),
    enabled: computed(() => !!businessId.value),
    staleTime: 0,
  })

  const workersQuery = useQuery({
    queryKey: computed(() => recruitmentKeys.workers(businessId.value)),
    queryFn: () => listRecruitmentWorkers(),
    enabled: computed(() => !!businessId.value),
    staleTime: 0,
  })

  const companiesQuery = useQuery({
    queryKey: computed(() => recruitmentKeys.companies(businessId.value)),
    queryFn: () => listRecruitmentCompanies(),
    enabled: computed(() => !!businessId.value),
    staleTime: 5 * 60 * 1000,
  })

  const createMutation = useMutation({
    mutationFn: (payload: RecruitmentInput) => createRecruitment(payload),
    onSuccess: () => {
      invalidateAll()
      success('Reclutamiento registrado')
    },
    onError: (err) => showError(translateError(err)),
  })

  const updateMutation = useMutation({
    mutationFn: ({ id, payload }: { id: string; payload: RecruitmentInput }) => updateRecruitment(id, payload),
    onSuccess: () => {
      invalidateAll()
      success('Reclutamiento actualizado')
    },
    onError: (err) => showError(translateError(err)),
  })

  const deleteMutation = useMutation({
    mutationFn: (id: string) => deleteRecruitment(id),
    onSuccess: () => {
      invalidateAll()
      success('Reclutamiento eliminado')
    },
    onError: (err) => showError(translateError(err)),
  })

  return {
    recruitments: computed(() => listQuery.data.value ?? []),
    isLoading: listQuery.isLoading,
    workers: computed(() => workersQuery.data.value ?? []),
    workersLoading: workersQuery.isLoading,
    companies: computed(() => companiesQuery.data.value ?? []),
    createMutation,
    updateMutation,
    deleteMutation,
    refetch: invalidateAll,
  }
}

export function useRecruiterCommissions(
  businessId: Ref<string | null>,
  weekStart: Ref<string>,
  companyId: Ref<string>,
  recruiterId: Ref<string>,
  includeDrafts: Ref<boolean>,
) {
  const queryClient = useQueryClient()
  const { success, error: showError } = useNotification()

  const query = useQuery({
    queryKey: computed(() =>
      recruiterCommissionKeys.weekly(
        businessId.value,
        weekStart.value,
        companyId.value || null,
        recruiterId.value || null,
        includeDrafts.value,
      ),
    ),
    queryFn: () =>
      getRecruiterCommissions({
        weekStart: weekStart.value,
        companyId: companyId.value || null,
        recruiterId: recruiterId.value || null,
        includeDrafts: includeDrafts.value,
      }),
    enabled: computed(() => !!businessId.value && !!weekStart.value),
    staleTime: 0,
  })

  const invalidate = () => {
    queryClient.invalidateQueries({ queryKey: ['staffing-recruiter-commissions'], exact: false })
    queryClient.invalidateQueries({ queryKey: ['staffing-my-recruiter-commissions'], exact: false })
  }

  const markPaidMutation = useMutation({
    mutationFn: (payload: { recruiter_id: string; week_start: string; include_drafts?: boolean; notes?: string | null }) =>
      markRecruiterCommissionPaid(payload),
    onSuccess: () => {
      invalidate()
      success('Comisión semanal marcada como pagada')
    },
    onError: (err) => showError(translateError(err)),
  })

  const undoPayoutMutation = useMutation({
    mutationFn: (payoutId: string) => undoRecruiterCommissionPayout(payoutId),
    onSuccess: () => {
      invalidate()
      success('Pago semanal revertido a pendiente')
    },
    onError: (err) => showError(translateError(err)),
  })

  return {
    summary: computed(() => query.data.value ?? null),
    isLoading: query.isLoading,
    isFetching: query.isFetching,
    refetch: query.refetch,
    markPaidMutation,
    undoPayoutMutation,
  }
}

export function useMyRecruiterCommissions(
  businessId: Ref<string | null>,
  weekStart: Ref<string>,
  includeDrafts: Ref<boolean>,
) {
  const query = useQuery({
    queryKey: computed(() => recruiterCommissionKeys.mine(businessId.value, weekStart.value, includeDrafts.value)),
    queryFn: () =>
      getMyRecruiterCommissions({
        weekStart: weekStart.value,
        includeDrafts: includeDrafts.value,
      }),
    enabled: computed(() => !!businessId.value && !!weekStart.value),
    staleTime: 0,
  })

  return {
    summary: computed(() => query.data.value ?? null),
    isLoading: query.isLoading,
    isFetching: query.isFetching,
  }
}
