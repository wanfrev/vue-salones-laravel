<template>
  <div class="space-y-3">
    <div class="flex items-center justify-between gap-2">
      <p class="text-xs font-semibold uppercase tracking-wider text-text-muted">2. Qué se lleva a cambio</p>
      <span v-if="modelValue.length > 0" class="text-[11px] font-medium text-primary">
        {{ totalSelectedQty }} und. seleccionada(s)
      </span>
    </div>

    <!-- Atajo rápido para cambio de talla / variante del mismo producto -->
    <div v-if="quickVariantGroups.length > 0" class="space-y-2 rounded-xl border border-primary/25 bg-primary/5 p-3">
      <p class="text-[11px] font-semibold text-primary">Cambio rápido de variante / talla</p>
      <div v-for="group in quickVariantGroups" :key="group.productId" class="space-y-1.5">
        <p class="text-xs font-medium text-text">{{ group.productName }}</p>
        <div class="flex flex-wrap gap-1.5">
          <button
            v-for="v in group.variants"
            :key="v.id"
            type="button"
            :disabled="v.availableQty <= 0"
            class="rounded-lg border px-2.5 py-1 text-xs font-medium transition-colors"
            :class="v.availableQty > 0
              ? 'border-border bg-surface text-text hover:border-primary hover:bg-primary/10'
              : 'border-border/50 bg-bg-secondary/40 text-text-muted line-through opacity-60 cursor-not-allowed'"
            @click="addLine(group.rawProduct, v.rawVariant)"
          >
            {{ v.name }} · {{ formatUSD(v.unitPrice) }}
            <span class="text-[10px] text-text-muted">({{ v.availableQty }})</span>
          </button>
        </div>
      </div>
    </div>

    <!-- Buscador del catálogo -->
    <div class="relative">
      <input
        v-model="search"
        type="search"
        placeholder="Buscar producto nuevo por nombre, SKU o código de barras..."
        class="w-full rounded-lg border border-border bg-surface px-3 py-2 text-xs text-text outline-none placeholder:text-text-muted focus:border-primary"
      />
    </div>

    <div v-if="isLoading" class="py-3 text-center text-xs text-text-muted">Cargando catálogo...</div>
    <div v-else-if="searchResults.length > 0" class="max-h-44 overflow-y-auto divide-y divide-border-subtle rounded-xl border border-border bg-surface">
      <div v-for="entry in searchResults" :key="entry.key" class="flex items-center justify-between gap-2 px-3 py-2 text-xs">
        <div class="min-w-0 flex-1">
          <p class="truncate font-medium text-text">
            {{ entry.productName }}
            <span v-if="entry.variantName" class="text-text-muted">({{ entry.variantName }})</span>
          </p>
          <p class="text-[11px] text-text-muted tabular-nums">
            {{ formatUSD(entry.unitPrice) }} · Disp.: {{ entry.availableQty }}
            <span v-if="entry.sku"> · {{ entry.sku }}</span>
          </p>
        </div>
        <button
          type="button"
          :disabled="entry.availableQty <= 0"
          class="shrink-0 rounded-lg bg-primary/10 px-2.5 py-1 text-xs font-semibold text-primary transition-colors hover:bg-primary/20 disabled:opacity-40 disabled:cursor-not-allowed"
          @click="addLine(entry.rawProduct, entry.rawVariant)"
        >
          + Elegir
        </button>
      </div>
    </div>
    <p v-else-if="search.trim()" class="text-center text-xs text-text-muted py-2">
      No se encontraron productos disponibles.
    </p>

    <!-- Lista de ítems nuevos seleccionados -->
    <div v-if="modelValue.length > 0" class="space-y-2">
      <div
        v-for="(line, idx) in modelValue"
        :key="`${line.productId}:${line.variantId ?? ''}`"
        class="flex items-center justify-between gap-2 rounded-xl border border-border bg-bg-secondary/35 px-3 py-2 text-xs"
      >
        <div class="min-w-0 flex-1">
          <p class="truncate font-semibold text-text">
            {{ line.productName }}
            <span v-if="line.variantName" class="font-normal text-text-muted">({{ line.variantName }})</span>
          </p>
          <p class="text-[11px] text-text-muted tabular-nums">
            {{ formatUSD(line.unitPrice) }} c/u · Máx: {{ line.maxQuantity }}
          </p>
        </div>

        <div class="flex items-center gap-2 shrink-0">
          <div class="flex items-center rounded-lg border border-border bg-surface">
            <button type="button" class="px-2 py-0.5 font-bold text-text-secondary hover:text-text" @click="updateQty(idx, line.quantity - 1)">−</button>
            <span class="w-7 text-center font-semibold tabular-nums text-text">{{ line.quantity }}</span>
            <button
              type="button"
              class="px-2 py-0.5 font-bold text-text-secondary hover:text-text disabled:opacity-30"
              :disabled="line.quantity >= line.maxQuantity"
              @click="updateQty(idx, line.quantity + 1)"
            >+</button>
          </div>
          <span class="w-16 text-right font-semibold tabular-nums text-text">
            {{ formatUSD(line.unitPrice * line.quantity) }}
          </span>
          <button type="button" class="rounded p-1 text-text-muted hover:bg-danger/10 hover:text-danger" title="Quitar" @click="removeLine(idx)">
            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import { useAuthStore } from '../../store/auth'
