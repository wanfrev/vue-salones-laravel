<template>
  <ModalBase
    :is-open="open"
    title="Registrar nuevo negocio"
    subtitle="Se crea el negocio con su dueño (administrador) y las funciones que trae su nicho por defecto. Después puedes ajustar las funciones desde su ficha."
    size="lg"
    :is-loading="isCreating"
    confirm-text="Crear negocio e invitar admin"
    loading-text="Creando..."
    @close="close"
    @confirm="handleSubmit"
  >
    <form class="space-y-5" @submit.prevent="handleSubmit">
      <fieldset class="space-y-3 border-0 p-0 m-0 min-w-0">
        <legend class="mb-1 text-xs font-semibold uppercase tracking-wider text-text-muted">Negocio</legend>
        <div>
          <label class="mb-1 block text-xs font-semibold text-text-secondary" for="nb-name">Nombre del negocio</label>
          <input id="nb-name" v-model="form.businessName" type="text" placeholder="Ej: Spa Mimosa" :class="inputClass" />
        </div>
        <div>
          <label class="mb-1 block text-xs font-semibold text-text-secondary" for="nb-niche">Nicho (tipo de negocio)</label>
          <select id="nb-niche" v-model="form.nicheType" :class="inputClass">
            <option value="" disabled>Selecciona un nicho</option>
            <option v-for="n in registeredNiches" :key="n.id" :value="n.id">{{ n.label }}</option>
          </select>
          <p class="mt-1 text-xs text-text-muted">Define qué módulos, nomenclatura y funciones trae el negocio al empezar.</p>
        </div>
      </fieldset>

      <fieldset class="space-y-3 border-0 p-0 m-0 min-w-0 border-t border-border-subtle pt-4">
        <legend class="mb-1 text-xs font-semibold uppercase tracking-wider text-text-muted">Acceso del dueño</legend>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
          <div>
            <label class="mb-1 block text-xs font-semibold text-text-secondary" for="nb-email">Email del dueño</label>
            <input id="nb-email" v-model="form.ownerEmail" type="email" placeholder="dueno@spa.com" :class="inputClass" />
          </div>
          <div>
            <label class="mb-1 block text-xs font-semibold text-text-secondary" for="nb-pass">Contraseña inicial</label>
            <input id="nb-pass" v-model="form.ownerPassword" type="password" autocomplete="new-password" placeholder="Mínimo 6 caracteres" :class="inputClass" />
          </div>
        </div>
      </fieldset>

      <fieldset class="space-y-2 border-0 p-0 m-0 min-w-0 border-t border-border-subtle pt-4">
        <legend class="mb-1 text-xs font-semibold uppercase tracking-wider text-text-muted">Opcional</legend>
        <label class="mb-1 block text-xs font-semibold text-text-secondary" for="nb-link">Vincular a un dueño que ya tiene otro negocio</label>
        <select id="nb-link" v-model="linkedBusinessId" :class="inputClass">
          <option value="">Ninguno — negocio independiente</option>
          <option v-for="b in liveBusinesses" :key="b.id" :value="b.id">{{ b.name }}</option>
        </select>
        <p class="text-xs text-text-muted">
          Ese dueño podrá cambiar entre sus negocios con un selector, sin volver a iniciar sesión.
          Los datos de cada negocio siguen 100% separados.
        </p>
        <select v-if="linkedBusinessId" v-model="form.linkedUserId" :class="inputClass" aria-label="Administrador a vincular">
          <option value="">{{ linkedAdminsLoading ? 'Cargando...' : 'Selecciona un administrador' }}</option>
          <option v-for="a in linkedAdmins" :key="a.id" :value="a.id">{{ a.full_name }} ({{ a.email }})</option>
        </select>
      </fieldset>

      <p v-if="formError" class="flex items-center gap-1 text-xs text-danger">
        <InfoCircleIcon class="h-3.5 w-3.5 shrink-0" />
        {{ formError }}
      </p>
    </form>
  </ModalBase>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { InfoCircleIcon } from '@solar-icons/vue/linear'
import { useNotification } from '../../composables/common/useNotification'
import { createBusinessWithOwner, listBusinessAdmins, superadminKeys } from '../../services/superadminService'
import { translateError } from '../../lib/errors'
import { creatableNiches } from '../../config/niches'
import ModalBase from '../common/ModalBase.vue'

const props = defineProps<{
  open: boolean
  /** Existing (non-deleted) businesses, for the "link to an existing owner" option. */
  liveBusinesses: { id: string; name: string }[]
}>()
const emit = defineEmits<{ (e: 'close'): void; (e: 'created', businessId: string): void }>()

const inputClass =
  'w-full rounded-xl border border-border bg-surface-elevated px-3.5 py-2.5 text-base sm:text-sm text-text placeholder:text-text-muted/60 outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/20'

const { success, error: showError } = useNotification()
const queryClient = useQueryClient()
const registeredNiches = creatableNiches()

const emptyForm = () => ({ businessName: '', ownerEmail: '', ownerPassword: '', nicheType: '', linkedUserId: '' })
const form = ref(emptyForm())
const linkedBusinessId = ref('')
const formError = ref('')

const reset = () => { form.value = emptyForm(); linkedBusinessId.value = ''; formError.value = '' }
const close = () => { reset(); emit('close') }

const { data: linkedAdminsData, isLoading: linkedAdminsLoading } = useQuery({
  queryKey: computed(() => superadminKeys.businessAdmins(linkedBusinessId.value)),
  queryFn: () => listBusinessAdmins(linkedBusinessId.value),
  enabled: computed(() => props.open && !!linkedBusinessId.value),
})
const linkedAdmins = computed(() => linkedAdminsData.value ?? [])

// Un solo administrador es el caso normal — preselecciónalo en vez de obligar a un clic extra.
watch(linkedAdmins, (list) => { form.value.linkedUserId = list.length === 1 ? list[0].id : '' })
watch(linkedBusinessId, () => { form.value.linkedUserId = '' })

const { mutateAsync: createBusiness, isPending: isCreating } = useMutation({
  mutationFn: createBusinessWithOwner,
  onSuccess: (result) => {
    success('Negocio creado correctamente')
    queryClient.invalidateQueries({ queryKey: superadminKeys.businesses(), exact: false }).catch(() => {})
    reset()
    emit('created', result.business.id)
  },
  onError: (err: unknown) => showError(translateError(err, 'No fue posible crear el negocio')),
})

const handleSubmit = async () => {
  formError.value = ''
  if (!form.value.businessName.trim() || !form.value.ownerEmail.trim() || !form.value.ownerPassword.trim()) {
    formError.value = 'Todos los campos son requeridos.'
    return
  }
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.value.ownerEmail.trim())) {
    formError.value = 'El formato del email no es válido.'
    return
  }
  if (form.value.ownerPassword.trim().length < 6) {
    formError.value = 'La contraseña debe tener al menos 6 caracteres.'
    return
  }
  if (linkedBusinessId.value && !form.value.linkedUserId) {
    formError.value = 'Selecciona el administrador del negocio a vincular.'
    return
  }
  await createBusiness({
    businessName: form.value.businessName,
    ownerEmail: form.value.ownerEmail,
    ownerPassword: form.value.ownerPassword,
    nicheType: form.value.nicheType.trim() || undefined,
    linkedUserId: form.value.linkedUserId || undefined,
  })
}
</script>
