import { defineComponent, h, type Component, type VNode } from 'vue'

/**
 * Iconos orgánicos del menú lateral (trazo uniforme 1.6px).
 * Mantienen una silueta limpia y diferenciada por módulo sin recurrir a
 * iconos genéricos o duplicados.
 */
function makeIcon(name: string, renderChildren: () => VNode[]): Component {
  return defineComponent({
    name,
    render() {
      return h(
        'svg',
        {
          viewBox: '0 0 24 24',
          fill: 'none',
          stroke: 'currentColor',
          'stroke-width': '1.6',
          'stroke-linecap': 'round',
          'stroke-linejoin': 'round',
          'aria-hidden': 'true',
        },
        renderChildren(),
      )
    },
  })
}

export const NavCalendarIcon = makeIcon('NavCalendarIcon', () => [
  h('rect', { x: '3.5', y: '5', width: '17', height: '15.5', rx: '2.5' }),
  h('path', { d: 'M8 3.5V6.5M16 3.5V6.5M3.5 9.5H20.5' }),
  h('path', { d: 'M8.5 13.5H8.52M12 13.5H12.02M15.5 13.5H15.52M8.5 17H8.52M12 17H12.02' }),
])

export const NavAgendaIcon = makeIcon('NavAgendaIcon', () => [
  h('path', { d: 'M8.5 6.5H19.5M8.5 12H19.5M8.5 17.5H15.5' }),
  h('circle', { cx: '4.5', cy: '6.5', r: '1.1', fill: 'currentColor', stroke: 'none' }),
  h('circle', { cx: '4.5', cy: '12', r: '1.1', fill: 'currentColor', stroke: 'none' }),
  h('circle', { cx: '4.5', cy: '17.5', r: '1.1', fill: 'currentColor', stroke: 'none' }),
])

export const NavPosIcon = makeIcon('NavPosIcon', () => [
  h('path', {
    d: 'M6 3.5H18V20.5L15.7 19L13.5 20.5L12 19L10.5 20.5L8.3 19L6 20.5V3.5Z',
  }),
  h('path', { d: 'M9 8.5H15M9 12H13.5M9 15.5H11.5' }),
])

export const NavOrdersIcon = makeIcon('NavOrdersIcon', () => [
  h('path', { d: 'M5.5 8H18.5L19.5 19.5A1.5 1.5 0 0 1 18 21H6A1.5 1.5 0 0 1 4.5 19.5L5.5 8Z' }),
  h('path', { d: 'M8.5 8V6.5A3.5 3.5 0 0 1 15.5 6.5V8' }),
])

export const NavClientsIcon = makeIcon('NavClientsIcon', () => [
  h('circle', { cx: '9.5', cy: '8.5', r: '3.25' }),
  h('path', { d: 'M3.5 19.5A6 6 0 0 1 15.5 19.5' }),
  h('path', { d: 'M16.5 6A2.75 2.75 0 0 1 16.5 11.2' }),
  h('path', { d: 'M17.5 14.2A4.8 4.8 0 0 1 20.5 19' }),
])

export const NavTeamIcon = makeIcon('NavTeamIcon', () => [
  h('circle', { cx: '9.5', cy: '8', r: '3.5' }),
  h('path', { d: 'M3.5 19.5A6 6 0 0 1 14.2 15.6' }),
  h('path', { d: 'M15.5 17.5L17.4 19.4L21 15.6' }),
])

export const NavScissorsIcon = makeIcon('NavScissorsIcon', () => [
  h('circle', { cx: '6.5', cy: '6.5', r: '2.6' }),
  h('circle', { cx: '6.5', cy: '17.5', r: '2.6' }),
  h('path', { d: 'M8.6 8.3L19.5 17.5M8.6 15.7L19.5 6.5' }),
])

export const NavLayersIcon = makeIcon('NavLayersIcon', () => [
  h('path', { d: 'M12 4L20.5 8.5L12 13L3.5 8.5L12 4Z' }),
  h('path', { d: 'M3.5 12.75L12 17.25L20.5 12.75' }),
  h('path', { d: 'M3.5 16.75L12 20.75L20.5 16.75' }),
])

