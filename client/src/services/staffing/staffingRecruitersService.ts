import { apiRequest } from '../../lib/api'

export type RecruiterCommissionType = 'flat_per_hour' | 'percentage'
export type RecruiterCommissionBasis = 'gross' | 'invoice' | 'margin' | 'payout'
export type RecruitmentStatus = 'pending' | 'active' | 'inactive'

export interface RecruiterRow {
  id: string
  name: string
  phone: string | null
  email: string | null
  active: boolean
  commissionType: RecruiterCommissionType | null
  commissionValue: number | null
  commissionBasis: RecruiterCommissionBasis | null
  recruitmentCount: number
  activeCount: number
  pendingCount: number
}

export interface RecruitmentWorkerOption {
  id: string
  name: string
  phone: string | null
  active: boolean
  companies: string[]
  alreadyClaimed: boolean
  claimedByMe: boolean
  claimedByRecruiterId: string | null
}

export interface RecruitmentCompanyOption {
  id: string
  name: string
}

export interface RecruitmentRow {
  id: string
  recruiterId: string
  recruiterName: string
  employeeId: string | null
  employeeName: string | null
  employeeActive: boolean | null
  candidateName: string
  candidatePhone: string | null
  companyId: string | null
  companyName: string | null
  assignedCompanies: string[]
  recruitedAt: string
  endedAt: string | null
  status: RecruitmentStatus
  commissionType: RecruiterCommissionType | null
  commissionValue: number | null
  commissionBasis: RecruiterCommissionBasis | null
  effectiveCommissionType: RecruiterCommissionType | null
  effectiveCommissionValue: number | null
  effectiveCommissionBasis: RecruiterCommissionBasis | null
  isCommissionOverride: boolean
  notes: string | null
  createdAt: string
}

export interface RecruitmentInput {
  recruiter_id?: string | null
  employee_id?: string | null
  company_id?: string | null
  candidate_name?: string | null
  candidate_phone?: string | null
  recruited_at?: string | null
  status?: RecruitmentStatus
  commission_type?: RecruiterCommissionType | null
  commission_value?: number | null
  commission_basis?: RecruiterCommissionBasis | null
  notes?: string | null
}

export interface RecruiterCommissionLine {
  entryId: string
  recruitmentId: string
  employeeId: string
  employeeName: string
  companyId: string
  companyName: string
  projectName: string | null
  role: string | null
  shift: string | null
  timesheetStatus: 'draft' | 'approved' | 'paid'
  regularHours: number
  overtimeHours: number
  totalHours: number
  commissionType: RecruiterCommissionType | null
  commissionValue: number
  commissionBasis: RecruiterCommissionBasis | null
  isOverride: boolean
  baseAmount: number | null
  commission: number
}

export interface RecruiterPayoutInfo {
  id: string
  totalHours: number
  totalCommission: number
  employeesCount: number
  paidAt: string
  notes: string | null
}

export interface RecruiterWeeklySummaryRow {
  recruiterId: string
  recruiterName: string
  phone: string | null
  email: string | null
  active: boolean
  commissionType: RecruiterCommissionType | null
  commissionValue: number | null
  commissionBasis: RecruiterCommissionBasis | null
  linkedRecruitsCount: number
  employeesWorked: number
  totalHours: number
  totalCommission: number
  hasDraftLines: boolean
  payout: RecruiterPayoutInfo | null
  lines: RecruiterCommissionLine[]
}

export interface RecruiterWeeklyCommissionsResponse {
  weekStart: string
  weekEnd: string
  includeDrafts: boolean
  hasDraftEntries: boolean
  totals: {
    recruitersWithCommission: number
    employeesWorked: number
    totalHours: number
    totalCommission: number
    paidCommission: number
    pendingCommission: number
  }
  recruiters: RecruiterWeeklySummaryRow[]
}

export const recruiterKeys = {
  all: (businessId?: string | null) => ['staffing-recruiters', businessId] as const,
}

export const recruitmentKeys = {
  all: (businessId?: string | null) => ['staffing-recruitments', businessId] as const,
  workers: (businessId?: string | null) => ['staffing-recruitment-workers', businessId] as const,
  companies: (businessId?: string | null) => ['staffing-recruitment-companies', businessId] as const,
}

