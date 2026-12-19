<template>
  <article
    class="group flex flex-col overflow-hidden rounded-2xl border border-border bg-surface transition-all duration-200 hover:border-border-strong hover:shadow-md"
    :class="!product.in_stock ? 'opacity-70' : ''"
  >
    <button
      type="button"
      class="relative aspect-[4/3] w-full overflow-hidden bg-bg-secondary/60 text-left focus:outline-none"
      @click="$emit('select', product)"
    >
      <img
        v-if="resolvedImage"
        :src="resolvedImage"
        :alt="product.name"
        loading="lazy"
        class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.03]"
      />
      <div v-else class="flex h-full w-full flex-col items-center justify-center gap-1.5 text-text-muted/50">
        <svg class="h-9 w-9" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.3">
          <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" />
        </svg>
      </div>

      <span
        v-if="!product.in_stock"
        class="absolute left-2.5 top-2.5 rounded-full bg-zinc-900/80 px-2.5 py-0.5 text-[11px] font-semibold text-white backdrop-blur-xs"
      >
        Agotado
      </span>
      <span
        v-else-if="product.available_qty !== null"
        class="absolute left-2.5 top-2.5 rounded-full bg-surface/90 px-2 py-0.5 text-[11px] font-medium text-text-secondary backdrop-blur-xs border border-border/60"
      >
        {{ product.available_qty }} disp.
      </span>

      <span
        v-if="inCartQty > 0"
        class="absolute right-2.5 top-2.5 flex h-6 min-w-6 items-center justify-center rounded-full px-1.5 text-xs font-bold text-white shadow-sm"
        :style="{ backgroundColor: primaryColor }"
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
        <h3 class="line-clamp-2 text-sm font-semibold leading-snug text-text">{{ product.name }}</h3>
        <p v-if="product.description" class="mt-1 line-clamp-2 text-xs leading-relaxed text-text-muted">
          {{ product.description }}
        </p>
      </button>

      <div class="mt-auto pt-3 flex items-end justify-between gap-2">
        <div class="min-w-0">
          <p class="text-[11px] text-text-muted" v-if="hasVariants && minPrice !== maxPrice">Desde</p>
          <p class="text-base font-bold tabular-nums text-text">${{ displayPrice.toFixed(2) }}</p>
          <p v-if="showVes && vesRate > 0" class="text-[11px] tabular-nums text-text-muted">
            {{ formatVes(displayPrice * vesRate) }} Bs
          </p>
        </div>

        <button
          v-if="product.in_stock"
          type="button"
          class="shrink-0 rounded-xl px-3 py-2 text-xs font-semibold text-white transition-all active:scale-95"
          :style="{ backgroundColor: primaryColor }"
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
  primaryColor: string
}>()

defineEmits<{
  select: [product: PublicCatalogProduct]
  quickAdd: [product: PublicCatalogProduct]
}>()

const resolvedImage = computed(() => resolveApiUrl(props.product.image_url))
const hasVariants = computed(() => props.product.variants.length > 0)

const minPrice = computed(() => {
  if (!hasVariants.value) return props.product.unit_price
  const prices = props.product.variants.map(v => v.unit_price)
  return Math.min(...prices)
})
const maxPrice = computed(() => {
  if (!hasVariants.value) return props.product.unit_price
  const prices = props.product.variants.map(v => v.unit_price)
  return Math.max(...prices)
})
const displayPrice = computed(() => minPrice.value)

const formatVes = (val: number) =>
  val.toLocaleString('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
</script>
