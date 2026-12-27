<template>
  <div class="w-full shrink-0 self-start rounded-lg border border-border bg-surface p-2 sm:w-64">
    <button type="button"
      class="mb-1 flex w-full items-center gap-2 rounded-md px-2.5 py-2 text-left text-sm transition-colors"
      :class="modelValue === null ? 'bg-[var(--color-nav-active)] font-semibold text-[var(--color-nav-active-text)]' : 'font-medium text-text-secondary hover:bg-bg-secondary/70 hover:text-text'"
      @click="emit('update:modelValue', null)">
      <NavClientsIcon class="h-4 w-4 shrink-0" :class="modelValue === null ? 'text-primary' : 'text-text-muted'" />
      <span class="min-w-0 flex-1 truncate">{{ t('crm.sidebar.all') }}</span>
    </button>

    <div v-if="vendedorasCtx.isLoading.value" class="px-3 py-4 text-center text-xs text-text-muted">
      {{ t('crm.loading') }}
    </div>

    <div v-for="v in vendedorasCtx.vendedoras.value" :key="v.id"
      class="mb-1 flex w-full items-center gap-1 rounded-md text-sm uppercase transition-colors"
      :class="modelValue === v.id ? 'bg-[var(--color-nav-active)] font-semibold text-[var(--color-nav-active-text)]' : 'font-medium text-text-secondary hover:bg-bg-secondary/70 hover:text-text'">
      <button type="button" class="flex min-w-0 flex-1 items-center gap-2 px-2.5 py-2 text-left"
        @click="emit('update:modelValue', v.id)">
        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded bg-bg-secondary text-[10px] font-semibold normal-case text-text-secondary">
          {{ getInitials(v.name) }}
        </span>
        <span class="min-w-0 flex-1 truncate">{{ t('crm.sidebar.sales', { name: v.name }) }}</span>
        <span class="shrink-0 text-xs font-bold normal-case tabular-nums text-text-muted">
          {{ v.leadCount }}
        </span>
      </button>
      <button type="button" class="shrink-0 rounded-lg p-1.5 normal-case text-text-muted transition-colors hover:bg-bg-secondary hover:text-primary"
        :title="t('crm.sidebar.editSeller')" :aria-label="t('crm.sidebar.editSeller')" @click="editingVendedor = v">
        <PenIcon class="h-3.5 w-3.5" />
      </button>
    </div>

    <button type="button"
      class="mt-1 flex w-full items-center gap-2 rounded-md border border-dashed border-border px-2.5 py-2 text-left text-sm font-semibold text-text-muted transition-colors hover:border-primary hover:text-primary"
      @click="showNewModal = true">
      <AddCircleIcon class="h-4 w-4 shrink-0" />
      <span>{{ t('crm.sidebar.addSeller') }}</span>
    </button>

    <NuevaVendedoraModal v-if="showNewModal" :business-id="businessId" @close="showNewModal = false"
      @created="vendedorasCtx.refetch()" />

    <EditarVendedorModal v-if="editingVendedor" :vendedor="editingVendedor" @close="editingVendedor = null"
      @updated="vendedorasCtx.refetch()" @deleted="handleVendedorDeleted" />
  </div>
</template>

<script setup lang="ts">
import { ref, toRef } from 'vue'
import { useVendedoras } from '../../composables/staffing/useVendedoras'
import { getInitials } from '../../lib/formatters'
import NuevaVendedoraModal from './NuevaVendedoraModal.vue'
import { useI18n } from '../../i18n'
import EditarVendedorModal from './EditarVendedorModal.vue'
import { AddCircleIcon, PenIcon } from '@solar-icons/vue/linear'
import { NavClientsIcon } from '../layout/navIcons'
import type { VendedoraRow } from '../../services/leadsService'

const props = defineProps<{
  businessId: string | null
  modelValue: string | null
}>()

const emit = defineEmits<{ 'update:modelValue': [id: string | null] }>()

const vendedorasCtx = useVendedoras(toRef(props, 'businessId'))
const { t } = useI18n()
const showNewModal = ref(false)
const editingVendedor = ref<VendedoraRow | null>(null)

const handleVendedorDeleted = () => {
  if (props.modelValue === editingVendedor.value?.id) emit('update:modelValue', null)
  vendedorasCtx.refetch()
}
</script>
