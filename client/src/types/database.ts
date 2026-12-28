// Tipos mínimos de las tablas/funciones del esquema.
// Para una generación automática completa puedes correr:
//   supabase gen types typescript --project-id <ref> > src/types/database.ts
// (o `--local` si trabajas con la CLI de Supabase localmente).

import type { BusinessBillingSummary } from '../lib/billing'

export type AppRole = 'superadmin' | 'admin' | 'empleado' | 'encargado' | 'cajero'
export type AppointmentStatus = 'pending' | 'confirmed' | 'completed' | 'cancelled' | 'no_show'
export type PaymentStatus = 'unpaid' | 'partial' | 'paid'
export type PaymentMethod = 'cash' | 'cash_ves' | 'card' | 'transfer' | 'other' | 'zelle' | 'binance' | 'cashea' | 'pago_movil' | 'punto_venta' | 'mixed' | 'gift_card' | 'credito' | 'cortesia'
export type AppointmentSource = 'internal' | 'public'
export type EmployeeAbsenceType = 'break' | 'vacation' | 'sick_leave' | 'personal' | 'blocked'
export type InventoryMovementType =
  | 'purchase'
  | 'sale'
  | 'adjustment'
  | 'transfer_in'
  | 'transfer_out'
  | 'return'
  | 'consumption'

export type ThemeConfig = {
  primary: string
  secondary: string
  [key: string]: string
}

export type Terminology = Record<string, string>

export interface CatalogConfig {
  welcome_message?: string | null
  whatsapp_phone?: string | null
  instagram_handle?: string | null
  business_hours?: string | null
  brand_color?: string | null
  theme_mode?: 'light' | 'dark' | 'auto'
  layout_mode?: 'grid' | 'list'
  allow_pickup?: boolean
  allow_delivery?: boolean
  show_ves_prices?: boolean
  show_stock_count?: boolean
}

export interface Business {
  id: string
  name: string
  slug: string
  phone: string | null
  address: string | null
  timezone: string
  currency: string
  ves_exchange_rate: number
  employee_ves_rate: number | null
  product_price1_markup?: number
  product_price2_markup?: number
  tax_enabled?: boolean
  tax_rate?: number
  catalog_enabled?: boolean
  catalog_config?: CatalogConfig | null
  catalog_logo_url?: string | null
  catalog_banner_url?: string | null
  niche_type: string
  theme_config: ThemeConfig
  terminology: Terminology
  job_titles: string[]
  service_categories: string[]
  features: Record<string, boolean> | null
  /** Server-resolved (DEFAULT_FEATURES -> niche defaults -> stored -> niche locks). See NicheRegistry::resolveFeatures. */
  resolved_features?: Record<string, boolean>
  multi_branch_enabled: boolean
  active: boolean
  deleted_at: string | null
  billing_summary?: BusinessBillingSummary | null
  created_at: string
  updated_at: string
}

export interface Profile {
  id: string
  business_id: string | null
  branch_id: string | null
  full_name: string
  role: AppRole
  job_title: string | null
  phone: string | null
  avatar_url: string | null
  email?: string | null
  active: boolean
  pay_type?: 'salary' | 'percentage' | 'mixed'
  pay_percentage?: number | null
  base_salary?: number | null
  salary_frequency?: 'weekly' | 'biweekly' | 'monthly' | null
  product_commission_percentage?: number | null
  disable_agenda?: boolean
  show_in_public_booking?: boolean
  disable_inventory_edit?: boolean
  can_access_finanzas?: boolean
  can_access_requirements?: boolean
  can_add_purchase_invoice?: boolean
  can_access_dental_clinical?: boolean
  gabinete_mode?: boolean
  // Deprecated — a profile can now be assigned to more than one staffing company at once, see
  // staffing_assignments below. staffing_role stays populated on company-scoped responses
  // (Nómina's employee grid, RateCardEditor's headcount) as "this employee's role at THAT
  // company", set server-side per request rather than read off the profile row.
  staffing_company_id?: string | null
  staffing_role?: string | null
  /** Set alongside staffing_role on company-scoped responses — this employee's shift at THAT company. */
  staffing_shift?: string | null
  /** The specific staffing_company_employees row this response row came from — a worker with two
   *  roles at the same company appears twice in a company-scoped response, once per assignment;
   *  this id (not `id`, which repeats) is what actually identifies one roster row. */
  staffing_assignment_id?: string
  /** When the assignment behind this row was created — Nómina uses it to hide the employee from
   *  weeks before they joined this company/project. */
  staffing_assigned_at?: string | null
  /** Every client company this employee is currently assigned to, each with its own role (and shift, if the company's rate card splits by shift). */
  staffing_assignments?: { company_id: string; company_name?: string | null; role: string; shift?: string | null }[]
  staffing_tax_rate?: number | null
  address?: string | null
  bank_name?: string | null
  bank_account_holder?: string | null
  bank_account_type?: string | null
  payment_method?: string | null
  // The last-4 accessors are always present (cheap, safe to decrypt in bulk) — used by list
  // views like the Taxes report. The full raw values below are NOT: ProfileController only adds
  // them onto a single show()/update() response (see withSensitiveFields()), so this key is
  // absent on anything sourced from the bulk employee list.
  bank_routing_last4?: string | null
  bank_account_last4?: string | null
  payroll_card_last4?: string | null
  ssn_last4?: string | null
  ssn?: string | null
  bank_routing_number?: string | null
  bank_account_number?: string | null
  payroll_card_number?: string | null
  created_at: string
  updated_at: string
}

export interface EmployeeSchedule {
  id: string
  employee_id: string
  branch_id: string | null
  weekday: number
  start_time: string
  end_time: string
  break_start: string | null
  break_end: string | null
  created_at: string
}

