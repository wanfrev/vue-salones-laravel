import {
  NavAgendaIcon,
  NavBellIcon,
  NavBuildingIcon,
  NavCalendarIcon,
  NavChatIcon,
  NavClientsIcon,
  NavClipboardIcon,
  NavClockIcon,
  NavDocumentIcon,
  NavDollarIcon,
  NavFinanceIcon,
  NavGiftCardIcon,
  NavGridIcon,
  NavHeartPulseIcon,
  NavInventoryIcon,
  NavLayersIcon,
  NavOrdersIcon,
  NavPinIcon,
  NavPosIcon,
  NavReceiptIcon,
  NavReportIcon,
  NavScissorsIcon,
  NavSettingsIcon,
  NavShieldIcon,
  NavSuppliersIcon,
  NavTeamIcon,
  NavWalletIcon,
} from './navIcons'
import type { Component } from 'vue'
import type { RouteGate } from '../../router/gate'

export interface SidebarLink {
  to: string
  label: string
  labelKey?: string
  icon: Component
  /** Alternative icon for non-salon niches (e.g. clinical/retail instead of scissors). */
  altIcon?: Component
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
  sectionKey?: 'daily' | 'operations' | 'business' | 'system'
  adminOnly?: boolean
  links: SidebarLink[]
}

