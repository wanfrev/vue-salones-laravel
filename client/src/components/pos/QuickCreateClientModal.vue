<template>
  <Teleport to="body">
    <div
      v-if="show"
      class="fixed inset-0 z-50 flex items-center justify-center p-4"
      @click.self="close"
    >
      <div class="absolute inset-0 bg-black/60 backdrop-blur-sm"></div>
      <div
        role="dialog"
        aria-modal="true"
        :aria-label="`Nuevo ${clientLabelLower}`"
        class="relative w-full max-w-md rounded-2xl border border-border bg-surface p-5 shadow-2xl"
      >
        <div class="mb-4 flex items-start justify-between gap-3">
          <div>
            <h3 class="text-base font-bold text-text">
              Nuevo {{ clientLabelLower }}
            </h3>
            <p class="mt-0.5 text-xs text-text-muted">
              Se guardará en el sistema y quedará seleccionado para este cobro.
            </p>
          </div>
          <button
            type="button"
            class="rounded-lg p-1.5 text-text-muted transition-colors hover:bg-bg-secondary hover:text-text"
            aria-label="Cerrar"
            @click="close"
          >
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>
        </div>

        <form class="space-y-3.5" @submit.prevent="handleSubmit">
          <div
            v-if="errorMsg"
            class="rounded-xl border border-danger/30 bg-danger/10 px-3 py-2 text-xs text-danger"
          >
            {{ errorMsg }}
          </div>

          <div>
            <label for="quick-client-name" class="mb-1 block text-xs font-semibold text-text-secondary">
              Nombre completo <span class="text-danger">*</span>
            </label>
            <input
              id="quick-client-name"
              ref="nameInputRef"
              v-model="fullName"
              type="text"
              autocomplete="name"
              placeholder="Ej. María Pérez"
              class="w-full rounded-xl border border-border bg-bg-secondary px-3 py-2.5 text-base sm:text-sm text-text outline-none transition-theme placeholder:text-text-muted focus:border-primary focus:ring-2 focus:ring-primary/15"
            />
          </div>

          <div>
            <label for="quick-client-doc" class="mb-1 block text-xs font-semibold text-text-secondary">
              Cédula / Documento
            </label>
            <input
              id="quick-client-doc"
              v-model="documentId"
              type="text"
              maxlength="50"
              placeholder="Ej. V-12345678"
              class="w-full rounded-xl border border-border bg-bg-secondary px-3 py-2.5 text-base sm:text-sm text-text outline-none transition-theme placeholder:text-text-muted focus:border-primary focus:ring-2 focus:ring-primary/15"
            />
          </div>

          <div>
            <label for="quick-client-phone" class="mb-1 block text-xs font-semibold text-text-secondary">
              Número de teléfono <span class="text-danger">*</span>
            </label>
            <input
              id="quick-client-phone"
              v-model="phone"
              type="tel"
              autocomplete="tel"
              placeholder="Ej. 04121234567"
              class="w-full rounded-xl border border-border bg-bg-secondary px-3 py-2.5 text-base sm:text-sm text-text outline-none transition-theme placeholder:text-text-muted focus:border-primary focus:ring-2 focus:ring-primary/15"
            />
          </div>

          <div class="flex items-center justify-end gap-2 pt-2">
            <button
              type="button"
              :disabled="isSaving"
              class="rounded-xl border border-border bg-bg-secondary px-4 py-2.5 text-sm font-medium text-text transition-theme hover:bg-border-subtle disabled:opacity-60"
              @click="close"
            >
              Cancelar
            </button>
            <button
              type="submit"
              :disabled="isSaving"
              class="rounded-xl bg-primary px-4 py-2.5 text-sm font-semibold text-text-inverse transition-theme hover:bg-primary-hover disabled:opacity-60"
            >
              {{ isSaving ? 'Guardando...' : 'Guardar cliente' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </Teleport>
</template>

<script setup lang="ts">
import { computed, nextTick, onUnmounted, ref, watch } from 'vue'
import { useQueryClient } from '@tanstack/vue-query'
import { useBusinessStore } from '../../store/business'
import { useNotification } from '../../composables/common/useNotification'
import { translateError } from '../../lib/errors'
import { createQuickClient, type QuickClientResult } from '../../services/clientesService'
import { validateQuickClientInput } from '../../business/posQuickClient'

const props = withDefaults(defineProps<{
  show: boolean
  initialName?: string
  initialDocumentId?: string
  initialPhone?: string
  branchId?: string | null
}>(), {
  initialName: '',
  initialDocumentId: '',
  initialPhone: '',
  branchId: null,
})

const emit = defineEmits<{
  close: []
  created: [client: QuickClientResult]
}>()

const businessStore = useBusinessStore()
const queryClient = useQueryClient()
const { success } = useNotification()

const clientLabel = computed(() => businessStore.terminology.client)
const clientLabelLower = computed(() => clientLabel.value.toLowerCase())

const nameInputRef = ref<HTMLInputElement | null>(null)
const fullName = ref('')
const documentId = ref('')
const phone = ref('')
const errorMsg = ref('')
const isSaving = ref(false)

const onKeydown = (e: KeyboardEvent) => {
  if (e.key === 'Escape' && props.show && !isSaving.value) {
    e.stopPropagation()
    close()
  }
}

watch(
  () => props.show,
  async (visible) => {
    if (typeof window !== 'undefined') {
      if (visible) window.addEventListener('keydown', onKeydown)
      else window.removeEventListener('keydown', onKeydown)
    }
    if (!visible) return
    fullName.value = props.initialName ?? ''
    documentId.value = props.initialDocumentId ?? ''
    phone.value = props.initialPhone ?? ''
    errorMsg.value = ''
    await nextTick()
    nameInputRef.value?.focus()
  },
)

onUnmounted(() => {
  if (typeof window !== 'undefined') {
    window.removeEventListener('keydown', onKeydown)
  }
})

const close = () => {
  if (isSaving.value) return
  emit('close')
}

const handleSubmit = async () => {
  const validationError = validateQuickClientInput({
    fullName: fullName.value,
    phone: phone.value,
    documentId: documentId.value,
  })
  if (validationError) {
    errorMsg.value = validationError
    return
  }

  isSaving.value = true
  errorMsg.value = ''
  try {
    const created = await createQuickClient({
      fullName: fullName.value,
      phone: phone.value,
      documentId: documentId.value,
    }, props.branchId)

    queryClient.invalidateQueries({ queryKey: ['clientes'], exact: false })
    queryClient.invalidateQueries({ queryKey: ['clients'], exact: false })
    success(`${clientLabel.value} guardado y seleccionado`)
    emit('created', created)
    emit('close')
  } catch (err) {
    errorMsg.value = translateError(err, 'No se pudo guardar el cliente')
  } finally {
    isSaving.value = false
  }
}
</script>
