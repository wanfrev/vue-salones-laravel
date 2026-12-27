<template>
  <FeatureGate :gate="{ capability: 'staffing.incidents' }">
    <header class="mb-4 flex flex-wrap items-center justify-between gap-3">
      <div class="min-w-0">
        <div class="flex items-center gap-2">
          <DocumentIcon class="h-4 w-4 shrink-0 text-primary" />
          <h1 class="truncate text-xl font-bold tracking-tight text-text sm:text-2xl">{{ t('incidents.title') }}</h1>
        </div>
        <p class="mt-0.5 text-xs text-text-muted">{{ t('incidents.subtitle') }}</p>
      </div>
      <button type="button"
        class="shrink-0 rounded-xl bg-primary px-3.5 py-2.5 text-sm font-semibold text-text-inverse shadow-sm shadow-primary/20 transition-theme hover:bg-primary-hover"
        @click="openNew">
        {{ t('incidents.new') }}
      </button>
    </header>

    <div class="overflow-hidden rounded-2xl border border-border bg-surface shadow-sm">
      <div class="grid grid-cols-1 gap-3 border-b border-border-subtle px-3 py-3 sm:grid-cols-[14rem_14rem] sm:px-4">
        <div>
          <span class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-text-muted">{{ t('incidents.filter.company') }}</span>
          <FilterSelect v-model="filterCompanyId" :options="companyFilterOptions" :aria-label="t('incidents.filter.company')" default-value="" />
        </div>
        <div>
          <span class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-text-muted">{{ t('incidents.filter.status') }}</span>
          <FilterSelect v-model="filterStatus" :options="statusFilterOptions" :aria-label="t('incidents.filter.status')" default-value="" />
        </div>
      </div>

      <div v-if="isLoading" class="divide-y divide-border-subtle" aria-busy="true">
        <p class="sr-only">{{ t('incidents.loading') }}</p>
        <div v-for="n in 4" :key="n" class="flex items-center gap-4 px-3 py-3.5 sm:px-4">
          <span class="h-3 w-32 animate-pulse rounded bg-bg-secondary" />
          <span class="h-3 flex-1 animate-pulse rounded bg-bg-secondary" />
          <span class="h-3 w-20 animate-pulse rounded bg-bg-secondary" />
        </div>
      </div>
      <div v-else-if="incidents.length === 0" class="flex flex-col items-center justify-center px-4 py-14 text-center">
        <div class="mb-3 flex h-14 w-14 items-center justify-center rounded-full bg-bg-secondary">
          <DocumentIcon class="h-7 w-7 text-text-muted" />
        </div>
        <p class="text-base font-medium text-text">{{ t('incidents.empty') }}</p>
      </div>

      <div v-else class="scroll-thin overflow-x-auto overflow-y-hidden">
        <table class="w-full text-sm">
          <thead>
            <tr class="border-b border-border-subtle bg-bg-secondary/30 text-left text-[11px] font-bold uppercase tracking-wider text-text-muted">
              <th class="px-3 py-2.5">{{ t('incidents.col.employeeCompany') }}</th>
              <th class="px-3 py-2.5">{{ t('incidents.col.status') }}</th>
              <th class="px-3 py-2.5">{{ t('incidents.col.dates') }}</th>
              <th class="px-3 py-2.5">{{ t('incidents.col.comments') }}</th>
              <th class="px-3 py-2.5 text-center">{{ t('incidents.col.urgentCare') }}</th>
              <th class="px-3 py-2.5">{{ t('incidents.col.drugTest') }}</th>
              <th class="px-3 py-2.5 text-center">{{ t('incidents.col.files') }}</th>
              <th class="px-3 py-2.5 w-20"></th>
            </tr>
          </thead>
          <tbody class="divide-y divide-border-subtle">
            <template v-for="incident in incidents" :key="incident.id">
              <tr>
                <td class="px-3 py-2.5 whitespace-nowrap">
                  <p class="font-medium text-text">{{ incident.employeeName }}</p>
                  <p class="text-xs text-text-muted">{{ incident.companyName || '—' }}</p>
                </td>
                <td class="px-3 py-2.5">
                  <span :class="['inline-flex items-center gap-1.5 text-xs font-semibold whitespace-nowrap', statusClass(incident.status)]">
                    <span class="h-1.5 w-1.5 rounded-full bg-current opacity-70" />
                    {{ statusLabel(incident.status) }}
                  </span>
                </td>
                <td class="px-3 py-2.5 whitespace-nowrap text-text-secondary">
                  <p>{{ formatDateUS(incident.incidentDate) }}</p>
                  <p v-if="incident.followUpDate" class="text-xs text-text-muted">
                    {{ t('incidents.followUpPrefix', { date: formatDateUS(incident.followUpDate) }) }}
                  </p>
                </td>
                <td class="px-3 py-2.5 max-w-56 truncate text-text-secondary" :title="incident.comments ?? ''">{{ incident.comments || '—' }}</td>
                <td class="px-3 py-2.5 text-center">
                  <span v-if="incident.wantsUrgentCare === true" class="text-xs font-semibold text-success">{{ t('incidents.yes') }}</span>
                  <span v-else-if="incident.wantsUrgentCare === false" class="text-xs font-semibold text-danger">{{ t('incidents.no') }}</span>
                  <span v-else class="text-text-muted">—</span>
                </td>
                <td class="px-3 py-2.5">
                  <select :value="incident.drugTestResult ?? ''" :aria-label="t('incidents.col.drugTest')" class="rounded-md border border-border bg-surface px-2 py-1 text-xs text-text outline-none focus:border-primary"
                    @change="handleDrugTestChange(incident.id, ($event.target as HTMLSelectElement).value)">
                    <option value="">{{ t('incidents.drug.undefined') }}</option>
                    <option v-for="d in DRUG_TEST_OPTIONS" :key="d.value" :value="d.value">{{ t(`incidents.drug.${d.value}` as MessageKey) }}</option>
                  </select>
                </td>
                <td class="px-3 py-2.5 text-center">
                  <button
                    type="button"
                    :aria-expanded="isExpanded(incident.id)"
                    class="inline-flex items-center gap-1 rounded-lg border border-border px-2.5 py-1 text-xs font-semibold whitespace-nowrap transition-colors hover:bg-bg-secondary"
                    :class="totalFilesCount(incident) > 0 ? 'text-primary border-primary/30 bg-primary/5' : 'text-text-secondary'"
                    @click="toggleExpand(incident.id)"
                  >
                    <span>{{ totalFilesCount(incident) > 0 ? t('incidents.files.button', { n: totalFilesCount(incident) }) : t('incidents.files.empty') }}</span>
                    <svg class="h-3 w-3 shrink-0 transition-transform" :class="{ 'rotate-180': isExpanded(incident.id) }" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                    </svg>
                  </button>
                </td>
                <td class="px-3 py-2.5">
                  <div class="flex items-center justify-end gap-1">
                    <button type="button" class="rounded-lg p-1.5 text-text-muted transition-colors hover:bg-bg-secondary hover:text-primary" :title="t('common.edit')" :aria-label="t('common.edit')" @click="openEdit(incident)">
                      <PenIcon class="h-4 w-4" />
                    </button>
                    <button type="button" class="rounded-lg p-1.5 text-text-muted transition-colors hover:bg-danger/10 hover:text-danger" :title="t('common.delete')" :aria-label="t('common.delete')" @click="handleDelete(incident.id)">
                      <TrashBin2Icon class="h-4 w-4" />
                    </button>
                  </div>
                </td>
              </tr>
              <tr v-if="isExpanded(incident.id)" class="bg-bg-secondary/20">
                <td colspan="8" class="px-4 py-3">
                  <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                    <div>
                      <p class="mb-1.5 text-[11px] font-bold uppercase tracking-wider text-text-muted">{{ t('incidents.col.report') }}</p>
                      <IncidentSingleFileCell :incident-id="incident.id" field="reporte" :file-name="incident.reporteFileName"
                        @upload="(file) => handleUploadSingle(incident.id, 'reporte', file)" @remove="handleRemoveSingleFile(incident.id, 'reporte')" />
                    </div>
                    <div>
                      <p class="mb-1.5 text-[11px] font-bold uppercase tracking-wider text-text-muted">{{ t('incidents.col.reliefForm') }}</p>
                      <IncidentSingleFileCell :incident-id="incident.id" field="relief_form" :file-name="incident.reliefFormFileName"
                        @upload="(file) => handleUploadSingle(incident.id, 'relief_form', file)" @remove="handleRemoveSingleFile(incident.id, 'relief_form')" />
                    </div>
                    <div>
                      <p class="mb-1.5 text-[11px] font-bold uppercase tracking-wider text-text-muted">{{ t('incidents.col.invoices') }}</p>
                      <IncidentFilesCell :files="filesByType(incident, 'factura')" file-type="factura"
                        @upload="(file) => handleAddFile(incident.id, 'factura', file)" @remove="handleRemoveFile" />
                    </div>
                    <div>
                      <p class="mb-1.5 text-[11px] font-bold uppercase tracking-wider text-text-muted">{{ t('incidents.col.paperwork') }}</p>
                      <IncidentFilesCell :files="filesByType(incident, 'paperwork')" file-type="paperwork"
                        @upload="(file) => handleAddFile(incident.id, 'paperwork', file)" @remove="handleRemoveFile" />
                    </div>
                    <div>
                      <p class="mb-1.5 text-[11px] font-bold uppercase tracking-wider text-text-muted">{{ t('incidents.col.drugTest') }}</p>
                      <IncidentFilesCell :files="filesByType(incident, 'drug_test')" file-type="drug_test"
                        @upload="(file) => handleAddFile(incident.id, 'drug_test', file)" @remove="handleRemoveFile" />
                    </div>
                    <div>
                      <p class="mb-1.5 text-[11px] font-bold uppercase tracking-wider text-text-muted">{{ t('incidents.col.photos') }}</p>
                      <IncidentFilesCell :files="filesByType(incident, 'foto')" file-type="foto"
                        @upload="(file) => handleAddFile(incident.id, 'foto', file)" @remove="handleRemoveFile" />
                    </div>
                  </div>
                </td>
              </tr>
            </template>
          </tbody>
        </table>
      </div>
      <button v-if="hasMore" type="button"
        class="w-full border-t border-border-subtle py-3 text-center text-xs font-semibold text-primary transition-colors hover:bg-primary/10"
        @click="showMore">
        {{ t('incidents.showMore') }}
      </button>
    </div>

    <IncidentFormModal
      v-if="showModal"
      :business-id="businessId"
      :incident="editingIncident"
      :saving="createMutation.isPending.value || updateMutation.isPending.value"
      :error="saveError"
      @close="closeModal"
      @save="handleSave"
    />
  </FeatureGate>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import { useAuth } from '../composables/common/useAuth'
