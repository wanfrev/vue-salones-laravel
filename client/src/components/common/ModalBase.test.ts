import { describe, it, expect, afterEach } from 'vitest'
import { mount } from '@vue/test-utils'
import { nextTick } from 'vue'
import ModalBase from './ModalBase.vue'

afterEach(() => {
  document.body.innerHTML = ''
  document.body.style.overflow = ''
})

describe('ModalBase', () => {
  it('renderiza rounded-2xl, aria-label="Cerrar" y cierra con Escape', async () => {
    const wrapper = mount(ModalBase, {
      attachTo: document.body,
      props: {
        isOpen: true,
        title: 'Prueba modal',
      },
    })
    await nextTick()

    const dialog = document.body.querySelector('[role="dialog"]')
    expect(dialog).not.toBeNull()
    expect(dialog?.className).toContain('rounded-2xl')

    const closeBtn = document.body.querySelector('button[aria-label="Cerrar"]')
    expect(closeBtn).not.toBeNull()

    window.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }))
    await nextTick()
    expect(wrapper.emitted('close')).toHaveLength(1)
    wrapper.unmount()
  })

  it('bloquea el scroll del body y lo libera solo al cerrar el último modal apilado', async () => {
    const first = mount(ModalBase, {
      attachTo: document.body,
      props: { isOpen: true, title: 'Primero' },
    })
    await nextTick()
    expect(document.body.style.overflow).toBe('hidden')

    const second = mount(ModalBase, {
      attachTo: document.body,
      props: { isOpen: true, title: 'Segundo' },
    })
    await nextTick()
    expect(document.body.style.overflow).toBe('hidden')

    await second.setProps({ isOpen: false })
    await nextTick()
    expect(document.body.style.overflow).toBe('hidden')

    await first.setProps({ isOpen: false })
    await nextTick()
    expect(document.body.style.overflow).toBe('')

    second.unmount()
    first.unmount()
  })

  it('respeta closeOnBackdrop=false al pulsar Escape', async () => {
    const wrapper = mount(ModalBase, {
      attachTo: document.body,
      props: {
        isOpen: true,
        title: 'Bloqueado',
        closeOnBackdrop: false,
      },
    })
    await nextTick()

    window.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }))
    await nextTick()
    expect(wrapper.emitted('close')).toBeUndefined()
    wrapper.unmount()
  })

  it('cierra exactamente una vez al pulsar Escape dentro de un elemento enfocado', async () => {
    const wrapper = mount(ModalBase, {
      attachTo: document.body,
      props: { isOpen: true, title: 'Con foco interno' },
      slots: { default: '<input id="inside-input" type="text" />' },
    })
    await nextTick()

    const input = document.body.querySelector('#inside-input') as HTMLInputElement
    expect(input).not.toBeNull()
    input.focus()
    input.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true, cancelable: true }))
    await nextTick()

    expect(wrapper.emitted('close')).toHaveLength(1)
    wrapper.unmount()
  })
})
