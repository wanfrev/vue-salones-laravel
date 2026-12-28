<template>
  <ModalBase
    :is-open="isOpen"
    :title="isEditing ? `Editar ${terminology.client}` : `Nuevo ${terminology.client}`"
    :subtitle="isEditing ? `Editando a ${formData.name}` : `Agrega un nuevo ${terminology.client.toLowerCase()} a tu base de datos`"
    :icon="isEditing ? 'M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z' : 'M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z'"
    :size="hasRightPanel ? 'xl' : 'lg'"
    :is-loading="isLoading || isSaving"
    :is-confirm-disabled="!isFormValid || isSaving"
    :confirm-text="`Guardar ${terminology.client}`"
    @close="close"
    @confirm="handleSubmit"
  >
    <form @submit.prevent="handleSubmit" novalidate>
      <div :class="['grid grid-cols-1 gap-6 min-w-0', hasRightPanel ? 'lg:grid-cols-2' : '']">
        <!-- COLUMNA IZQUIERDA: Contacto / Información básica -->
        <div class="space-y-4 min-w-0">
          <p class="text-xs font-semibold uppercase tracking-wider text-text-secondary">Contacto</p>

          <FormInput
            v-model="formData.name"
            :label="isPet ? `Nombre del ${terminology.owner || 'Dueño'}` : 'Nombre completo'"
            placeholder="Ej: María González"
            required
            prefix-icon="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"
            :error="errors.name"
            @blur="handleBlur('name')"
          />

          <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <FormInput
              v-model="formData.phone"
              label="Teléfono"
              type="tel"
              placeholder="+58 412 1234567"
              required
              prefix-icon="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"
              :error="errors.phone"
              @blur="handleBlur('phone')"
            />

            <FormInput
              v-model="formData.email"
              label="Email"
              type="email"
              placeholder="maria@email.com"
              prefix-icon="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207"
              :error="errors.email"
              @blur="handleBlur('email')"
            />
          </div>

          <div class="space-y-1.5">
            <div class="flex items-end gap-2">
              <FormInput
                v-model="formData.code"
                label="Código de identificación (opcional)"
                placeholder="Ej: MG-482"
                prefix-icon="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-5 5a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 9V4a1 1 0 011-1z"
                :error="errors.code"
                class="flex-1"
              />
              <button
                type="button"
                class="shrink-0 rounded-xl border border-border bg-surface px-3.5 py-2.5 text-sm font-medium text-primary transition-theme hover:bg-bg-secondary disabled:cursor-not-allowed disabled:opacity-40"
                :disabled="!formData.name.trim()"
                title="Sugerir código a partir del nombre"
                @click="suggestCode"
              >
                Sugerir
              </button>
            </div>
            <p class="text-xs text-text-muted">Te ayuda a buscar o reconocer al {{ terminology.client.toLowerCase() }} rápido. No es obligatorio ni sigue un formato fijo.</p>
          </div>

          <FormInput
            v-if="!isPet"
            :model-value="birthdayDisplay(formData.birthday)"
            label="Cumpleaños"
            placeholder="DD/MM/AAAA"
            prefix-icon="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"
            :error="errors.birthday"
            @update:model-value="formData.birthday = birthdayParse($event as string)"
          />

          <FormTextarea
            v-model="formData.notes"
            label="Notas / Preferencias"
            :placeholder="notesPlaceholder"
            :rows="3"
            :error="errors.notes"
          />

          <div class="space-y-4 border-t border-border-subtle pt-4">
            <p class="text-xs font-semibold uppercase tracking-wider text-text-secondary">Identificación y contacto <span class="font-normal normal-case text-text-muted">(opcional)</span></p>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
              <FormInput v-model="formData.middleName" label="Segundo nombre" placeholder="Ej: Isabel" />
              <FormInput v-model="formData.lastName" label="Primer apellido" placeholder="Ej: González" />
              <FormInput v-model="formData.secondLastName" label="Segundo apellido" placeholder="Ej: Pérez" />
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
              <FormInput v-model="formData.documentId" label="Cédula / documento de identidad" placeholder="Ej: V-12345678" :error="errors.documentId" />
              <FormInput v-model="formData.emergencyPhone" label="Teléfono de emergencia" type="tel" placeholder="+58 412 1234567" />
            </div>

            <FormInput v-model="formData.medicalInsurance" label="Seguro médico" placeholder="Ej: Seguros Caracas, póliza 12345" />
          </div>
        </div>

        <!-- COLUMNA DERECHA: Ficha técnica (solo si el nicho tiene ficha o mascotas) -->
        <div v-if="hasRightPanel" class="border-t border-border-subtle pt-5 lg:border-t-0 lg:border-l lg:border-border-subtle lg:pt-0 lg:pl-6 min-w-0">
          <template v-if="nicheConfig">
            <p class="text-xs font-semibold uppercase tracking-wider text-text-secondary mb-4">Ficha técnica</p>
            <NicheFields
              :config="nicheConfig"
              :values="nicheValues"
              :terminology="terminology"
              :pet-list="pets"
              :show-vet-fields="isVet"
              embedded
              @update="onNicheFieldUpdate"
              @update:petList="onPetListUpdate"
            />
          </template>
          <template v-else-if="isPet">
            <p class="text-xs font-semibold uppercase tracking-wider text-text-secondary mb-4">{{ terminology.petPlural || 'Mascotas' }}</p>
            <PetListEditor
              :model-value="pets"
              :terminology="terminology"
              :show-vet-fields="isVet"
              @update:model-value="onPetListUpdate"
            />
          </template>
        </div>
      </div>

      <div v-if="isEditing" class="border-t border-border-subtle mt-6 pt-4 flex items-center justify-end">
        <button
          type="button"
          class="rounded-xl border border-danger/30 px-4 py-2 text-sm font-semibold text-danger transition-theme hover:bg-danger/10"
          @click="confirmDelete"
        >
          Eliminar {{ terminology.client.toLowerCase() }}
        </button>
      </div>
    </form>

  </ModalBase>
