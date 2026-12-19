<template>
  <div class="min-h-dvh bg-[var(--sf-bg)] pb-24 text-[var(--sf-text)] transition-colors duration-200" :style="storefrontStyle">
    <!-- Barra superior limpia con la marca de la tienda (sin logo ni visual de Luma) -->
    <header class="sticky top-0 z-30 border-b border-[var(--sf-border)] bg-[var(--sf-surface)]/95 backdrop-blur-md">
      <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-2.5">
        <div class="flex min-w-0 items-center gap-2.5">
          <div
            class="flex h-8 w-8 shrink-0 items-center justify-center overflow-hidden rounded-lg text-xs font-bold"
            :style="!resolvedLogo ? { backgroundColor: brandColor, color: brandContrast } : { backgroundColor: '#ffffff' }"
          >
            <img v-if="resolvedLogo" :src="resolvedLogo" :alt="catalog?.business.name || 'Tienda'" class="h-full w-full object-cover" />
            <span v-else>{{ storeInitials }}</span>
          </div>
          <span class="truncate text-sm font-bold tracking-tight text-[var(--sf-text)] sm:text-base">
            {{ catalog?.business.name ?? 'Catálogo' }}
          </span>
        </div>

        <div class="flex shrink-0 items-center gap-2">
          <button
            type="button"
            class="flex h-9 w-9 items-center justify-center rounded-full border border-[var(--sf-border)] text-[var(--sf-text-muted)] transition-colors hover:bg-[var(--sf-surface-muted)] hover:text-[var(--sf-text)]"
            :aria-label="isDarkStore ? 'Modo claro' : 'Modo oscuro'"
            @click="isDarkStore = !isDarkStore"
          >
            <svg v-if="!isDarkStore" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
              <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.72 9.72 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z" />
            </svg>
            <svg v-else class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
            </svg>
          </button>

          <button
            v-if="catalog"
            type="button"
            class="inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-semibold shadow-xs transition-all active:scale-95"
            :style="{ backgroundColor: brandColor, color: brandContrast }"
            @click="cartOpen = true"
          >
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 100 4 2 2 0 000-4z" />
            </svg>
            <span class="hidden sm:inline">Carrito</span>
            <span class="rounded-full bg-black/15 px-1.5 py-0.5 text-[11px] font-bold tabular-nums">
              {{ totals.itemCount }}
            </span>
          </button>
        </div>
      </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-5">
      <div v-if="loading" class="space-y-5">
        <div class="h-48 animate-pulse rounded-3xl border border-[var(--sf-border)] bg-[var(--sf-surface)]" />
        <div class="grid grid-cols-2 gap-3.5 sm:grid-cols-3 lg:grid-cols-4">
          <div v-for="n in 8" :key="n" class="h-64 animate-pulse rounded-2xl border border-[var(--sf-border)] bg-[var(--sf-surface)]" />
        </div>
      </div>

      <div v-else-if="loadError" class="mx-auto max-w-md rounded-2xl border border-[var(--sf-border)] bg-[var(--sf-surface)] p-8 text-center">
        <p class="text-base font-semibold text-[var(--sf-text)]">Catálogo no disponible</p>
        <p class="mt-1.5 text-sm text-[var(--sf-text-muted)]">{{ loadError }}</p>
      </div>

      <template v-else-if="catalog">
        <CatalogHeroHeader
          :business-name="catalog.business.name"
          :welcome-message="catalog.business.catalog_config.welcome_message"
          :logo-url="catalog.business.logo_url"
          :banner-url="catalog.business.banner_url"
          :phone="catalog.business.phone"
          :instagram-handle="catalog.business.catalog_config.instagram_handle"
          :business-hours="catalog.business.catalog_config.business_hours"
          :address="catalog.business.address"
          :allow-pickup="catalog.business.catalog_config.allow_pickup ?? true"
          :allow-delivery="catalog.business.catalog_config.allow_delivery ?? true"
          :brand-color="brandColor"
          :brand-contrast="brandContrast"
        />

        <!-- Buscador, sucursal, categorías y selector de vista -->
        <div class="mb-5 space-y-3">
          <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
            <div class="relative flex-1">
              <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-[var(--sf-text-muted)]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
              </svg>
              <input
                v-model="search"
                type="search"
                placeholder="Buscar productos..."
                class="w-full rounded-xl border border-[var(--sf-border)] bg-[var(--sf-surface)] py-2.5 pl-10 pr-4 text-sm text-[var(--sf-text)] outline-none placeholder:text-[var(--sf-text-muted)]"
              />
            </div>

            <div class="flex items-center gap-2">
              <select
                v-if="catalog.branches.length > 1"
                v-model="selectedBranchId"
                class="flex-1 rounded-xl border border-[var(--sf-border)] bg-[var(--sf-surface)] px-3.5 py-2.5 text-sm font-medium text-[var(--sf-text)] outline-none sm:flex-none"
                @change="onBranchChange"
              >
                <option v-for="b in catalog.branches" :key="b.id" :value="b.id">{{ b.name }}</option>
              </select>

              <!-- Alternar Cuadrícula / Lista -->
              <div class="flex shrink-0 rounded-xl border border-[var(--sf-border)] bg-[var(--sf-surface)] p-0.5">
                <button
                  type="button"
                  class="rounded-lg p-2 transition-colors"
                  :style="viewMode === 'grid' ? { backgroundColor: brandColor, color: brandContrast } : {}"
                  :class="viewMode === 'grid' ? '' : 'text-[var(--sf-text-muted)] hover:text-[var(--sf-text)]'"
                  title="Vista en cuadrícula"
                  aria-label="Vista en cuadrícula"
                  @click="viewMode = 'grid'"
                >
                  <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                  </svg>
                </button>
                <button
                  type="button"
                  class="rounded-lg p-2 transition-colors"
                  :style="viewMode === 'list' ? { backgroundColor: brandColor, color: brandContrast } : {}"
                  :class="viewMode === 'list' ? '' : 'text-[var(--sf-text-muted)] hover:text-[var(--sf-text)]'"
                  title="Vista en lista compacta"
                  aria-label="Vista en lista compacta"
                  @click="viewMode = 'list'"
                >
                  <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                  </svg>
                </button>
              </div>
            </div>
          </div>

          <div v-if="catalog.categories.length > 0" class="scroll-thin flex gap-2 overflow-x-auto pb-1">
            <button
              type="button"
              class="shrink-0 rounded-full border px-3.5 py-1.5 text-xs font-semibold transition-all"
              :class="activeCategoryId === '' ? 'border-transparent' : 'border-[var(--sf-border)] bg-[var(--sf-surface)] text-[var(--sf-text-secondary)]'"
              :style="activeCategoryId === '' ? { backgroundColor: brandColor, color: brandContrast } : {}"
              @click="activeCategoryId = ''"
            >
              Todos
            </button>
            <button
              v-for="cat in catalog.categories"
              :key="cat.id"
              type="button"
              class="shrink-0 rounded-full border px-3.5 py-1.5 text-xs font-semibold transition-all"
              :class="activeCategoryId === cat.id ? 'border-transparent' : 'border-[var(--sf-border)] bg-[var(--sf-surface)] text-[var(--sf-text-secondary)]'"
              :style="activeCategoryId === cat.id ? { backgroundColor: brandColor, color: brandContrast } : {}"
              @click="activeCategoryId = cat.id"
            >
              {{ cat.name }}
            </button>
          </div>
        </div>

        <!-- Productos -->
        <div v-if="filteredProducts.length === 0" class="rounded-2xl border border-[var(--sf-border)] bg-[var(--sf-surface)] p-10 text-center">
          <p class="text-sm font-semibold text-[var(--sf-text)]">No encontramos productos</p>
          <p class="mt-1 text-xs text-[var(--sf-text-muted)]">Prueba con otro término de búsqueda o categoría.</p>
        </div>

        <div v-else-if="viewMode === 'list'" class="space-y-2.5">
          <CatalogProductRow
            v-for="product in filteredProducts"
            :key="product.id"
            :product="product"
            :in-cart-qty="cartQtyByProduct.get(product.id) ?? 0"
            :ves-rate="vesRate"
            :show-ves="showVes"
            :brand-color="brandColor"
            :brand-contrast="brandContrast"
            @select="selectedProduct = $event"
            @quick-add="handleQuickAdd"
          />
        </div>

        <div v-else class="grid grid-cols-2 gap-3.5 sm:grid-cols-3 lg:grid-cols-4">
          <CatalogProductCard
            v-for="product in filteredProducts"
            :key="product.id"
            :product="product"
            :in-cart-qty="cartQtyByProduct.get(product.id) ?? 0"
            :ves-rate="vesRate"
            :show-ves="showVes"
            :brand-color="brandColor"
            :brand-contrast="brandContrast"
            @select="selectedProduct = $event"
            @quick-add="handleQuickAdd"
          />
        </div>
      </template>
    </main>

    <!-- Barra flotante de carrito -->
    <div v-if="catalog && totals.itemCount > 0 && !cartOpen" class="fixed inset-x-0 bottom-4 z-30 mx-auto max-w-md px-4">
      <button
        type="button"
        class="flex w-full items-center justify-between rounded-2xl px-4 py-3.5 text-sm font-semibold shadow-xl transition-transform active:scale-[0.98]"
        :style="{ backgroundColor: brandColor, color: brandContrast }"
        @click="cartOpen = true"
      >
        <span class="flex items-center gap-2">
          <span class="flex h-6 min-w-6 items-center justify-center rounded-full bg-black/15 px-1.5 text-xs font-bold tabular-nums">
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
      :brand-color="brandColor"
      :brand-contrast="brandContrast"
      :theme-style="storefrontStyle"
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
      :brand-color="brandColor"
      :brand-contrast="brandContrast"
      :theme-style="storefrontStyle"
      @close="cartOpen = false"
      @set-qty="handleSetQty"
      @order-created="handleOrderCreated"
    />
  </div>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { resolveApiUrl } from '../../lib/api'
