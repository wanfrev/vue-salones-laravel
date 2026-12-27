<template>
  <header class="mb-6 flex flex-wrap items-center justify-between gap-3 no-print">
    <button @click="goBack" class="inline-flex items-center gap-2 rounded-md border border-border bg-surface px-3 py-1.5 text-xs font-semibold text-text-secondary transition-theme hover:border-primary/40 hover:bg-primary/5 hover:text-primary">
      <ArrowLeftIcon class="h-4 w-4" />
      Volver al directorio
    </button>
    <div class="flex flex-wrap items-center gap-2">
      <button v-if="isPatientNiche" @click="windowPrint" class="inline-flex items-center gap-2 rounded-md border border-border bg-surface px-3 py-1.5 text-sm font-semibold text-text-secondary transition-theme hover:border-primary/40 hover:bg-primary/5 hover:text-primary" title="Imprimir estado de cuenta">
        <PrinterIcon class="h-4 w-4" />
        Estado de cuenta
      </button>
      <button v-if="canEditClients && cliente" @click="clienteModalRef?.open(cliente)" class="inline-flex items-center gap-2 rounded-md border border-border bg-surface px-3 py-1.5 text-sm font-semibold text-text-secondary transition-theme hover:border-primary/40 hover:bg-primary/5 hover:text-primary" :title="`Editar ${(businessStore.terminology.client || 'cliente').toLowerCase()}`">
        <PenIcon class="h-4 w-4" />
        Editar
      </button>
      <button v-if="cliente?.phone" @click="handleWhatsApp" class="inline-flex items-center gap-2 rounded-md border border-border bg-surface px-3 py-1.5 text-sm font-semibold text-text-secondary transition-theme hover:border-success/40 hover:bg-success/5 hover:text-success" title="Contactar por WhatsApp">
        <ChatRoundLineIcon class="h-4 w-4" />
        Contactar
      </button>
    </div>
  </header>

  <!-- Only shown when printing (triggered by "Estado de cuenta" above) — a plain header with the
       business/client identity, since the sidebar and nav are hidden by the @media print rules.
       Odontología-only, same as the button that triggers it. -->
  <div v-if="isPatientNiche" class="print-only mb-6">
    <p class="text-lg font-bold text-text">{{ businessStore.business?.name || 'Estado de cuenta' }}</p>
    <p class="text-sm text-text-secondary">{{ cliente?.name }}<span v-if="cliente?.phone"> · {{ cliente.phone }}</span></p>
    <p class="text-xs text-text-muted">Emitido el {{ new Date().toLocaleDateString('es-VE') }}</p>
  </div>

  <section v-if="isPatientNiche" class="mb-6 no-print">
    <div class="mb-5">
      <div>
        <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-primary">{{ isDentalNiche ? 'Atención odontológica' : 'Atención psicológica' }}</p>
        <div class="mt-4 flex min-w-0 items-start gap-4">
          <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-lg border border-border bg-[var(--color-nav-active)] text-lg font-semibold text-[var(--color-nav-active-text)] sm:h-16 sm:w-16">
            {{ getInitials(cliente?.name || '') }}
          </div>
          <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
              <span class="text-[11px] font-bold uppercase tracking-[0.16em] text-text-muted">Expediente del paciente</span>
              <span v-if="cliente?.code" class="rounded-md bg-bg-secondary px-2 py-1 text-[10px] font-bold uppercase tracking-wider text-text-muted">ID {{ cliente.code }}</span>
            </div>
            <h1 class="mt-1 truncate text-2xl font-bold tracking-tight text-text sm:text-3xl">{{ cliente?.name || businessStore.terminology.client || 'Paciente' }}</h1>
            <div class="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-text-muted">
              <span v-if="cliente?.phone">{{ cliente.phone }}</span>
              <span v-if="cliente?.email">{{ cliente.email }}</span>
              <span v-if="cliente?.documentId">Documento {{ cliente.documentId }}</span>
            </div>
          </div>
        </div>
      </div>
    </div>
    <div class="mb-3 flex items-end justify-between gap-3">
      <div>
        <h2 class="text-lg font-bold text-text">Herramientas clínicas</h2>
      </div>
      <span class="hidden text-xs text-text-muted sm:block">Accesos rápidos del expediente</span>
    </div>
    <!-- Same nav used inside the expediente (PatientDentalShell) — identical icons and "has
         data" dots here and there, so opening a tool doesn't feel like jumping to another app. -->
    <DentalToolsNav v-if="isDentalNiche" :tabs="navTabs" model-value="" @update:model-value="goToTab" />
    <!-- Nicho psicologia: mismo bloque, con las herramientas del módulo clinical.* (se oculta solo
         para quien no tenga permiso de expediente). -->
    <ClinicalToolsSection v-else-if="isClinicalNiche" />
  </section>

  <section v-else class="mb-6 flex min-w-0 items-start gap-4 no-print">
    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg border border-border bg-[var(--color-nav-active)] text-base font-semibold text-[var(--color-nav-active-text)] sm:h-14 sm:w-14">
      {{ getInitials(cliente?.name || '') }}
    </div>
    <div class="min-w-0">
      <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-text-muted">Perfil del cliente</p>
      <h1 class="mt-1 truncate text-2xl font-bold tracking-tight text-text">{{ cliente?.name || businessStore.terminology.client || 'Cliente' }}</h1>
      <p class="mt-1 text-xs text-text-muted">{{ cliente?.phone || 'Sin teléfono' }}<span v-if="cliente?.email"> · {{ cliente.email }}</span></p>
    </div>
  </section>

  <section class="mb-6 grid grid-cols-1 gap-4 lg:grid-cols-[1.4fr_1fr]">
    <div class="rounded-lg border border-border bg-surface p-5 no-print">
      <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-primary">{{ isPatientNiche ? 'Resumen del paciente' : 'Resumen del cliente' }}</p>
      <div class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-4">
        <div><p class="text-xs text-text-muted">{{ businessStore.terminology.appointmentPlural || 'Consultas' }}</p><p class="mt-1 text-xl font-bold text-text">{{ summary?.total_visits ?? 0 }}</p></div>
        <div><p class="text-xs text-text-muted">Última atención</p><p class="mt-1 truncate text-sm font-semibold text-text">{{ ultimaVisita || 'Sin registros' }}</p></div>
        <div><p class="text-xs text-text-muted">Seguro / HCM</p><p class="mt-1 truncate text-sm font-semibold text-text">{{ cliente?.medicalInsurance || 'No registrado' }}</p></div>
        <div><p class="text-xs text-text-muted">Contacto de emergencia</p><p class="mt-1 truncate text-sm font-semibold text-text">{{ cliente?.emergencyPhone || 'No registrado' }}</p></div>
      </div>
    </div>
    <div class="rounded-lg border border-border bg-bg-secondary/35 p-5 no-print">
      <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-text-muted">Notas de seguimiento</p>
      <p class="mt-3 line-clamp-3 text-sm leading-6 text-text-secondary">{{ cliente?.notes || `No hay notas generales registradas para este ${(businessStore.terminology.client || 'cliente').toLowerCase()}.` }}</p>
    </div>
  </section>

  <section class="mb-4 grid grid-cols-1 gap-4 lg:grid-cols-3">
    <ClientVisitList
      class="lg:col-span-2"
      :visits="visits" :is-loading="isLoading" :is-error="isError" :has-more="hasMore" :is-loading-more="isLoadingMore"
      :from="from" :to="to" :range-invalid="rangeInvalid"
      @load-more="loadMore" @retry="retry" @update:range="setRange"
    />
    <ClientVisitSummary :summary="summary" :loading="isLoading" :is-patient-niche="isPatientNiche" />
  </section>

  <ClienteFormModal
    ref="clienteModalRef"
    :is-saving="isSaving"
    @save="handleSaveCliente"
    @delete="handleDeleteCliente"
  />
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useQuery, useMutation, useQueryClient } from '@tanstack/vue-query'
import { sanitizePhone, getInitials, formatDate } from '../lib/formatters'
import { translateError } from '../lib/errors'
import { useAuthStore } from '../store/auth'
import { useBusinessStore } from '../store/business'
import { useNotification } from '../composables/common/useNotification'
import { clientesKeys, deleteCliente, getClienteById, saveCliente } from '../services/clientesService'
import { isPetNiche as checkPetNiche } from '../config/nicheFields'
import { isDentalNiche as checkDentalNiche, isClinicalNiche as checkClinicalNiche, isPatientNiche as checkPatientNiche } from '../config/niches'
import { useDentalToolsNavTabs } from '../composables/dental/useDentalToolsNavTabs'
import { useClientVisits } from '../composables/clients/useClientVisits'
import ClientVisitList from '../components/clients/ClientVisitList.vue'
import ClientVisitSummary from '../components/clients/ClientVisitSummary.vue'
import DentalToolsNav from '../components/dental/DentalToolsNav.vue'
import ClinicalToolsSection from '../components/clinical/ClinicalToolsSection.vue'
import { ClienteFormModal } from '../components/modals'
import { ArrowLeftIcon, ChatRoundLineIcon, PenIcon, PrinterIcon } from '@solar-icons/vue/linear'
import type { Cliente, ClienteFormData } from '../types/cliente'

