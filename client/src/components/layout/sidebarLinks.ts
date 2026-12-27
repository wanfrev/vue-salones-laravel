import {
  CalendarIcon,
  ClockCircleIcon,
  DollarIcon,
  BillIcon,
  UsersGroupRoundedIcon,
  GraphIcon,
  BagIcon,
  StarsIcon,
  BoxIcon,
  CartLargeIcon,
  DeliveryIcon,
  SettingsIcon,
  GiftIcon,
  DocumentIcon,
  HeartPulseIcon,
  BuildingsIcon,
  ChatRoundLineIcon,
  WalletMoneyIcon,
  ShieldKeyholeIcon,
  BellIcon,
  PointOnMapIcon,
  ClipboardCheckIcon,
} from '@solar-icons/vue/linear'
import type { Component } from 'vue'
import type { RouteGate } from '../../router/gate'

export interface SidebarLink {
  to: string
  label: string
  labelKey?: string
  icon: Component
  adminOnly?: boolean
  employeeOnly?: boolean
  badge?: string
  gate?: RouteGate
  /** Stricter than adminOnly (which also lets an encargado through) — admin/superadmin only. */
  strictAdminOnly?: boolean
  /** Sub-links shown when this one is expanded — renders as a collapsible group, not a direct link. */
  children?: SidebarLink[]
}

export interface SidebarSection {
  title?: string
  adminOnly?: boolean
  links: SidebarLink[]
}