import {
  DEFAULT_BRAND_COLOR,
  contrastTextForHex,
  getStoreInitials,
  isValidHexColor,
  resolveInitialDarkMode,
  type CatalogLayoutMode,
} from '../../business/catalogBranding'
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
import CatalogHeroHeader from '../../components/public/CatalogHeroHeader.vue'
import CatalogProductCard from '../../components/public/CatalogProductCard.vue'
import CatalogProductRow from '../../components/public/CatalogProductRow.vue'
import CatalogProductModal from '../../components/public/CatalogProductModal.vue'
import CatalogCartDrawer from '../../components/public/CatalogCartDrawer.vue'

const route = useRoute()
const previousTitle = typeof document !== 'undefined' ? document.title : ''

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
const isDarkStore = ref(false)
const viewMode = ref<CatalogLayoutMode>('grid')

const brandColor = computed(() => {
  const cfgColor = catalog.value?.business.catalog_config.brand_color
  if (isValidHexColor(cfgColor)) return cfgColor
  const legacy = catalog.value?.business.theme_config?.primaryColor || catalog.value?.business.theme_config?.primary_color
  if (isValidHexColor(legacy)) return legacy
  return DEFAULT_BRAND_COLOR
})
const brandContrast = computed(() => contrastTextForHex(brandColor.value))
const resolvedLogo = computed(() => resolveApiUrl(catalog.value?.business.logo_url))
const storeInitials = computed(() => getStoreInitials(catalog.value?.business.name))

