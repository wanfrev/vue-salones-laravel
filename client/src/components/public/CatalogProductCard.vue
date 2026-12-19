<template>
  <article
    class="group flex flex-col overflow-hidden rounded-2xl border border-[var(--sf-border)] bg-[var(--sf-surface)] transition-all duration-200 hover:shadow-md"
    :class="!product.in_stock ? 'opacity-70' : ''"
  >
    <button
      type="button"
      class="relative aspect-square w-full overflow-hidden bg-[var(--sf-surface-muted)] text-left focus:outline-none"
      @click="$emit('select', product)"
    >
      <img
        v-if="resolvedImage"
        :src="resolvedImage"
        :alt="product.name"
        loading="lazy"
        class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.03]"
      />
      <div v-else class="flex h-full w-full flex-col items-center justify-center gap-1.5 text-[var(--sf-text-muted)] opacity-45">
        <svg class="h-10 w-10" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" />
        </svg>
      </div>

      <span
        v-if="!product.in_stock"
        class="absolute left-2.5 top-2.5 rounded-full bg-zinc-900/85 px-2.5 py-0.5 text-[11px] font-semibold text-white backdrop-blur-xs"
      >
        Agotado
      </span>
      <span
        v-else-if="product.available_qty !== null"
        class="absolute left-2.5 top-2.5 rounded-full border border-[var(--sf-border)] bg-[var(--sf-surface)]/90 px-2 py-0.5 text-[11px] font-medium text-[var(--sf-text-secondary)] backdrop-blur-xs"
      >
        {{ product.available_qty }} disp.
      </span>

      <span
        v-if="inCartQty > 0"
        class="absolute right-2.5 top-2.5 flex h-6 min-w-6 items-center justify-center rounded-full px-1.5 text-xs font-bold shadow-sm"
        :style="{ backgroundColor: brandColor, color: brandContrast }"
      >
        {{ inCartQty }}
      </span>
    </button>

    <div class="flex flex-1 flex-col p-3.5">
      <button
        type="button"
        class="text-left focus:outline-none"
        @click="$emit('select', product)"
      >
        <h3 class="line-clamp-2 text-sm font-semibold leading-snug text-[var(--sf-text)]">{{ product.name }}</h3>
        <p v-if="product.description" class="mt-1 line-clamp-2 text-xs leading-relaxed text-[var(--sf-text-muted)]">
          {{ product.description }}
        </p>
      </button>

      <div class="mt-auto flex items-end justify-between gap-2 pt-3">
        <div class="min-w-0">
          <p v-if="hasVariants && minPrice !== maxPrice" class="text-[10px] text-[var(--sf-text-muted)]">Desde</p>
          <p class="text-base font-bold tabular-nums text-[var(--sf-text)]">${{ displayPrice.toFixed(2) }}</p>
          <p v-if="showVes && vesRate > 0" class="text-[11px] tabular-nums text-[var(--sf-text-muted)]">
            {{ formatVes(displayPrice * vesRate) }} Bs
          </p>
        </div>

        <button
          v-if="product.in_stock"
          type="button"
          class="shrink-0 rounded-xl px-3 py-2 text-xs font-semibold transition-all active:scale-95"
          :style="{ backgroundColor: brandColor, color: brandContrast }"
          @click="hasVariants ? $emit('select', product) : $emit('quickAdd', product)"
        >
          {{ hasVariants ? 'Opciones' : '+ Agregar' }}
        </button>
      </div>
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

const minPrice = computed(() => {
  if (!hasVariants.value) return props.product.unit_price
  return Math.min(...props.product.variants.map(v => v.unit_price))
})
const maxPrice = computed(() => {
  if (!hasVariants.value) return props.product.unit_price
  return Math.max(...props.product.variants.map(v => v.unit_price))
})
const displayPrice = computed(() => minPrice.value)

const formatVes = (val: number) =>
  val.toLocaleString('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
</script>