export interface Service {
  id: string
  business_id: string
  branch_id: string | null
  name: string
  description: string | null
  duration_minutes: number
  price: number
  local_percentage: number
  color: string | null
  category: string
  icon: string | null
  active: boolean
  linked_product_id: string | null
  linked_variant_id: string | null
  linked_products?: Array<{ id?: string; product_id: string; variant_id?: string | null; quantity: number }> | null
  linkedProducts?: Array<{ id?: string; product_id: string; variant_id?: string | null; quantity: number }> | null
  is_fixed_commission?: boolean
  fixed_commission_amount?: number | null
  fixed_commission_assistant_amount?: number | null
  show_in_public_booking?: boolean
  created_at: string
  updated_at: string
}

export interface EmployeeService {
  employee_id: string
  service_id: string
}

export interface ClientPreferredService {
  client_id: string
  service_id: string
  branch_id: string | null
  created_at: string
}

export interface Client {
  id: string
  business_id: string
  branch_id: string | null
  full_name: string
  phone: string
  email: string | null
  client_code: string | null
  notes: string | null
  birthday: string | null
  metadata: Record<string, unknown>
  middle_name: string | null
  last_name: string | null
  second_last_name: string | null
  document_id: string | null
  medical_insurance: string | null
  emergency_phone: string | null
  created_at: string
  updated_at: string
}

export interface Appointment {
  id: string
  business_id: string
  client_id: string
  pet_id: string | null
  employee_id: string
  assistant_employee_id: string | null
  assistant_percentage: number | null
  employee_percentage_override: number | null
  branch_id: string | null
  service_id: string
  group_id: string | null
  start_time: string
  end_time: string
  status: AppointmentStatus
  payment_status: PaymentStatus
  price_override: number | null
  duration_override: number | null
  service_notes: string | null
  internal_notes: string | null
  diagnosis: string | null
  treatment: string | null
  associated_products?: any
  reminder_sent_at: string | null
  source: AppointmentSource
  created_by: string | null
  created_at: string
  updated_at: string
}

export interface AppointmentWithRelations extends Appointment {
  clients?: Pick<Client, 'id' | 'full_name' | 'phone' | 'email'> | null
  client?: Pick<Client, 'id' | 'full_name' | 'phone' | 'email'> | null
  services?: Pick<Service, 'id' | 'name' | 'duration_minutes' | 'price' | 'color'> | null
  service?: Pick<Service, 'id' | 'name' | 'duration_minutes' | 'price' | 'color'> | null
  profiles?: Pick<Profile, 'id' | 'full_name' | 'avatar_url'> | null
  employee_profile?: Pick<Profile, 'id' | 'full_name' | 'avatar_url'> | null
  assistant_profile?: Pick<Profile, 'id' | 'full_name' | 'avatar_url'> | null
  pets?: Pick<Pet, 'name'> | null
}

export interface Transaction {
  id: string
  business_id: string
  appointment_id: string
  branch_id: string | null
  total_amount: number
  local_amount: number
  employee_amount: number
  assistant_amount: number
  local_percentage: number
  employee_percentage: number
  assistant_percentage: number
  method: PaymentMethod
  exchange_rate_used: number
  payments_breakdown: any
  paid_at: string
  created_by: string | null
  notes: string | null
  created_at: string
}

export interface Expense {
  id: string
  business_id: string
  branch_id: string | null
  name: string
  category: string
  amount: number
  currency: string
  original_amount: number
  exchange_rate_used: number
  expense_date: string
  notes: string | null
  created_by: string | null
  created_at: string
  updated_at: string
}

export interface EmployeeAbsence {
  id: string
  business_id: string
  employee_id: string
  type: EmployeeAbsenceType
  starts_at: string
  ends_at: string
  reason: string | null
  created_by: string | null
  created_at: string
  updated_at: string
}

export interface ServiceVariant {
  id: string
  business_id: string
  service_id: string
  name: string
  description: string | null
  duration_minutes: number | null
  price: number | null
  active: boolean
  metadata: Record<string, unknown>
  created_at: string
  updated_at: string
}

export interface ProductCategory {
  id: string
  business_id: string
  branch_id: string | null
  parent_id: string | null
  name: string
  description: string | null
  active: boolean
  metadata: Record<string, unknown>
  created_at: string
  updated_at: string
}

export interface Product {
  id: string
  business_id: string
  branch_id: string | null
  category_id: string | null
  name: string
  description: string | null
  sku: string | null
  barcode: string | null
  unit: string
  unit_cost: number
  unit_price: number
  reorder_point: number
  active: boolean
  is_sellable: boolean
  tax_exempt?: boolean
  show_in_public_catalog?: boolean
  image_path?: string | null
  image_url?: string | null
  metadata: Record<string, unknown>
  created_at: string
  updated_at: string
}

export interface ProductVariant {
  id: string
  product_id: string
  branch_id: string | null
  name: string
  sku: string | null
  unit_cost: number
  unit_price: number
  metadata: Record<string, unknown>
  active: boolean
  created_at: string
  updated_at: string
}

export interface InventoryLocation {
  id: string
  business_id: string
  branch_id: string | null
  name: string
  is_default: boolean
  active: boolean
  metadata: Record<string, unknown>
  created_at: string
  updated_at: string
}

export interface InventoryStock {
  id: string
  business_id: string
  branch_id: string | null
  location_id: string
  product_id: string
  variant_id: string | null
  quantity: number
  reserved_qty: number
  updated_at: string
}

export interface InventoryMovement {
  id: string
  business_id: string
  branch_id: string | null
  location_id: string
  product_id: string
  variant_id: string | null
  movement_type: InventoryMovementType
  quantity: number
  unit_cost: number
  reference_type: string | null
  reference_id: string | null
  notes: string | null
  created_by: string | null
  created_at: string
}

export interface EmployeePayment {
  id: string
  business_id: string
  branch_id: string | null
  employee_id: string
  product_id?: string | null
  quantity?: number | null
  amount: number
  currency: string
  original_amount: number
  exchange_rate_used: number
  payment_method: string
  type: string
  concept: string | null
  notes: string | null
  payment_date: string
  created_by: string | null
  created_at: string
  updated_at: string
}

