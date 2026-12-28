<template>
  <div class="space-y-6">
    <!-- Administradores -->
    <section>
      <div class="mb-3 flex items-center justify-between gap-2">
        <div>
          <h3 class="text-sm font-bold text-text">Administradores</h3>
          <p class="text-[11px] text-text-muted">Entra como soporte, cambia contraseñas o vincula negocios del mismo dueño.</p>
        </div>
        <span class="rounded-full bg-bg-secondary px-2 py-0.5 text-[11px] font-semibold tabular-nums text-text-muted">{{ admins.length }}</span>
      </div>

      <div v-if="adminsLoading" class="h-16 animate-pulse rounded-xl bg-bg-secondary" />
      <div v-else-if="admins.length === 0" class="rounded-xl border border-border-subtle px-4 py-8 text-center text-xs text-text-muted">
        No hay administradores registrados para este negocio.
      </div>
      <ul v-else class="divide-y divide-border-subtle rounded-xl border border-border-subtle">
        <li v-for="admin in admins" :key="admin.id" class="flex flex-wrap items-center gap-3 px-4 py-3">
          <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-primary/10 text-xs font-bold text-primary">
            {{ getInitials(admin.full_name) }}
          </div>
          <div class="min-w-0 flex-1">
            <p class="truncate text-sm font-semibold text-text">{{ admin.full_name }}</p>
            <p class="truncate text-xs text-text-muted">{{ admin.email }}</p>
            <p v-if="admin.linked_businesses?.length" class="mt-0.5 text-[11px] text-text-muted">
              Vinculado con: {{ admin.linked_businesses.map(b => b.business_name).join(', ') }}
              <button type="button" class="ml-1 font-semibold text-danger hover:underline" @click="handleUnlink(admin)">
                Desvincular
              </button>
            </p>
          </div>
          <div class="flex flex-wrap items-center gap-1.5">
            <button
              type="button"
              :disabled="isImpersonatingId === admin.id"
              class="rounded-lg bg-primary/10 px-2.5 py-1.5 text-xs font-semibold text-primary transition-colors hover:bg-primary/20 disabled:opacity-60"
              @click="handleImpersonate(admin)"
            >
              {{ isImpersonatingId === admin.id ? 'Entrando…' : 'Entrar como' }}
            </button>
            <button
              type="button"
              class="rounded-lg border border-border px-2.5 py-1.5 text-xs font-semibold text-text-secondary transition-colors hover:bg-bg-secondary hover:text-text"
              @click="openPasswordModal(admin)"
            >
              Contraseña
            </button>
            <button
              type="button"
              class="rounded-lg border border-border px-2.5 py-1.5 text-xs font-semibold text-text-secondary transition-colors hover:bg-bg-secondary hover:text-text"
              @click="openLinkModal(admin)"
            >
              Vincular
            </button>
          </div>
        </li>
      </ul>
    </section>

    <!-- Sucursales -->
    <section>
      <div class="mb-3 flex items-center justify-between gap-2">
        <div>
          <h3 class="text-sm font-bold text-text">Sucursales</h3>
          <p class="text-[11px] text-text-muted">Ubicaciones físicas registradas para este negocio.</p>
        </div>
        <span class="rounded-full bg-bg-secondary px-2 py-0.5 text-[11px] font-semibold tabular-nums text-text-muted">{{ branches.length }}</span>
      </div>

      <div v-if="branches.length === 0" class="rounded-xl border border-border-subtle px-4 py-6 text-center text-xs text-text-muted">
        Sin sucursales registradas.
      </div>
      <ul v-else class="divide-y divide-border-subtle rounded-xl border border-border-subtle">
        <li v-for="branch in branches" :key="branch.id" class="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5">
          <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
              <p class="text-sm font-semibold text-text">{{ branch.name }}</p>
              <span v-if="branch.is_default" class="text-[10px] font-bold uppercase text-primary">Principal</span>
            </div>
            <p v-if="branch.address || branch.phone" class="mt-0.5 truncate text-[11px] text-text-muted">
              {{ [branch.address, branch.phone].filter(Boolean).join(' · ') }}
            </p>
          </div>
          <span class="inline-flex shrink-0 items-center gap-1.5 text-xs font-semibold" :class="branch.active ? 'text-success' : 'text-danger'">
            <span class="h-1.5 w-1.5 rounded-full bg-current opacity-75" />
            {{ branch.active ? 'Activa' : 'Inactiva' }}
          </span>
        </li>
      </ul>
    </section>

    <!-- Password modal -->
    <ModalBase
      :is-open="showPasswordModal"
      title="Cambiar contraseña"
      :subtitle="targetAdmin ? `${targetAdmin.full_name} · ${targetAdmin.email}` : ''"
      icon="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"
      size="md"
      variant="warning"
      :is-loading="isSavingPassword"
      :is-confirm-disabled="!isPasswordValid"
      confirm-text="Cambiar contraseña"
      loading-text="Cambiando..."
      @close="closePasswordModal"
      @confirm="handleResetPassword"
    >
      <div class="space-y-4">
        <div class="rounded-lg border border-warning/30 bg-warning/5 px-3 py-2.5 text-xs text-text-secondary">
          Al confirmar se reemplaza la contraseña y se cierran las sesiones abiertas de este administrador.
        </div>
        <div>
          <label class="mb-1.5 block text-sm font-medium text-text-secondary">Nueva contraseña</label>
          <div class="flex gap-2">
            <input v-model="newPassword" :type="showPassword ? 'text' : 'password'" placeholder="Mínimo 6 caracteres"
              autocomplete="new-password" class="flex-1 rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text outline-none focus:border-primary" />
            <button type="button" class="shrink-0 rounded-lg border border-border px-3 text-xs font-medium text-text-secondary hover:bg-bg-secondary" @click="showPassword = !showPassword">
              {{ showPassword ? 'Ocultar' : 'Ver' }}
            </button>
            <button type="button" class="shrink-0 rounded-lg border border-border px-3 text-xs font-medium text-text-secondary hover:bg-bg-secondary" @click="generatePassword">
              Generar
            </button>
          </div>
          <p v-if="newPassword && newPassword.length < 6" class="mt-1 text-xs text-danger">Debe tener al menos 6 caracteres.</p>
        </div>
        <div>
          <label class="mb-1.5 block text-sm font-medium text-text-secondary">Confirmar contraseña</label>
          <input v-model="confirmPassword" :type="showPassword ? 'text' : 'password'" placeholder="Repite la contraseña"
            autocomplete="new-password" class="w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text outline-none focus:border-primary" />
          <p v-if="confirmPassword && newPassword !== confirmPassword" class="mt-1 text-xs text-danger">Las contraseñas no coinciden.</p>
        </div>
      </div>
    </ModalBase>

    <!-- Link business modal -->
    <ModalBase
      :is-open="showLinkModal"
      title="Vincular con otro negocio"
      :subtitle="targetAdmin ? `${targetAdmin.full_name} · ${business.name}` : ''"
      icon="M3 21h18M4 21V8l8-5 8 5v13M9 21v-6h6v6"
      size="md"
      :is-loading="isLinking"
      :is-confirm-disabled="!linkTargetAdminId"
      confirm-text="Vincular"
      loading-text="Vinculando..."
      @close="closeLinkModal"
      @confirm="handleLink"
    >
      <div class="space-y-4">
        <p class="text-xs text-text-secondary">
          El dueño podrá cambiar entre este negocio y el que elijas con un selector, sin volver a iniciar sesión. Los datos siguen separados.
        </p>
        <div>
          <label class="mb-1.5 block text-sm font-medium text-text-secondary">Negocio a vincular</label>
          <select v-model="linkTargetBusinessId" class="w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text outline-none focus:border-primary">
            <option value="">Selecciona un negocio</option>
            <option v-for="b in otherBusinesses" :key="b.id" :value="b.id">{{ b.name }}</option>
          </select>
        </div>
        <div v-if="linkTargetBusinessId">
          <label class="mb-1.5 block text-sm font-medium text-text-secondary">Administrador</label>
          <select v-model="linkTargetAdminId" class="w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text outline-none focus:border-primary">
            <option value="">{{ linkTargetAdminsLoading ? 'Cargando...' : 'Selecciona un administrador' }}</option>
            <option v-for="a in linkTargetAdmins" :key="a.id" :value="a.id">{{ a.full_name }} ({{ a.email }})</option>
          </select>
        </div>
      </div>
    </ModalBase>
  </div>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useQuery, useQueryClient } from '@tanstack/vue-query'
