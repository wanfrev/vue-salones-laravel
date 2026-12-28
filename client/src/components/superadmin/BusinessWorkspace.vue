<template>
  <section class="flex min-w-0 flex-col bg-surface">
    <!-- Workspace Header -->
    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-border-subtle px-4 py-3.5 sm:px-5">
      <div class="min-w-0">
        <button
          type="button"
          class="mb-1 inline-flex items-center gap-1 text-xs font-medium text-text-muted transition-colors hover:text-text md:hidden"
          @click="emit('back')"
        >
          <ArrowLeftIcon class="h-3.5 w-3.5" />
          Negocios
        </button>
        <div class="flex flex-wrap items-center gap-2">
          <h2 class="truncate text-base font-bold tracking-tight text-text sm:text-lg">{{ business.name }}</h2>
          <span class="inline-flex shrink-0 items-center gap-1.5 text-xs font-semibold" :class="statusMeta.cls">
            <span class="h-1.5 w-1.5 rounded-full bg-current opacity-80" />
            {{ statusMeta.label }}
          </span>
        </div>
        <p class="mt-0.5 truncate text-xs text-text-muted">
          {{ nicheLabel }} · <span class="font-mono text-[11px]">{{ business.slug }}</span>
        </p>
      </div>

      <div class="flex shrink-0 flex-wrap items-center gap-2">
        <template v-if="business.deleted_at">
          <button
            type="button"
            :disabled="isRestoring"
            class="rounded-xl bg-success/10 px-3 py-1.5 text-xs font-semibold text-success transition-colors hover:bg-success/20 disabled:opacity-50"
            @click="confirmRestore"
          >
            {{ isRestoring ? 'Restaurando…' : 'Restaurar' }}
          </button>
          <button
            type="button"
            class="rounded-xl border border-danger/30 px-3 py-1.5 text-xs font-semibold text-danger transition-colors hover:bg-danger/10"
            @click="openPurge"
          >
            Purgar
          </button>
        </template>
        <template v-else>
          <button
            type="button"
            :disabled="isImpersonating"
            class="rounded-xl bg-primary px-3 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-primary-hover disabled:opacity-60"
            @click="quickImpersonate"
          >
            {{ isImpersonating ? 'Entrando…' : 'Entrar como admin' }}
          </button>
          <button
            type="button"
            class="rounded-xl border border-border px-3 py-1.5 text-xs font-semibold text-text-secondary transition-colors hover:bg-bg-secondary hover:text-text"
            @click="openEdit"
          >
            Editar
          </button>
        </template>
      </div>
    </div>

    <div v-if="business.deleted_at" class="border-b border-danger/20 bg-danger/5 px-4 py-2.5 text-xs text-text-secondary sm:px-5">
      <b class="text-danger">Negocio eliminado.</b> Sus usuarios están desactivados, pero sus datos siguen guardados: puedes restaurarlo o purgarlo en «Datos y riesgo».
    </div>

    <!-- Underlined Tabs (always overflow-y-hidden with overflow-x-auto) -->
    <div class="flex gap-1 overflow-x-auto overflow-y-hidden border-b border-border-subtle px-2 sm:px-4" role="tablist" aria-label="Secciones del negocio">
      <button
        v-for="t in TABS"
        :key="t.id"
        type="button"
        role="tab"
        :aria-selected="tab === t.id"
        class="relative shrink-0 whitespace-nowrap px-3 py-2.5 text-xs font-semibold transition-colors sm:text-sm"
        :class="tab === t.id ? 'text-primary' : 'text-text-secondary hover:text-text'"
        @click="selectTab(t.id)"
      >
        {{ t.label }}
        <span v-if="t.badge" class="ml-1.5 rounded-full bg-bg-secondary px-1.5 py-0.5 text-[10px] font-bold tabular-nums text-text-muted">{{ t.badge }}</span>
        <span v-if="tab === t.id" class="absolute inset-x-2 bottom-0 h-0.5 rounded-full bg-primary" />
      </button>
    </div>

    <!-- Tab Body -->
    <div class="flex-1 p-4 sm:p-5">
      <BillingPanel v-if="tab === 'cobro'" :business-id="business.id" />
      <BusinessAccessPanel v-else-if="tab === 'accesos'" :business="business" :all-businesses="allBusinesses" />
      <FeaturesPanel
        v-else-if="tab === 'funciones'"
        :groups="flagGroups"
        :features="features"
        :niche-defaults="nicheDefaults"
        :locked-keys="lockedFeatureKeys"
        :busy="isTogglingFeature"
        :niche-label="nicheLabel"
        @toggle="toggleFeature"
      />
      <BusinessInfoAndRiskPanel
        v-else
        :business="business"
        :niche-label="nicheLabel"
        :is-suspending="isSuspending"
        :is-resuming="isResuming"
        :is-deleting="isDeleting"
        :is-restoring="isRestoring"
        :is-resetting-terminology="isResettingTerminology"
        @edit="openEdit"
        @reset-terminology="confirmResetTerminology"
        @suspend="confirmSuspend"
        @resume="confirmResume"
        @delete="confirmDelete"
        @restore="confirmRestore"
        @open-purge="openPurge"
      />
    </div>

    <!-- Edit Modal -->
    <Teleport to="body">
      <Transition enter-active-class="transition duration-200 ease-out" enter-from-class="opacity-0" enter-to-class="opacity-100" leave-active-class="transition duration-150 ease-in" leave-from-class="opacity-100" leave-to-class="opacity-0">
        <div v-if="showEditModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 px-4 backdrop-blur-sm" @click.self="closeEdit">
          <div class="w-full max-w-lg rounded-2xl border border-border bg-surface p-6 shadow-2xl" @click.stop>
            <h2 class="mb-4 text-base font-bold text-text">Editar {{ business.name }}</h2>
            <form class="space-y-3" @submit.prevent="handleEditSubmit">
              <div>
                <label class="mb-1 block text-xs font-semibold text-text">Nombre</label>
                <input v-model="editForm.name" type="text" :class="inputClass" />
              </div>
              <div class="grid grid-cols-2 gap-3">
                <div>
                  <label class="mb-1 block text-xs font-semibold text-text">Teléfono</label>
                  <input v-model="editForm.phone" type="text" :class="inputClass" />
                </div>
                <div>
                  <label class="mb-1 block text-xs font-semibold text-text">Zona horaria</label>
                  <input v-model="editForm.timezone" type="text" :class="inputClass" />
                </div>
              </div>
              <div class="grid grid-cols-2 gap-3">
                <div>
                  <label class="mb-1 block text-xs font-semibold text-text">Moneda</label>
                  <select v-model="editForm.currency" :class="inputClass">
                    <option value="USD">USD</option>
                    <option value="DOP">DOP</option>
                    <option value="EUR">EUR</option>
                    <option value="MXN">MXN</option>
                  </select>
                </div>
                <div>
                  <label class="mb-1 block text-xs font-semibold text-text">Nicho</label>
                  <select v-model="editForm.niche_type" :class="inputClass">
                    <option v-for="n in registeredNiches" :key="n.id" :value="n.id">{{ n.label }}</option>
                    <option v-if="isUnregisteredNiche" :value="business.niche_type" disabled>{{ business.niche_type }} — sin configurar</option>
                  </select>
                </div>
              </div>
              <div>
                <label class="mb-1 block text-xs font-semibold text-text">Dirección</label>
                <input v-model="editForm.address" type="text" :class="inputClass" />
              </div>
              <p v-if="editFormError" class="text-xs text-danger">{{ editFormError }}</p>
              <div class="flex justify-end gap-2 pt-2">
                <button type="button" class="rounded-xl border border-border px-4 py-2 text-xs font-semibold text-text-secondary hover:bg-bg-secondary" @click="closeEdit">Cancelar</button>
                <button type="submit" :disabled="isUpdating" class="rounded-xl bg-primary px-4 py-2 text-xs font-bold text-white hover:bg-primary-hover disabled:opacity-50">
                  {{ isUpdating ? 'Guardando…' : 'Guardar cambios' }}
                </button>
              </div>
            </form>
          </div>
        </div>
      </Transition>
    </Teleport>

    <!-- Purge Modal -->
    <Teleport to="body">
      <Transition enter-active-class="transition duration-200 ease-out" enter-from-class="opacity-0" enter-to-class="opacity-100" leave-active-class="transition duration-150 ease-in" leave-from-class="opacity-100" leave-to-class="opacity-0">
        <div v-if="showPurgeModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 px-4 backdrop-blur-sm" @click.self="closePurge">
          <div class="w-full max-w-md rounded-2xl border border-danger/30 bg-surface p-6 shadow-2xl" @click.stop>
            <h2 class="mb-1 text-base font-bold text-danger">Purgar "{{ business.name }}" permanentemente</h2>
            <p class="mb-4 text-xs leading-relaxed text-text-muted">
              Esto borra el negocio y absolutamente todos sus datos. <b class="text-text">No se puede deshacer.</b>
            </p>
            <label class="mb-1 block text-xs font-semibold text-text">
              Escribe <span class="font-mono text-danger">{{ business.name }}</span> para confirmar
            </label>
            <input v-model="purgeConfirmInput" type="text" autocomplete="off"
              class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm text-text outline-none focus:border-danger focus:ring-2 focus:ring-danger/10" />
            <p v-if="purgeError" class="mt-2 text-xs text-danger">{{ purgeError }}</p>
            <div class="flex justify-end gap-2 pt-4">
              <button type="button" class="rounded-xl border border-border px-4 py-2 text-xs font-semibold text-text-secondary hover:bg-bg-secondary" @click="closePurge">Cancelar</button>
              <button type="button" :disabled="isPurging || purgeConfirmInput !== business.name"
                class="rounded-xl bg-danger px-4 py-2 text-xs font-bold text-white hover:bg-danger/90 disabled:cursor-not-allowed disabled:opacity-40" @click="handlePurge">
                {{ isPurging ? 'Purgando…' : 'Purgar permanentemente' }}
              </button>
            </div>
          </div>
        </div>
      </Transition>
    </Teleport>
  </section>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { useRoute, useRouter } from 'vue-router'