export interface Supplier {
  id: string
  business_id: string
  branch_id: string | null
  first_name: string
  last_name: string
  phone: string | null
  company: string | null
  total_debt: number
  debt_currency: string
  debt_original_amount: number
  debt_exchange_rate: number
  notes: string | null
  active: boolean
  created_at: string
  updated_at: string
}

/**
 * One tier of the payroll withholding. `threshold` is an exclusive upper bound and the matched
 * rate applies to the whole base, not marginally — a null threshold is the catch-all tier.
 */
export interface StaffingTaxBracket {
  threshold: number | null
  rate: number
}

/** A client company the agency places workers into — the "BILL TO" of the payroll sheets. */
export interface StaffingCompany {
  id: string
  business_id: string
  branch_id: string | null
  name: string
  legal_name: string | null
  address: string | null
  city: string | null
  state: string | null
  zip: string | null
  work_site: string | null
  contact_name: string | null
  contact_phone: string | null
  contact_email: string | null
  payment_terms_days: number
  /** Flat withholding %, fraction (0.04 = 4%) — see StaffingTermsFactory::taxRuleFor(). */
  tax_rate: number
  /** Legacy tiered brackets — win over tax_rate when set. No current UI edits these. */
  tax_brackets: StaffingTaxBracket[] | null
  /** 'remitted' = paid onward (a cost); 'retained' = kept by the agency (margin). */
  tax_destination: string
  /** 'floor' | 'cent' | 'exact' */
  payout_rounding: string
  active: boolean
  /** Tri-state, manual: 'active' | 'inactive' | 'on_hold' ("en descanso"). Mirrors `active`. */
  status: 'active' | 'inactive' | 'on_hold'
  notes: string | null
  created_at: string
  updated_at: string
}

/** Per-role rate card: what the worker earns vs what the client is billed, for the same hour. */
export interface StaffingCompanyRate {
  id: string
  business_id: string
  company_id: string
  role: string
  /** Null = this role isn't split by shift. 'dia' | 'tarde' | 'noche' otherwise. */
  shift: string | null
  pay_rate: number
  bill_rate: number
  /** Null = use the company's overtime terms. See StaffingPayrollCalculator's override lookup. */
  overtime_threshold_hours: number | null
  overtime_multiplier: number | null
  overtime_pay_rate: number | null
  overtime_bill_rate: number | null
  active: boolean
  created_at: string
  updated_at: string
}

/** One employee's row on one week's timesheet — a single line of the NOMINA sheet. */
export interface StaffingTimesheetEntry {
  id: string
  business_id: string
  timesheet_id: string
  employee_id: string
  /** Which of the employee's roles at this company these hours are for — see StaffingCompanyEmployeeService::assignmentFor. */
  role: string | null
  /** Disambiguates further when the employee holds two assignments with the same role that differ only by shift. */
  shift: string | null
  total_hours: number
  pre_tax_deduction: number
  fixed_fees: number
  adjustment: number
  /** Snapshot from the rate card at the moment these hours were entered — not a live join. */
  pay_rate: number
  bill_rate: number
  regular_hours: number
  overtime_hours: number
  /** True when regular_hours/overtime_hours were typed directly instead of split from total_hours. */
  hours_manual_override: boolean
  /** Entered as a total dollar amount directly — folded into net/payout, never billed. */
  perdiem_total: number
  /** Entered as a total dollar amount directly — folded into net/payout, never billed. */
  travel_total: number
  gross: number
  tax_withheld: number
  net: number
  payout: number
  carried: number
  invoice_total: number
  /** Cent-rounded REG/OT split of invoice_total — see StaffingPayrollCalculator::invoice(). */
  invoice_regular_amount: number | null
  invoice_overtime_amount: number | null
  employer_cost: number
  margin: number
  created_at: string
  updated_at: string
  employee?: Profile
}

/** One company's one week. `draft` is editable and recomputed live; `approved` is frozen. */
export interface StaffingTimesheet {
  id: string
  business_id: string
  company_id: string
  project_id: string | null
  week_start: string
  week_end: string
  status: 'draft' | 'approved' | 'paid'
  terms_snapshot: Record<string, unknown> | null
  notes: string | null
  created_by: string | null
  created_at: string
  updated_at: string
  entries: StaffingTimesheetEntry[]
  /** Opt-in approval stamp (feature `staffing_approval_stamp`) — null/absent unless the business uses it. */
  approved_at?: string | null
  approval_code?: string | null
  /** The boss who signed with their PIN (the login itself is shared). */
  approver_name?: string | null
}

/** The document Delta sends a client company — generated from one approved timesheet week. */
export interface StaffingInvoice {
  id: string
  business_id: string
  company_id: string
  project_id: string | null
  timesheet_id: string
  invoice_number: string
  issue_date: string
  due_date: string
  terms_days: number
  work_site: string | null
  subtotal: number
  total: number
  status: 'sent' | 'partial' | 'paid'
  created_at: string
  updated_at: string
  company?: StaffingCompany
  timesheet?: StaffingTimesheet
}

/** An abono against a company's balance — optionally tied to one invoice. */
export interface StaffingCompanyPayment {
  id: string
  business_id: string
  company_id: string
  invoice_id: string | null
  amount: number
  payment_method: string | null
  payment_date: string
  reference: string | null
  notes: string | null
  created_by: string | null
  created_at: string
  updated_at: string
}

export interface StaffingCompanyBalance {
  invoiced: number
  paid: number
  pending: number
}

/** A staffing-CRM prospect, private to the vendedora who registered it unless viewed by an admin. */
export type LeadStatus = 'new' | 'called' | 'answered' | 'emailed' | 'meeting' | 'won' | 'lost'
export type LeadPriority = 'low' | 'medium' | 'high'

