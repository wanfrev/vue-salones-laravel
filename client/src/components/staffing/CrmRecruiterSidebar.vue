<template>
  <div class="w-full shrink-0 self-start rounded-2xl border border-border bg-surface p-2 shadow-sm sm:w-64">
    <button type="button"
      class="mb-1 flex w-full items-center gap-2 rounded-xl px-3 py-2.5 text-left text-sm font-semibold transition-colors"
      :class="modelValue === null ? 'bg-primary/10 text-primary' : 'text-text-secondary hover:bg-bg-secondary'"
      @click="emit('update:modelValue', null)">
      <UsersGroupRoundedIcon class="h-4 w-4 shrink-0" />
      <span class="min-w-0 flex-1 truncate">{{ t('recruiters.sidebar.all') }}</span>
    </button>

    <div v-if="recruitersCtx.isLoading.value" class="px-3 py-4 text-center text-xs text-text-muted">
      {{ t('crm.loading') }}
    </div>

    <div v-for="r in recruitersCtx.recruiters.value" :key="r.id"
      class="mb-1 flex w-full items-center gap-1 rounded-xl text-sm transition-colors"
      :class="modelValue === r.id ? 'bg-primary/10 text-primary' : 'text-text-secondary hover:bg-bg-secondary'">
      <button type="button" class="flex min-w-0 flex-1 items-center gap-2 px-3 py-2 text-left"
        @click="emit('update:modelValue', r.id)">
        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-primary/10 text-[10px] font-bold text-primary">
          {{ getInitials(r.name) }}
        </span>
        <span class="min-w-0 flex-1">
          <span class="block truncate font-semibold" :class="{ 'line-through opacity-60': !r.active }">{{ r.name }}</span>
          <span class="block truncate text-[11px] font-normal text-text-muted">
            {{ rateLabel(r) || t('recruiters.sidebar.noRate') }}
          </span>
        </span>
        <span class="shrink-0 text-xs font-bold tabular-nums text-text-muted">
          {{ r.recruitmentCount }}
        </span>
      </button>
      <button type="button" class="shrink-0 rounded-lg p-1.5 text-text-muted transition-colors hover:bg-bg-secondary hover:text-primary"
        :title="t('recruiters.sidebar.edit')" :aria-label="t('recruiters.sidebar.edit')" @click="editingRecruiter = r">
        <PenIcon class="h-3.5 w-3.5" />
      </button>
    </div>

    <button type="button"
      class="mt-1 flex w-full items-center gap-2 rounded-xl border border-dashed border-border px-3 py-2.5 text-left text-sm font-semibold text-text-muted transition-colors hover:border-primary hover:text-primary"
      @click="showNewModal = true">
      <AddCircleIcon class="h-4 w-4 shrink-0" />
      <span>{{ t('recruiters.sidebar.add') }}</span>
    </button>

    <NuevoReclutadorModal v-if="showNewModal" :business-id="businessId" @close="showNewModal = false"
      @created="recruitersCtx.refetch()" />

    <EditarReclutadorModal v-if="editingRecruiter" :recruiter="editingRecruiter" @close="editingRecruiter = null"
      @updated="recruitersCtx.refetch()" @deleted="handleDeleted" />
  </div>
</template>

<script setup lang="ts">
import { ref, toRef } from 'vue'
import { useRecruiters } from '../../composables/staffing/useRecruiters'
import { formatRateShort, type RecruiterCommissionBasis, type RecruiterRow } from '../../services/staffing/staffingRecruitersService'
import { getInitials } from '../../lib/formatters'
import { useI18n, type MessageKey } from '../../i18n'
import NuevoReclutadorModal from './NuevoReclutadorModal.vue'
import EditarReclutadorModal from './EditarReclutadorModal.vue'
import { UsersGroupRoundedIcon, AddCircleIcon, PenIcon } from '@solar-icons/vue/linear'

const props = defineProps<{
  businessId: string | null
  modelValue: string | null
}>()

const emit = defineEmits<{ 'update:modelValue': [id: string | null] }>()

const recruitersCtx = useRecruiters(toRef(props, 'businessId'))
const { t } = useI18n()
const showNewModal = ref(false)
const editingRecruiter = ref<RecruiterRow | null>(null)

const basisShort = (b: RecruiterCommissionBasis) => t(`recruiters.basis.${b}` as MessageKey)
const rateLabel = (r: RecruiterRow) => formatRateShort(r.commissionType, r.commissionValue, r.commissionBasis, basisShort)

const handleDeleted = () => {
  if (props.modelValue === editingRecruiter.value?.id) emit('update:modelValue', null)
  recruitersCtx.refetch()
}
</script>