import { ArrowLeftIcon } from '@solar-icons/vue/linear'
import { useNotification } from '../../composables/common/useNotification'
import { startImpersonation } from '../../composables/superadmin/useImpersonation'
import {
  deleteBusiness, listBusinessAdmins, purgeBusiness, restoreBusiness,
  resumeBusiness, superadminKeys, suspendBusiness, updateBusiness,
} from '../../services/superadminService'
import { translateError } from '../../lib/errors'
import { creatableNiches, getNiche, resolveFeatures } from '../../config/niches'
import { flagStats, groupsForNiche } from './featureCatalog'
import BillingPanel from './BillingPanel.vue'
import BusinessAccessPanel from './BusinessAccessPanel.vue'
import BusinessInfoAndRiskPanel from './BusinessInfoAndRiskPanel.vue'
import FeaturesPanel from './FeaturesPanel.vue'
import type { Business } from '../../types/database'

const props = defineProps<{ business: Business; allBusinesses: Business[]; nicheLabel: string }>()
const emit = defineEmits<{ (e: 'back'): void; (e: 'deleted', id: string): void; (e: 'purged', id: string): void }>()

const inputClass = 'w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm text-text outline-none transition-all focus:border-primary focus:ring-2 focus:ring-primary/10'
const queryClient = useQueryClient()
const route = useRoute()
const router = useRouter()
const { success, error: showError } = useNotification()
const invalidateBusinesses = () => queryClient.invalidateQueries({ queryKey: superadminKeys.businesses(), exact: false }).catch(() => {})

