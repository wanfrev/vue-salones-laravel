<template>
  <div class="flex flex-col h-full bg-surface border border-border rounded-lg overflow-hidden">
    <div v-if="showSearch" class="flex items-center gap-3 border-b border-border p-2.5 sm:p-3">
      <div class="relative min-w-0 flex-1">
        <input
          ref="searchInputRef"
          v-model="search"
          type="text"
          placeholder="Buscar por nombre, SKU o código de barras..."
          class="w-full rounded-md border border-border bg-surface pl-9 pr-8 py-2 text-sm text-text outline-none transition-theme placeholder:text-text-muted focus:border-primary focus:ring-2 focus:ring-primary/15"
          @keydown.enter.prevent="onSearchEnter"
        />
        <div class="absolute left-2.5 top-1/2 -translate-y-1/2 text-text-muted">
          <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
        </div>
        <button
          v-if="search"
          type="button"
          @click="search = ''"
          class="absolute right-2.5 top-1/2 -translate-y-1/2 text-text-muted hover:text-text"
        >
          <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
        </button>
      </div>
      <span class="hidden shrink-0 text-xs font-medium text-text-muted xl:inline tabular-nums">
        {{ filteredProducts.length }} producto{{ filteredProducts.length === 1 ? '' : 's' }}
      </span>
    </div>

    <div class="flex items-center gap-1.5 overflow-x-auto border-b border-border bg-bg-secondary px-3 py-1.5 no-scrollbar touch-pan-x sm:px-4">
      <span class="hidden shrink-0 pr-1 text-[10px] font-semibold uppercase tracking-wider text-text-muted md:inline">Categorías</span>
      <button
        @click="selectedCategory = 'all'"
        class="shrink-0 rounded-md px-3 py-1.5 text-xs font-semibold transition-colors"
        :class="selectedCategory === 'all' ? 'border border-primary/35 bg-[var(--color-nav-active)] text-[var(--color-nav-active-text)]' : 'bg-surface border border-border text-text-secondary hover:text-text hover:border-primary/50'"
      >
        Todos
      </button>
      <button
        v-for="cat in categories"
        :key="cat"
        @click="selectedCategory = cat"
        class="shrink-0 rounded-md px-3 py-1.5 text-xs font-semibold transition-colors"
        :class="selectedCategory === cat ? 'border border-primary/35 bg-[var(--color-nav-active)] text-[var(--color-nav-active-text)]' : 'bg-surface border border-border text-text-secondary hover:text-text hover:border-primary/50'"
      >
        {{ cat }}
      </button>
    </div>

    <div class="flex-1 overflow-y-auto bg-bg-secondary/20 p-3 sm:p-4" @scroll.passive="onGridScroll">
      <div
        v-if="isLoading && products.length === 0"
        class="grid gap-3 sm:gap-4"
        style="grid-template-columns: repeat(auto-fill, minmax(168px, 1fr))"
        aria-busy="true"
      >
        <div
          v-for="n in 8"
          :key="n"
          class="flex min-h-[148px] flex-col justify-between rounded-lg border border-border bg-surface p-3 sm:min-h-[160px] sm:p-4"
        >
          <div class="space-y-2">
            <div class="h-3 w-16 animate-pulse rounded bg-bg-secondary" />
            <div class="h-4 w-3/4 animate-pulse rounded bg-bg-secondary" />
            <div class="h-3 w-1/2 animate-pulse rounded bg-bg-secondary" />
          </div>
          <div class="h-10 w-full animate-pulse rounded-md bg-bg-secondary" />
        </div>
      </div>

      <div v-else-if="filteredProducts.length === 0" class="flex flex-col items-center justify-center py-12 text-text-muted">
        <svg class="h-12 w-12 mb-3 opacity-20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
          <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
        </svg>
        <p class="text-sm font-medium">{{ search ? 'Sin resultados para tu búsqueda' : 'No hay productos en esta categoría' }}</p>
      </div>

      <div v-else class="space-y-4">
        <div class="grid gap-3 sm:gap-4" style="grid-template-columns: repeat(auto-fill, minmax(168px, 1fr))">
          <div
            v-for="product in visibleProducts"
            :key="product.id"
            v-memo="[product.id, product.available_qty, cartQty(product.id), exchangeRate]"
            @click="onProductClick(product)"
            role="button"
            tabindex="0"
            class="group relative flex h-full min-h-[148px] flex-col items-start rounded-lg border bg-surface p-3 text-left transition-colors sm:min-h-[160px] sm:p-4"
            :class="[
              Number(product.available_qty ?? 0) > 0
                ? 'border-border hover:border-primary/60 hover:bg-bg-secondary/20 cursor-pointer'
                : 'border-border/50 opacity-60 cursor-not-allowed bg-bg-secondary pointer-events-none'
            ]"
          >
            <!-- In-cart quantity badge: live feedback that this product is already on the ticket -->
            <div
              v-if="cartQty(product.id) > 0"
              class="absolute -top-2 -right-2 flex h-6 min-w-[24px] items-center justify-center rounded-md bg-primary px-1.5 text-text-inverse text-xs font-bold ring-2 ring-surface z-10 tabular-nums"
            >
              {{ cartQty(product.id) }}
            </div>

            <!-- Out-of-stock ribbon -->
            <div v-if="Number(product.available_qty ?? 0) <= 0" class="absolute top-2 right-2 rounded-md bg-danger/10 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider text-danger">
              Agotado
            </div>

            <div class="mb-2 w-full">
              <span v-if="product.category?.name" class="inline-block px-1.5 py-0.5 rounded text-[9px] font-bold uppercase tracking-wider bg-bg-secondary text-text-muted mb-1.5 border border-border">
                {{ product.category.name }}
              </span>
              <h4 class="text-sm sm:text-[15px] font-bold text-text line-clamp-2 leading-tight group-hover:text-primary transition-colors">
                {{ product.name }}
              </h4>
              <p v-if="product.sku || product.barcode" class="mt-0.5 text-[10px] font-mono text-text-muted/70 truncate">
                {{ product.sku || product.barcode }}
              </p>
            </div>

            <div class="mt-auto w-full space-y-2">
              <p class="text-[11px] font-medium text-text-muted">
                Stock: <span :class="Number(product.available_qty ?? 0) > 5 ? 'text-success' : 'text-warning'">{{ Number(product.available_qty ?? 0) }}</span>
              </p>

              <div class="flex flex-col gap-1.5 w-full">
                <div
                  v-if="!isRetailOnly || !product.unit_price_2"
                  class="w-full flex flex-col gap-0.5 bg-primary/5 border border-primary/20 rounded-md px-3 py-2 text-primary"
                >
                  <span class="text-[9px] font-bold uppercase text-primary/60">Precio</span>
                  <span class="text-sm sm:text-base font-bold leading-tight">{{ formatUSD(product.unit_price) }}</span>
                  <span class="text-[10px] text-primary/60 leading-tight">{{ formatVES(product.unit_price) }}</span>
                </div>

                <template v-else>
                  <div class="grid grid-cols-2 gap-1.5">
                    <div
                      class="flex flex-col items-center justify-center gap-0.5 bg-primary/5 hover:bg-primary/10 border border-primary/20 rounded-md py-2 px-1 transition-colors min-w-0"
                    >
                      <span class="text-[9px] font-bold text-primary/70 uppercase">P1</span>
                      <span class="text-xs sm:text-sm font-bold text-primary leading-tight truncate max-w-full">{{ formatUSD(product.unit_price) }}</span>
                      <span class="text-[9px] text-primary/50 leading-tight truncate max-w-full">{{ formatVES(product.unit_price) }}</span>
                    </div>
                    <button
                      @click.stop="onProductClick(product, 2)"
                      :disabled="Number(product.available_qty ?? 0) <= 0"
                      class="flex flex-col items-center justify-center gap-0.5 bg-surface hover:bg-bg-secondary border border-border rounded-md py-2 px-1 transition-colors disabled:opacity-50 min-w-0"
                    >
                      <span class="text-[9px] font-bold text-text-muted uppercase">P2</span>
                      <span class="text-xs sm:text-sm font-bold text-text leading-tight truncate max-w-full">{{ formatUSD(product.unit_price_2) }}</span>
                      <span class="text-[9px] text-text-muted/70 leading-tight truncate max-w-full">{{ formatVES(product.unit_price_2) }}</span>
                    </button>
                  </div>
                </template>
              </div>
            </div>
          </div>
        </div>

        <div v-if="remainingCount > 0" class="flex justify-center pt-1">
          <button
            type="button"
            class="rounded-md border border-border bg-surface px-4 py-2 text-xs font-semibold text-text-secondary transition-colors hover:bg-bg-secondary hover:text-text"
            @click="loadMoreProducts"
          >
            Mostrar más ({{ remainingCount }} restantes)
          </button>
        </div>
      </div>
    </div>

    <!-- Variant picker: shown when the clicked product has active variants -->
    <div v-if="variantPickerProduct" class="fixed inset-0 z-[70] flex items-end justify-center bg-black/50 backdrop-blur-sm sm:items-center sm:p-4" @click.self="variantPickerProduct = null">
      <div class="flex max-h-[70vh] w-full flex-col rounded-t-2xl bg-surface shadow-2xl sm:max-w-sm sm:rounded-2xl">
        <div class="flex shrink-0 items-center justify-between border-b border-border px-4 py-3">
          <h3 class="text-sm font-bold text-text">{{ variantPickerProduct.name }}</h3>
          <button @click="variantPickerProduct = null" class="rounded-lg p-1.5 text-text-muted hover:bg-bg-secondary hover:text-text">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
          </button>
        </div>
        <div class="min-h-0 flex-1 overflow-y-auto p-2">
          <button
            v-for="variant in variantPickerProduct.variants"
            :key="variant.id"
            type="button"
            :disabled="Number(variant.available_qty ?? 0) <= 0"
            class="flex w-full items-center justify-between gap-2 rounded-xl px-3 py-2.5 text-left transition-colors hover:bg-bg-secondary disabled:cursor-not-allowed disabled:opacity-40"
            @click="selectVariant(variantPickerProduct, variant)"
          >
            <span class="text-sm font-medium text-text">{{ variant.name }}</span>
            <span class="flex items-center gap-2 text-xs">
              <span :class="Number(variant.available_qty ?? 0) > 5 ? 'text-success' : 'text-warning'">Stock: {{ Number(variant.available_qty ?? 0) }}</span>
              <span class="font-semibold text-primary">{{ formatUSD(variant.unit_price) }}</span>
            </span>
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, watch, onBeforeUnmount } from 'vue'
import { useCurrency } from '../../composables/common/useCurrency'
import { buildRetailProductIndex, filterRetailProducts } from '../../business/retailProductIndex'

