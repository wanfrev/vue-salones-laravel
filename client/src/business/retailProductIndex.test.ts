import { describe, expect, it } from 'vitest'
import { buildRetailProductIndex, filterRetailProducts } from './retailProductIndex'

describe('retailProductIndex', () => {
  const sample = [
    {
      id: 'p1',
      name: 'Camisa Lino Salvia',
      sku: 'CAM-014',
      barcode: '7590001',
      category: { name: 'Ropa' },
      variants: [
        { id: 'v1', name: 'Talla M', sku: 'CAM-014-M', barcode: '7590001-M' },
      ],
    },
    {
      id: 'p2',
      name: 'Bolso Tote Canvas',
      sku: 'ACC-008',
      barcode: '7590002',
      category: { name: 'Accesorios' },
      variants: [],
    },
    {
      id: 'p3',
      name: 'Pantalón Drill',
      sku: 'CAM-019',
      barcode: null,
      category: { name: 'Ropa' },
      variants: [],
    },
  ]

  it('builds sorted unique categories without mutating source objects', () => {
    const index = buildRetailProductIndex(sample)
    expect(index.categories).toEqual(['Accesorios', 'Ropa'])
    expect(Object.keys(sample[0])).not.toContain('searchText')
  })

  it('filters by category and case-insensitive name, sku, or barcode', () => {
    const index = buildRetailProductIndex(sample)

    expect(filterRetailProducts(index, 'all', '').map(p => p.id)).toEqual(['p1', 'p2', 'p3'])
    expect(filterRetailProducts(index, 'Ropa', '').map(p => p.id)).toEqual(['p1', 'p3'])
    expect(filterRetailProducts(index, 'Ropa', 'drill').map(p => p.id)).toEqual(['p3'])
    expect(filterRetailProducts(index, 'all', 'acc-008').map(p => p.id)).toEqual(['p2'])
    expect(filterRetailProducts(index, 'all', '7590001').map(p => p.id)).toEqual(['p1'])
    expect(filterRetailProducts(index, 'Accesorios', 'camisa')).toEqual([])
  })

  it('supports O(1) exact code lookup prioritizing variants', () => {
    const index = buildRetailProductIndex(sample)

    expect(index.exactCodeMap.get('7590002')).toEqual({ product: sample[1] })
    expect(index.exactCodeMap.get('cam-014')).toEqual({ product: sample[0] })
    expect(index.exactCodeMap.get('7590001-m')).toEqual({ product: sample[0], variant: sample[0].variants[0] })
    expect(index.exactCodeMap.get('cam-014-m')).toEqual({ product: sample[0], variant: sample[0].variants[0] })
    expect(index.exactCodeMap.get('nope')).toBeUndefined()
  })
})
