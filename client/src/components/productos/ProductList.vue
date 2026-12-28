<template>
  <div v-if="products.length === 0" class="px-4 py-14 text-center">
    <NavInventoryIcon class="mx-auto h-8 w-8 text-text-muted/60" />
    <h3 class="mt-3 text-base font-medium text-text">No hay productos</h3>
    <p class="mt-1 text-sm text-text-muted">Agrega tu primer producto al inventario.</p>
  </div>

  <div v-else :style="{ '--actions-w': `${actionCount * 1.75}rem` }">
    <div :class="[gridClass, 'hidden border-b border-border-subtle bg-bg-secondary/30 px-4 py-2 lg:grid']">
      <span :class="headClass">Producto</span>
      <span :class="[headClass, 'text-right']">Costo</span>
      <span :class="[headClass, 'text-right']">Precio</span>
      <span :class="[headClass, 'text-right']">Stock</span>
      <span />
    </div>

    <ul class="divide-y divide-border-subtle">
      <li
        v-for="producto in products"
        :key="producto.id"
        v-memo="[producto.id, producto.name, producto.unitCost, producto.unitPrice, producto.unitPrice2, producto.stockTotal, producto.status, producto.showInPublicCatalog, togglingCatalogIds?.has(producto.id), exchangeRate]"
        data-testid="product-row"
        :class="[gridClass, 'relative px-4 py-3 transition-colors hover:bg-bg-secondary/40', producto.status === 'Inactivo' ? 'opacity-60' : '']"
      >
        <!-- Producto (en móvil deja sitio a la derecha para las acciones) -->
        <div class="flex min-w-0 items-center gap-2.5 pr-[calc(var(--actions-w)+0.25rem)] lg:pr-0">
          <img
            v-if="showCatalogControls && producto.imageUrl"
            :src="resolveApiUrl(producto.imageUrl) || ''"
            :alt="producto.name"
            loading="lazy"
            decoding="async"
            class="h-10 w-10 shrink-0 rounded-md border border-border object-cover bg-bg-secondary"
          />
          <div class="min-w-0 flex-1">
            <div class="flex items-center gap-2">
              <p class="truncate text-sm font-semibold text-text">{{ producto.name }}</p>
              <span v-if="producto.status === 'Inactivo'" class="shrink-0 text-[11px] font-semibold text-text-muted">· Inactivo</span>
              <span
                v-else-if="showCatalogControls && producto.showInPublicCatalog && producto.isSellable"
                class="hidden shrink-0 rounded-md bg-[var(--color-nav-active)] px-1.5 py-0.5 text-[10px] font-semibold text-[var(--color-nav-active-text)] sm:inline-block"
              >
                Catálogo
              </span>
            </div>
            <p class="truncate text-xs text-text-muted">
              <template v-if="producto.sku || producto.categoryName">
                <span v-if="producto.sku" class="font-mono">{{ producto.sku }}</span>
                <span v-if="producto.sku && producto.categoryName"> · </span>
                <span v-if="producto.categoryName">{{ producto.categoryName }}</span>
              </template>
              <template v-else>—</template>
            </p>
          </div>
        </div>

        <div class="mt-2 grid grid-cols-3 gap-3 lg:contents">
          <div class="lg:text-right">
            <p :class="labelClass">Costo</p>
            <p class="text-sm tabular-nums text-text">${{ producto.unitCost.toFixed(2) }}</p>
            <p class="whitespace-nowrap text-xs tabular-nums text-text-muted">{{ formatVESInline(producto.unitCost) }} Bs</p>
          </div>

          <div class="lg:text-right">
            <p :class="labelClass">Precio</p>
            <p class="whitespace-nowrap text-sm font-medium tabular-nums text-text">
              ${{ producto.unitPrice.toFixed(2) }}<template v-if="producto.unitPrice2"> | ${{ producto.unitPrice2.toFixed(2) }}</template>
            </p>
            <p class="whitespace-nowrap text-xs tabular-nums text-text-muted">{{ formatVESInline(producto.unitPrice) }} Bs</p>
          </div>

          <div class="lg:text-right">
            <p :class="labelClass">Stock</p>
            <div class="flex items-center gap-1 lg:justify-end">
              <span :class="['text-sm font-semibold tabular-nums', producto.stockTotal <= producto.reorderPoint ? 'text-danger' : 'text-text']">{{ producto.stockTotal }}</span>
              <span class="truncate text-xs text-text-muted">{{ producto.unit }}</span>
              <button v-if="!readonly" type="button" class="rounded p-0.5 text-text-muted transition-colors hover:bg-bg-secondary hover:text-primary" title="Ajustar stock" aria-label="Ajustar stock" @click.stop="$emit('adjust', producto)">
                <AddCircleIcon class="h-4 w-4" />
              </button>
            </div>
          </div>
        </div>

        <!-- Acciones: las mismas de siempre (+ toggle catálogo en tiendas) -->
        <div v-if="!readonly" class="absolute right-2 top-2 flex items-center lg:static lg:justify-end">
          <button
            v-if="showCatalogControls"
            type="button"
            :disabled="togglingCatalogIds?.has(producto.id)"
            :class="[
              iconButton,
              producto.showInPublicCatalog ? '!text-[var(--color-nav-active-text)] bg-[var(--color-nav-active)] hover:bg-primary/20' : '',
            ]"
            :title="producto.showInPublicCatalog ? 'Ocultar del catálogo público' : 'Mostrar en catálogo público'"
            :aria-label="producto.showInPublicCatalog ? 'Ocultar del catálogo público' : 'Mostrar en catálogo público'"
            @click.stop="$emit('toggleCatalog', producto)"
          >
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path v-if="producto.showInPublicCatalog" stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.964-7.178z M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
              <path v-else stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
            </svg>
          </button>
          <button v-if="showTransfer" type="button" :class="iconButton" title="Transferir stock a otra sucursal" aria-label="Transferir stock" @click.stop="$emit('transfer', producto)">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" /></svg>
          </button>
          <button type="button" :class="iconButton" title="Variantes (talla, color...)" aria-label="Variantes" @click.stop="$emit('variants', producto)">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
          </button>
          <button type="button" :class="iconButton" title="Editar producto" aria-label="Editar producto" @click.stop="$emit('edit', producto)">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" /></svg>
          </button>
          <button type="button" :class="[iconButton, 'hover:!text-warning']" title="Desactivar producto" aria-label="Desactivar producto" @click.stop="$emit('deactivate', producto)">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" /></svg>
          </button>
          <button type="button" :class="[iconButton, 'hover:!text-danger']" title="Eliminar permanentemente" aria-label="Eliminar permanentemente" @click.stop="$emit('delete', producto)">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
          </button>
        </div>
      </li>
    </ul>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { AddCircleIcon } from '@solar-icons/vue/linear'
