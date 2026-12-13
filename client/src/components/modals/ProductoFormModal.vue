<template>
  <ModalBase
    :is-open="isOpen"
    :title="isEditing ? `Editar producto` : `Nuevo producto`"
    :subtitle="isEditing ? `Editando ${formData.name}` : 'Agrega un nuevo producto al catálogo'"
    :icon="isEditing ? 'M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z' : 'M12 6v6m0 0v6m0-6h6m-6 0H6'"
    size="lg"
    :is-loading="isSaving"
    :is-confirm-disabled="!isFormValid || isSaving"
    confirm-text="Guardar producto"
    @close="close"
    @confirm="handleSubmit"
  >
    <form @submit.prevent class="space-y-4">
      <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <FormInput
          v-model="formData.name"
          label="Nombre del producto"
          placeholder="Ej: Champú Keratina"
          required
          :error="errors.name"
          @blur="handleBlur('name')"
        />
        <FormDropdown
          v-if="!showingCustomCategory && !editingCategoryId"
          v-model="formData.categoryId"
          label="Categoría"
          placeholder="Seleccionar categoría..."
          :options="categoryOptions"
          searchable
          :error="errors.categoryId"
          @edit-option="startEditCategory"
          @delete-option="handleDeleteCategory"
        />
        <div v-else-if="editingCategoryId" class="flex gap-2">
          <FormInput
            v-model="editingCategoryName"
            label="Editar categoría"
            placeholder="Nombre de la categoría..."
            required
            class="flex-1"
          />
          <button
            type="button"
            class="mt-6 shrink-0 rounded-lg border border-border px-3 py-2 text-sm text-text-muted transition-theme hover:bg-bg-secondary"
            @click="cancelEditCategory"
          >
            Cancelar
          </button>
          <button
            type="button"
            class="mt-6 shrink-0 rounded-lg bg-primary px-3 py-2 text-sm text-white transition-theme hover:bg-primary/90 disabled:cursor-not-allowed disabled:opacity-50"
            :disabled="isSavingCategoryEdit || !editingCategoryName.trim()"
            @click="saveEditCategory"
          >
            Guardar
          </button>
        </div>
        <div v-else class="flex gap-2">
          <FormInput
            v-model="newCategoryName"
            label="Categoría"
            placeholder="Escribe la categoría..."
            required
            class="flex-1"
          />
          <button
            type="button"
            class="mt-6 shrink-0 rounded-lg border border-border px-3 py-2 text-sm text-text-muted transition-theme hover:bg-bg-secondary"
            @click="cancelCustomCategory"
          >
            Volver
          </button>
        </div>
      </div>

      <FormTextarea
        v-model="formData.description"
        label="Descripción"
        placeholder="Describe el producto..."
        :rows="2"
        :error="errors.description"
      />

      <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <FormInput
          v-model="formData.sku"
          label="SKU"
          placeholder="Ej: CHAMP-KER-001"
          :error="errors.sku"
        />
        <FormInput
          v-model="formData.barcode"
          label="Código de barras"
          placeholder="Ej: 7501234567890"
          :error="errors.barcode"
        />
      </div>

      <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <FormInput
          v-model="formData.unit"
          label="Unidad de medida"
          placeholder="Ej: botella, unidad, litro"
          required
          :error="errors.unit"
        />
        <FormDropdown
          v-model="formData.active"
          label="Estado"
          :options="statusOptions"
          required
          :error="errors.active"
        />
      </div>

      <FormToggle
        v-model="formData.isSellable"
        label="Vendible en POS"
        description="Disponible para venta desde el punto de venta"
      />

      <FormToggle
        v-if="businessStore.hasCapability('commerce.tax')"
        v-model="taxExemptModel"
        label="Exento de impuesto"
        description="No aplica IVA a este producto en el POS"
      />

      <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <FormInput
          v-model.number="formData.unitCost"
          label="Costo unitario ($)"
          type="number"
          placeholder="0.00"
          required
          :error="errors.unitCost"
        />
        <FormInput
          v-model.number="formData.unitPrice"
          :label="!isTienda ? (formData.isSellable ? 'Precio de venta ($)' : 'Precio de venta ($) — opcional') : (formData.isSellable ? 'Precio de venta 1 ($)' : 'Precio de venta 1 ($) — opcional')"
          type="number"
          placeholder="0.00"
          :error="errors.unitPrice"
        />
        <FormInput
          v-if="isTienda"
          v-model.number="formData.unitPrice2"
          label="Precio de venta 2 ($) — opcional"
          type="number"
          placeholder="0.00"
        />
        <FormInput
          v-model.number="formData.reorderPoint"
          label="Stock mínimo"
          type="number"
          placeholder="0"
          :error="errors.reorderPoint"
        />
        <FormInput
          v-if="!isEditing"
          v-model.number="formData.initialStock"
          label="Stock inicial"
          type="number"
          min="0"
          placeholder="0"
        />
      </div>
    </form>
  </ModalBase>