const authStore = useAuthStore()
const businessStore = useBusinessStore()
const queryClient = useQueryClient()
const { success, error: showError } = useNotification()
const route = useRoute()
const router = useRouter()

const clienteModalRef = ref<InstanceType<typeof ClienteFormModal> | null>(null)
const canEditClients = computed(() =>
  authStore.role !== 'encargado' || businessStore.hasFeature('encargados_edit_clients')
)

const clienteId = computed(() => route.params.id as string)
const isPetNiche = computed(() => checkPetNiche(businessStore.nicheType))
const isDentalNiche = computed(() => checkDentalNiche(businessStore.nicheType))
const isClinicalNiche = computed(() => checkClinicalNiche(businessStore.nicheType))
const isPatientNiche = computed(() => checkPatientNiche(businessStore.nicheType))
const { navTabs } = useDentalToolsNavTabs(() => clienteId.value, () => isDentalNiche.value)

const { data: clienteData } = useQuery({
  queryKey: computed(() => ['cliente', clienteId.value]),
  queryFn: () => getClienteById(clienteId.value),
  enabled: computed(() => !!clienteId.value),
})

const cliente = computed<Cliente | null>(() => clienteData.value ?? null)

const {
  visits, summary, from, to, rangeInvalid, setRange, isLoading, isError, hasMore, isLoadingMore, loadMore, retry,
} = useClientVisits(clienteId)
const ultimaVisita = computed(() => (summary.value?.last_visit ? formatDate(summary.value.last_visit) : ''))