export interface Lead {
  id: string
  business_id: string
  owner_id: string
  company_name: string
  work_area: string | null
  address: string | null
  phone: string | null
  email: string | null
  status: LeadStatus
  visit_date: string | null
  company_category: string | null
  priority: LeadPriority | null
  /** No behaviour behind this yet — see the migration docblock. */
  contact_card: string | null
  /** US state, free text (e.g. "Georgia") — not constrained to an abbreviation. */
  state: string | null
  notes: string | null
  created_at: string
  updated_at: string
  /** Eager-loaded by LeadService::list() so the UI can show the vendedora's name without another call. */
  owner?: { id: string; full_name: string } | null
}

export interface SupplierPayment {
  id: string
  business_id: string
  branch_id: string | null
  supplier_id: string
  amount: number
  payment_method: string
  payment_date: string
  notes: string | null
  created_by: string | null
  created_at: string
  updated_at: string
}

export interface Branch {
  id: string
  business_id: string
  name: string
  address: string | null
  phone: string | null
  is_default: boolean
  active: boolean
  ves_exchange_rate: number | null
  service_categories: string[]
  updated_at: string
}

export interface Requirement {
  id: string
  business_id: string
  name: string
  recommended_quantity: string
  recommended_brands: string | null
  guide_price: number | null
  status: 'pending' | 'purchased' | 'cancelled'
  created_by_profile_id: string | null
  creator?: { id: string; full_name: string } | null
  created_at: string
  updated_at: string
}

export interface Credit {
  id: string
  business_id: string
  branch_id: string | null
  client_id: string | null
  client_name: string
  client_phone: string | null
  transaction_id: string
  amount: number
  /** Monto con el que nació el crédito si después se corrigió o se cerró el saldo; null si nunca se tocó. */
  original_amount?: number | null
  paid_amount: number
  remaining: number
  /** Total de la venta que originó el crédito (en un pago mixto, mayor que `amount`); null si el servidor no lo calculó. */
  sale_total?: number | null
  /** Lo pagado en el momento de la venta, ya incluido en el ingreso de la venta; no es un abono de este crédito. */
  paid_at_sale?: number | null
  currency: string
  status: 'pending' | 'partial' | 'paid'
  paid_at: string | null
  paid_method: string | null
  created_by: string | null
  client?: { id: string; full_name: string; phone: string | null } | null
  created_at: string
  updated_at: string
}

export interface CreditPayment {
  id: string
  business_id: string
  credit_id: string
  transaction_id: string
  amount: number
  method: string
  currency: string
  exchange_rate: number | null
  created_by: string | null
  created_at: string
}

type TableShape<Row> = {
  Row: Row
  Insert: Partial<Row>
  Update: Partial<Row>
  Relationships: []
}

export interface Pet {
  id: string
  business_id: string
  client_id: string
  name: string
  breed: string | null
  weight: string | null
  birthday: string | null
  notes: string | null
  metadata: Record<string, unknown>
  created_at: string
  updated_at: string
}

/** Dentición permanente, notación FDI/ISO de 2 dígitos (11-48). */
export type DentalFace = 'vestibular' | 'lingual' | 'mesial' | 'distal' | 'oclusal'

export type DentalCondition =
  | 'sano'
  | 'caries'
  | 'obturado'
  | 'corona'
  | 'ausente'
  | 'extraccion_indicada'
  | 'endodoncia'
  | 'sellante'
  | 'implante'
  | 'puente'

/** Keyed by tooth number (FDI, as string) -> face -> current condition. Snapshot only, no history. */
export type DentalTeeth = Record<string, Partial<Record<DentalFace, DentalCondition>>>

/** ICDAS caries severity (0-6) and/or G.V. Black restoration class (I-VI) for one face. */
export interface ToothFaceCode {
  icdas?: number
  black?: string
}

/** Sibling map to DentalTeeth, same keying — kept separate so plain condition charting never needs these. */
export type DentalTeethCodes = Record<string, Partial<Record<DentalFace, ToothFaceCode>>>

export interface DentalChart {
  id: string
  business_id: string
  branch_id: string | null
  client_id: string
  teeth: DentalTeeth
  codes: DentalTeethCodes
  created_at: string
  updated_at: string
}

/** Sí/No + observación — el patrón repetido ~27 veces en la anamnesis (antecedentes médicos y odontológicos). */
export interface SystemReview {
  refiere: boolean
  observaciones: string
}

export const MEDICAL_SYSTEMS = [
  'sistema_nervioso', 'sistema_endocrino', 'sistema_osteomuscular', 'sistema_cardiovascular',
  'sistema_respiratorio', 'sistema_inmunologico', 'sistema_dermatologico', 'ginecobstetricos',
  'sistema_hematologico', 'sistema_digestivo', 'sistema_renal', 'hereditarios', 'perinatales',
  'toxico_alergicos', 'farmacologicos', 'quirurgicos', 'hospitalarios', 'familiares',
  'psicosociales', 'otros',
] as const
export type MedicalSystemKey = typeof MEDICAL_SYSTEMS[number]

export const DENTAL_HISTORY_SPECIALTIES = [
  'patologia_cirugia_bucal', 'cirugia_maxilofacial', 'ortodoncia', 'endodoncia',
  'rehabilitacion_oral', 'periodoncia', 'odontopediatria',
] as const
export type DentalHistorySpecialtyKey = typeof DENTAL_HISTORY_SPECIALTIES[number]

export interface ClinicalHistoryAnamnesis {
  motivo_consulta: string
  historia_motivo_consulta: string
  asistio_consulta_ultimo_anio: boolean
  motivo_ultima_consulta_urgencia: boolean
  atendido_en_esta_clinica_previamente: boolean
  grupo_sanguineo: string
  antecedentes_medicos: Partial<Record<MedicalSystemKey, SystemReview>>
  antecedentes_odontologicos: Partial<Record<DentalHistorySpecialtyKey, SystemReview>>
  tmd: {
    dolor_cara_mandibula_ultimo_mes: boolean
    mandibula_bloqueada: boolean
    ruido_articulacion: boolean
    mordida_incomoda: boolean
    traumatismo_reciente: boolean
    dolores_cabeza_6meses: boolean
    dolor_orofacial: string
    otros: string
    observaciones: string
  }
  observaciones: string
}

