<template>
  <div class="space-y-2 mt-4">
    <div class="flex items-center justify-between gap-2">
      <label class="block text-xs sm:text-sm font-medium text-text">
        {{ slotIds.length > 1 ? 'Gift Cards a consumir' : 'Gift Card a consumir' }}
      </label>
      <span v-if="slotIds.length > 1" class="text-[11px] font-medium text-text-muted tabular-nums">
        {{ selectedCount }} seleccionada{{ selectedCount === 1 ? '' : 's' }}
      </span>
    </div>

    <div v-if="activeGiftCards.length === 0" class="rounded-lg border border-border bg-bg-secondary/40 px-3 py-2.5 text-xs text-text-muted">
      No hay Gift Cards activas disponibles.
    </div>

    <template v-else>
      <div v-for="(slotId, idx) in slotIds" :key="idx" class="space-y-1">
        <div class="flex items-center gap-1.5">
          <select
            :value="slotId"
            @change="emit('update:slot', idx, ($event.target as HTMLSelectElement).value)"
            class="min-w-0 flex-1 rounded-lg border border-border bg-surface px-3 py-2 text-xs sm:text-sm font-medium text-text outline-none focus:border-primary truncate"
          >
            <option value="">-- Selecciona una Gift Card --</option>
            <option
              v-for="gc in activeGiftCards"
              :key="gc.id"
              :value="gc.id"
              :disabled="isSelectedElsewhere(gc.id, idx)"
            >
              [{{ gc.code || 'SIN CÓDIGO' }}] {{ gc.recipientName || 'Cliente' }} (De: {{ gc.buyerName || 'Anónimo' }}) — Saldo: ${{ Number(gc.amount).toFixed(2) }}
            </option>
          </select>
          <button
            v-if="slotIds.length > 1"
            type="button"
            aria-label="Quitar Gift Card"
            @click="emit('remove-slot', idx)"
            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md border border-border text-text-muted transition-theme hover:border-danger/40 hover:bg-danger/10 hover:text-danger"
          >
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>
        </div>

        <p v-if="allocationFor(slotId)" class="px-1 text-[11px] tabular-nums" :class="allocationFor(slotId)!.used > 0 ? 'text-text-secondary' : 'text-text-muted'">
          <template v-if="allocationFor(slotId)!.used > 0">
            Saldo: {{ formatUSD(allocationFor(slotId)!.available) }}
            → Usa <strong class="font-semibold text-text">{{ formatUSD(allocationFor(slotId)!.used) }}</strong>
            · Queda {{ formatUSD(allocationFor(slotId)!.remainingAfter) }}
          </template>
          <template v-else>
            No requerida · el total ya está cubierto
          </template>
        </p>
      </div>

      <button
        v-if="canAddSlot"
        type="button"
        @click="emit('add-slot')"
        class="inline-flex items-center gap-1 rounded-md border border-border bg-surface px-2.5 py-1.5 text-xs font-medium text-primary transition-theme hover:bg-bg-secondary hover:text-primary-hover"
      >
        + Agregar otra Gift Card
      </button>

      <div v-if="allocationResult.allocations.length > 0" class="rounded-lg border border-primary/30 bg-primary/5 p-3 space-y-2">
        <div class="flex items-center justify-between text-xs">
          <span class="font-medium text-text-muted">
            {{ allocationResult.allocations.length > 1 ? 'Saldo disponible combinado:' : 'Saldo disponible actual:' }}
          </span>
          <span class="font-bold text-success text-sm tabular-nums">{{ formatDual(allocationResult.totalAvailable) }}</span>
        </div>

        <template v-if="allocationResult.shortfall > 0">
          <p class="text-[11px] text-warning font-medium">
            Faltan {{ formatDual(allocationResult.shortfall) }} para cubrir el total ({{ formatDual(grandTotal) }}). Se consumirá el 100% de las Gift Cards seleccionadas.
          </p>
          <button
            type="button"
            @click="emit('complete-with-mixed')"
            class="w-full rounded-md border border-primary/40 bg-surface px-3 py-1.5 text-xs font-semibold text-primary transition-theme hover:bg-primary/10"
          >
            Completar {{ formatUSD(allocationResult.shortfall) }} con pago mixto
          </button>
        </template>

        <p v-else class="text-[11px] text-success font-medium">
          Saldo suficiente con {{ allocationResult.allocations.filter(a => a.used > 0).length }} Gift Card{{ allocationResult.allocations.filter(a => a.used > 0).length === 1 ? '' : 's' }}.
          <template v-if="totalRemainingAfter > 0">
            Saldo remanente total: {{ formatDual(totalRemainingAfter) }}.
          </template>
        </p>
      </div>
    </template>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useCurrency } from '../../composables/common/useCurrency'
import { allocateGiftCards } from '../../business/giftCardAllocation'

export interface POSGiftCardOption {
  id: string
  code?: string | null
  recipientName?: string
  buyerName?: string | null
  amount: number
}

const props = defineProps<{
  selectedGiftCardIds: string[]
  activeGiftCards: POSGiftCardOption[]
  grandTotal: number
}>()

const emit = defineEmits<{
  'update:slot': [idx: number, id: string]
  'add-slot': []
  'remove-slot': [idx: number]
  'complete-with-mixed': []
}>()

const { formatDual, formatUSD } = useCurrency()

const slotIds = computed(() => (props.selectedGiftCardIds.length > 0 ? props.selectedGiftCardIds : ['']))
const selectedCount = computed(() => slotIds.value.filter(Boolean).length)

const allocationResult = computed(() =>
  allocateGiftCards(slotIds.value, props.activeGiftCards, props.grandTotal),
)

const allocationMap = computed(() => {
  const map = new Map<string, (typeof allocationResult.value.allocations)[number]>()
  for (const a of allocationResult.value.allocations) {
    map.set(a.id, a)
  }
  return map
})

const allocationFor = (id: string) => (id ? allocationMap.value.get(id) ?? null : null)

const totalRemainingAfter = computed(() =>
  Math.round(allocationResult.value.allocations.reduce((sum, a) => sum + a.remainingAfter, 0) * 100) / 100,
)

const isSelectedElsewhere = (cardId: string, currentIdx: number) =>
  slotIds.value.some((id, idx) => idx !== currentIdx && id === cardId)

const canAddSlot = computed(() => {
  if (props.activeGiftCards.length <= slotIds.value.length) return false
  const usedIds = new Set(slotIds.value.filter(Boolean))
  return props.activeGiftCards.some(gc => !usedIds.has(gc.id))
})
</script>