</template>

<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { useQuery, useQueryClient } from '@tanstack/vue-query'
import { useModal } from '../../composables/common/useModal'
import { useNotification } from '../../composables/common/useNotification'
import { listProductCategories, createProductCategory, updateProductCategory, deleteProductCategory, productosKeys } from '../../services/productosService'
import { confirmAction } from '../../lib/confirmDialog'
import { useAuthStore } from '../../store/auth'
import { useBusinessStore } from '../../store/business'
import { useFormValidation } from '../../composables/common/useFormValidation'
import { productoFormSchema } from '../../lib/validation'
import { mapCategoryToOption } from '../../mappers/productosMapper'
import type { Producto, ProductoFormData } from '../../types/producto'
import { hasRetailModule } from '../../config/niches'
import ModalBase from '../common/ModalBase.vue'
import { FormInput, FormDropdown, FormTextarea, FormToggle } from '../forms'

const MODAL_ID = 'producto-form-modal'

const emit = defineEmits<{
  save: [producto: ProductoFormData & { id?: string }]
}>()

interface Props {
  isSaving?: boolean
}

const props = withDefaults(defineProps<Props>(), {
  isSaving: false,
})

const { isOpen, modalData, close } = useModal(MODAL_ID)
const { error: showError, success: showSuccess } = useNotification()
const authStore = useAuthStore()
const businessStore = useBusinessStore()

const isEditing = computed(() => !!modalData.value?.producto)
const businessId = computed(() => authStore.businessId)
const branchId = computed(() => businessStore.currentBranchId)
const isTienda = computed(() => hasRetailModule(businessStore.business?.niche_type || '', businessStore.features))

const queryClient = useQueryClient?.() || null

const showingCustomCategory = ref(false)
const newCategoryName = ref('')

const { data: categoriesData } = useQuery({
  queryKey: computed(() => productosKeys.categories(businessId.value, branchId.value)),
  queryFn: () => listProductCategories(businessId.value!, branchId.value),
  enabled: computed(() => !!businessId.value),
})

const categoryOptions = computed(() => {
  const cats = categoriesData.value ?? []
  return [
    { value: '', label: 'Sin categoría' },
    ...cats.map(cat => ({ ...mapCategoryToOption(cat), editable: true })),
    { value: '__new__', label: '+ Agregar nuevo' },
  ]
})

const cancelCustomCategory = () => {
  showingCustomCategory.value = false
  newCategoryName.value = ''
}

const editingCategoryId = ref('')
const editingCategoryName = ref('')
const isSavingCategoryEdit = ref(false)

const startEditCategory = (value: string | number) => {
  const cat = (categoriesData.value ?? []).find(c => c.id === value)
  if (!cat) return
  editingCategoryId.value = String(value)
  editingCategoryName.value = cat.name
}

const cancelEditCategory = () => {
  editingCategoryId.value = ''
  editingCategoryName.value = ''
}

const saveEditCategory = async () => {
  const name = editingCategoryName.value.trim()
  if (!name || !editingCategoryId.value) return
  isSavingCategoryEdit.value = true
  try {
    await updateProductCategory(editingCategoryId.value, name)
    if (queryClient) {
      await queryClient.invalidateQueries({ queryKey: productosKeys.categories(businessId.value, branchId.value) })
    }
    showSuccess('Categoría actualizada')
    cancelEditCategory()
  } catch (err) {
    console.error('Error updating category:', err)
    showError('No se pudo actualizar la categoría')
  } finally {
    isSavingCategoryEdit.value = false
  }
}

const handleDeleteCategory = async (value: string | number) => {
  const cat = (categoriesData.value ?? []).find(c => c.id === value)
  if (!cat) return
  const confirmed = await confirmAction(`¿Eliminar la categoría "${cat.name}"? Los productos que la usan quedarán sin categoría.`)
  if (!confirmed) return
  try {
    await deleteProductCategory(String(value))
    if (formData.value.categoryId === value) {
      formData.value.categoryId = ''
    }
    if (queryClient) {
      await queryClient.invalidateQueries({ queryKey: productosKeys.categories(businessId.value, branchId.value) })
    }
    showSuccess('Categoría eliminada')
  } catch (err) {
    console.error('Error deleting category:', err)
    showError('No se pudo eliminar la categoría')
  }
}

