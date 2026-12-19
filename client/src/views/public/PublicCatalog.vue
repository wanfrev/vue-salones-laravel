<template>
  <div class="min-h-dvh bg-bg text-text transition-theme pb-24" :style="cssVars">
    <!-- Sticky Header -->
    <header class="sticky top-0 z-30 border-b border-border bg-surface/95 backdrop-blur-md">
      <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-3">
        <div class="min-w-0 flex-1">
          <h1 class="truncate text-base font-bold tracking-tight text-text sm:text-lg">
            {{ catalog?.business.name ?? 'Catálogo' }}
          </h1>
          <p v-if="catalog?.business.catalog_config.welcome_message" class="truncate text-xs text-text-muted">
            {{ catalog.business.catalog_config.welcome_message }}
          </p>
          <p v-else-if="catalog?.business.address" class="truncate text-xs text-text-muted">
            {{ catalog.business.address }}
          </p>
        </div>

        <div class="flex shrink-0 items-center gap-2">
          <button
            type="button"
            class="flex h-9 w-9 items-center justify-center rounded-full border border-border text-text-muted transition-colors hover:bg-bg-secondary hover:text-text"
            :aria-label="themeStore.isDark ? 'Modo claro' : 'Modo oscuro'"
            @click="toggleTheme"
          >
            <svg v-if="!themeStore.isDark" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
              <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.72 9.72 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z" />
            </svg>
            <svg v-else class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
            </svg>
          </button>

          <button
            v-if="catalog"
            type="button"
            class="relative inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-semibold text-white shadow-xs transition-all active:scale-95"
            :style="{ backgroundColor: primaryColor }"
            @click="cartOpen = true"
          >
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 100 4 2 2 0 000-4z" />
            </svg>
            <span class="hidden sm:inline">Carrito</span>
            <span class="rounded-full bg-white/20 px-1.5 py-0.5 text-[11px] font-bold tabular-nums">
              {{ totals.itemCount }}
            </span>
          </button>
        </div>
      </div>
    </header>

    <!-- Loading / Error -->
    <main class="mx-auto max-w-6xl px-4 py-6">
      <div v-if="loading" class="grid grid-cols-2 gap-3.5 sm:grid-cols-3 lg:grid-cols-4">
        <div v-for="n in 8" :key="n" class="h-64 animate-pulse rounded-2xl border border-border bg-surface" />
      </div>

      <div v-else-if="loadError" class="mx-auto max-w-md rounded-2xl border border-border bg-surface p-8 text-center">
        <p class="text-base font-semibold text-text">Catálogo no disponible</p>
        <p class="mt-1.5 text-sm text-text-muted">{{ loadError }}</p>
      </div>

      <template v-else-if="catalog">
        <!-- Sucursal + Buscador + Categorías -->
        <div class="mb-5 space-y-3">
          <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
            <div class="relative flex-1">
              <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
              </svg>
              <input
                v-model="search"
                type="search"
                placeholder="Buscar productos..."
                class="w-full rounded-xl border border-border bg-surface py-2.5 pl-10 pr-4 text-sm text-text outline-none transition-theme placeholder:text-text-muted focus:border-primary"
              />
            </div>

            <select
              v-if="catalog.branches.length > 1"
              v-model="selectedBranchId"
              class="rounded-xl border border-border bg-surface px-3.5 py-2.5 text-sm font-medium text-text outline-none focus:border-primary"
              @change="onBranchChange"
            >
              <option v-for="b in catalog.branches" :key="b.id" :value="b.id">{{ b.name }}</option>
            </select>
          </div>

          <div v-if="catalog.categories.length > 0" class="flex gap-2 overflow-x-auto pb-1 scroll-thin">
            <button
              type="button"
              class="shrink-0 rounded-full border px-3.5 py-1.5 text-xs font-semibold transition-all"
              :class="activeCategoryId === '' ? 'border-transparent text-white' : 'border-border bg-surface text-text-secondary hover:text-text'"
              :style="activeCategoryId === '' ? { backgroundColor: primaryColor } : {}"
              @click="activeCategoryId = ''"
            >
              Todos
            </button>
            <button
              v-for="cat in catalog.categories"
              :key="cat.id"
              type="button"
              class="shrink-0 rounded-full border px-3.5 py-1.5 text-xs font-semibold transition-all"
              :class="activeCategoryId === cat.id ? 'border-transparent text-white' : 'border-border bg-surface text-text-secondary hover:text-text'"
              :style="activeCategoryId === cat.id ? { backgroundColor: primaryColor } : {}"
              @click="activeCategoryId = cat.id"
            >
              {{ cat.name }}
            </button>
          </div>
        </div>

        <!-- Productos -->
        <div v-if="filteredProducts.length === 0" class="rounded-2xl border border-border bg-surface p-10 text-center">
          <p class="text-sm font-semibold text-text">No encontramos productos</p>
          <p class="mt-1 text-xs text-text-muted">Prueba con otro término de búsqueda o categoría.</p>
        </div>

        <div v-else class="grid grid-cols-2 gap-3.5 sm:grid-cols-3 lg:grid-cols-4">
          <CatalogProductCard
            v-for="product in filteredProducts"
            :key="product.id"
            :product="product"
            :in-cart-qty="cartQtyByProduct.get(product.id) ?? 0"
            :ves-rate="vesRate"
            :show-ves="showVes"
            :primary-color="primaryColor"
            @select="selectedProduct = $event"
            @quick-add="handleQuickAdd"
          />
        </div>
      </template>
    </main>

    <!-- Barra flotante de carrito (móvil y escritorio cuando hay items) -->
    <div
      v-if="catalog && totals.itemCount > 0 && !cartOpen"
      class="fixed inset-x-0 bottom-4 z-30 mx-auto max-w-md px-4"
    >
      <button
        type="button"
        class="flex w-full items-center justify-between rounded-2xl px-4 py-3.5 text-sm font-semibold text-white shadow-xl transition-transform active:scale-[0.98]"
        :style="{ backgroundColor: primaryColor }"
        @click="cartOpen = true"
      >
        <span class="flex items-center gap-2">
          <span class="flex h-6 min-w-6 items-center justify-center rounded-full bg-white/20 px-1.5 text-xs font-bold tabular-nums">
            {{ totals.itemCount }}
          </span>
          <span>Ver carrito</span>
        </span>
        <span class="tabular-nums font-bold">${{ totals.total.toFixed(2) }}</span>
      </button>
    </div>

    <CatalogProductModal
      :product="selectedProduct"
      :ves-rate="vesRate"
      :show-ves="showVes"
      :primary-color="primaryColor"
      @close="selectedProduct = null"
      @add="handleModalAdd"
    />

    <CatalogCartDrawer
      v-if="catalog"
      :is-open="cartOpen"
      :slug="slug"
      :business-name="catalog.business.name"
      :store-phone="catalog.business.phone"
      :branch-id="selectedBranchId || catalog.active_branch_id"
      :items="cart"
      :totals="totals"
      :ves-rate="vesRate"
      :show-ves="showVes"
      :allow-pickup="catalog.business.catalog_config.allow_pickup ?? true"
      :allow-delivery="catalog.business.catalog_config.allow_delivery ?? true"
      :primary-color="primaryColor"
      @close="cartOpen = false"
      @set-qty="handleSetQty"
      @order-created="handleOrderCreated"
    />
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { useThemeStore } from '../../store/theme'
import {
  calculateCatalogTotals,
  loadStoredCart,
  saveStoredCart,
  setCartItemQuantity,
  upsertCartItem,
  type PublicCartItem,
} from '../../business/catalogCart'
import {
  fetchPublicCatalog,
  type PublicCatalogProduct,
  type PublicCatalogResponse,
  type PublicCatalogVariant,
} from '../../services/catalogService'
import CatalogProductCard from '../../components/public/CatalogProductCard.vue'
import CatalogProductModal from '../../components/public/CatalogProductModal.vue'
import CatalogCartDrawer from '../../components/public/CatalogCartDrawer.vue'