const statusMeta = computed(() => {
  if (props.business.deleted_at) return { label: 'Eliminado', cls: 'text-danger' }
  return props.business.active ? { label: 'Activo', cls: 'text-success' } : { label: 'Suspendido', cls: 'text-warning' }
})

type TabId = 'cobro' | 'accesos' | 'funciones' | 'datos'
const LEGACY_TAB_MAP: Record<string, TabId> = { resumen: 'datos', equipo: 'accesos', cobro: 'cobro', accesos: 'accesos', funciones: 'funciones', datos: 'datos' }
const resolveTab = (raw: unknown): TabId => LEGACY_TAB_MAP[String(raw ?? '')] ?? 'cobro'
const tab = ref<TabId>(resolveTab(route.query.tab))
watch(() => route.query.tab, (q) => { if (q) tab.value = resolveTab(q) })
const selectTab = (id: TabId) => {
  tab.value = id
  router.replace({ query: { ...route.query, tab: id === 'cobro' ? undefined : id } })
}

const { data: adminsData } = useQuery({
  queryKey: computed(() => superadminKeys.businessAdmins(props.business.id)),
  queryFn: () => listBusinessAdmins(props.business.id),
})
const admins = computed(() => adminsData.value ?? [])

const rawFeatures = computed<Record<string, boolean>>(() => props.business.features ?? {})
const features = computed<Record<string, boolean>>(() => props.business.resolved_features ?? resolveFeatures(props.business.niche_type, rawFeatures.value))
const lockedFeatureKeys = computed(() => new Set(Object.keys(getNiche(props.business.niche_type).featureLocks ?? {})))
const flagGroups = computed(() => groupsForNiche(props.business.niche_type))
const nicheDefaults = computed(() => resolveFeatures(props.business.niche_type, {}))
const flagSummary = computed(() => flagStats(flagGroups.value, features.value, nicheDefaults.value))

