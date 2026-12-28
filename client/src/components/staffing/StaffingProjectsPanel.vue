<script setup lang="ts">
import { computed, ref } from 'vue'
import { useQuery, useMutation, useQueryClient } from '@tanstack/vue-query'
import { PenIcon, TrashBin2Icon, AddCircleIcon } from '@solar-icons/vue/linear'
import {
  getStaffingProjects,
  createStaffingProject,
  updateStaffingProject,
  deleteStaffingProject,
  staffingCompanyKeys,
  type StaffingProject,
} from '../../services/staffing/staffingService'
import { useNotification } from '../../composables/common/useNotification'
import { useI18n } from '../../i18n'
import ModalBase from '../common/ModalBase.vue'

const props = defineProps<{
  companyId: string
}>()

const { t } = useI18n()
const queryClient = useQueryClient()
const { success, error: showError } = useNotification()

const queryKey = computed(() => ['staffing-company-projects', null, props.companyId])

const { data: projects, isLoading } = useQuery({
  queryKey,
  queryFn: () => getStaffingProjects(props.companyId),
})

const invalidate = () => queryClient.invalidateQueries({ queryKey })

const form = ref({
  id: '',
  name: '',
  active: true,
})
const showModal = ref(false)
const projectFormRef = ref<HTMLFormElement | null>(null)

const openNew = () => {
  form.value = { id: '', name: '', active: true }
  showModal.value = true
}

const openEdit = (p: StaffingProject) => {
  form.value = { id: p.id, name: p.name, active: p.active }
  showModal.value = true
}

const saveMutation = useMutation({
  mutationFn: async () => {
    if (form.value.id) {
      return updateStaffingProject(props.companyId, form.value.id, { name: form.value.name, active: form.value.active })
    }
    return createStaffingProject(props.companyId, { name: form.value.name, active: form.value.active })
  },
  onSuccess: () => {
    invalidate()
    success(t('projects.saved'))
    showModal.value = false
  },
  onError: (err: any) => {
    showError(err.message || t('projects.saveFailed'))
  },
})

const deleteMutation = useMutation({
  mutationFn: (id: string) => deleteStaffingProject(props.companyId, id),
  onSuccess: () => {
    invalidate()
    success(t('projects.deleted'))
  },
  onError: (err: any) => {
    showError(err.message || t('projects.deleteFailed'))
  },
})

const confirmDelete = (p: StaffingProject) => {
  if (confirm(t('projects.confirmDelete', { name: p.name }))) {
    deleteMutation.mutate(p.id)
  }
}
</script>

<template>
  <div class="p-4">
    <div class="mb-4 flex items-center justify-between">
      <h3 class="text-sm font-semibold text-text">{{ t('projects.title') }}</h3>
      <button
        type="button"
        class="flex items-center gap-1.5 rounded-lg bg-primary/10 px-3 py-1.5 text-xs font-semibold text-primary transition-theme hover:bg-primary/20"
        @click="openNew"
      >
        <AddCircleIcon class="h-4 w-4" />
        <span>{{ t('projects.new') }}</span>
      </button>
    </div>

    <div v-if="isLoading" class="py-4 text-center text-sm text-text-muted">
      {{ t('projects.loading') }}
    </div>
    <div v-else-if="!projects?.length" class="py-4 text-center text-sm text-text-muted">
      {{ t('projects.empty') }}
    </div>
    <div v-else class="space-y-2">
      <div v-for="p in projects" :key="p.id" class="flex items-center justify-between rounded-lg border border-border bg-surface p-3">
        <div>
          <span class="block text-sm font-medium text-text">{{ p.name }}</span>
          <span class="text-xs text-text-muted">{{ p.active ? t('projects.active') : t('projects.inactive') }}</span>
        </div>
        <div class="flex items-center gap-2">
          <button :title="t('common.edit')" class="rounded p-1 text-text-muted hover:bg-bg-secondary hover:text-primary" @click="openEdit(p)">
            <PenIcon class="h-4 w-4" />
          </button>
          <button :title="t('common.delete')" class="rounded p-1 text-text-muted hover:bg-danger/10 hover:text-danger" @click="confirmDelete(p)">
            <TrashBin2Icon class="h-4 w-4" />
          </button>
        </div>
      </div>
    </div>

    <ModalBase
      :is-open="showModal"
      :title="form.id ? t('projects.edit') : t('projects.new')"
      size="sm"
      :is-loading="saveMutation.isPending.value"
      :cancel-text="t('common.cancel')"
      :confirm-text="t('common.save')"
      :loading-text="t('common.saving')"
      @close="showModal = false"
      @confirm="projectFormRef?.requestSubmit()"
    >
      <form ref="projectFormRef" class="space-y-4" @submit.prevent="saveMutation.mutate()">
        <div>
          <label class="mb-1.5 block text-sm font-medium text-text-secondary">{{ t('projects.name') }}</label>
          <input v-model="form.name" type="text" required class="w-full rounded-xl border border-border bg-surface-elevated px-3.5 py-2.5 text-base sm:text-sm text-text outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/20" />
        </div>
        <div class="flex items-center gap-3">
          <button
            type="button"
            role="switch"
            :aria-checked="form.active"
            :aria-label="t('projects.isActive')"
            @click="form.active = !form.active"
            :class="[
              'relative inline-flex h-6 w-11 shrink-0 cursor-pointer items-center rounded-full transition-theme',
              form.active ? 'bg-primary' : 'bg-border-strong'
            ]"
          >
            <span
              :class="[
                'inline-block h-4 w-4 rounded-full bg-text-inverse shadow-sm transition-transform',
                form.active ? 'translate-x-6' : 'translate-x-1'
              ]"
            />
          </button>
          <span class="text-sm font-medium text-text">{{ t('projects.isActive') }}</span>
        </div>
      </form>
    </ModalBase>
  </div>
</template>