import { useBusinessStore } from '../../store/business'
import { useCurrency } from '../../composables/common/useCurrency'
import { listSaleableProducts, posKeys } from '../../services/posService'
import type { ExchangeNewLine } from '../../business/exchangeCalc'

const props = defineProps<{
  modelValue: ExchangeNewLine[]
  returnedProductIds: string[]
  returnedVariantKeys: Set<string>
  enabled: boolean
}>()

const emit = defineEmits<{
  'update:modelValue': [lines: ExchangeNewLine[]]
}>()

const authStore = useAuthStore()
const businessStore = useBusinessStore()
const { formatUSD } = useCurrency()
const search = ref('')

const { data: productsData, isLoading } = useQuery({
  queryKey: computed(() => posKeys.products(authStore.businessId, businessStore.currentBranchId)),
  queryFn: () => listSaleableProducts(authStore.businessId!, businessStore.currentBranchId),
  enabled: computed(() => props.enabled && Boolean(authStore.businessId)),
  staleTime: 0,
})

const products = computed(() => productsData.value ?? [])
const totalSelectedQty = computed(() => props.modelValue.reduce((sum, l) => sum + l.quantity, 0))

const quickVariantGroups = computed(() => {
  if (props.returnedProductIds.length === 0) return []
  const idSet = new Set(props.returnedProductIds)
  return products.value
    .filter((p: any) => idSet.has(p.id) && Array.isArray(p.variants) && p.variants.length > 0)
    .map((p: any) => ({
      productId: p.id,
      productName: p.name,
      rawProduct: p,
      variants: p.variants
        .filter((v: any) => !props.returnedVariantKeys.has(`${p.id}:${v.id}`))
        .map((v: any) => ({
          id: v.id,
          name: v.name,
          unitPrice: Number(v.unit_price ?? 0),
          availableQty: Math.max(0, Math.floor(Number(v.available_qty ?? 0))),
          rawVariant: v,
        })),
    }))
    .filter((g: any) => g.variants.length > 0)
})

const searchResults = computed(() => {
  const q = search.value.trim().toLowerCase()
  const out: Array<{
    key: string
    productName: string
    variantName: string | null
    sku: string | null
    unitPrice: number
    availableQty: number
    rawProduct: any
    rawVariant: any | null
  }> = []

  const list = products.value
  for (const p of list) {
    const variants = Array.isArray(p.variants) ? p.variants : []
    if (variants.length > 0) {
      for (const v of variants) {
        const hay = `${p.name} ${v.name} ${p.sku ?? ''} ${v.sku ?? ''} ${v.barcode ?? ''}`.toLowerCase()
        if (q && !hay.includes(q)) continue
        out.push({
          key: `${p.id}:${v.id}`,
          productName: p.name,
          variantName: v.name,
          sku: v.sku || p.sku || null,
          unitPrice: Number(v.unit_price ?? p.unit_price ?? 0),
          availableQty: Math.max(0, Math.floor(Number(v.available_qty ?? 0))),
          rawProduct: p,
          rawVariant: v,
        })
      }
    } else {
      const hay = `${p.name} ${p.sku ?? ''} ${p.barcode ?? ''}`.toLowerCase()
      if (q && !hay.includes(q)) continue
      out.push({
        key: `${p.id}:`,
        productName: p.name,
        variantName: null,
        sku: p.sku || null,
        unitPrice: Number(p.unit_price ?? 0),
        availableQty: Math.max(0, Math.floor(Number(p.available_qty ?? 0))),
        rawProduct: p,
        rawVariant: null,
      })
    }
    if (!q && out.length >= 12) break
    if (out.length >= 25) break
  }

  return out
})

const addLine = (product: any, variant: any | null) => {
  const maxQty = Math.max(0, Math.floor(Number(variant ? variant.available_qty : product.available_qty ?? 0)))
  if (maxQty <= 0) return

  const variantId = variant?.id ?? null
  const unitPrice = Number((variant ? variant.unit_price : product.unit_price) ?? 0)
  const next = [...props.modelValue]
  const idx = next.findIndex(l => l.productId === product.id && l.variantId === variantId)

  if (idx >= 0) {
    const existing = next[idx]!
    next[idx] = { ...existing, maxQuantity: maxQty, quantity: Math.min(existing.quantity + 1, maxQty) }
  } else {
    next.push({
      productId: product.id,
      variantId,
      productName: product.name,
      variantName: variant?.name ?? null,
      quantity: 1,
      unitPrice,
      maxQuantity: maxQty,
      taxExempt: Boolean(product.tax_exempt ?? false),
    })
  }
  emit('update:modelValue', next)
}

const updateQty = (idx: number, qty: number) => {
  if (qty <= 0) {
    removeLine(idx)
    return
  }
  const next = [...props.modelValue]
  const item = next[idx]
  if (!item) return
  next[idx] = { ...item, quantity: Math.min(qty, item.maxQuantity) }
  emit('update:modelValue', next)
}

const removeLine = (idx: number) => {
  const next = [...props.modelValue]
  next.splice(idx, 1)
  emit('update:modelValue', next)
}
</script>
