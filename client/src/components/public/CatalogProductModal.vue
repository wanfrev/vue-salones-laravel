<template>
  <Teleport to="body">
    <div
      v-if="product"
      class="fixed inset-0 z-50 flex items-end justify-center bg-black/55 p-0 backdrop-blur-xs sm:items-center sm:p-4"
      @click.self="$emit('close')"
    >
      <div class="flex max-h-[90dvh] w-full max-w-lg flex-col overflow-hidden rounded-t-2xl border border-border bg-surface shadow-2xl sm:rounded-2xl">
        <!-- Imagen -->
        <div class="relative aspect-[16/10] w-full shrink-0 bg-bg-secondary/60">
          <img
            v-if="resolvedImage"
            :src="resolvedImage"
            :alt="product.name"
            class="h-full w-full object-cover"
          />
          <div v-else class="flex h-full w-full items-center justify-center text-text-muted/40">
            <svg class="h-14 w-14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" />
            </svg>
          </div>
          <button
            type="button"
            class="absolute right-3 top-3 flex h-8 w-8 items-center justify-center rounded-full bg-surface/90 text-text shadow-sm backdrop-blur-xs hover:bg-surface"
            aria-label="Cerrar"
            @click="$emit('close')"
          >
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>
        </div>

        <!-- Contenido -->
        <div class="flex-1 overflow-y-auto p-4 sm:p-5 space-y-4">
          <div>
            <h2 class="text-lg font-bold text-text">{{ product.name }}</h2>
            <p v-if="product.description" class="mt-1.5 text-sm leading-relaxed text-text-secondary">
              {{ product.description }}
            </p>
          </div>

          <div class="flex items-baseline gap-2.5">
            <span class="text-2xl font-bold tabular-nums text-text">${{ activePrice.toFixed(2) }}</span>
            <span v-if="showVes && vesRate > 0" class="text-sm tabular-nums text-text-muted">
              {{ formatVes(activePrice * vesRate) }} Bs
            </span>
            <span v-if="product.tax_exempt" class="rounded-full bg-bg-secondary px-2 py-0.5 text-[11px] font-medium text-text-muted">
              Exento
            </span>
          </div>

          <!-- Variantes -->
          <div v-if="hasVariants" class="space-y-2">
            <p class="text-xs font-semibold uppercase tracking-wider text-text-muted">Elige una opción</p>
            <div class="flex flex-wrap gap-2">
              <button
                v-for="v in product.variants"
                :key="v.id"
                type="button"
                :disabled="!v.in_stock"
                class="rounded-xl border px-3 py-2 text-xs font-medium transition-all"
                :class="[
                  selectedVariantId === v.id
                    ? 'border-transparent text-white shadow-xs'
                    : v.in_stock
                      ? 'border-border bg-bg-secondary/40 text-text hover:border-border-strong'
                      : 'border-border/50 bg-bg-secondary/20 text-text-muted line-through opacity-50 cursor-not-allowed',
                ]"
                :style="selectedVariantId === v.id ? { backgroundColor: primaryColor } : {}"
                @click="selectVariant(v)"
              >
                {{ v.name }} · ${{ v.unit_price.toFixed(2) }}
                <span v-if="v.available_qty !== null && v.in_stock" class="opacity-80">({{ v.available_qty }})</span>
              </button>
            </div>
          </div>

          <p v-if="activeAvailableLabel" class="text-xs text-text-muted">
            {{ activeAvailableLabel }}
          </p>
        </div>

        <!-- Footer agregar -->
        <div class="flex items-center gap-3 border-t border-border bg-bg-secondary/30 p-4">
          <div class="flex items-center rounded-xl border border-border bg-surface">
            <button
              type="button"
              class="px-3 py-2 text-base font-bold text-text-secondary hover:text-text disabled:opacity-40"
              :disabled="quantity <= 1"
              @click="quantity = Math.max(1, quantity - 1)"
            >
              −
            </button>
            <span class="w-8 text-center text-sm font-semibold tabular-nums text-text">{{ quantity }}</span>
            <button
              type="button"
              class="px-3 py-2 text-base font-bold text-text-secondary hover:text-text disabled:opacity-40"
              :disabled="quantity >= activeMaxQty"
              @click="quantity = Math.min(activeMaxQty, quantity + 1)"
            >
              +
            </button>
          </div>

          <button
            type="button"
            :disabled="!canAdd"
            class="flex-1 rounded-xl px-4 py-2.5 text-sm font-semibold text-white transition-all active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-40"
            :style="{ backgroundColor: primaryColor }"
            @click="handleAdd"
          >
            {{ canAdd ? `Agregar · $${(activePrice * quantity).toFixed(2)}` : 'Agotado' }}
          </button>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { resolveApiUrl } from '../../lib/api'
import type { PublicCatalogProduct, PublicCatalogVariant } from '../../services/catalogService'

const props = defineProps<{
  product: PublicCatalogProduct | null
  vesRate: number
  showVes: boolean
  primaryColor: string
}>()

const emit = defineEmits<{
  close: []
  add: [payload: { product: PublicCatalogProduct; variant: PublicCatalogVariant | null; quantity: number }]
}>()

const selectedVariantId = ref<string | null>(null)
const quantity = ref(1)

watch(() => props.product, (p) => {
  quantity.value = 1
  if (!p || p.variants.length === 0) {
    selectedVariantId.value = null
    return
  }
  const firstInStock = p.variants.find(v => v.in_stock) ?? p.variants[0]
  selectedVariantId.value = firstInStock?.id ?? null
}, { immediate: true })

const hasVariants = computed(() => (props.product?.variants.length ?? 0) > 0)
const selectedVariant = computed(() =>
  props.product?.variants.find(v => v.id === selectedVariantId.value) ?? null,
)
const resolvedImage = computed(() => resolveApiUrl(props.product?.image_url))

const activePrice = computed(() =>
  selectedVariant.value ? selectedVariant.value.unit_price : (props.product?.unit_price ?? 0),
)
const activeMaxQty = computed(() => {
  if (!props.product) return 0
  return selectedVariant.value ? selectedVariant.value.max_qty : props.product.max_qty
})
const canAdd = computed(() => {
  if (!props.product) return false
  if (hasVariants.value) return Boolean(selectedVariant.value?.in_stock && activeMaxQty.value > 0)
  return props.product.in_stock && activeMaxQty.value > 0
})

const activeAvailableLabel = computed(() => {
  if (!props.product) return ''
  const qty = selectedVariant.value ? selectedVariant.value.available_qty : props.product.available_qty
  if (qty === null) return canAdd.value ? 'Disponible' : 'Sin stock disponible'
  return qty > 0 ? `${qty} unidad(es) disponible(s)` : 'Sin stock disponible'
})

const selectVariant = (v: PublicCatalogVariant) => {
  selectedVariantId.value = v.id
  quantity.value = 1
}

const handleAdd = () => {
  if (!props.product || !canAdd.value) return
  emit('add', { product: props.product, variant: selectedVariant.value, quantity: quantity.value })
  emit('close')
}

const formatVes = (val: number) =>
  val.toLocaleString('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
</script>