const props = withDefaults(defineProps<{
  products: any[]
  isRetailOnly?: boolean
  /** productId -> quantity currently in the cart, for the live "already added" badge. */
  cartQuantities?: Record<string, number>
  showSearch?: boolean
  isLoading?: boolean
}>(), {
  showSearch: true,
  isLoading: false,
})

const emit = defineEmits<{
  'add-product': [product: any]
}>()

const { formatUSD, formatVES, exchangeRate } = useCurrency()

const PAGE_SIZE = 60
const selectedCategory = ref('all')
const search = ref('')
const debouncedSearch = ref('')
const visibleCount = ref(PAGE_SIZE)
const searchInputRef = ref<HTMLInputElement | null>(null)
let searchTimer: ReturnType<typeof setTimeout> | null = null

watch(search, (value) => {
  if (searchTimer) clearTimeout(searchTimer)
  if (!value.trim()) {
    debouncedSearch.value = ''
    return
  }
  searchTimer = setTimeout(() => {
    debouncedSearch.value = value
  }, 120)
})

onBeforeUnmount(() => {
  if (searchTimer) clearTimeout(searchTimer)
})

const productIndex = computed(() => buildRetailProductIndex(props.products))
const categories = computed(() => productIndex.value.categories)

const filteredProducts = computed(() =>
  filterRetailProducts(productIndex.value, selectedCategory.value, debouncedSearch.value)
)

