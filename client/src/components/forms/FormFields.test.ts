import { describe, it, expect } from 'vitest'
import { mount } from '@vue/test-utils'
import FormInput from './FormInput.vue'
import FormSelect from './FormSelect.vue'

describe('FormInput y FormSelect accesibilidad (IDs únicos)', () => {
  it('genera IDs distintos para múltiples FormInput y enlaza label for/id correctamente', () => {
    const wrapper = mount({
      components: { FormInput },
      template: `
        <div>
          <FormInput model-value="" type="date" label="Desde" />
          <FormInput model-value="" type="date" label="Hasta" />
        </div>
      `,
    })

    const labels = wrapper.findAll('label')
    const inputs = wrapper.findAll('input')
    expect(labels).toHaveLength(2)
    expect(inputs).toHaveLength(2)

    const id1 = inputs[0].attributes('id')
    const id2 = inputs[1].attributes('id')
    expect(id1).toBeTruthy()
    expect(id2).toBeTruthy()
    expect(id1).not.toBe(id2)
    expect(labels[0].attributes('for')).toBe(id1)
    expect(labels[1].attributes('for')).toBe(id2)
  })

  it('genera IDs distintos para múltiples FormSelect y enlaza label for/id correctamente', () => {
    const wrapper = mount({
      components: { FormSelect },
      data: () => ({ opts: [{ value: 'a', label: 'A' }] }),
      template: `
        <div>
          <FormSelect model-value="a" label="Desde" :options="opts" />
          <FormSelect model-value="a" label="Hasta" :options="opts" />
        </div>
      `,
    })

    const labels = wrapper.findAll('label')
    const selects = wrapper.findAll('select')
    expect(labels).toHaveLength(2)
    expect(selects).toHaveLength(2)

    const id1 = selects[0].attributes('id')
    const id2 = selects[1].attributes('id')
    expect(id1).toBeTruthy()
    expect(id2).toBeTruthy()
    expect(id1).not.toBe(id2)
    expect(labels[0].attributes('for')).toBe(id1)
    expect(labels[1].attributes('for')).toBe(id2)
  })
})