export const sidebarSections: SidebarSection[] = [
  {
    links: [
      { to: '/admin/calendario', label: 'Calendario', icon: CalendarIcon, adminOnly: true, gate: { feature: 'calendario' } },
      { to: '/dashboard/calendario', label: 'Calendario', icon: CalendarIcon, employeeOnly: true, gate: { hideIfAgendaDisabled: true, feature: 'calendario' } },
      { to: '/admin', label: 'Agenda', icon: CalendarIcon, adminOnly: true, gate: { feature: 'agenda' } },
      { to: '/dashboard/agenda', label: 'Agenda', icon: CalendarIcon, employeeOnly: true, gate: { hideIfAgendaDisabled: true, feature: 'agenda' } },
      { to: '/dashboard/historial', label: 'Historial', icon: ClockCircleIcon, employeeOnly: true, gate: { feature: 'servicios' } },
      { to: '/dashboard/comisiones', label: 'Comisiones', icon: DollarIcon, employeeOnly: true, gate: { feature: 'servicios' } },
      { to: '/dashboard/recibo', label: 'Recibo', icon: BillIcon, employeeOnly: true, gate: { hideIfCapability: 'staffing.timesheets' } },
      { to: '/admin/pos', label: 'Punto de Venta', icon: CartLargeIcon, adminOnly: true, gate: { feature: 'pos' } },
      { to: '/admin/pedidos', label: 'Pedidos', icon: BagIcon, adminOnly: true, gate: { capability: 'commerce.catalog' } },
      { to: '/admin/clientes', label: 'Clientes', labelKey: 'clientPlural', icon: UsersGroupRoundedIcon, adminOnly: true, gate: { hideIfCapability: 'staffing.timesheets' } },
      { to: '/dashboard/clientes', label: 'Clientes', labelKey: 'clientPlural', icon: UsersGroupRoundedIcon, employeeOnly: true, gate: { feature: 'employees_see_clients', hideIfCapability: 'staffing.timesheets' } },
      { to: '/admin/consultorio', label: 'Consultorio', icon: HeartPulseIcon, adminOnly: true, gate: { capability: 'clients.pets' } },
      { to: '/dashboard/consultorio', label: 'Consultorio', icon: HeartPulseIcon, employeeOnly: true, gate: { capability: 'clients.pets', profileFlag: 'can_access_consultorio' } },
      { to: '/admin/gabinete', label: 'Tablero de Gabinete', icon: ClockCircleIcon, adminOnly: true, gate: { capability: 'dental.clinical_history' } },
      { to: '/dashboard/gabinete', label: 'Tablero de Gabinete', icon: ClockCircleIcon, employeeOnly: true, gate: { capability: 'dental.clinical_history', profileFlag: 'can_access_dental_clinical' } },
      { to: '/admin/casos', label: 'Casos', icon: UsersGroupRoundedIcon, adminOnly: true, gate: { capability: 'clinical.cases' } },
      { to: '/dashboard/casos', label: 'Casos', icon: UsersGroupRoundedIcon, employeeOnly: true, gate: { capability: 'clinical.cases', profileFlag: 'can_access_dental_clinical' } },
      { to: '/admin/programas', label: 'Programas', icon: BoxIcon, adminOnly: true, gate: { capability: 'clinical.programs' } },
      { to: '/dashboard/programas', label: 'Programas', icon: BoxIcon, employeeOnly: true, gate: { capability: 'clinical.programs' } },
      { to: '/admin/seguimiento', label: 'Seguimiento', icon: ClipboardCheckIcon, adminOnly: true, gate: { capability: 'clinical.followup' } },
      { to: '/dashboard/seguimiento', label: 'Seguimiento', icon: ClipboardCheckIcon, employeeOnly: true, gate: { capability: 'clinical.followup', profileFlag: 'can_access_dental_clinical' } },
      { to: '/admin/equipo', label: 'Equipo', labelKey: 'employeePlural', icon: BagIcon, adminOnly: true },
      { to: '/admin/empresas', label: 'Empresas', icon: BuildingsIcon, adminOnly: true, gate: { capability: 'staffing.timesheets' } },
      { to: '/admin/nomina', label: 'Nómina', icon: WalletMoneyIcon, adminOnly: true, gate: { capability: 'staffing.timesheets' } },
      { to: '/admin/staffing-reportes', label: 'Reportes', icon: DocumentIcon, adminOnly: true, gate: { capability: 'staffing.reports' } },
      { to: '/admin/staffing-taxes', label: 'Taxes', icon: DocumentIcon, adminOnly: true, gate: { capability: 'staffing.reports' } },
      { to: '/admin/crm', label: 'CRM', icon: ChatRoundLineIcon, adminOnly: true, gate: { capability: 'staffing.crm' } },
      { to: '/dashboard/crm', label: 'CRM', icon: ChatRoundLineIcon, employeeOnly: true, gate: { capability: 'staffing.crm' } },
      { to: '/admin/spreadsheet', label: 'Spreadsheet', icon: DocumentIcon, adminOnly: true, gate: { capability: 'staffing.spreadsheet' } },
      { to: '/dashboard/spreadsheet', label: 'Spreadsheet', icon: DocumentIcon, employeeOnly: true, gate: { capability: 'staffing.spreadsheet', profileFlag: 'can_access_spreadsheet' } },
      { to: '/admin/incidentes', label: 'Incidentes', icon: DocumentIcon, adminOnly: true, gate: { capability: 'staffing.incidents' } },
      { to: '/admin/auditoria-clinica', label: 'Auditoría clínica', icon: ShieldKeyholeIcon, adminOnly: true, strictAdminOnly: true, gate: { capability: 'clinical.audit' } },
      { to: '/admin/finanzas', label: 'Finanzas', icon: GraphIcon, adminOnly: true, badge: 'Nuevo' },
      { to: '/admin/finanzas', label: 'Finanzas', icon: GraphIcon, employeeOnly: true, badge: 'Nuevo', gate: { profileFlag: 'can_access_finanzas' } },
      { to: '/admin/servicios', label: 'Servicios', labelKey: 'servicePlural', icon: StarsIcon, adminOnly: true, gate: { feature: 'servicios' } },
      { to: '/admin/inventario', label: 'Inventario', icon: BoxIcon, adminOnly: true, gate: { feature: 'inventario' } },
      { to: '/admin/requerimientos', label: 'Requerimientos', icon: DocumentIcon, adminOnly: true, gate: { capability: 'catalog.requirements' } },
      { to: '/admin/proveedores', label: 'Proveedores', icon: DeliveryIcon, adminOnly: true, gate: { feature: 'proveedores' } },
      { to: '/admin/gift-cards', label: 'Gift Cards', icon: GiftIcon, adminOnly: true, gate: { feature: 'gift_cards' } },
      { to: '/admin/reportes', label: 'Reporte', icon: DocumentIcon, adminOnly: true, gate: { feature: 'manual_reports' }, badge: 'Nuevo' },
    ],
  },
  {
    links: [
      {
        to: '/admin/configuracion/general',
        label: 'Configuración',
        icon: SettingsIcon,
        children: [
          { to: '/admin/configuracion/general', label: 'Cuenta y apariencia', icon: SettingsIcon },
          { to: '/admin/configuracion/whatsapp', label: 'WhatsApp', icon: ChatRoundLineIcon, strictAdminOnly: true, gate: { features: ['whatsapp_available', 'agenda'] } },
          { to: '/admin/configuracion/permisos', label: 'Permisos del equipo', icon: ShieldKeyholeIcon, strictAdminOnly: true, gate: { hideIfCapability: 'staffing.timesheets' } },
          { to: '/admin/configuracion/notificaciones', label: 'Notificaciones', icon: BellIcon, strictAdminOnly: true, gate: { feature: 'agenda' } },
          { to: '/admin/configuracion/sucursales', label: 'Sucursales', icon: PointOnMapIcon, strictAdminOnly: true, gate: { feature: 'multi_branch' } },
        ],
      },
    ],
  },
]