const route = useRoute()
const themeStore = useThemeStore()

const slug = computed(() => String(route.params.slug || ''))
const loading = ref(true)
const loadError = ref<string | null>(null)
const catalog = ref<PublicCatalogResponse | null>(null)
const selectedBranchId = ref<string>((route.query.sucursal as string) || '')
const search = ref('')
const activeCategoryId = ref('')
const selectedProduct = ref<PublicCatalogProduct | null>(null)
const cartOpen = ref(false)
const cart = ref<PublicCartItem[]>([])

const primaryColor = computed(() => catalog.value?.business.theme_config?.primaryColor || '#869C84')
const cssVars = computed(() => ({ '--color-primary': primaryColor.value }))
const vesRate = computed(() => Number(catalog.value?.business.ves_exchange_rate ?? 0))
const showVes = computed(() => Boolean(catalog.value?.business.catalog_config.show_ves_prices ?? true))

const totals = computed(() =>
  calculateCatalogTotals(
    cart.value,
    Boolean(catalog.value?.business.tax_enabled),
    Number(catalog.value?.business.tax_rate ?? 0),
  ),
)

const cartQtyByProduct = computed(() => {
  const map = new Map<string, number>()
  for (const item of cart.value) {
    map.set(item.productId, (map.get(item.productId) ?? 0) + item.quantity)
  }
  return map
})

