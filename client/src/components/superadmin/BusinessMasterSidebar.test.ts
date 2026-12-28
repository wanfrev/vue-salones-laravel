import { describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'
import BusinessMasterSidebar from './BusinessMasterSidebar.vue'
import type { ListedBusiness } from './businessFilters'

const businesses: ListedBusiness[] = [
  {
    id: 'b1',
    name: 'Salón Aura',
    slug: 'salon-aura',
    niche_type: 'salon',
    active: true,
    deleted_at: null,
    created_at: '2026-10-01T00:00:00Z',
    billing_summary: {
      enabled: true,
      status: 'overdue',
      in_trial: false,
      next_due_on: '2026-12-20',
      amount_due: 30,
      currency: 'USD',
      days_left: 0,
      days_overdue: 8,
    },
  },
  {
    id: 'b2',
    name: 'Barbería Norte',
    slug: 'barberia-norte',
    niche_type: 'barberia',
    active: true,
    deleted_at: null,
    created_at: '2026-11-01T00:00:00Z',
    billing_summary: {
      enabled: true,
      status: 'ok',
      in_trial: false,
      next_due_on: '2027-01-20',
      amount_due: 25,
      currency: 'USD',
      days_left: 23,
      days_overdue: 0,
    },
  },
]

const baseProps = {
  businesses,
  selectedId: 'b1',
  counts: { all: 2, active: 2, inactive: 0, deleted: 0 },
  dueCount: 1,
  niches: [{ niche: 'salon', count: 1 }, { niche: 'barberia', count: 1 }],
  nicheLabel: (n: string) => (n === 'salon' ? 'Salón' : 'Barbería'),
  search: '',
  status: 'all' as const,
  niche: '',
  sort: 'recent' as const,
  isLoading: false,
}

describe('BusinessMasterSidebar', () => {
  it('muestra la lista, el estado de cobro y emite select al hacer clic', async () => {
    const wrapper = mount(BusinessMasterSidebar, { props: baseProps })
    const rows = wrapper.findAll('[data-testid="master-business-row"]')
    expect(rows).toHaveLength(2)
    expect(rows[0].text()).toContain('Salón Aura')
    expect(rows[0].text()).toContain('Debe · 8d')
    expect(rows[1].text()).toContain('20 ene')

    await rows[1].find('button').trigger('click')
    expect(wrapper.emitted('select')).toEqual([['b2']])
  })

  it('muestra el contador en Por cobrar y emite el cambio de filtro', async () => {
    const wrapper = mount(BusinessMasterSidebar, { props: baseProps })
    const dueTab = wrapper.findAll('[role="tab"]').find(t => t.text().includes('Por cobrar'))
    expect(dueTab).toBeDefined()
    expect(dueTab!.text()).toContain('1')

    await dueTab!.trigger('click')
    expect(wrapper.emitted('update:status')).toEqual([['due']])
  })

  it('muestra estado vacío con Quitar filtros cuando hay filtro activo', async () => {
    const wrapper = mount(BusinessMasterSidebar, {
      props: { ...baseProps, businesses: [], search: 'xyz' },
    })
    expect(wrapper.text()).toContain('Sin coincidencias')
    await wrapper.findAll('button').find(b => b.text() === 'Quitar filtros')!.trigger('click')
    expect(wrapper.emitted('clearFilters')).toHaveLength(1)
  })
})
