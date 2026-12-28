import { describe, it, expect, afterEach } from 'vitest'
import { mount } from '@vue/test-utils'
import { nextTick } from 'vue'
import FormInput from './FormInput.vue'
import FormSelect from './FormSelect.vue'
import FormTextarea from './FormTextarea.vue'
import FormTime from './FormTime.vue'
import FormToggle from './FormToggle.vue'
import FormDropdown from './FormDropdown.vue'
import FormSearchSelect from './FormSearchSelect.vue'

afterEach(() => {
  document.body.innerHTML = ''
})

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

describe('FormInput mejoras de SVG icons, attrs y ARIA', () => {
  it('renderiza prefixIcon y suffixIcon cuando son strings de path SVG', () => {
    const wrapper = mount(FormInput, {
      props: {
        modelValue: '',
        prefixIcon: 'M12 6v6m0 0v6m0-6h6m-6 0H6',
        suffixIcon: 'M5 13l4 4L19 7',
      },
    })

    const paths = wrapper.findAll('svg path')
    expect(paths).toHaveLength(2)
    expect(paths[0].attributes('d')).toBe('M12 6v6m0 0v6m0-6h6m-6 0H6')
    expect(paths[1].attributes('d')).toBe('M5 13l4 4L19 7')
    expect(wrapper.find('input').classes()).toContain('pl-10')
    expect(wrapper.find('input').classes()).toContain('pr-10')
  })

  it('reenvía min/max/step al <input> y mantiene class en la raíz', () => {
    const wrapper = mount(FormInput, {
      props: {
        modelValue: 10,
        type: 'number',
      },
      attrs: {
        class: 'flex-1',
        min: '0',
        max: '100',
        step: '0.01',
      },
    })

    expect(wrapper.classes()).toContain('flex-1')
    const input = wrapper.find('input')
    expect(input.attributes('min')).toBe('0')
    expect(input.attributes('max')).toBe('100')
    expect(input.attributes('step')).toBe('0.01')
  })

  it('enlaza aria-invalid y aria-describedby con el mensaje de error', () => {
    const wrapper = mount(FormInput, {
      props: {
        modelValue: '',
        label: 'Nombre',
        error: 'Campo requerido',
      },
    })

    const input = wrapper.find('input')
    const err = wrapper.find('p')
    expect(input.attributes('aria-invalid')).toBe('true')
    expect(err.attributes('id')).toBeTruthy()
    expect(input.attributes('aria-describedby')).toBe(err.attributes('id'))
  })
})

describe('FormToggle, FormTextarea y FormTime', () => {
  it('FormToggle soporta hint y description y genera IDs únicos', () => {
    const wrapper = mount({
      components: { FormToggle },
      template: `
        <div>
          <FormToggle :model-value="true" label="Uno" hint="Texto hint" />
          <FormToggle :model-value="false" label="Dos" description="Texto desc" />
        </div>
      `,
    })

    const buttons = wrapper.findAll('button[role="switch"]')
    expect(buttons).toHaveLength(2)
    expect(buttons[0].attributes('id')).not.toBe(buttons[1].attributes('id'))
    expect(wrapper.text()).toContain('Texto hint')
    expect(wrapper.text()).toContain('Texto desc')
  })

  it('FormTextarea y FormTime generan IDs únicos y enlazan labels', () => {
    const wrapper = mount({
      components: { FormTextarea, FormTime },
      template: `
        <div>
          <FormTextarea model-value="" label="Notas 1" />
          <FormTextarea model-value="" label="Notas 2" />
          <FormTime model-value="09:00" label="Inicio" />
          <FormTime model-value="10:30" label="Fin" />
        </div>
      `,
    })

    const textareas = wrapper.findAll('textarea')
    expect(textareas[0].attributes('id')).not.toBe(textareas[1].attributes('id'))
    const labels = wrapper.findAll('label')
    expect(labels[0].attributes('for')).toBe(textareas[0].attributes('id'))
    expect(labels[2].attributes('for')).toBeTruthy()
    expect(labels[2].attributes('for')).not.toBe(labels[3].attributes('for'))
  })
})

describe('FormDropdown y FormSearchSelect teleport + Escape', () => {
  it('FormDropdown teleporta el menú a body y cierra con Escape deteniendo propagación', async () => {
    const wrapper = mount(FormDropdown, {
      attachTo: document.body,
      props: {
        modelValue: 'a',
        label: 'Categoría',
        options: [
          { value: 'a', label: 'Alpha' },
          { value: 'b', label: 'Beta' },
        ],
      },
    })

    const label = wrapper.find('label')
    const trigger = wrapper.find('button')
    expect(label.attributes('for')).toBe(trigger.attributes('id'))

    await trigger.trigger('click')
    await nextTick()
    const listbox = document.body.querySelector('[role="listbox"]')
    expect(listbox).not.toBeNull()

    let parentSawEscape = false
    const windowListener = () => { parentSawEscape = true }
    window.addEventListener('keydown', windowListener)

    const escEvent = new KeyboardEvent('keydown', { key: 'Escape', bubbles: true, cancelable: true })
    document.dispatchEvent(escEvent)
    await nextTick()

    window.removeEventListener('keydown', windowListener)
    expect(document.body.querySelector('[role="listbox"]')).toBeNull()
    expect(parentSawEscape).toBe(false)
    wrapper.unmount()
  })

  it('FormSearchSelect enlaza label for/id, teleporta a body y cierra con Escape', async () => {
    const wrapper = mount(FormSearchSelect, {
      attachTo: document.body,
      props: {
        modelValue: 'a',
        label: 'Cliente',
        options: [
          { value: 'a', label: 'Ana' },
          { value: 'b', label: 'Beto' },
        ],
      },
    })

    const label = wrapper.find('label')
    const trigger = wrapper.find('button')
    expect(label.attributes('for')).toBe(trigger.attributes('id'))

    await trigger.trigger('click')
    await nextTick()
    expect(document.body.querySelector('[role="listbox"]')).not.toBeNull()

    const escEvent = new KeyboardEvent('keydown', { key: 'Escape', bubbles: true, cancelable: true })
    document.dispatchEvent(escEvent)
    await nextTick()
    expect(document.body.querySelector('[role="listbox"]')).toBeNull()
    wrapper.unmount()
  })

  it('FormSelect aplica appearance-none y estilos inline para evitar doble flecha nativa', () => {
    const wrapper = mount(FormSelect, {
      props: {
        modelValue: 'a',
        label: 'Programa',
        options: [{ value: 'a', label: 'Programa A' }],
      },
    })

    const select = wrapper.find('select')
    expect(select.classes()).toContain('appearance-none')
    const style = select.attributes('style') || ''
    expect(style).toContain('appearance: none')
    expect(style).toContain('background-image: none')
  })
})
