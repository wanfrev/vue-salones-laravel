<template>
  <article
    class="flex items-center gap-3 rounded-2xl border border-[var(--sf-border)] bg-[var(--sf-surface)] p-3 transition-all hover:shadow-xs sm:gap-4 sm:p-3.5"
    :class="!product.in_stock ? 'opacity-65' : ''"
  >
    <button
      v-if="resolvedImage"
      type="button"
      class="relative h-16 w-16 shrink-0 overflow-hidden rounded-xl bg-[var(--sf-surface-muted)] focus:outline-none sm:h-20 sm:w-20"
      @click="$emit('select', product)"
    >
      <img :src="resolvedImage" :alt="product.name" loading="lazy" class="h-full w-full object-cover" />
      <span
        v-if="inCartQty > 0"
        class="absolute right-1 top-1 flex h-5 min-w-5 items-center justify-center rounded-full px-1 text-[10px] font-bold shadow-xs"
        :style="{ backgroundColor: brandColor, color: brandContrast }"
      >
        {{ inCartQty }}
      </span>
    </button>

    <button
      type="button"
      class="min-w-0 flex-1 text-left focus:outline-none"
      @click="$emit('select', product)"
    >
      <div class="flex flex-wrap items-center gap-1.5">
        <h3 class="truncate text-sm font-semibold text-[var(--sf-text)] sm:text-[15px]">{{ product.name }}</h3>
        <span
          v-if="!resolvedImage && inCartQty > 0"
          class="inline-flex h-5 min-w-5 items-center justify-center rounded-full px-1.5 text-[10px] font-bold"
          :style="{ backgroundColor: brandColor, color: brandContrast }"
        >
          {{ inCartQty }}
        </span>
        <span
          v-if="!product.in_stock"
          class="rounded-full bg-[var(--sf-surface-muted)] px-2 py-0.5 text-[10px] font-semibold text-[var(--sf-text-muted)]"
        >
          Agotado
        </span>
        <span
          v-else-if="product.available_qty !== null"
          class="rounded-full bg-[var(--sf-surface-muted)] px-2 py-0.5 text-[10px] font-medium text-[var(--sf-text-secondary)]"
        >
          {{ product.available_qty }} disp.
        </span>
        <span
          v-if="hasVariants"
          class="rounded-full bg-[var(--sf-surface-muted)] px-2 py-0.5 text-[10px] font-medium text-[var(--sf-text-secondary)]"
        >
          {{ product.variants.length }} opciones
        </span>
      </div>
      <p v-if="product.description" class="mt-0.5 line-clamp-1 text-xs text-[var(--sf-text-muted)]">
        {{ product.description }}
      </p>
    </button>

    <div class="flex shrink-0 items-center gap-3">
      <div class="text-right">
        <p v-if="hasVariants && minPrice !== maxPrice" class="text-[10px] text-[var(--sf-text-muted)]">Desde</p>
        <p class="text-sm font-bold tabular-nums text-[var(--sf-text)] sm:text-base">${{ minPrice.toFixed(2) }}</p>
        <p v-if="showVes && vesRate > 0" class="text-[11px] tabular-nums text-[var(--sf-text-muted)]">
          {{ formatVes(minPrice * vesRate) }} Bs
        </p>
      </div>

      <button
        v-if="product.in_stock"
        type="button"
        class="shrink-0 rounded-xl px-3 py-2 text-xs font-semibold transition-all active:scale-95"
        :style="{ backgroundColor: brandColor, color: brandContrast }"
        @click="hasVariants ? $emit('select', product) : $emit('quickAdd', product)"
      >
        {{ hasVariants ? 'Ver' : '+ Agregar' }}
      </button>
    </div>
  </article>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { resolveApiUrl } from '../../lib/api'
import type { PublicCatalogProduct } from '../../services/catalogService'

const props = defineProps<{
  product: PublicCatalogProduct
  inCartQty: number
  vesRate: number
  showVes: boolean
  brandColor: string
  brandContrast: string
}>()

defineEmits<{
  select: [product: PublicCatalogProduct]
  quickAdd: [product: PublicCatalogProduct]
}>()

const resolvedImage = computed(() => resolveApiUrl(props.product.image_url))
const hasVariants = computed(() => props.product.variants.length > 0)
const minPrice = computed(() =>
  hasVariants.value ? Math.min(...props.product.variants.map(v => v.unit_price)) : props.product.unit_price,
)
const maxPrice = computed(() =>
  hasVariants.value ? Math.max(...props.product.variants.map(v => v.unit_price)) : props.product.unit_price,
)
const formatVes = (val: number) =>
  val.toLocaleString('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
</script>