export const NavFinanceIcon = makeIcon('NavFinanceIcon', () => [
  h('path', { d: 'M4 17.5L9.2 12.3L13 15.6L20 7.5' }),
  h('path', { d: 'M15.5 7.5H20V12' }),
  h('path', { d: 'M4 20.5H20' }),
])

export const NavInventoryIcon = makeIcon('NavInventoryIcon', () => [
  h('path', { d: 'M12 3.2L20 7.6V16.4L12 20.8L4 16.4V7.6L12 3.2Z' }),
  h('path', { d: 'M4 7.6L12 12L20 7.6M12 12V20.8' }),
])

export const NavSuppliersIcon = makeIcon('NavSuppliersIcon', () => [
  h('path', { d: 'M3 6.5H13.5V16.5H3V6.5Z' }),
  h('path', { d: 'M13.5 9.5H17.5L21 13V16.5H13.5V9.5Z' }),
  h('circle', { cx: '7.5', cy: '17.2', r: '1.8' }),
  h('circle', { cx: '17', cy: '17.2', r: '1.8' }),
])

export const NavGiftCardIcon = makeIcon('NavGiftCardIcon', () => [
  h('rect', { x: '3.5', y: '9.5', width: '17', height: '11', rx: '1.8' }),
  h('path', { d: 'M3.5 13.5H20.5M12 9.5V20.5' }),
  h('path', { d: 'M12 9.5C12 6.8 9.2 4.5 7.8 5.8C6.6 7 8.4 9.5 12 9.5Z' }),
  h('path', { d: 'M12 9.5C12 6.8 14.8 4.5 16.2 5.8C17.4 7 15.6 9.5 12 9.5Z' }),
])

export const NavReportIcon = makeIcon('NavReportIcon', () => [
  h('path', { d: 'M6 3.5H14.5L18.5 7.5V20.5H6V3.5Z' }),
  h('path', { d: 'M14.5 3.5V7.5H18.5' }),
  h('path', { d: 'M9.5 16.8V13.5M12.25 16.8V11.2M15 16.8V14.5' }),
])

export const NavDocumentIcon = makeIcon('NavDocumentIcon', () => [
  h('path', { d: 'M6 3.5H14.5L18.5 7.5V20.5H6V3.5Z' }),
  h('path', { d: 'M14.5 3.5V7.5H18.5M9.2 12H15.2M9.2 15.8H13.2' }),
])

export const NavSettingsIcon = makeIcon('NavSettingsIcon', () => [
  h('circle', { cx: '12', cy: '12', r: '3' }),
  h('path', {
    d: 'M19.4 13.5A7.6 7.6 0 0 0 19.4 10.5L21 9.2L19.4 6.5L17.4 7.3A7.5 7.5 0 0 0 14.8 5.8L14.4 3.6H11.3L10.9 5.8A7.5 7.5 0 0 0 8.3 7.3L6.3 6.5L4.7 9.2L6.3 10.5A7.6 7.6 0 0 0 6.3 13.5L4.7 14.8L6.3 17.5L8.3 16.7A7.5 7.5 0 0 0 10.9 18.2L11.3 20.4H14.4L14.8 18.2A7.5 7.5 0 0 0 17.4 16.7L19.4 17.5L21 14.8L19.4 13.5Z',
  }),
])

export const NavClockIcon = makeIcon('NavClockIcon', () => [
  h('circle', { cx: '12', cy: '12', r: '8.5' }),
  h('path', { d: 'M12 7.5V12L15 13.8' }),
])

export const NavDollarIcon = makeIcon('NavDollarIcon', () => [
  h('path', { d: 'M12 3.5V20.5' }),
  h('path', {
    d: 'M16.2 7.5C15.5 6 13.9 5.2 12 5.2C9.5 5.2 7.8 6.5 7.8 8.4C7.8 10.4 9.5 11.2 12 11.8C14.5 12.4 16.4 13.3 16.4 15.6C16.4 17.6 14.6 18.8 12 18.8C9.8 18.8 8.2 17.9 7.5 16.2',
  }),
])

