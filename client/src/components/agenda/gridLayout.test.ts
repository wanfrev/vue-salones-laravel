import { describe, it, expect } from 'vitest'
import { buildDisplayAppointments, buildGroupMemberMap, layoutOverlaps, clickYToSlot, clampToViewport } from './gridLayout'

const slot = (id: string, startH: number, endH: number) => ({ id, startMs: startH * 3600_000, endMs: endH * 3600_000, left: 0, width: 100 })
const byId = (xs: ReturnType<typeof layoutOverlaps<ReturnType<typeof slot>>>) => Object.fromEntries(xs.map(x => [x.id, [x.left, x.width]]))

describe('layoutOverlaps', () => {
  it('una cita sola ocupa todo el ancho', () => {
    expect(byId(layoutOverlaps([slot('a', 9, 10)]))).toEqual({ a: [0, 100] })
  })

  it('dos citas que se pisan se reparten el ancho por mitades', () => {
    expect(byId(layoutOverlaps([slot('a', 9, 11), slot('b', 10, 12)]))).toEqual({ a: [0, 50], b: [50, 50] })
  })

  it('citas seguidas (una termina cuando empieza la otra) no se consideran solapadas', () => {
    expect(byId(layoutOverlaps([slot('a', 9, 10), slot('b', 10, 11)]))).toEqual({ a: [0, 100], b: [0, 100] })
  })

  it('una cita puede reusar la columna de otra que ya terminó dentro del mismo grupo', () => {
    // a (9-12) pisa a b (9-10) y a c (10-11): b y c comparten la segunda columna.
    expect(byId(layoutOverlaps([slot('a', 9, 12), slot('b', 9, 10), slot('c', 10, 11)]))).toEqual({ a: [0, 50], b: [50, 50], c: [50, 50] })
  })

  it('cada grupo se reparte por separado', () => {
    const r = byId(layoutOverlaps([slot('a', 9, 10), slot('b', 9, 10), slot('c', 14, 15)]))

    expect(r.a[1]).toBe(50)
    expect(r.c).toEqual([0, 100])
  })

  it('no modifica las citas recibidas y devuelve vacío sin citas', () => {
    const a = slot('a', 9, 11)
    layoutOverlaps([a, slot('b', 10, 12)])

    expect(a).toMatchObject({ left: 0, width: 100 })
    expect(layoutOverlaps([])).toEqual([])
  })

  it('con minDurationMs separa citas muy cortas consecutivas para que no se tapen visualmente', () => {
    const min15 = 15 * 60_000
    const a = { id: 'a', startMs: 9 * 3600_000, endMs: 9 * 3600_000 + 5 * 60_000, left: 0, width: 100 }
    const b = { id: 'b', startMs: 9 * 3600_000 + 5 * 60_000, endMs: 9 * 3600_000 + 20 * 60_000, left: 0, width: 100 }
    const c = { id: 'c', startMs: 9 * 3600_000 + 20 * 60_000, endMs: 9 * 3600_000 + 35 * 60_000, left: 0, width: 100 }

    const res = byId(layoutOverlaps([a, b, c], min15))
    expect(res.a).toEqual([0, 50])
    expect(res.b).toEqual([50, 50])
    expect(res.c).toEqual([0, 100])
  })
})

describe('clickYToSlot', () => {
  it('calcula hora y minuto redondeado a 15 min desde la parte superior de la columna', () => {
    expect(clickYToSlot(0, 96, 7, 21)).toEqual({ hour: 7, minute: 0 })
    expect(clickYToSlot(24, 96, 7, 21)).toEqual({ hour: 7, minute: 15 })
    expect(clickYToSlot(48, 96, 7, 21)).toEqual({ hour: 7, minute: 30 })
    expect(clickYToSlot(96 * 2 + 72, 96, 7, 21)).toEqual({ hour: 9, minute: 45 })
  })

  it('devuelve null fuera del rango horario', () => {
    expect(clickYToSlot(-5, 96, 7, 21)).toBeNull()
    expect(clickYToSlot(96 * 14, 96, 7, 21)).toBeNull()
  })
})

describe('clampToViewport', () => {
  it('mantiene el menú dentro del viewport en bordes derecho, inferior y superior izquierdo', () => {
    expect(clampToViewport(950, 750, 160, 180, 1000, 800)).toEqual({ x: 832, y: 612 })
    expect(clampToViewport(-20, -10, 160, 180, 1000, 800)).toEqual({ x: 8, y: 8 })
    expect(clampToViewport(200, 300, 160, 180, 1000, 800)).toEqual({ x: 200, y: 300 })
  })
})

describe('buildDisplayAppointments', () => {
  it('deja una sola fila por (visita, profesional) y conserva las citas sueltas', () => {
    const rows = [
      { id: '1', group_id: 'g', employee_id: 'e1' }, { id: '2', group_id: 'g', employee_id: 'e1' },
      { id: '3', group_id: 'g', employee_id: 'e2' }, { id: '4', group_id: null, employee_id: 'e1' },
    ]

    expect(buildDisplayAppointments(rows).map(r => r.id)).toEqual(['1', '3', '4'])
  })
})

describe('buildGroupMemberMap', () => {
  it('junta las filas de cada visita y salta las citas sin visita', () => {
    const rows = [{ id: '1', group_id: 'g' }, { id: '2', group_id: 'h' }, { id: '3', group_id: 'g' }, { id: '4', group_id: null }]
    const map = buildGroupMemberMap(rows)

    expect([...map.keys()]).toEqual(['g', 'h'])
    expect(map.get('g')!.map(r => r.id)).toEqual(['1', '3'])
  })
})