import { FeatureGate } from '../components/common'
import FilterSelect from '../components/common/FilterSelect.vue'
import { useI18n, type MessageKey } from '../i18n'
import { formatDateUS } from '../lib/formatters'
import { listStaffingCompanies, staffingCompanyKeys } from '../services/staffing/staffingService'
import {
  INCIDENT_STATUS_OPTIONS, DRUG_TEST_OPTIONS,
  type StaffingIncidentRow, type StaffingIncidentStatus, type IncidentFileType, type StaffingIncidentFormData,
} from '../services/staffing/staffingIncidentService'
import { useStaffingIncidents } from '../composables/staffing/useStaffingIncidents'
import IncidentFormModal from '../components/staffing/IncidentFormModal.vue'
import IncidentSingleFileCell from '../components/staffing/IncidentSingleFileCell.vue'
import IncidentFilesCell from '../components/staffing/IncidentFilesCell.vue'
import { DocumentIcon, PenIcon, TrashBin2Icon } from '@solar-icons/vue/linear'

const { authStore } = useAuth()
const { t } = useI18n()
const businessId = computed(() => authStore.businessId)

const filterCompanyId = ref('')
const filterStatus = ref('')

const { data: companies } = useQuery({
  queryKey: computed(() => staffingCompanyKeys.all(businessId.value)),
  queryFn: () => listStaffingCompanies(businessId.value!),
  enabled: computed(() => !!businessId.value),
})
const companyOptions = computed(() => (companies.value ?? []).map(c => ({ value: c.id, label: c.name })))
const companyFilterOptions = computed(() => [{ value: '', label: t('incidents.filter.allCompanies') }, ...companyOptions.value])
const statusFilterOptions = computed(() => [{ value: '', label: t('incidents.filter.allStatuses') }, ...INCIDENT_STATUS_OPTIONS.map(s => ({ value: s.value as string, label: t(`incidents.status.${s.value}` as MessageKey) }))])