const statusOptions = [
  { value: 'Activo', label: 'Activo' },
  { value: 'Inactivo', label: 'Inactivo' },
]

const defaultFormData: ProductoFormData = {
  name: '',
  description: '',
  categoryId: '',
  sku: '',
  barcode: '',
  unit: 'unidad',
  unitCost: 0,
  unitPrice: 0,
  unitPrice2: null,
  reorderPoint: 0,
  active: 'Activo',
  isSellable: false,
  taxExempt: false,
  initialStock: 0,
}

const formData = ref<ProductoFormData>({ ...defaultFormData })
const taxExemptModel = computed({
  get: () => Boolean(formData.value.taxExempt),
  set: (v: boolean) => { formData.value.taxExempt = v },
})
const { errors, isValid, validate, clearErrors, handleBlur } = useFormValidation(productoFormSchema as any, formData) as any as ReturnType<typeof useFormValidation>

const isFormValid = computed(() => isValid.value && formData.value.name.trim().length >= 2 && formData.value.unit.trim().length > 0)

let isInternalUpdate = false

watch(
  [isOpen, () => modalData.value?.producto],
  ([open, producto]) => {
    if (!open) return
    isInternalUpdate = true
    if (producto) {
      formData.value = {
        name: producto.name || '',
        description: producto.description || '',
        categoryId: producto.categoryId || '',
        sku: producto.sku || '',
        barcode: producto.barcode || '',
        unit: producto.unit || 'unidad',
        unitCost: producto.unitCost || 0,
        unitPrice: producto.unitPrice || 0,
        unitPrice2: producto.unitPrice2 || null,
        reorderPoint: producto.reorderPoint || 0,
        active: producto.status,
        isSellable: producto.isSellable ?? true,
        taxExempt: Boolean(producto.taxExempt ?? false),
        initialStock: 0,
      }
    } else {
      const ctx = modalData.value?.context
      const defaultSellable = ctx?.defaultSellable ?? false
      formData.value = { ...defaultFormData, isSellable: defaultSellable, taxExempt: false }
    }
    clearErrors()
    setTimeout(() => { isInternalUpdate = false }, 50)
  },
  { immediate: true }
)

watch(
  () => formData.value.unitCost,
  (newCost) => {
    if (isInternalUpdate) return
    if (isTienda.value && newCost >= 0) {
      const markup1 = businessStore.business?.product_price1_markup ?? 50
      const markup2 = businessStore.business?.product_price2_markup ?? 70
      formData.value.unitPrice = Number((newCost * (1 + markup1 / 100)).toFixed(2))
      formData.value.unitPrice2 = Number((newCost * (1 + markup2 / 100)).toFixed(2))
    }
  }
)

watch(
  () => formData.value.categoryId,
  (cat) => {
    if (cat === '__new__') {
      showingCustomCategory.value = true
      formData.value.categoryId = ''
    }
  }
)

const handleSubmit = async () => {
  if (props.isSaving) {
    console.warn('[ProductoFormModal] handleSubmit bloqueado: isSaving=true')
    return
  }

  if (!validate()) return

  let categoryId = formData.value.categoryId
  if (showingCustomCategory.value && newCategoryName.value.trim()) {
    try {
      const newCat = await createProductCategory(businessId.value!, newCategoryName.value.trim(), branchId.value)
      categoryId = newCat.id
      if (queryClient) {
        queryClient.invalidateQueries({ queryKey: productosKeys.categories(businessId.value, branchId.value) }).catch(() => {})
      }
    } catch (err) {
      console.error('Error creating category:', err)
      showError('No se pudo crear la categoria. El producto se guardara sin categoria asignada.')
    }
  }

  const productoData: ProductoFormData & { id?: string } = {
    ...formData.value,
    categoryId,
  }

  if (modalData.value?.producto?.id) {
    productoData.id = modalData.value.producto.id
  }

  emit('save', productoData)
}

const open = (producto?: Producto, opts?: { defaultSellable?: boolean }) => {
  useModal(MODAL_ID).open({ producto, context: opts })
}

defineExpose({
  open,
  close,
  isOpen,
})
</script>