import ModalBase from '../common/ModalBase.vue'
import { useNotification } from '../../composables/common/useNotification'
import { startImpersonation } from '../../composables/superadmin/useImpersonation'
import { getInitials } from '../../lib/formatters'
import {
  linkBusinessOwner, listBusinessAdmins, resetBusinessAdminPassword, superadminKeys, unlinkBusinessOwner,
} from '../../services/superadminService'
import { branchesKeys, listBranches } from '../../services/branchesService'
import type { AuthProfile } from '../../types/auth'
import type { Business } from '../../types/database'

const props = defineProps<{
  business: Business
  allBusinesses: Business[]
}>()

const queryClient = useQueryClient()
const { success: showSuccess, error: showError } = useNotification()
const businessId = computed(() => props.business.id)

const { data: adminsData, isLoading: adminsLoading } = useQuery({
  queryKey: computed(() => superadminKeys.businessAdmins(businessId.value)),
  queryFn: () => listBusinessAdmins(businessId.value),
})
const admins = computed<AuthProfile[]>(() => adminsData.value ?? [])

const { data: branchesData } = useQuery({
  queryKey: computed(() => branchesKeys.all(businessId.value)),
  queryFn: () => listBranches(businessId.value),
})
const branches = computed(() => branchesData.value ?? [])