const windowPrint = () => window.print()

const goBack = () => {
  router.push('/admin/clientes')
}

const goToConsultorio = () => {
  if (cliente.value) {
    router.push(`/admin/consultorio?q=${encodeURIComponent(cliente.value.name)}`)
  } else {
    router.push('/admin/consultorio')
  }
}

const goToTab = (key: string) => {
  router.push(`/admin/clientes/${clienteId.value}/expediente/${key}`)
}

const handleWhatsApp = () => {
  const phone = sanitizePhone(cliente.value?.phone ?? '')
  if (!phone) return
  window.open(`https://wa.me/${phone}`, '_blank')
}

const saveClientMutation = useMutation({
  mutationFn: async (formData: ClienteFormData & { id?: string }) => {
    if (!authStore.businessId) throw new Error('No hay negocio activo')
    return saveCliente(authStore.businessId, formData, businessStore.currentBranchId)
  },
  onSuccess: async (saved) => {
    clienteModalRef.value?.close()
    const merged = saved?.id && saved.id !== clienteId.value
    success(
      merged
        ? `${businessStore.terminology.client || 'Cliente'} unificado y guardado correctamente`
        : `${businessStore.terminology.client || 'Cliente'} guardado correctamente`
    )
    await Promise.allSettled([
      queryClient.invalidateQueries({ queryKey: ['cliente'], exact: false }),
      queryClient.invalidateQueries({ queryKey: clientesKeys.all(authStore.businessId, businessStore.currentBranchId), exact: false }),
      queryClient.invalidateQueries({ queryKey: ['appointments'], exact: false }),
    ])
    if (merged) {
      router.replace(`/admin/clientes/${saved.id}`)
    }
  },
  onError: (err) => {
    showError(translateError(err))
  },
})

const deleteClientMutation = useMutation({
  mutationFn: (id: string) => deleteCliente(id),
  onSuccess: async () => {
    clienteModalRef.value?.close()
    success(`${businessStore.terminology.client || 'Cliente'} eliminado correctamente`)
    await queryClient.invalidateQueries({ queryKey: clientesKeys.all(authStore.businessId, businessStore.currentBranchId), exact: false })
    router.push('/admin/clientes')
  },
  onError: (err) => {
    showError(translateError(err))
  },
})

const isSaving = computed(() => saveClientMutation.isPending.value)
const handleSaveCliente = (data: ClienteFormData & { id?: string }) => {
  saveClientMutation.mutate(data)
}
const handleDeleteCliente = (id: string) => {
  deleteClientMutation.mutate(id)
}
</script>

<style>
@media print {
  @page { size: auto; margin: 10mm; }

  html, body {
    background: white !important;
    color: black !important;
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
  }

  header, aside, nav, footer {
    display: none !important;
  }

  main {
    margin-left: 0 !important;
    padding-top: 0 !important;
  }

  main > div {
    padding: 0 !important;
  }

  .no-print {
    display: none !important;
  }

  .print-only {
    display: block !important;
  }

  .fixed.inset-0 {
    display: none !important;
  }

  .min-h-screen > .fixed {
    display: none !important;
  }
}
</style>