const filteredProducts = computed(() => {
  const list = catalog.value?.products ?? []
  const q = search.value.trim().toLowerCase()
  return list.filter(p => {
    if (activeCategoryId.value && p.category_id !== activeCategoryId.value) return false
    if (q && !p.name.toLowerCase().includes(q) && !(p.description || '').toLowerCase().includes(q)) return false
    return true
  })
})

const loadCatalog = async () => {
  if (!slug.value) return
  loading.value = true
  loadError.value = null
  try {
    const res = await fetchPublicCatalog(slug.value, selectedBranchId.value || null)
    catalog.value = res
    if (res.active_branch_id) selectedBranchId.value = res.active_branch_id
  } catch (err: any) {
    loadError.value = err?.message ?? 'No se pudo cargar este catálogo.'
    catalog.value = null
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  cart.value = loadStoredCart(slug.value)
  loadCatalog()
})

watch(cart, (items) => {
  saveStoredCart(slug.value, items)
}, { deep: true })

const onBranchChange = () => {
  cart.value = []
  activeCategoryId.value = ''
  loadCatalog()
}

const toggleTheme = () => {
  themeStore.setMode(themeStore.isDark ? 'light' : 'dark')
}

const handleQuickAdd = (product: PublicCatalogProduct) => {
  if (!product.in_stock || product.max_qty <= 0) return
  cart.value = upsertCartItem(cart.value, {
    productId: product.id,
    variantId: null,
    name: product.name,
    variantName: null,
    unitPrice: product.unit_price,
    maxQty: product.max_qty,
    taxExempt: product.tax_exempt,
    imageUrl: product.image_url,
  }, 1)
}

const handleModalAdd = (payload: { product: PublicCatalogProduct; variant: PublicCatalogVariant | null; quantity: number }) => {
  const { product, variant, quantity } = payload
  cart.value = upsertCartItem(cart.value, {
    productId: product.id,
    variantId: variant?.id ?? null,
    name: product.name,
    variantName: variant?.name ?? null,
    unitPrice: variant ? variant.unit_price : product.unit_price,
    maxQty: variant ? variant.max_qty : product.max_qty,
    taxExempt: product.tax_exempt,
    imageUrl: product.image_url,
  }, quantity)
}

const handleSetQty = (productId: string, variantId: string | null, qty: number) => {
  cart.value = setCartItemQuantity(cart.value, productId, variantId, qty)
}

const handleOrderCreated = () => {
  cart.value = []
}
</script>