const {
  incidents, hasMore, showMore, isLoading, saveError,
  createMutation, updateMutation, deleteMutation,
  uploadSingleMutation, deleteSingleFileMutation, addFileMutation, deleteFileMutation,
} = useStaffingIncidents(
  businessId,
  computed(() => filterCompanyId.value || null),
  computed(() => filterStatus.value || null),
)

const filesByType = (incident: StaffingIncidentRow, type: IncidentFileType) =>
  incident.files.filter(f => f.fileType === type)

const totalFilesCount = (incident: StaffingIncidentRow) =>
  (incident.reporteFileName ? 1 : 0) + (incident.reliefFormFileName ? 1 : 0) + incident.files.length

const expandedIds = ref<Set<string>>(new Set())
const isExpanded = (id: string) => expandedIds.value.has(id)
const toggleExpand = (id: string) => {
  const next = new Set(expandedIds.value)
  if (next.has(id)) next.delete(id)
  else next.add(id)
  expandedIds.value = next
}

const STATUS_CLASSES: Record<StaffingIncidentStatus, string> = {
  activo: 'text-success',
  light_duty: 'text-warning',
  suspendido: 'text-danger',
  despedido: 'text-text-muted',
}
const statusLabel = (status: StaffingIncidentStatus) => t(`incidents.status.${status}` as MessageKey)
const statusClass = (status: StaffingIncidentStatus) => STATUS_CLASSES[status] ?? 'text-text-muted'