// Paleta independiente de Luma (neutra editorial) para que cada tienda tenga su propia identidad.
const storefrontStyle = computed<Record<string, string>>(() =>
  isDarkStore.value
    ? {
        '--sf-bg': '#09090b',
        '--sf-surface': '#141417',
        '--sf-surface-muted': '#1f1f23',
        '--sf-border': '#27272a',
        '--sf-text': '#fafafa',
        '--sf-text-secondary': '#d4d4d8',
        '--sf-text-muted': '#a1a1aa',
        '--sf-brand': brandColor.value,
        '--sf-brand-contrast': brandContrast.value,
      }
    : {
        '--sf-bg': '#f7f7f5',
        '--sf-surface': '#ffffff',
        '--sf-surface-muted': '#f1f1ef',
        '--sf-border': '#e4e4e7',
        '--sf-text': '#18181b',
        '--sf-text-secondary': '#52525b',
        '--sf-text-muted': '#71717a',
        '--sf-brand': brandColor.value,
        '--sf-brand-contrast': brandContrast.value,
      },
)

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

const loadCatalog = async (applyDefaults = false) => {
  if (!slug.value) return
  loading.value = true
  loadError.value = null
  try {
    const res = await fetchPublicCatalog(slug.value, selectedBranchId.value || null)
    catalog.value = res
    if (res.active_branch_id) selectedBranchId.value = res.active_branch_id
    if (applyDefaults) {
      isDarkStore.value = resolveInitialDarkMode(res.business.catalog_config.theme_mode)
      viewMode.value = res.business.catalog_config.layout_mode === 'list' ? 'list' : 'grid'
    }
    if (typeof document !== 'undefined') {
      document.title = `${res.business.name} — Catálogo`
    }
  } catch (err: any) {
    loadError.value = err?.message ?? 'No se pudo cargar este catálogo.'
    catalog.value = null
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  cart.value = loadStoredCart(slug.value)
  loadCatalog(true)
})

onBeforeUnmount(() => {
  if (typeof document !== 'undefined' && previousTitle) {
    document.title = previousTitle
  }
})

watch(cart, (items) => {
  saveStoredCart(slug.value, items)
}, { deep: true })

const onBranchChange = () => {
  cart.value = []
  activeCategoryId.value = ''
  loadCatalog(false)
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
