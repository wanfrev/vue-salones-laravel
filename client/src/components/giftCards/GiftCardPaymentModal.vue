<template>
  <ModalBase
    :is-open="true"
    :title="giftCard.payment ? 'Cambiar el cobro' : 'Registrar cobro'"
    :subtitle="`${giftCard.code} · ${giftCard.recipientName}`"
    size="md"
    :show-footer="false"
    :is-loading="saving"
    @close="emit('cancel')"
  >
    <form class="space-y-4" data-testid="gc-payment-modal" @submit.prevent="submit">
      <GiftCardPaymentFields v-model:lines="lines" v-model:rate="rate" :banks="banks" />

      <div v-if="canBackdate">
        <label class="mb-1.5 block text-sm font-medium text-text-secondary" for="gc-paid-date">Fecha en que se cobró</label>
        <input
          id="gc-paid-date"
          v-model="paidDate"
          type="date"
          :max="today"
          class="w-full rounded-xl border border-border bg-surface-elevated px-3.5 py-2.5 text-base sm:text-sm tabular-nums text-text outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/20"
          data-testid="gc-paid-date"
        />
        <p class="mt-1 text-xs text-text-muted">Déjala vacía si se cobró hoy.</p>
      </div>

      <div class="flex items-center justify-end gap-2.5 border-t border-border-subtle pt-4">
        <button type="button" :disabled="saving" class="rounded-xl border border-border bg-surface px-4 py-2.5 text-sm font-semibold text-text-secondary transition-theme hover:bg-bg-secondary disabled:opacity-50" @click="emit('cancel')">Cancelar</button>
        <button
          type="submit"
          :disabled="saving || !!error"
          class="rounded-xl bg-primary px-4 py-2.5 text-sm font-semibold text-text-inverse transition-theme hover:bg-primary-hover disabled:cursor-not-allowed disabled:opacity-60"
          data-testid="gc-payment-save"
        >{{ saving ? 'Guardando...' : 'Guardar cobro' }}</button>
      </div>
    </form>
  </ModalBase>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import GiftCardPaymentFields from './GiftCardPaymentFields.vue'
import ModalBase from '../common/ModalBase.vue'
import { amountForUsd, paymentError, toPayload, type PaymentLine } from '../../lib/giftCardPayment'
import type { GiftCard } from '../../types/giftCard'

const props = defineProps<{
  giftCard: GiftCard
  banks: { id: string; name: string }[]
  /** Tasa del día (Bs por $) con la que empieza el cobro. */
  exchangeRate: number
  /** Solo admin/encargado y con «Permitir cobrar con otra fecha» activo (el servidor lo vuelve a exigir). */
  canBackdate?: boolean
  saving?: boolean
}>()

const emit = defineEmits<{ save: [payload: ReturnType<typeof toPayload>]; cancel: [] }>()

// Estado local: el formulario nunca modifica la gift card del padre. Empieza con el cobro ya registrado (si lo hay) o con
// efectivo por el saldo, que es lo más común.
const rate = ref(props.exchangeRate)
const lines = ref<PaymentLine[]>(props.giftCard.payment
  ? props.giftCard.payment.splits.map(s => ({ method: s.method as PaymentLine['method'], amount: s.currency === 'VES' ? s.inputAmount : s.amount, bankId: s.bankId ?? null }))
  : [{ method: 'cash', amount: amountForUsd('cash', props.giftCard.amount, rate.value), bankId: null }])
const paidDate = ref('')

const today = new Date().toLocaleDateString('en-CA')
const error = computed(() => paymentError(lines.value, rate.value))

const submit = () => {
  if (error.value) return
  emit('save', toPayload(lines.value, rate.value, props.canBackdate ? paidDate.value : null))
}
</script>