export const sidebarSections: SidebarSection[] = [
  {
    title: 'Día a día',
    sectionKey: 'daily',
    links: [
      { to: '/admin/calendario', label: 'Calendario', icon: NavCalendarIcon, adminOnly: true, gate: { feature: 'calendario' } },
      { to: '/dashboard/calendario', label: 'Calendario', icon: NavCalendarIcon, employeeOnly: true, gate: { hideIfAgendaDisabled: true, feature: 'calendario' } },
      { to: '/admin', label: 'Agenda', icon: NavAgendaIcon, adminOnly: true, gate: { feature: 'agenda' } },
      { to: '/dashboard/agenda', label: 'Agenda', icon: NavAgendaIcon, employeeOnly: true, gate: { hideIfAgendaDisabled: true, feature: 'agenda' } },
      { to: '/dashboard/historial', label: 'Historial', icon: NavClockIcon, employeeOnly: true, gate: { feature: 'servicios' } },
      { to: '/dashboard/comisiones', label: 'Comisiones', icon: NavDollarIcon, employeeOnly: true, gate: { feature: 'servicios' } },
      { to: '/dashboard/recibo', label: 'Recibo', icon: NavReceiptIcon, employeeOnly: true, gate: { hideIfCapability: 'staffing.timesheets' } },
      { to: '/admin/pos', label: 'Punto de Venta', icon: NavPosIcon, adminOnly: true, gate: { feature: 'pos' } },
      { to: '/admin/pedidos', label: 'Pedidos', icon: NavOrdersIcon, adminOnly: true, gate: { capability: 'commerce.catalog' } },
    ],
  },
  {
    title: 'Salón',
    sectionKey: 'operations',
    links: [
      { to: '/admin/clientes', label: 'Clientes', labelKey: 'clientPlural', icon: NavClientsIcon, adminOnly: true, gate: { hideIfCapability: 'staffing.timesheets' } },
      { to: '/dashboard/clientes', label: 'Clientes', labelKey: 'clientPlural', icon: NavClientsIcon, employeeOnly: true, gate: { feature: 'employees_see_clients', hideIfCapability: 'staffing.timesheets' } },
      { to: '/admin/consultorio', label: 'Consultorio', icon: NavHeartPulseIcon, adminOnly: true, gate: { capability: 'clients.pets' } },
      { to: '/dashboard/consultorio', label: 'Consultorio', icon: NavHeartPulseIcon, employeeOnly: true, gate: { capability: 'clients.pets', profileFlag: 'can_access_consultorio' } },
      { to: '/admin/gabinete', label: 'Tablero de Gabinete', icon: NavClockIcon, adminOnly: true, gate: { capability: 'dental.clinical_history' } },
      { to: '/dashboard/gabinete', label: 'Tablero de Gabinete', icon: NavClockIcon, employeeOnly: true, gate: { capability: 'dental.clinical_history', profileFlag: 'can_access_dental_clinical' } },
      { to: '/admin/casos', label: 'Casos', icon: NavClipboardIcon, adminOnly: true, gate: { capability: 'clinical.cases' } },
      { to: '/dashboard/casos', label: 'Casos', icon: NavClipboardIcon, employeeOnly: true, gate: { capability: 'clinical.cases', profileFlag: 'can_access_dental_clinical' } },
      { to: '/admin/programas', label: 'Programas', icon: NavLayersIcon, adminOnly: true, gate: { capability: 'clinical.programs' } },
      { to: '/dashboard/programas', label: 'Programas', icon: NavLayersIcon, employeeOnly: true, gate: { capability: 'clinical.programs' } },
      { to: '/admin/seguimiento', label: 'Seguimiento', icon: NavClipboardIcon, adminOnly: true, gate: { capability: 'clinical.followup' } },
      { to: '/dashboard/seguimiento', label: 'Seguimiento', icon: NavClipboardIcon, employeeOnly: true, gate: { capability: 'clinical.followup', profileFlag: 'can_access_dental_clinical' } },
      { to: '/admin/equipo', label: 'Equipo', labelKey: 'employeePlural', icon: NavTeamIcon, adminOnly: true },
      { to: '/admin/servicios', label: 'Servicios', labelKey: 'servicePlural', icon: NavScissorsIcon, altIcon: NavLayersIcon, adminOnly: true, gate: { feature: 'servicios' } },
    ],
  },
  {
    title: 'Negocio',
    sectionKey: 'business',
    links: [
      { to: '/admin/empresas', label: 'Empresas', icon: NavBuildingIcon, adminOnly: true, gate: { capability: 'staffing.timesheets' } },
      { to: '/admin/nomina', label: 'Nómina', icon: NavWalletIcon, adminOnly: true, gate: { capability: 'staffing.timesheets' } },
      { to: '/admin/staffing-reportes', label: 'Reportes', icon: NavReportIcon, adminOnly: true, gate: { capability: 'staffing.reports' } },
      { to: '/admin/staffing-taxes', label: 'Taxes', icon: NavDocumentIcon, adminOnly: true, gate: { capability: 'staffing.reports' } },
      { to: '/admin/crm', label: 'CRM', icon: NavChatIcon, adminOnly: true, gate: { capability: 'staffing.crm' } },
      { to: '/dashboard/crm', label: 'CRM', icon: NavChatIcon, employeeOnly: true, gate: { capability: 'staffing.crm' } },
      { to: '/admin/spreadsheet', label: 'Spreadsheet', icon: NavGridIcon, adminOnly: true, gate: { capability: 'staffing.spreadsheet' } },
      { to: '/dashboard/spreadsheet', label: 'Spreadsheet', icon: NavGridIcon, employeeOnly: true, gate: { capability: 'staffing.spreadsheet', profileFlag: 'can_access_spreadsheet' } },
      { to: '/admin/incidentes', label: 'Incidentes', icon: NavDocumentIcon, adminOnly: true, gate: { capability: 'staffing.incidents' } },
      { to: '/admin/auditoria-clinica', label: 'Auditoría clínica', icon: NavShieldIcon, adminOnly: true, strictAdminOnly: true, gate: { capability: 'clinical.audit' } },
      { to: '/admin/finanzas', label: 'Finanzas', icon: NavFinanceIcon, adminOnly: true },
      { to: '/admin/finanzas', label: 'Finanzas', icon: NavFinanceIcon, employeeOnly: true, gate: { profileFlag: 'can_access_finanzas' } },
      { to: '/admin/inventario', label: 'Inventario', icon: NavInventoryIcon, adminOnly: true, gate: { feature: 'inventario' } },
      { to: '/admin/requerimientos', label: 'Requerimientos', icon: NavDocumentIcon, adminOnly: true, gate: { capability: 'catalog.requirements' } },
      { to: '/admin/proveedores', label: 'Proveedores', icon: NavSuppliersIcon, adminOnly: true, gate: { feature: 'proveedores' } },
      { to: '/admin/gift-cards', label: 'Gift Cards', icon: NavGiftCardIcon, adminOnly: true, gate: { feature: 'gift_cards' } },
      { to: '/admin/reportes', label: 'Reporte', icon: NavReportIcon, adminOnly: true, gate: { feature: 'manual_reports' } },
    ],
  },
  {
    sectionKey: 'system',
    links: [
      {
        to: '/admin/configuracion/general',
        label: 'Configuración',
        icon: NavSettingsIcon,
        children: [
          { to: '/admin/configuracion/general', label: 'Cuenta y apariencia', icon: NavSettingsIcon },
          { to: '/admin/configuracion/whatsapp', label: 'WhatsApp', icon: NavChatIcon, strictAdminOnly: true, gate: { features: ['whatsapp_available', 'agenda'] } },
          { to: '/admin/configuracion/permisos', label: 'Permisos del equipo', icon: NavShieldIcon, strictAdminOnly: true, gate: { hideIfCapability: 'staffing.timesheets' } },
          { to: '/admin/configuracion/notificaciones', label: 'Notificaciones', icon: NavBellIcon, strictAdminOnly: true, gate: { feature: 'agenda' } },
          { to: '/admin/configuracion/sucursales', label: 'Sucursales', icon: NavPinIcon, strictAdminOnly: true, gate: { feature: 'multi_branch' } },
        ],
      },
    ],
  },
]
