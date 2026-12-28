import { db, apiRequest, apiUpload } from '../lib/api'
import { ensureDefaultLocation, createInitialStock } from '../business/productWorkflow'
import { useNotification } from '../composables/common/useNotification'
import { mapProductToProducto, mapProductoFormToProductInsert } from '../mappers/productosMapper'
import type { Product, ProductCategory } from '../types/database'
import type { Producto, ProductoFormData } from '../types/producto'

export const productosKeys = {
  all: (businessId?: string | null, branchId?: string | null) => ['productos', businessId, branchId] as const,
  categories: (businessId?: string | null, branchId?: string | null) => ['productos-categories', businessId, branchId] as const,
}

export const listProductCategories = async (businessId: string, branchId?: string | null): Promise<ProductCategory[]> => {
  let query = db
    .from('product_categories')
    .select('*')
    .eq('business_id', businessId)
    .order('name')

  if (branchId) {
    query = query.eq('branch_id', branchId)
  }

  const { data, error } = await query

  if (error) throw error
  return (data ?? []) as ProductCategory[]
}

export const listProductos = async (businessId: string, branchId?: string | null): Promise<Producto[]> => {
  let productsQuery = db
    .from('products')
    .select('*')
    .eq('business_id', businessId)
    .order('name')

  if (branchId) {
    productsQuery = productsQuery.eq('branch_id', branchId)
  }

  const { data: productsData, error } = await productsQuery
  if (error) throw error

  const products = (productsData ?? []) as Array<Product & { category?: { id: string; name: string } | null; stock_total?: number }>
  if (products.length === 0) return []

  // Si el backend ya devuelve stock_total agregado, evitamos dos round-trips pesados extra (categorías + todo inventory_stock).
  const hasServerStock = products[0].stock_total !== undefined
  if (hasServerStock) {
    return products.map(p =>
      mapProductToProducto(p, p.category?.name, Number(p.stock_total ?? 0))
    )
  }

  // Fallback seguro durante despliegues escalonados antes de reiniciar el backend.
  let catQuery = db
    .from('product_categories')
    .select('id, name')
    .eq('business_id', businessId)
  let stockQuery = db
    .from('inventory_stock')
    .select('product_id, quantity')
    .eq('business_id', businessId)

  if (branchId) {
    catQuery = catQuery.eq('branch_id', branchId)
    stockQuery = stockQuery.eq('branch_id', branchId)
  }

  const [{ data: categories }, { data: stock }] = await Promise.all([catQuery, stockQuery])

  const catMap = new Map<string, string>()
  for (const cat of (categories ?? []) as ProductCategory[]) {
    catMap.set(cat.id, cat.name)
  }

  const stockMap = new Map<string, number>()
  for (const s of (stock ?? []) as Array<{ product_id: string; quantity: number }>) {
    stockMap.set(s.product_id, (stockMap.get(s.product_id) ?? 0) + Number(s.quantity))
  }

  return products.map(p =>
    mapProductToProducto(p, p.category?.name ?? catMap.get(p.category_id ?? ''), stockMap.get(p.id) ?? 0)
  )
}

export const saveProducto = async (
  businessId: string,
  data: ProductoFormData & { id?: string },
  branchId?: string | null
): Promise<Producto> => {
  const { initialStock, imageFile, removeImage, ...formData } = data
  const payload = { ...mapProductoFormToProductInsert(businessId, formData), branch_id: branchId ?? null }

  const isNew = !data.id
  const query = isNew
    ? db.from('products').insert(payload).select('*').single()
    : db.from('products').update(payload).eq('id', data.id).select('*').single()

  const { data: saved, error } = await query
  if (error) throw error
  if (!saved) throw new Error('No se pudo guardar el producto')

  let finalProduct = saved as Product

  if (imageFile) {
    try {
      finalProduct = await uploadProductImage(finalProduct.id, imageFile)
    } catch (err) {
      console.error('[saveProducto] Error subiendo imagen:', err)
      useNotification().warning('El producto se guardó, pero no se pudo subir la imagen. Intenta subirla de nuevo al editar.', 7000)
    }
  } else if (removeImage && !isNew) {
    try {
      finalProduct = await deleteProductImage(finalProduct.id)
    } catch (err) {
      console.error('[saveProducto] Error eliminando imagen:', err)
    }
  }

  if (isNew) {
    try {
      const loc = await ensureDefaultLocation(businessId, branchId)
      await createInitialStock(businessId, saved.id, loc.id, Number(initialStock ?? 0), branchId)
    } catch (err) {
      // El producto ya se guardo (arriba) -- no relanzar el error aca, o el formulario lo
      // mostraria como "no se pudo crear el producto" y el usuario reintentaria, creando un
      // duplicado. Pero tragarse el error en silencio (como antes) dejaba el producto con 0 de
      // stock sin que nadie se enterara. Avisar es el termino medio: el producto queda creado,
      // y el usuario sabe de inmediato que tiene que ajustar el stock a mano.
      console.error('[saveProducto] Error creando stock inicial:', err)
      useNotification().warning(
        `"${saved.name}" se creó, pero no se pudo asignar el stock inicial automáticamente. Ajusta el stock manualmente desde Inventario.`,
        8000,
      )
    }
  }

  return mapProductToProducto(finalProduct)
}

export const uploadProductImage = async (productId: string, file: File): Promise<Product> => {
  const fd = new FormData()
  fd.append('image', file)
  return apiUpload<Product>('POST', `/products/${productId}/image`, fd)
}

export const deleteProductImage = async (productId: string): Promise<Product> => {
  return apiRequest<Product>('DELETE', `/products/${productId}/image`)
}

export const bulkUpdateCatalogVisibility = async (productIds: string[], visible: boolean): Promise<{ updated: number }> => {
  return apiRequest<{ updated: number }>('PATCH', '/products/catalog-visibility', {
    product_ids: productIds,
    show_in_public_catalog: visible,
  })
}

export const createProductCategory = async (businessId: string, name: string, branchId?: string | null): Promise<ProductCategory> => {
  const { data, error } = await db
    .from('product_categories')
    .insert({ business_id: businessId, branch_id: branchId ?? null, name: name.trim() })
    .select('*')
    .single()

  if (error) throw error
  return data as ProductCategory
}

export const updateProductCategory = async (id: string, name: string): Promise<ProductCategory> => {
  return apiRequest<ProductCategory>('PUT', `/product-categories/${id}`, { name: name.trim() })
}

export const deleteProductCategory = async (id: string, reassignToId?: string | null): Promise<void> => {
  await apiRequest<{ success: boolean }>('DELETE', `/product-categories/${id}`, reassignToId ? { reassign_to: reassignToId } : undefined)
}

export const deleteProducto = async (id: string): Promise<void> => {
  const { error } = await db
    .from('products')
    .update({ active: false })
    .eq('id', id)

  if (error) throw error
}

export const deleteProductoPermanently = async (id: string): Promise<void> => {
  const { error } = await db
    .from('products')
    .delete()
    .eq('id', id)

  if (error) throw error
}