export interface ClinicalHistoryExamenFisico {
  signos_vitales: {
    pulso: string
    tension_arterial: string
    temperatura: string
    frecuencia_respiratoria: string
    peso: string
    talla: string
  }
  examen_extraoral: Record<string, string>
  examen_intraoral: Record<string, string>
  cop: { c: string; o: string; p: string }
  ceo: { c: string; e: string; o: string }
}

export interface ClinicalHistoryExamenesComplementarios {
  hallazgos_radiologicos: Record<string, string>
}

export interface ClinicalHistoryDiagnostico {
  codigo_cie10: string
  diagnostico: string
  pronostico: string
  plan_tratamiento: {
    fase_urgencias: string
    fase_sistemica: string
    fase_higienica: string
    fase_correctiva: string
    fase_mantenimiento: string
  }
}

export const ENDO_EXAM_ITEMS = [
  'deformacion_contorno_extraoral', 'deformacion_contorno_intraoral', 'cambio_color',
  'fractura_dental', 'caries', 'obturaciones', 'fistula', 'bolsa_periodontal', 'movilidad',
  'drenaje_por_surco', 'oclusion_traumatica', 'perdida_obturacion', 'camara_expuesta_cavidad_oral',
] as const
export type EndoExamItemKey = typeof ENDO_EXAM_ITEMS[number]

export interface EndoConducto {
  nombre: string
  conductometria_tentativa: string
  conductometria_definitiva: string
  lap: string
  referencia: string
}

export interface EndoAnnexExamen {
  historia_dolor: {
    dolor: boolean
    intensidad: string
    tipo_dolor: string
    ubicacion: string
    duracion_dolor: string
    tiempo_evolucion: string
    descripcion: string
  }
  examen_clinico: Partial<Record<EndoExamItemKey, SystemReview>>
  trauma_dentoalveolar: { se_realiza_historia: boolean; descripcion: string }
  pruebas_periapicales: {
    se_realizan: boolean
    percusion: boolean
    palpacion: boolean
    masticacion: boolean
    diente_control: string
    dientes_control_adicionales: string
  }
  pruebas_sensibilidad: {
    se_realizan: boolean
    calor: string
    frio_respuesta: string
    electrica: string
    vitalometro: string
    diente_control: string
    dientes_control_adicionales: string
  }
  examen_radiografico: {
    coronal_radiolucida: string
    coronal_radiopaca: string
    radicular_radiolucida: string
    radicular_radiopaca: string
    periapical_radiolucida: string
    periapical_radiopaca: string
    descripcion_final: string
    requiere_examen_complementario: boolean
  }
  clasificacion_fisuras: string
}

export interface EndoAnnexDiagnostico {
  codigo_cie10: string
  diagnostico_pulpar: string
  diagnostico_periapical: string
  lesion_endo_periodontal: boolean
  relaciones_prosto_endo: boolean
  pronostico_general: string
  pronostico_individual: string
}

export interface EndoAnnexTratamiento {
  tipo: string
  descripcion: string
  grapa_no: string
  conductos: EndoConducto[]
  tecnica_instrumentacion: string
  tecnica_obturacion: string
  desobturacion_retenedor: string
  longitud: string
  referencia: string
  observaciones: string
}

export interface EndoAnnex {
  id: string
  business_id: string
  branch_id: string | null
  client_id: string
  tooth_number: number
  created_by: string | null
  examen: EndoAnnexExamen
  diagnostico: EndoAnnexDiagnostico
  tratamiento: EndoAnnexTratamiento
  created_at: string
  updated_at: string
}

export const PERIO_RISK_FACTORS = [
  'factores_anatomicos', 'restauraciones_subgingivales', 'restauraciones_sobrecontorneadas',
  'aparatologia_ortodontica', 'provisionales_desadaptadas', 'calculos_dentales',
  'malposiciones_dentales', 'fuerzas_oclusales_excesivas', 'factores_sistemicos', 'medicamentos',
] as const
export type PerioRiskFactorKey = typeof PERIO_RISK_FACTORS[number]

export interface PerioAnnexCondicionesClinicas {
  aspecto_liso_brillante: boolean
  color_rojo: boolean
  consistencia_blanda: boolean
  fenotipo_gingival: string
  frenillos_sobreinsertados: boolean
  fremitus: boolean
  condiciones_mucogingivales: boolean
}

export interface PerioAnnexDiagnostico {
  codigo_cie10: string
  impresion_diagnostica_individual: string
  diagnostico_caso: string
  pronostico_general: string
  pronostico_individual: string
  plan_tratamiento: {
    fase_urgencias: string
    fase_sistemica: string
    fase_higienica: string
    fase_correctiva: string
    fase_mantenimiento: string
  }
}

export interface PerioAnnex {
  id: string
  business_id: string
  branch_id: string | null
  client_id: string
  created_by: string | null
  condiciones_clinicas: PerioAnnexCondicionesClinicas
  factores_riesgo: Partial<Record<PerioRiskFactorKey, SystemReview>>
  diagnostico: PerioAnnexDiagnostico
  observaciones_generales: string | null
  created_at: string
  updated_at: string
}

export const PERIODONTAL_SITES = ['mv', 'v', 'dv', 'dl', 'l', 'ml'] as const
export type PeriodontalSite = typeof PERIODONTAL_SITES[number]

export interface PeriodontalSiteMeasurement {
  profundidad: string
  sangrado: boolean
  recesion: string
}

export interface PeriodontalToothMeasurement {
  sitios: Partial<Record<PeriodontalSite, PeriodontalSiteMeasurement>>
  movilidad: string
  furca: string
}

