<template>
  <ModalBase
    :is-open="show"
    :title="t('approvals.modal.title')"
    :subtitle="context || t('approvals.modal.intro')"
    size="md"
    :is-loading="Boolean(isApproving)"
    :is-confirm-disabled="!canSubmit || isApproving"
    :cancel-text="t('approvals.modal.cancel')"
    :confirm-text="t('approvals.modal.approve')"
    :loading-text="t('approvals.modal.approving')"
    @close="emit('close')"
    @confirm="submit"
  >
    <form class="space-y-4" @submit.prevent="submit">
      <p v-if="context" class="text-xs text-text-muted">{{ t('approvals.modal.intro') }}</p>
      <div class="space-y-2">
        <label v-for="a in approvers" :key="a.id"
          class="flex cursor-pointer items-center gap-3 rounded-xl border px-3.5 py-2.5 transition-theme"
          :class="selectedId === a.id ? 'border-primary bg-[var(--color-nav-active)]' : 'border-border hover:bg-bg-secondary/50'">
          <input v-model="selectedId" type="radio" :value="a.id" name="approver" class="h-4 w-4" />
          <span class="flex-1 text-sm font-medium text-text">{{ a.name }}</span>
        </label>
      </div>

      <div v-if="selectedId">
        <label for="approver-pin" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-text-muted">{{ t('approvals.modal.pin') }}</label>
        <input id="approver-pin" ref="pinInput" v-model="pin" type="password" inputmode="numeric" autocomplete="off"
          maxlength="8" placeholder="••••"
          class="w-full rounded-xl border border-border bg-surface-elevated px-3.5 py-2.5 text-base sm:text-sm font-medium tracking-widest text-text outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/20" />
      </div>

      <div v-if="errorMsg" class="rounded-xl bg-danger/10 p-3 text-xs text-danger">{{ errorMsg }}</div>
    </form>
  </ModalBase>
</template>

<script setup lang="ts">
import { computed, nextTick, ref, watch } from 'vue'
import { isValidPin } from '../../services/staffing/approverService'
import { useI18n } from '../../i18n'
import ModalBase from '../common/ModalBase.vue'
import type { StaffingApprover } from '../../services/staffing/approverService'

const props = defineProps<{
  show: boolean
  approvers: StaffingApprover[]
  isApproving?: boolean
  errorMsg?: string
  context?: string
}>()

const emit = defineEmits<{
  (e: 'close'): void
  (e: 'confirm', signer: { approverId: string; pin: string }): void
}>()

const { t } = useI18n()
const selectedId = ref('')
const pin = ref('')
const pinInput = ref<HTMLInputElement | null>(null)

watch(() => props.show, (open) => {
  selectedId.value = open && props.approvers.length === 1 ? props.approvers[0].id : ''
  pin.value = ''
})
watch(selectedId, async (id) => {
  pin.value = ''
  if (id) { await nextTick(); pinInput.value?.focus() }
})

const canSubmit = computed(() => !!selectedId.value && isValidPin(pin.value))

const submit = () => {
  if (!canSubmit.value) return
  emit('confirm', { approverId: selectedId.value, pin: pin.value })
}
</script>