// Impersonation
const isImpersonatingId = ref<string | null>(null)
const handleImpersonate = async (admin: AuthProfile) => {
  if (isImpersonatingId.value) return
  if (!window.confirm(`Vas a entrar como ${admin.full_name}. Podrás volver a tu sesión de superadmin desde el aviso superior. ¿Continuar?`)) return
  isImpersonatingId.value = admin.id
  try {
    await startImpersonation(businessId.value, admin.id)
  } catch (err) {
    showError((err as Error)?.message || 'No fue posible iniciar la sesión de soporte.')
    isImpersonatingId.value = null
  }
}

// Password reset
const targetAdmin = ref<AuthProfile | null>(null)
const showPasswordModal = ref(false)
const newPassword = ref('')
const confirmPassword = ref('')
const showPassword = ref(false)
const isSavingPassword = ref(false)
const isPasswordValid = computed(() => newPassword.value.length >= 6 && newPassword.value === confirmPassword.value)

const openPasswordModal = (admin: AuthProfile) => {
  targetAdmin.value = admin
  newPassword.value = ''
  confirmPassword.value = ''
  showPassword.value = false
  showPasswordModal.value = true
}
const closePasswordModal = () => {
  showPasswordModal.value = false
  targetAdmin.value = null
  newPassword.value = ''
  confirmPassword.value = ''
  showPassword.value = false
}
const generatePassword = () => {
  const alphabet = 'abcdefghijkmnopqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789'
  const bytes = new Uint32Array(14)
  crypto.getRandomValues(bytes)
  const generated = Array.from(bytes, n => alphabet[n % alphabet.length]).join('')
  newPassword.value = generated
  confirmPassword.value = generated
  showPassword.value = true
}
const handleResetPassword = async () => {
  if (!targetAdmin.value || !isPasswordValid.value || isSavingPassword.value) return
  isSavingPassword.value = true
  try {
    await resetBusinessAdminPassword(businessId.value, targetAdmin.value.id, newPassword.value)
    showSuccess(`Contraseña actualizada para ${targetAdmin.value.full_name}.`)
    closePasswordModal()
  } catch (err) {
    showError((err as Error)?.message || 'No fue posible cambiar la contraseña.')
  } finally {
    isSavingPassword.value = false
  }
}

// Link / unlink owner
const showLinkModal = ref(false)
const linkTargetBusinessId = ref('')
const linkTargetAdminId = ref('')
const isLinking = ref(false)

const otherBusinesses = computed(() =>
  props.allBusinesses.filter(b => b.id !== businessId.value && !b.deleted_at),
)
const { data: linkTargetAdminsData, isLoading: linkTargetAdminsLoading } = useQuery({
  queryKey: computed(() => superadminKeys.businessAdmins(linkTargetBusinessId.value)),
  queryFn: () => listBusinessAdmins(linkTargetBusinessId.value),
  enabled: computed(() => !!linkTargetBusinessId.value),
})
const linkTargetAdmins = computed(() => linkTargetAdminsData.value ?? [])
watch(linkTargetAdmins, (list) => {
  linkTargetAdminId.value = list.length === 1 ? list[0].id : ''
})

const openLinkModal = (admin: AuthProfile) => {
  targetAdmin.value = admin
  linkTargetBusinessId.value = ''
  linkTargetAdminId.value = ''
  showLinkModal.value = true
}
const closeLinkModal = () => {
  showLinkModal.value = false
  targetAdmin.value = null
  linkTargetBusinessId.value = ''
  linkTargetAdminId.value = ''
}
const handleLink = async () => {
  if (!targetAdmin.value || !linkTargetAdminId.value || isLinking.value) return
  isLinking.value = true
  try {
    await linkBusinessOwner(targetAdmin.value.id, linkTargetAdminId.value)
    showSuccess('Negocios vinculados correctamente.')
    await queryClient.invalidateQueries({ queryKey: superadminKeys.businessAdmins(businessId.value), exact: false })
    closeLinkModal()
  } catch (err) {
    showError((err as Error)?.message || 'No fue posible vincular los negocios.')
  } finally {
    isLinking.value = false
  }
}
const handleUnlink = async (admin: AuthProfile) => {
  if (!window.confirm(`${admin.full_name} dejará de poder cambiar entre sus negocios vinculados. ¿Continuar?`)) return
  try {
    await unlinkBusinessOwner(admin.id)
    showSuccess('Negocio desvinculado.')
    await queryClient.invalidateQueries({ queryKey: superadminKeys.businessAdmins(businessId.value), exact: false })
  } catch (err) {
    showError((err as Error)?.message || 'No fue posible desvincular el negocio.')
  }
}
</script>