export interface Periodontogram {
  id: string
  business_id: string
  branch_id: string | null
  client_id: string
  created_by: string | null
  teeth: Record<string, PeriodontalToothMeasurement>
  observaciones_generales: string | null
  created_at: string
  updated_at: string
}

export interface Consent {
  id: string
  business_id: string
  branch_id: string | null
  client_id: string
  created_by: string | null
  procedure_description: string
  risks_text: string
  signature_data: string
  signed_at: string
  created_at: string
  updated_at: string
}

/** O'Leary plaque index — only the 4 periodontally-relevant faces, no oclusal. */
export type BiofilmFace = Exclude<DentalFace, 'oclusal'>
export type BiofilmTeeth = Record<string, Partial<Record<BiofilmFace, boolean>>>

export interface BiofilmRecord {
  id: string
  business_id: string
  branch_id: string | null
  client_id: string
  created_by: string | null
  teeth: BiofilmTeeth
  observaciones_generales: string | null
  created_at: string
  updated_at: string
}

export interface BudgetItem {
  tooth?: number | null
  description: string
  service_id?: string | null
  price: number
  included: boolean
}

export interface Budget {
  id: string
  business_id: string
  branch_id: string | null
  client_id: string
  created_by: string | null
  items: BudgetItem[]
  total: number
  observaciones_generales: string | null
  created_at: string
  updated_at: string
}

export interface ClinicalHistory {
  id: string
  business_id: string
  branch_id: string | null
  client_id: string
  folio_number: number
  created_by: string | null
  anamnesis: ClinicalHistoryAnamnesis
  examen_fisico: ClinicalHistoryExamenFisico
  examenes_complementarios: ClinicalHistoryExamenesComplementarios
  diagnostico: ClinicalHistoryDiagnostico
  certificado_veracidad: boolean
  observaciones_generales: string | null
  created_at: string
  updated_at: string
}

// ── Módulo clínico compartido (nicho psicologia) ──────────────────────────────────────────
// Los campos `data`/`content` viajan cifrados en reposo en el backend; aquí ya vienen descifrados.

export type ClinicalRiskLevel = 'none' | 'low' | 'moderate' | 'high'
export type SuicidalIdeation = '' | 'ninguna' | 'pasiva' | 'activa'

export interface ClinicalIntakeData {
  consulta: { motivo: string; historia_problema: string; expectativas: string; derivado_por: string }
  antecedentes: {
    personales: string
    familiares: string
    psiquiatricos: string
    tratamientos_previos: string
    medicacion_actual: string
    condiciones_medicas: string
  }
  areas: {
    sueno: string
    apetito: string
    consumo_sustancias: string
    vida_social: string
    laboral_academico: string
    pareja_familia: string
  }
  riesgo: {
    ideacion_suicida: SuicidalIdeation
    intentos_previos: boolean
    autolesiones: boolean
    riesgo_hacia_otros: boolean
    factores_proteccion: string
    observaciones: string
  }
  examen_mental: { apariencia_conducta: string; animo_afecto: string; pensamiento_lenguaje: string; orientacion_cognicion: string }
  impresion: { hipotesis: string; diagnostico: string; codigo_cie10: string }
}

export interface ClinicalIntake {
  id: string
  business_id: string
  branch_id: string | null
  client_id: string
  created_by: string | null
  updated_by: string | null
  data: ClinicalIntakeData
  created_at: string
  updated_at: string
}

export interface SessionNoteContent {
  subjective: string
  objective: string
  assessment: string
  plan: string
}

export interface SessionNote {
  id: string
  business_id: string
  branch_id: string | null
  client_id: string
  appointment_id: string | null
  created_by: string | null
  session_number: number
  /** YYYY-MM-DD */
  session_date: string
  duration_minutes: number | null
  risk_level: ClinicalRiskLevel
  mood_rating: number | null
  content: SessionNoteContent
  tasks: string | null
  created_at: string
  updated_at: string
}

export interface SessionAppointmentOption {
  id: string
  start_time: string | null
  status: string
  service_name: string | null
}

// ── Programas de sesiones (clinical.programs): paquetes que se cobran juntos ──

export interface ClinicalProgramService {
  id: string
  name: string
  duration_minutes: number | null
}

/** n sesiones que pueden ser de cualquiera de estos servicios (el programa mixto: 12 a elegir entre varios + 1 asesoría). */
export interface ClinicalProgramComponent {
  service_ids: string[]
  quantity: number
  /** Especialista de esta especialidad (quien atiende sus sesiones por defecto); null = se elige al inscribir. */
  employee_id: string | null
  employee_name: string | null
  services: ClinicalProgramService[]
}

export interface ClinicalProgram {
  id: string
  name: string
  price: number
  validity_days?: number | null
  active: boolean
  sessions_total: number
  components: ClinicalProgramComponent[]
}

/** Activo, completado (todas gastadas), vencido (pasó la fecha con sesiones sin usar) o cancelado. */
export type ClinicalEnrollmentStatus = 'active' | 'completed' | 'expired' | 'cancelled'

export interface ClinicalEnrollmentSession {
  appointment_id: string
  number: number
  start_time: string | null
  status: string
  payment_status: string | null
  service_id: string | null
  service_name: string | null
  employee_id: string | null
  employee_name: string | null
  /** Decisión manual de administración; null = se deduce del estado de la cita. */
  consumes: boolean | null
  /** ¿Gasta una sesión del programa? */
  counted: boolean
}

export interface ClinicalEnrollment {
  id: string
  client_id: string
  program_id: string | null
  program_name: string
  price: number
  sessions_total: number
  starts_on: string
  expires_on: string | null
  status: ClinicalEnrollmentStatus
  used: number
  remaining: number
  is_paid: boolean
  sessions: ClinicalEnrollmentSession[]
}