const showModal = ref(false)
const editingIncident = ref<StaffingIncidentRow | null>(null)

const openNew = () => { editingIncident.value = null; showModal.value = true }
const openEdit = (incident: StaffingIncidentRow) => { editingIncident.value = incident; showModal.value = true }
const closeModal = () => { showModal.value = false; editingIncident.value = null }

const handleSave = async (data: StaffingIncidentFormData) => {
  if (editingIncident.value) {
    await updateMutation.mutateAsync({ id: editingIncident.value.id, data })
    if (!updateMutation.isError.value) closeModal()
  } else {
    await createMutation.mutateAsync(data)
    if (!createMutation.isError.value) closeModal()
  }
}

const handleDelete = (id: string) => {
  if (window.confirm(t('incidents.confirmDelete'))) {
    deleteMutation.mutate(id)
  }
}

const handleUploadSingle = (incidentId: string, field: 'reporte' | 'relief_form', file: File) => {
  uploadSingleMutation.mutate({ incidentId, field, file })
}

const handleRemoveSingleFile = (incidentId: string, field: 'reporte' | 'relief_form') => {
  deleteSingleFileMutation.mutate({ incidentId, field })
}

const handleAddFile = (incidentId: string, fileType: IncidentFileType, file: File) => {
  addFileMutation.mutate({ incidentId, fileType, file })
}

const handleRemoveFile = (fileId: string) => {
  deleteFileMutation.mutate(fileId)
}

const handleDrugTestChange = (incidentId: string, value: string) => {
  updateMutation.mutate({ id: incidentId, data: { drugTestResult: (value || null) as StaffingIncidentFormData['drugTestResult'] } })
}
</script>