</template>

<script setup lang="ts">
import { reactive, ref, computed, watch } from 'vue'
import { useModal } from '../../composables/common/useModal'
import { useNotification } from '../../composables/common/useNotification'
import { useBusinessStore } from '../../store/business'
import { useFormValidation } from '../../composables/common/useFormValidation'
import { clienteFormSchema } from '../../lib/validation'
import type { Cliente, ClienteFormData, PetFormData } from '../../types/cliente'
import ModalBase from '../common/ModalBase.vue'
import { FormInput, FormTextarea } from '../forms'
import NicheFields from '../clients/NicheFields.vue'
import PetListEditor from '../clients/PetListEditor.vue'
import { getNicheConfig, isPetNiche, isVetNiche } from '../../config/nicheFields'
import { isPatientNiche, isTiendaNiche } from '../../config/niches'
import { confirmAction } from '../../lib/confirmDialog'
import { listPetsByClient } from '../../services/petService'

const MODAL_ID = 'cliente-form-modal'

defineProps<{
  isSaving?: boolean
}>()

const emit = defineEmits<{
  save: [cliente: ClienteFormData & { id?: string }]
  delete: [clienteId: string]
}>()

const { isOpen, modalData, close } = useModal(MODAL_ID)
const { error: showError } = useNotification()
const businessStore = useBusinessStore()

const terminology = computed(() => businessStore.terminology)
const nicheType = computed(() => businessStore.nicheType)

const isLoading = ref(false)

const isEditing = computed(() => !!modalData.value?.cliente)

const defaultFormData: ClienteFormData = {
  name: '',
  phone: '',
  email: '',
  code: '',
  notes: '',
  birthday: '',
  preferredServices: [],
  metadata: {},
  middleName: '',
  lastName: '',
  secondLastName: '',
  documentId: '',
  medicalInsurance: '',
  emergencyPhone: '',
}

const formData = ref<ClienteFormData>({ ...defaultFormData })
const nicheValues = reactive<Record<string, string>>({})
const pets = ref<PetFormData[]>([])

const { errors, isValid, validate, clearErrors, handleBlur } = useFormValidation(clienteFormSchema as any, formData) as any as ReturnType<typeof useFormValidation>

const isFormValid = computed(() => {
  return formData.value.name.trim().length >= 2 && formData.value.phone.trim().length >= 8
})

const nicheConfig = computed(() => getNicheConfig(nicheType.value))

const isPet = computed(() => isPetNiche(nicheType.value))
const isVet = computed(() => isVetNiche(nicheType.value))
const isDental = computed(() => isPatientNiche(nicheType.value))
const isTienda = computed(() => isTiendaNiche(nicheType.value))
const hasRightPanel = computed(() => Boolean(nicheConfig.value) || isPet.value)
const notesPlaceholder = computed(() => {
  if (isDental.value) return 'Alergias, medicamentos e indicaciones especiales...'
  if (isPet.value) return 'Alergias, comportamiento e indicaciones especiales...'
  if (isTienda.value) return 'Preferencias, tallas o indicaciones especiales...'
  return 'Alergias, preferencias o indicaciones especiales...'
})

function birthdayDisplay(value: string | undefined): string {
  if (!value) return ''
  const s = String(value)
  if (/^\d{4}-\d{2}-\d{2}$/.test(s)) {
    const [y, m, d] = s.split('-')
    return `${d}/${m}/${y}`
  }
  return s
}

function birthdayParse(value: string): string {
  if (!value.trim()) return ''
  if (/^\d{2}\/\d{2}\/\d{4}$/.test(value.trim())) {
    const [d, m, y] = value.trim().split('/')
    return `${y}-${m}-${d}`
  }
  return value
}