/** A qué programa pertenece una cita y qué número de sesión es (detalle de la cita en el calendario). */
export interface AppointmentProgram {
  enrollment_id: string
  program_name: string
  status: ClinicalEnrollmentStatus
  used: number
  sessions_total: number
  expires_on: string | null
  position: number | null
  is_paid: boolean
}

export type TreatmentPlanStatus = 'active' | 'paused' | 'completed'
export type TreatmentGoalStatus = 'pending' | 'in_progress' | 'achieved'

export interface TreatmentGoal {
  id: string
  text: string
  status: TreatmentGoalStatus
}

export interface TreatmentPlanData {
  approach: string
  formulation: string
  frequency: string
  notes: string
  goals: TreatmentGoal[]
}

export interface TreatmentPlan {
  id: string
  business_id: string
  branch_id: string | null
  client_id: string
  created_by: string | null
  status: TreatmentPlanStatus
  start_date: string | null
  end_date: string | null
  data: TreatmentPlanData
  created_at: string
  updated_at: string
}

export interface InformedConsent {
  id: string
  business_id: string
  branch_id: string | null
  client_id: string
  created_by: string | null
  title: string
  content: string
  signature_data: string
  signer_name: string | null
  signer_relationship: string | null
  signed_at: string
  created_at: string
  updated_at: string
}

export type AssessmentInstrumentId = 'phq9' | 'gad7'
export type AssessmentSeverityId = 'minimal' | 'mild' | 'moderate' | 'moderately_severe' | 'severe'

export interface ClinicalAssessment {
  id: string
  business_id: string
  branch_id: string | null
  client_id: string
  created_by: string | null
  instrument: AssessmentInstrumentId
  answers: number[]
  total_score: number
  severity: AssessmentSeverityId
  risk_flag: boolean
  notes: string | null
  assessed_at: string
  created_at: string
  updated_at: string
}

export interface AttendanceSession {
  id: string
  /** ISO-8601 */
  start_time: string | null
  service_name: string | null
}

export type ClinicalAuditAction = 'viewed' | 'created' | 'updated' | 'report_printed' | 'downloaded' | 'deleted'
export type ClinicalAuditResource = 'intake' | 'session_note' | 'treatment_plan' | 'consent' | 'assessment' | 'report' | 'case' | 'attachment' | 'diagram'
export type ClinicalReportKind = 'attendance' | 'psych_report' | 'referral'

export interface ClinicalAuditRow {
  id: string
  /** ISO — momento exacto del acceso. */
  created_at: string
  action: ClinicalAuditAction
  resource: ClinicalAuditResource
  resource_id: string | null
  /** Tipo de informe cuando action === 'report_printed'. */
  detail: string | null
  ip: string | null
  client_id: string
  /** null si el paciente fue eliminado después. */
  client_name: string | null
  /** Evento de un caso (pareja/familia/grupo): su id y nombre. null en lo individual. */
  case_id?: string | null
  case_name?: string | null
  user_id: string | null
  /** null si el usuario fue eliminado después. */
  user_name: string | null
}

export interface ClinicalAuditPage {
  rows: ClinicalAuditRow[]
  has_more: boolean
  page: number
  from: string
  to: string
}

export interface FollowUpPendingNote {
  appointment_id: string
  client_id: string
  client_name: string
  start_time: string
  service_name: string | null
  /** Si la cita es de un caso, la nota se escribe en el caso (no en el expediente individual). */
  case_id?: string | null
  case_name?: string | null
}

export interface FollowUpRiskCase {
  case_id: string
  case_name: string
  type: ClinicalCaseType
  risk_level: ClinicalRiskLevel
  session_date: string
  session_number: number
  days_since: number
}

export interface FollowUpRiskPatient {
  client_id: string
  client_name: string
  phone: string | null
  risk_level: ClinicalRiskLevel
  session_date: string
  session_number: number
  days_since: number
}

export interface FollowUpInactivePatient {
  client_id: string
  client_name: string
  phone: string | null
  last_session: string
  days_since: number
  sessions: number
}

export interface ClinicalFollowUp {
  weeks: number
  notes_pending: FollowUpPendingNote[]
  risk_unfollowed: FollowUpRiskPatient[]
  risk_cases: FollowUpRiskCase[]
  inactive: FollowUpInactivePatient[]
}

// ── Casos (pareja / familia / grupo), adjuntos, genograma y línea de vida ─────────────────

export type ClinicalCaseType = 'couple' | 'family' | 'group'
export type ClinicalCaseStatus = 'active' | 'closed'

export interface ClinicalCaseMember {
  client_id: string
  client_name: string
  phone: string | null
  role: string | null
  /** Titular: el que aparece en la agenda y a quien se cobra la sesión conjunta. */
  is_primary: boolean
  joined_on: string | null
  /** null = integrante activo; con fecha = ya salió (conserva el historial que vivió). */
  left_on: string | null
}

export interface ClinicalCase {
  id: string
  type: ClinicalCaseType
  name: string
  status: ClinicalCaseStatus
  opened_on: string | null
  closed_on: string | null
  members: ClinicalCaseMember[]
}

/** Caso visto desde la ficha de un paciente (sin la lista de integrantes). */
export interface ClientCaseLink {
  id: string
  type: ClinicalCaseType
  name: string
  status: ClinicalCaseStatus
  role: string | null
  is_primary: boolean
  active_member: boolean
}

export interface CaseOfAppointment {
  id: string
  name: string
  type: ClinicalCaseType
  status: ClinicalCaseStatus
}

/** Nota o plan conjunto leído desde la ficha de un integrante (solo lectura): trae el nombre del caso. */
export type JointSessionNote = SessionNote & { case_id: string; case_name: string | null }
export type JointTreatmentPlan = TreatmentPlan & { case_id: string; case_name: string | null }

export type AttachmentCategory = 'test_result' | 'external_report' | 'patient_material' | 'other' | 'consent' | 'medical_exam' | 'school'