const TABS = computed(() => [
  { id: 'cobro' as const, label: 'Cobro', badge: '' },
  { id: 'accesos' as const, label: 'Accesos', badge: admins.value.length ? String(admins.value.length) : '' },
  { id: 'funciones' as const, label: 'Funciones', badge: `${flagSummary.value.on}/${flagSummary.value.total}` },
  { id: 'datos' as const, label: 'Datos y riesgo', badge: '' },
])

const isImpersonating = ref(false)
async function quickImpersonate() {
  if (admins.value.length !== 1) {
    selectTab('accesos')
    return
  }
  const admin = admins.value[0]
  if (!window.confirm(`Vas a entrar como ${admin.full_name}. Podrás volver a tu sesión de superadmin desde el aviso superior. ¿Continuar?`)) return
  isImpersonating.value = true
  try {
    await startImpersonation(props.business.id, admin.id)
  } catch (err) {
    showError((err as Error)?.message || 'No fue posible iniciar la sesión de soporte.')
    isImpersonating.value = false
  }
}

const isTogglingFeature = ref(false)
async function toggleFeature(key: string) {
  if (lockedFeatureKeys.value.has(key)) return
  isTogglingFeature.value = true
  try {
    await updateBusiness({ business_id: props.business.id, features: { ...rawFeatures.value, [key]: !features.value[key] } })
    success(features.value[key] ? 'Función desactivada' : 'Función activada')
    invalidateBusinesses()
  } catch (err) { showError(translateError(err, 'Error al cambiar')) }
  finally { isTogglingFeature.value = false }
}

const isResettingTerminology = ref(false)
async function confirmResetTerminology() {
  if (!window.confirm(`¿Restablecer la nomenclatura de "${props.business.name}" a la del nicho "${props.business.niche_type}"?`)) return
  isResettingTerminology.value = true
  try {
    await updateBusiness({ business_id: props.business.id, terminology: {} })
    success('Nomenclatura restablecida al nicho')
    invalidateBusinesses()
  } catch (err) { showError(translateError(err, 'Error al restablecer la nomenclatura')) }
  finally { isResettingTerminology.value = false }
}

