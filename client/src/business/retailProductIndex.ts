export interface RetailProductEntry {
  product: any
  category: string
  searchText: string
}

export interface ExactCodeMatch {
  product: any
  variant?: any
}

export interface RetailProductIndex {
  categories: string[]
  entries: RetailProductEntry[]
  exactCodeMap: Map<string, ExactCodeMatch>
}

/**
 * Pre-indexes sellable products in a single O(N) pass without mutating source objects.
 * Avoids running `.toLowerCase()` across thousands of products on every search keystroke
 * and makes barcode-scanner Enter lookups O(1).
 */
export function buildRetailProductIndex(products: any[]): RetailProductIndex {
  const categorySet = new Set<string>()
  const entries: RetailProductEntry[] = []
  const exactCodeMap = new Map<string, ExactCodeMatch>()

  for (const product of products) {
    const category = product?.category?.name ? String(product.category.name) : ''
    if (category) categorySet.add(category)

    const nameLower = product?.name ? String(product.name).toLowerCase() : ''
    const skuLower = product?.sku ? String(product.sku).toLowerCase() : ''
    const barcodeLower = product?.barcode ? String(product.barcode).toLowerCase() : ''

    if (barcodeLower && !exactCodeMap.has(barcodeLower)) {
      exactCodeMap.set(barcodeLower, { product })
    }
    if (skuLower && !exactCodeMap.has(skuLower)) {
      exactCodeMap.set(skuLower, { product })
    }

    if (Array.isArray(product?.variants)) {
      for (const variant of product.variants) {
        const vBarcode = variant?.barcode ? String(variant.barcode).toLowerCase() : ''
        const vSku = variant?.sku ? String(variant.sku).toLowerCase() : ''
        // Variants take priority over base product when both share a scanner code.
        if (vBarcode) exactCodeMap.set(vBarcode, { product, variant })
        if (vSku) exactCodeMap.set(vSku, { product, variant })
      }
    }

    entries.push({
      product,
      category,
      searchText: `${nameLower} ${skuLower} ${barcodeLower}`,
    })
  }

  return {
    categories: Array.from(categorySet).sort(),
    entries,
    exactCodeMap,
  }
}

export function filterRetailProducts(
  index: RetailProductIndex,
  category: string,
  query: string
): any[] {
  const q = query.trim().toLowerCase()
  const filterByCategory = category !== 'all'
  const result: any[] = []

  for (const entry of index.entries) {
    if (filterByCategory && entry.category !== category) continue
    if (q && !entry.searchText.includes(q)) continue
    result.push(entry.product)
  }

  return result
}