export interface ClinicalAttachment {
  id: string
  business_id: string
  client_id: string
  uploaded_by: string | null
  category: AttachmentCategory
  title: string
  /** Cuándo se hizo/emitió el documento (YYYY-MM-DD); null si no se indicó. Ordena el expediente. */
  document_date: string | null
  /** Nombre de quien lo subió. */
  uploaded_by_name: string | null
  /** ¿Puede ESTE usuario borrarlo? (administrador, o quien lo subió en las últimas 24 h). */
  can_delete: boolean
  original_name: string
  mime: string
  /** Bytes del archivo original. */
  size: number
  created_at: string
}

export type GenogramPersonKind = 'male' | 'female' | 'other'
export type GenogramEdgeKind = 'married' | 'partner' | 'separated' | 'divorced' | 'parent' | 'close' | 'conflict' | 'distant' | 'cutoff'

export interface GenogramPerson {
  id: string
  x: number
  y: number
  kind: GenogramPersonKind
  name: string
  age: string
  deceased: boolean
  /** Paciente índice (el que consulta). */
  index: boolean
  notes: string
}

export interface GenogramEdge {
  id: string
  source: string
  target: string
  kind: GenogramEdgeKind
}

export interface GenogramData {
  nodes: GenogramPerson[]
  edges: GenogramEdge[]
}

/** +2 muy positivo … -2 muy negativo. */
export type LifeValence = -2 | -1 | 0 | 1 | 2

export interface LifeEvent {
  id: string
  year: number
  age: number | null
  title: string
  valence: LifeValence
  note: string
}

export interface LifeLineData {
  events: LifeEvent[]
}

export type DiagramType = 'genogram' | 'life_line'

export interface ClinicalDiagram<T = GenogramData | LifeLineData> {
  id: string
  type: DiagramType
  client_id: string | null
  case_id: string | null
  data: T
  updated_at: string
}

export interface Database {
  public: {
    Tables: {
      businesses: TableShape<Business>
      branches: TableShape<Branch>
      profiles: TableShape<Profile>
      employee_schedules: TableShape<EmployeeSchedule>
      services: TableShape<Service>
      service_variants: TableShape<ServiceVariant>
      employee_services: TableShape<EmployeeService>
      client_preferred_services: TableShape<ClientPreferredService>
      clients: TableShape<Client>
      appointments: TableShape<Appointment>
      transactions: TableShape<Transaction>
      expenses: TableShape<Expense>
      employee_absences: TableShape<EmployeeAbsence>
      product_categories: TableShape<ProductCategory>
      products: TableShape<Product>
      product_variants: TableShape<ProductVariant>
      inventory_locations: TableShape<InventoryLocation>
      inventory_stock: TableShape<InventoryStock>
      inventory_movements: TableShape<InventoryMovement>
      employee_payments: TableShape<EmployeePayment>
      suppliers: TableShape<Supplier>
      supplier_payments: TableShape<SupplierPayment>
      staffing_companies: TableShape<StaffingCompany>
      staffing_company_rates: TableShape<StaffingCompanyRate>
      staffing_timesheets: TableShape<StaffingTimesheet>
      staffing_timesheet_entries: TableShape<StaffingTimesheetEntry>
      staffing_invoices: TableShape<StaffingInvoice>
      staffing_company_payments: TableShape<StaffingCompanyPayment>
      requirements: TableShape<Requirement>
    }
    Views: Record<string, never>
    Functions: {
      public_business_info: {
        Args: { p_slug: string }
        Returns: Array<Pick<Business, 'id' | 'name' | 'timezone' | 'currency' | 'niche_type' | 'theme_config' | 'terminology' | 'phone' | 'address'>>
      }
      public_list_services: {
        Args: { p_slug: string }
        Returns: Array<Pick<Service, 'id' | 'name' | 'description' | 'duration_minutes' | 'price' | 'color'>>
      }
      public_list_employees_for_service: {
        Args: { p_slug: string; p_service_id: string }
        Returns: Array<{ id: string; full_name: string; avatar_url: string | null }>
      }
      public_get_available_slots: {
        Args: {
          p_slug: string
          p_employee_id: string
          p_service_id: string
          p_date_from: string
          p_date_to: string
          p_slot_minutes?: number
        }
        Returns: Array<{ slot_start: string; slot_end: string }>
      }
      public_book_appointment: {
        Args: {
          p_slug: string
          p_employee_id: string
          p_service_id: string
          p_start_time: string
          p_client_name: string
          p_client_phone: string
          p_client_email?: string | null
          p_client_notes?: string | null
        }
        Returns: Array<{
          appointment_id: string
          start_time: string
          end_time: string
          status: AppointmentStatus
        }>
      }
      financial_summary: {
        Args: {
          p_business_id: string
          p_period_start: string
          p_period_end: string
          p_period?: 'day' | 'week' | 'month'
          p_employee_id?: string | null
        }
        Returns: Array<{
          bucket: string
          appointments: number
          total_amount: number
          local_amount: number
          employee_amount: number
        }>
      }
      record_payment: {
        Args: {
          p_appointment_id: string
          p_amount: number
          p_method?: PaymentMethod
          p_notes?: string | null
          p_exchange_rate?: number | null
          p_payments_breakdown?: string
        }
        Returns: string
      }
      record_sale: {
        Args: {
          p_appointment_id: string
          p_amount: number
          p_method?: PaymentMethod
          p_products?: string
          p_notes?: string | null
          p_exchange_rate?: number | null
          p_payments_breakdown?: string
        }
        Returns: string
      }
    }
    Enums: {
      app_role: AppRole
      appointment_status: AppointmentStatus
      payment_status: PaymentStatus
      payment_method: PaymentMethod
      appointment_source: AppointmentSource
      employee_absence_type: EmployeeAbsenceType
      inventory_movement_type: InventoryMovementType
    }
    CompositeTypes: Record<string, never>
  }
}