const registeredNiches = creatableNiches()
const isUnregisteredNiche = computed(() => !!props.business.niche_type && !registeredNiches.some(n => n.id === props.business.niche_type))
const showEditModal = ref(false)
const editFormError = ref('')
const editForm = ref({ name: '', phone: '', address: '', timezone: '', currency: 'USD', niche_type: 'salon' })
function openEdit() {
  editForm.value = { name: props.business.name, phone: props.business.phone ?? '', address: props.business.address ?? '', timezone: props.business.timezone, currency: props.business.currency, niche_type: props.business.niche_type }
  showEditModal.value = true
}
const closeEdit = () => { editFormError.value = ''; showEditModal.value = false }

const { mutateAsync: updateBiz, isPending: isUpdating } = useMutation({
  mutationFn: updateBusiness,
  onSuccess: () => { success('Negocio actualizado'); closeEdit(); invalidateBusinesses() },
  onError: (err) => showError(translateError(err, 'No fue posible actualizar')),
})
const handleEditSubmit = () => {
  if (!editForm.value.name.trim()) { editFormError.value = 'El nombre es requerido'; return }
  updateBiz({ business_id: props.business.id, ...editForm.value, name: editForm.value.name.trim(), phone: editForm.value.phone.trim() || null, address: editForm.value.address.trim() || null })
}

const { mutateAsync: suspendBiz, isPending: isSuspending } = useMutation({ mutationFn: suspendBusiness, onSuccess: () => { success('Servicio suspendido'); invalidateBusinesses() }, onError: (e) => showError(translateError(e, 'Error al suspender')) })
const { mutateAsync: resumeBiz, isPending: isResuming } = useMutation({ mutationFn: resumeBusiness, onSuccess: () => { success('Servicio reactivado'); invalidateBusinesses() }, onError: (e) => showError(translateError(e, 'Error al reactivar')) })
const { mutateAsync: deleteBiz, isPending: isDeleting } = useMutation({ mutationFn: deleteBusiness, onSuccess: () => { success('Negocio eliminado'); invalidateBusinesses(); emit('deleted', props.business.id) }, onError: (e) => showError(translateError(e, 'Error al eliminar')) })
const { mutateAsync: restoreBiz, isPending: isRestoring } = useMutation({ mutationFn: restoreBusiness, onSuccess: () => { success('Negocio restaurado'); invalidateBusinesses() }, onError: (e) => showError(translateError(e, 'Error al restaurar')) })

const confirmSuspend = () => window.confirm(`¿Suspender "${props.business.name}"?`) && suspendBiz(props.business.id)
const confirmResume = () => window.confirm(`¿Reactivar "${props.business.name}"?`) && resumeBiz(props.business.id)
const confirmDelete = () => window.confirm(`¿Eliminar "${props.business.name}"?\n\nEl negocio se ocultará y sus usuarios se desactivarán, pero sus datos NO se borran todavía.`) && deleteBiz(props.business.id)
const confirmRestore = () => window.confirm(`¿Restaurar "${props.business.name}"?`) && restoreBiz(props.business.id)

const showPurgeModal = ref(false)
const purgeConfirmInput = ref('')
const purgeError = ref('')
const openPurge = () => { purgeConfirmInput.value = ''; purgeError.value = ''; showPurgeModal.value = true }
const closePurge = () => { showPurgeModal.value = false }
const { mutateAsync: purgeBiz, isPending: isPurging } = useMutation({
  mutationFn: () => purgeBusiness(props.business.id, purgeConfirmInput.value),
  onSuccess: () => { success('Negocio purgado permanentemente'); closePurge(); invalidateBusinesses(); emit('purged', props.business.id) },
  onError: (err) => { purgeError.value = translateError(err, 'Error al purgar') },
})
const handlePurge = () => { if (purgeConfirmInput.value === props.business.name) purgeBiz() }
</script>