export const NavReceiptIcon = makeIcon('NavReceiptIcon', () => [
  h('path', { d: 'M5.5 4H18.5V20L15.5 18.5L12 20L8.5 18.5L5.5 20V4Z' }),
  h('path', { d: 'M8.5 9H15.5M8.5 12.8H12.8' }),
])

export const NavHeartPulseIcon = makeIcon('NavHeartPulseIcon', () => [
  h('path', {
    d: 'M12 19.6C12 19.6 4 14.7 4 9.2A4.4 4.4 0 0 1 12 6.8A4.4 4.4 0 0 1 20 9.2C20 14.7 12 19.6 12 19.6Z',
  }),
  h('path', { d: 'M7.5 11.5H10L11.2 9.2L12.8 13.5L14 11.5H16.5' }),
])

export const NavBuildingIcon = makeIcon('NavBuildingIcon', () => [
  h('path', { d: 'M4.5 20.5V5.5A1.5 1.5 0 0 1 6 4H14A1.5 1.5 0 0 1 15.5 5.5V20.5' }),
  h('path', { d: 'M15.5 10.5H18.5A1.5 1.5 0 0 1 20 12V20.5' }),
  h('path', { d: 'M3 20.5H21M8 8H8.02M12 8H12.02M8 12H8.02M12 12H12.02M9.5 20.5V16.5H11.5V20.5' }),
])

export const NavWalletIcon = makeIcon('NavWalletIcon', () => [
  h('rect', { x: '3.5', y: '6', width: '17', height: '13', rx: '2' }),
  h('path', { d: 'M15 11H20.5V14.5H15A1.75 1.75 0 0 1 15 11Z' }),
  h('path', { d: 'M6 6V4.8A1.3 1.3 0 0 1 7.3 3.5H16.5' }),
])

export const NavChatIcon = makeIcon('NavChatIcon', () => [
  h('path', {
    d: 'M5 18.5L6.1 14.8A7.5 7.5 0 1 1 9.5 17.9L5 18.5Z',
  }),
  h('path', { d: 'M9 11.2H15M9 14H12.5' }),
])

export const NavShieldIcon = makeIcon('NavShieldIcon', () => [
  h('path', { d: 'M12 3.2L19 6.2V11.8C19 16 15.9 19.3 12 20.8C8.1 19.3 5 16 5 11.8V6.2L12 3.2Z' }),
  h('path', { d: 'M9.2 11.8L11.2 13.8L15 9.8' }),
])

export const NavBellIcon = makeIcon('NavBellIcon', () => [
  h('path', { d: 'M6.5 16.5H17.5L16.4 14.2V10A4.4 4.4 0 0 0 7.6 10V14.2L6.5 16.5Z' }),
  h('path', { d: 'M10 18.8A2.1 2.1 0 0 0 14 18.8' }),
])

export const NavPinIcon = makeIcon('NavPinIcon', () => [
  h('path', { d: 'M12 20.5S18 14.8 18 10A6 6 0 1 0 6 10C6 14.8 12 20.5 12 20.5Z' }),
  h('circle', { cx: '12', cy: '10', r: '2.1' }),
])

export const NavClipboardIcon = makeIcon('NavClipboardIcon', () => [
  h('rect', { x: '5.5', y: '5', width: '13', height: '15.5', rx: '2' }),
  h('path', { d: 'M9 5V3.8H15V5M9 12.8L11.2 15L15.2 10.6' }),
])

export const NavGridIcon = makeIcon('NavGridIcon', () => [
  h('rect', { x: '4', y: '4.5', width: '16', height: '15', rx: '2' }),
  h('path', { d: 'M4 9.5H20M4 14.5H20M10 4.5V19.5' }),
])