export const recruiterCommissionKeys = {
  weekly: (
    businessId?: string | null,
    weekStart?: string,
    companyId?: string | null,
    recruiterId?: string | null,
    includeDrafts?: boolean,
  ) => ['staffing-recruiter-commissions', businessId, weekStart, companyId ?? '', recruiterId ?? '', includeDrafts ?? true] as const,
  mine: (businessId?: string | null, weekStart?: string, includeDrafts?: boolean) =>
    ['staffing-my-recruiter-commissions', businessId, weekStart, includeDrafts ?? true] as const,
}

export const listRecruiters = (): Promise<RecruiterRow[]> =>
  apiRequest<RecruiterRow[]>('GET', '/staffing-recruitments/recruiters')

export const listRecruitments = (): Promise<RecruitmentRow[]> =>
  apiRequest<RecruitmentRow[]>('GET', '/staffing-recruitments')

export const listRecruitmentWorkers = (): Promise<RecruitmentWorkerOption[]> =>
  apiRequest<RecruitmentWorkerOption[]>('GET', '/staffing-recruitments/workers')

export const listRecruitmentCompanies = (): Promise<RecruitmentCompanyOption[]> =>
  apiRequest<RecruitmentCompanyOption[]>('GET', '/staffing-recruitments/companies')

export const createRecruitment = (payload: RecruitmentInput): Promise<RecruitmentRow> =>
  apiRequest<RecruitmentRow>('POST', '/staffing-recruitments', payload)

export const updateRecruitment = (id: string, payload: RecruitmentInput): Promise<RecruitmentRow> =>
  apiRequest<RecruitmentRow>('PUT', `/staffing-recruitments/${id}`, payload)

export const deleteRecruitment = (id: string): Promise<void> =>
  apiRequest<void>('DELETE', `/staffing-recruitments/${id}`)

export const getRecruiterCommissions = (params: {
  weekStart: string
  companyId?: string | null
  recruiterId?: string | null
  includeDrafts?: boolean
}): Promise<RecruiterWeeklyCommissionsResponse> => {
  const qs = new URLSearchParams({
    week_start: params.weekStart,
    include_drafts: String(params.includeDrafts ?? true),
  })
  if (params.companyId) qs.set('company_id', params.companyId)
  if (params.recruiterId) qs.set('recruiter_id', params.recruiterId)
  return apiRequest<RecruiterWeeklyCommissionsResponse>('GET', `/staffing-recruiter-commissions?${qs.toString()}`)
}

export const getMyRecruiterCommissions = (params: {
  weekStart: string
  includeDrafts?: boolean
}): Promise<RecruiterWeeklyCommissionsResponse> => {
  const qs = new URLSearchParams({
    week_start: params.weekStart,
    include_drafts: String(params.includeDrafts ?? true),
  })
  return apiRequest<RecruiterWeeklyCommissionsResponse>('GET', `/staffing-recruitments/my-commissions?${qs.toString()}`)
}

export const markRecruiterCommissionPaid = (payload: {
  recruiter_id: string
  week_start: string
  include_drafts?: boolean
  notes?: string | null
}): Promise<RecruiterPayoutInfo> =>
  apiRequest<RecruiterPayoutInfo>('POST', '/staffing-recruiter-commissions/mark-paid', payload)

export const undoRecruiterCommissionPayout = (payoutId: string): Promise<void> =>
  apiRequest<void>('DELETE', `/staffing-recruiter-commissions/payouts/${payoutId}`)

/** Sunday-anchored default week start (matches StaffingHoursPanel / StaffingReportService). */
export const defaultSundayWeekStart = (reference: Date = new Date()): string => {
  const d = new Date(reference.getFullYear(), reference.getMonth(), reference.getDate())
  d.setDate(d.getDate() - d.getDay())
  const yyyy = d.getFullYear()
  const mm = String(d.getMonth() + 1).padStart(2, '0')
  const dd = String(d.getDate()).padStart(2, '0')
  return `${yyyy}-${mm}-${dd}`
}

export const formatRateShort = (
  type: RecruiterCommissionType | null,
  value: number | null,
  basis: RecruiterCommissionBasis | null,
  basisLabel?: (b: RecruiterCommissionBasis) => string,
): string => {
  if (!type || value == null) return ''
  if (type === 'flat_per_hour') {
    return `$${Number(value).toFixed(2)}/h`
  }
  const pct = `${Number(value).toFixed(value % 1 === 0 ? 0 : 2)}%`
  const resolvedBasis = basis ?? 'gross'
  return basisLabel ? `${pct} ${basisLabel(resolvedBasis)}` : pct
}