const visibleProducts = computed(() =>
  filteredProducts.value.slice(0, visibleCount.value)
)

const remainingCount = computed(() =>
  Math.max(0, filteredProducts.value.length - visibleProducts.value.length)
)

watch([debouncedSearch, selectedCategory, () => props.products], () => {
  visibleCount.value = PAGE_SIZE
})

const loadMoreProducts = () => {
  if (remainingCount.value > 0) {
    visibleCount.value += PAGE_SIZE
  }
}

const onGridScroll = (e: Event) => {
  if (remainingCount.value <= 0) return
  const el = e.target as HTMLElement | null
  if (!el) return
  if (el.scrollTop + el.clientHeight >= el.scrollHeight - 240) {
    loadMoreProducts()
  }
}

const cartQty = (productId: string): number => props.cartQuantities?.[productId] ?? 0

const variantPickerProduct = ref<any | null>(null)

const onProductClick = (product: any, priceIndex: 1 | 2 = 1) => {
  if (Number(product.available_qty ?? 0) <= 0) return
  if (Array.isArray(product.variants) && product.variants.length > 0) {
    variantPickerProduct.value = product
    return
  }
  const overridePrice = priceIndex === 2 ? product.unit_price_2 : product.unit_price
  emit('add-product', { ...product, override_price: overridePrice })
}

const selectVariant = (product: any, variant: any) => {
  if (Number(variant.available_qty ?? 0) <= 0) return
  emit('add-product', {
    ...product,
    available_qty: variant.available_qty,
    override_price: variant.unit_price,
    variant,
  })
  variantPickerProduct.value = null
}

/**
 * Scanner-gun workflow: a barcode scanner types the code then sends Enter. Uses the pre-built
 * O(1) exactCodeMap so even catalogs with thousands of products respond instantaneously.
 */
const onSearchEnter = () => {
  const q = search.value.trim().toLowerCase()
  if (!q) return

  const exact = productIndex.value.exactCodeMap.get(q)
  if (exact?.variant) {
    selectVariant(exact.product, exact.variant)
    search.value = ''
    debouncedSearch.value = ''
    return
  }

  const instantMatches = exact
    ? [exact.product]
    : filterRetailProducts(productIndex.value, selectedCategory.value, q)
  const target = exact?.product ?? (instantMatches.length === 1 ? instantMatches[0] : null)
  if (!target || Number(target.available_qty ?? 0) <= 0) return
  onProductClick(target)
  search.value = ''
  debouncedSearch.value = ''
}

defineExpose({
  focusSearch() {
    searchInputRef.value?.focus()
  },
  reset() {
    if (searchTimer) clearTimeout(searchTimer)
    search.value = ''
    debouncedSearch.value = ''
    selectedCategory.value = 'all'
    visibleCount.value = PAGE_SIZE
  },
})
</script>

<style scoped>
.no-scrollbar::-webkit-scrollbar {
  display: none;
}
.no-scrollbar {
  -ms-overflow-style: none;
  scrollbar-width: none;
}
</style>
