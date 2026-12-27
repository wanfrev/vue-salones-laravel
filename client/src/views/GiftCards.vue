<template>
  <FeatureGate feature="gift_cards">
  <header class="mb-4 flex items-center justify-between gap-3">
    <div class="flex min-w-0 items-center gap-2">
      <NavGiftCardIcon class="h-4 w-4 shrink-0 text-primary" />
      <h1 class="truncate text-xl font-bold tracking-tight text-text sm:text-2xl">Gift Cards</h1>
    </div>
    <button
      @click="ctx.openNew()"
      class="flex shrink-0 items-center gap-2 rounded-md bg-primary px-3.5 py-2 text-sm font-semibold text-text-inverse transition-theme hover:bg-primary-hover"
    >
      <AddCircleIcon class="h-4 w-4" />
      <span>Nueva Gift Card</span>
    </button>
  </header>

  <section class="mb-5 overflow-hidden rounded-lg border border-border bg-surface">
    <div class="scroll-thin flex gap-1 overflow-x-auto overflow-y-hidden border-b border-border-subtle px-2 sm:px-3" role="tablist" aria-label="Gift cards">
      <button
        v-for="t in tabs"
        :key="t.value"
        type="button"
        role="tab"
        :aria-selected="activeTab === t.value"
        class="relative shrink-0 whitespace-nowrap px-3 py-2.5 text-sm font-medium transition-colors"
        :class="activeTab === t.value ? 'text-primary' : 'text-text-secondary hover:text-text'"
        @click="activeTab = t.value"
      >
        {{ t.label }} ({{ t.count }})
        <span v-if="activeTab === t.value" class="absolute inset-x-2 bottom-0 h-0.5 rounded-full bg-primary" />
      </button>
    </div>

    <div v-if="ctx.isLoading.value" class="overflow-hidden" aria-busy="true">
      <div class="-mb-px -mr-px grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3">
        <div v-for="i in 3" :key="i" class="space-y-3 border-b border-r border-border-subtle p-4">
          <div class="h-3 w-24 animate-pulse rounded bg-bg-secondary" />
          <div class="h-3 w-40 animate-pulse rounded bg-bg-secondary" />
          <div class="h-3 w-32 animate-pulse rounded bg-bg-secondary" />
          <div class="h-5 w-20 animate-pulse rounded bg-bg-secondary" />
        </div>
      </div>
    </div>

    <div v-else-if="currentGiftCards.length === 0" class="flex flex-col items-center justify-center px-4 py-14 text-center">
      <NavGiftCardIcon class="h-8 w-8 text-text-muted/60" />
      <p class="mt-3 text-base font-semibold text-text">No hay gift cards {{ activeTab === 'active' ? 'activas' : 'en el historial' }}</p>
      <p class="mt-1 text-sm text-text-muted">{{ activeTab === 'active' ? 'Registra tu primera gift card para empezar.' : 'Las gift cards consumidas o expiradas aparecerán aquí.' }}</p>
    </div>

    <!-- Cuadrícula de celdas separadas por líneas finas -->
    <div v-else class="overflow-hidden">
      <div class="-mb-px -mr-px grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3">
        <article
          v-for="gc in currentGiftCards"
          :key="gc.id"
          data-testid="giftcard-cell"
          class="flex flex-col gap-3 border-b border-r border-border-subtle p-4 transition-colors hover:bg-bg-secondary/40"
        >
          <div class="flex items-center justify-between gap-2">
            <span class="truncate rounded-md border border-border bg-[var(--color-nav-active)] px-2 py-0.5 font-mono text-xs font-semibold tracking-wider text-[var(--color-nav-active-text)]">{{ gc.code || 'SIN CÓDIGO' }}</span>
            <span class="inline-flex shrink-0 items-center gap-1.5 text-xs font-semibold" :class="statusText(gc.status)">
              <span class="h-1.5 w-1.5 rounded-full bg-current opacity-70" />
              {{ gc.status === 'active' ? 'Activa' : gc.status === 'redeemed' ? 'Canjeada / Consumida' : 'Expirada' }}
            </span>
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div class="min-w-0">
              <p class="mb-0.5 text-[11px] font-semibold uppercase tracking-wider text-text-muted">Comprador</p>
              <p class="truncate text-sm font-semibold text-text">{{ gc.buyerName || '—' }}</p>
              <p class="truncate text-xs text-text-muted">{{ gc.buyerPhone || 'Sin teléfono' }}</p>
            </div>
            <div class="min-w-0">
              <p class="mb-0.5 text-[11px] font-semibold uppercase tracking-wider text-text-muted">Beneficiario (Recibe)</p>
              <p class="truncate text-sm font-semibold text-text">{{ gc.recipientName }}</p>
              <p class="truncate text-xs text-text-muted">{{ gc.recipientPhone || 'Sin teléfono' }}</p>
            </div>
          </div>

          <p v-if="gc.notes" class="line-clamp-2 text-xs italic text-text-muted">"{{ gc.notes }}"</p>

          <GiftCardPaymentBadge :gift-card="gc" @register="ctx.paymentTarget.value = $event" @remove="ctx.handleRemovePayment" />

          <div class="mt-auto flex items-center justify-between gap-2 border-t border-border-subtle pt-3">
            <div>
              <p class="text-[11px] font-medium uppercase text-text-muted">Saldo Restante</p>
              <div class="text-lg font-bold tabular-nums text-success">{{ formatUSD(gc.amount) }}</div>
              <div class="text-xs tabular-nums text-text-muted">{{ formatVESInline(gc.amount) }} Bs</div>
            </div>

            <div class="flex items-center">
              <button @click="ctx.openEdit(gc)" class="rounded-md p-2 text-text-muted transition-theme hover:bg-bg-secondary hover:text-primary" title="Editar" aria-label="Editar">
                <PenIcon class="h-4 w-4" />
              </button>
              <button @click="ctx.handleDelete(gc)" class="rounded-md p-2 text-text-muted transition-theme hover:bg-danger/10 hover:text-danger" title="Eliminar" aria-label="Eliminar">
                <TrashBin2Icon class="h-4 w-4" />
              </button>
            </div>
          </div>
        </article>
      </div>
    </div>
  </section>

  <Teleport to="body">
    <div v-if="ctx.showModal.value"
      class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-4"
      @click.self="ctx.closeModal"
    >
      <div class="w-full max-w-lg rounded-lg border border-border bg-surface p-5 sm:p-6 shadow-xl max-h-[90vh] overflow-y-auto">
        <div class="mb-5 flex items-center justify-between">
          <div>
            <h2 class="text-lg font-semibold text-text">{{ ctx.editingId.value ? 'Editar Gift Card' : 'Nueva Gift Card' }}</h2>
            <p class="text-sm text-text-muted">{{ ctx.editingId.value ? 'Modifica los datos de la gift card' : 'Registra una nueva tarjeta de regalo' }}</p>
          </div>
          <button @click="ctx.closeModal" class="rounded-md p-1 text-text-muted hover:text-text">
            <CloseCircleIcon class="h-5 w-5" />
          </button>
        </div>

        <form class="space-y-4" @submit.prevent="handleSave">
          <!-- Código único -->
          <div>
            <label class="mb-1 block text-sm font-medium text-text">Código único de Gift Card</label>
            <div class="flex gap-2">
              <input
                v-model="ctx.form.value.code"
                type="text"
                class="flex-1 rounded-lg border border-border bg-surface px-3 py-2 text-sm font-mono uppercase text-text outline-none focus:border-primary focus:ring-2 focus:ring-primary/30"
                placeholder="GC-XXXXXX"
                required
              />
              <button
                type="button"
                @click="ctx.form.value.code = generateGiftCardCode()"
                class="rounded-lg border border-border px-3 py-2 text-xs font-semibold text-primary transition-theme hover:bg-primary/10"
              >
                ⚡ Generar
              </button>
            </div>
          </div>

          <!-- Comprador con Autocompletar -->
          <div class="rounded-lg border border-border p-3.5 space-y-3 bg-bg-secondary/30">
            <div class="flex items-center justify-between">
              <span class="text-xs font-bold uppercase tracking-wider text-text-muted">1. Comprador (Quien paga)</span>
              <label class="flex items-center gap-1.5 cursor-pointer text-xs text-text-muted">
                <input type="checkbox" v-model="ctx.saveBuyerAsClient.value" class="rounded border-border text-primary focus:ring-primary" />
                Guardar como cliente
              </label>
            </div>

            <div class="relative">
              <label class="mb-1 block text-xs font-medium text-text">Buscar o Nombre</label>
              <input
                v-model="ctx.form.value.buyerName"
                @input="onSearchBuyer(($event.target as HTMLInputElement).value)"
                type="text"
                class="w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text outline-none focus:border-primary"
                placeholder="Escribe para buscar o ingresar nombre"
                required
              />

              <!-- Suggestions dropdown -->
              <div v-if="buyerSuggestions.length > 0" class="absolute left-0 right-0 top-full z-20 mt-1 max-h-40 overflow-y-auto rounded-lg border border-border bg-surface p-1 shadow-lg">
                <button
                  v-for="cli in buyerSuggestions"
                  :key="cli.id"
                  type="button"
                  @click="selectBuyerSuggestion(cli)"
                  class="w-full rounded-md px-3 py-2 text-left text-xs transition-colors hover:bg-bg-secondary flex items-center justify-between"
                >
                  <span class="font-semibold text-text">{{ cli.full_name }}</span>
                  <span class="text-text-muted">{{ cli.phone || 'Sin teléfono' }}</span>
                </button>
              </div>
            </div>

            <div>
              <label class="mb-1 block text-xs font-medium text-text">Teléfono del comprador (Opcional)</label>
              <input
                v-model="ctx.form.value.buyerPhone"
                type="text"
                class="w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text outline-none focus:border-primary"
                placeholder="+58 414-1234567"
              />
            </div>
          </div>

          <!-- Beneficiario con Autocompletar -->
          <div class="rounded-lg border border-border p-3.5 space-y-3 bg-bg-secondary/30">
            <div class="flex items-center justify-between">
              <span class="text-xs font-bold uppercase tracking-wider text-text-muted">2. Beneficiario (Quien recibe)</span>
              <label class="flex items-center gap-1.5 cursor-pointer text-xs text-text-muted">
                <input type="checkbox" v-model="ctx.saveRecipientAsClient.value" class="rounded border-border text-primary focus:ring-primary" />
                Guardar como cliente
              </label>
            </div>

            <div class="relative">
              <label class="mb-1 block text-xs font-medium text-text">Buscar o Nombre</label>
              <input
                v-model="ctx.form.value.recipientName"
                @input="onSearchRecipient(($event.target as HTMLInputElement).value)"
                type="text"
                class="w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text outline-none focus:border-primary"
                placeholder="Escribe para buscar o ingresar nombre"
                required
              />

              <!-- Suggestions dropdown -->
              <div v-if="recipientSuggestions.length > 0" class="absolute left-0 right-0 top-full z-20 mt-1 max-h-40 overflow-y-auto rounded-lg border border-border bg-surface p-1 shadow-lg">
                <button
                  v-for="cli in recipientSuggestions"
                  :key="cli.id"
                  type="button"
                  @click="selectRecipientSuggestion(cli)"
                  class="w-full rounded-md px-3 py-2 text-left text-xs transition-colors hover:bg-bg-secondary flex items-center justify-between"
                >
                  <span class="font-semibold text-text">{{ cli.full_name }}</span>
                  <span class="text-text-muted">{{ cli.phone || 'Sin teléfono' }}</span>
                </button>
              </div>
            </div>

            <div>
              <label class="mb-1 block text-xs font-medium text-text">Teléfono del beneficiario (Opcional)</label>
              <input
                v-model="ctx.form.value.recipientPhone"
                type="text"
                class="w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text outline-none focus:border-primary"
                placeholder="+58 414-1234567"
              />
            </div>
          </div>

          <div>
            <label class="mb-1 block text-sm font-medium text-text" for="gc-amount">Monto / Saldo Inicial (USD)</label>
            <input id="gc-amount" v-model.number="ctx.form.value.amount" type="number" min="0.01" step="0.01"
              class="w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/30"
              placeholder="0.00" required />
          </div>

          <!-- Cómo se pagó: dinero recibido que entra al Cuadre del Día (no es ingreso hasta que se use la gift card) -->
          <div v-if="!ctx.editingId.value" class="space-y-2.5 rounded-lg border border-border bg-bg-secondary/30 p-3.5" data-testid="gc-create-payment">
            <div class="flex items-center justify-between gap-3">
              <span class="text-xs font-bold uppercase tracking-wider text-text-muted">3. Cómo se pagó</span>
              <label class="flex cursor-pointer items-center gap-1.5 text-xs text-text-muted">
                <input type="checkbox" v-model="ctx.skipPayment.value" class="rounded border-border text-primary focus:ring-primary" data-testid="gc-skip-payment" />
                Registrar el cobro después
              </label>
            </div>
            <GiftCardPaymentFields
              v-if="!ctx.skipPayment.value"
              v-model:lines="ctx.paymentLines.value"
              v-model:rate="ctx.paymentRate.value"
              :banks="ctx.banks.value"
              :target="ctx.form.value.amount > 0 ? ctx.form.value.amount : null"
            />
            <p v-else class="text-xs text-warning">Mientras no registres el cobro, este dinero no aparece en el Cuadre del Día.</p>
          </div>

          <div v-if="ctx.editingId.value">
            <label class="mb-1 block text-sm font-medium text-text" for="gc-status">Estado</label>
            <select id="gc-status" v-model="ctx.form.value.status"
              class="w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/30">
              <option value="active">Activa</option>
              <option value="redeemed">Canjeada / Consumida</option>
              <option value="expired">Expirada</option>
            </select>
          </div>

          <div>
            <label class="mb-1 block text-sm font-medium text-text" for="gc-notes">Notas</label>
            <textarea id="gc-notes" v-model="ctx.form.value.notes" rows="2"
              class="w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/30"
              placeholder="Notas opcionales" />
          </div>

          <p v-if="ctx.saveError.value" class="text-sm text-danger">{{ ctx.saveError.value }}</p>
          <p v-if="ctx.formErrors.value?.recipientName" class="text-xs text-danger">{{ ctx.formErrors.value.recipientName }}</p>
          <p v-if="ctx.formErrors.value?.amount" class="text-xs text-danger">{{ ctx.formErrors.value.amount }}</p>

          <div class="flex items-center justify-end gap-3 pt-2">
            <button type="button"
              class="rounded-md border border-border px-4 py-2 text-sm font-semibold text-text-secondary transition-theme hover:bg-bg-secondary"
              @click="ctx.closeModal">Cancelar</button>
            <button type="submit" :disabled="ctx.saveMutation.isPending.value"
              class="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-sm font-semibold text-text-inverse transition-theme hover:bg-primary-hover disabled:cursor-not-allowed disabled:opacity-60">
              {{ ctx.saveMutation.isPending.value ? 'Guardando...' : 'Guardar Gift Card' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </Teleport>

  <GiftCardPaymentModal
    v-if="ctx.paymentTarget.value"
    :gift-card="ctx.paymentTarget.value"
    :banks="ctx.banks.value"
    :exchange-rate="ctx.exchangeRate.value || 0"
    :can-backdate="ctx.canBackdate.value"
    :saving="ctx.savePaymentMutation.isPending.value"
    @save="ctx.savePaymentMutation.mutate({ id: ctx.paymentTarget.value!.id, payment: $event })"
    @cancel="ctx.paymentTarget.value = null"
  />
  </FeatureGate>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import { useAuth } from '../composables/common/useAuth'
import { useGiftCards, generateGiftCardCode } from '../composables/giftCards/useGiftCards'
import { useCurrency } from '../composables/common/useCurrency'
import { FeatureGate } from '../components/common'
import GiftCardPaymentFields from '../components/giftCards/GiftCardPaymentFields.vue'
import GiftCardPaymentModal from '../components/giftCards/GiftCardPaymentModal.vue'
import GiftCardPaymentBadge from '../components/giftCards/GiftCardPaymentBadge.vue'
import { searchClients } from '../services/clientesService'
import { AddCircleIcon, PenIcon, TrashBin2Icon, CloseCircleIcon } from '@solar-icons/vue/linear'
import { NavGiftCardIcon } from '../components/layout/navIcons'

const { authStore } = useAuth()
const businessId = computed(() => authStore.businessId)
const ctx = useGiftCards(businessId)
const { formatUSD, formatVESInline } = useCurrency()

const activeTab = ref<'active' | 'used'>('active')

const tabs = computed(() => [
  { value: 'active' as const, label: 'Activas', count: ctx.activeGiftCards.value.length },
  { value: 'used' as const, label: 'Historial', count: ctx.usedGiftCards.value.length },
])

// Mismo color de siempre por estado.
const statusText = (status: string) => (status === 'active' ? 'text-success' : status === 'redeemed' ? 'text-primary' : 'text-warning')
const currentGiftCards = computed(() => activeTab.value === 'active' ? ctx.activeGiftCards.value : ctx.usedGiftCards.value)

const buyerSuggestions = ref<any[]>([])
const recipientSuggestions = ref<any[]>([])

const onSearchBuyer = async (query: string) => {
  if (!businessId.value || !query.trim()) {
    buyerSuggestions.value = []
    return
  }
  try {
    buyerSuggestions.value = await searchClients(businessId.value, query)
  } catch {
    buyerSuggestions.value = []
  }
}

const selectBuyerSuggestion = (cli: any) => {
  ctx.form.value.buyerName = cli.full_name
  ctx.form.value.buyerPhone = cli.phone ?? ''
  buyerSuggestions.value = []
}

const onSearchRecipient = async (query: string) => {
  if (!businessId.value || !query.trim()) {
    recipientSuggestions.value = []
    return
  }
  try {
    recipientSuggestions.value = await searchClients(businessId.value, query)
  } catch {
    recipientSuggestions.value = []
  }
}

const selectRecipientSuggestion = (cli: any) => {
  ctx.form.value.recipientName = cli.full_name
  ctx.form.value.recipientPhone = cli.phone ?? ''
  recipientSuggestions.value = []
}

const handleSave = async () => {
  try {
    await ctx.handleSave()
    buyerSuggestions.value = []
    recipientSuggestions.value = []
  } catch { /* handled by composable */ }
}
</script>