function suggestCode() {
  const parts = formData.value.name.trim().split(/\s+/).filter(Boolean)
  if (parts.length === 0) return
  const first = parts[0][0] ?? ''
  const last = parts.length > 1 ? parts[parts.length - 1][0] : ''
  const initials = (first + last).toUpperCase()
  const suffix = String(Math.floor(Math.random() * 900) + 100)
  formData.value.code = `${initials}-${suffix}`
}

const onNicheFieldUpdate = (key: string, value: string) => {
  nicheValues[key] = value
}

const onPetListUpdate = (newPets: PetFormData[]) => {
  pets.value = newPets
}

const loadPets = async (clientId: string) => {
  try {
    const serverPets = await listPetsByClient(clientId)
    pets.value = serverPets.map(p => {
      const petObj: PetFormData = {
        id: p.id,
        name: p.name,
        breed: p.breed ?? '',
        weight: p.weight ?? '',
        birthday: p.birthday ? p.birthday.split('T')[0] : '',
        notes: p.notes ?? '',
      }
      const meta = p.metadata
      if (meta !== null && meta !== undefined && !(Array.isArray(meta) && meta.length === 0)) {
        petObj.metadata = meta as Record<string, unknown>
      }
      return petObj
    })
  } catch {
    pets.value = []
  }
}

watch(
  [isOpen, () => modalData.value?.cliente],
  ([open, cliente]) => {
    if (!open) return
    if (cliente) {
      const meta = cliente.metadata ?? {} as Record<string, string>
      for (const key of Object.keys(nicheValues)) {
        delete nicheValues[key]
      }
      formData.value = {
        name: cliente.name || '',
        phone: cliente.phone || '',
        email: (cliente.email || '').trim(),
        code: (cliente.code || '').trim(),
        notes: cliente.notes || '',
        birthday: cliente.birthday || '',
        preferredServices: cliente.preferredServices || [],
        metadata: { ...meta },
        middleName: cliente.middleName || '',
        lastName: cliente.lastName || '',
        secondLastName: cliente.secondLastName || '',
        documentId: (cliente.documentId || '').trim(),
        medicalInsurance: cliente.medicalInsurance || '',
        emergencyPhone: cliente.emergencyPhone || '',
      }
      Object.assign(nicheValues, meta)
      if (isPet.value && cliente.id) {
        pets.value = []
        loadPets(cliente.id)
      } else {
        pets.value = cliente.pets ?? []
      }
    } else {
      formData.value = { ...defaultFormData, metadata: {} }
      for (const key of Object.keys(nicheValues)) {
        delete nicheValues[key]
      }
      pets.value = []
    }
    clearErrors()
  },
  { immediate: true }
)

const handlePetValidation = (): boolean => {
  if (isPet.value) {
    const activePets = pets.value.filter(p => !p._delete)
    if (activePets.length === 0) {
      showError(`Debes agregar al menos una ${terminology.value.pet?.toLowerCase() || 'mascota'}`)
      return false
    }
    for (const pet of activePets) {
      if (!pet.name?.trim()) {
        showError(`Todas las ${terminology.value.pet?.toLowerCase() || 'mascotas'} deben tener nombre`)
        return false
      }
    }
  }
  return true
}

const isValidEmail = (email: string): boolean => {
  const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/
  return emailRegex.test(email)
}

const confirmDelete = async () => {
  const id = modalData.value?.cliente?.id
  if (!id) return
  const name = formData.value.name
  const msg = `¿Eliminar a "${name}"?\n\nSe eliminarán todos sus datos. Esta acción no se puede deshacer.`
  if (await confirmAction(msg)) {
    emit('delete', id)
  }
}

const handleSubmit = () => {
  if (!isFormValid.value) return
  if (!validate()) {
    const firstError = Object.values(errors.value || {}).find((v): v is string => typeof v === 'string' && v.length > 0)
    if (firstError) showError(firstError)
    return
  }
  if (!handlePetValidation()) return

  const nicheMeta: Record<string, unknown> = { ...nicheValues }
  if (isPet.value) {
    for (const key of Object.keys(nicheMeta)) {
      if (!nicheMeta[key]) delete nicheMeta[key]
    }
  }

  const clienteData: ClienteFormData & { id?: string } = {
    ...formData.value,
    metadata: {
      ...formData.value.metadata,
      ...nicheMeta,
    },
    pets: isPet.value ? [...pets.value] : undefined,
  }

  if (modalData.value?.cliente?.id) {
    clienteData.id = modalData.value.cliente.id
  }

  emit('save', clienteData)
}

const open = (cliente?: Cliente) => {
  useModal(MODAL_ID).open({ cliente })
}

defineExpose({
  open,
  close,
  isOpen,
})
</script>