import { NavInventoryIcon } from '../layout/navIcons'
import { useCurrency } from '../../composables/common/useCurrency'
import { resolveApiUrl } from '../../lib/api'

const props = defineProps<{
  products: any[]
  readonly?: boolean
  showTransfer?: boolean
  showCatalogControls?: boolean
  togglingCatalogIds?: Set<string>
}>()
defineEmits<{
  edit: [p: any]
  adjust: [p: any]
  deactivate: [p: any]
  delete: [p: any]
  variants: [p: any]
  transfer: [p: any]
  toggleCatalog: [p: any]
}>()

const { formatVESInline, exchangeRate } = useCurrency()

// Cada botón mide 1.75rem; la última columna es de ancho fijo para que las filas queden alineadas.
const actionCount = computed(() =>
  props.readonly ? 0 : 4 + (props.showTransfer ? 1 : 0) + (props.showCatalogControls ? 1 : 0)
)

const gridClass = 'lg:grid lg:grid-cols-[minmax(0,1fr)_4.5rem_6.5rem_5.5rem_var(--actions-w)] lg:items-center lg:gap-3'
const headClass = 'text-[11px] font-bold uppercase tracking-wider text-text-muted'
const labelClass = 'mb-0.5 text-[10px] font-semibold uppercase tracking-wider text-text-muted lg:hidden'
const iconButton = 'rounded-md p-1.5 text-text-muted transition-colors hover:bg-bg-secondary hover:text-primary'
</script>
