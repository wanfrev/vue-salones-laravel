<template>
  <ModalBase
    :is-open="true"
    :title="t('crm.newSeller.title')"
    :subtitle="t('crm.newSeller.intro')"
    size="md"
    :is-loading="saving"
    :cancel-text="t('common.cancel')"
    :confirm-text="t('common.save')"
    :loading-text="t('common.saving')"
    @close="emit('close')"
    @confirm="formRef?.requestSubmit()"
  >
    <form ref="formRef" class="space-y-3.5" @submit.prevent="submit">
      <div>
        <label class="mb-1.5 block text-sm font-medium text-text-secondary" for="vend-name">{{ t('crm.seller.name') }}</label>
        <input id="vend-name" v-model="form.name" type="text" required :class="inputClass" />
      </div>
      <div>
        <label class="mb-1.5 block text-sm font-medium text-text-secondary" for="vend-phone">{{ t('crm.seller.phone') }}</label>
        <input id="vend-phone" v-model="form.phone" type="tel" required :class="inputClass" />
      </div>
      <div>
        <label class="mb-1.5 block text-sm font-medium text-text-secondary" for="vend-email">{{ t('crm.seller.email') }}</label>
        <input id="vend-email" v-model="form.email" type="email" required :class="inputClass" />
      </div>
      <div>
        <label class="mb-1.5 block text-sm font-medium text-text-secondary" for="vend-password">{{ t('crm.seller.password') }}</label>
        <input id="vend-password" v-model="form.password" type="password" required minlength="6" :class="inputClass" />
      </div>

      <p v-if="error" class="text-sm text-danger">{{ error }}</p>
    </form>
  </ModalBase>
</template>

<script setup lang="ts">
import { reactive, ref } from 'vue'
import { adminCreateEmployee } from '../../services/adminService'
import { useNotification } from '../../composables/common/useNotification'
import { translateError } from '../../lib/errors'
import { useI18n } from '../../i18n'
import ModalBase from '../common/ModalBase.vue'

defineProps<{ businessId: string | null }>()

const emit = defineEmits<{ close: []; created: [] }>()

const inputClass =
  'w-full rounded-xl border border-border bg-surface-elevated px-3.5 py-2.5 text-base sm:text-sm text-text outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/20'

const { t } = useI18n()
const { success, error: showError } = useNotification()
const formRef = ref<HTMLFormElement | null>(null)

const form = reactive({ name: '', phone: '', email: '', password: '' })
const saving = ref(false)
const error = ref('')

const submit = async () => {
  error.value = ''
  saving.value = true
  try {
    await adminCreateEmployee({
      full_name: form.name.trim(),
      email: form.email.trim(),
      password: form.password,
      phone: form.phone.trim() || undefined,
      role: 'empleado',
      disable_agenda: true,
      disable_inventory_edit: true,
      can_create_appointments: false,
      can_create_clients: false,
      can_access_consultorio: false,
      can_access_dental_clinical: false,
      gabinete_mode: false,
    })
    success(t('crm.seller.created'))
    emit('created')
    emit('close')
  } catch (err) {
    error.value = translateError(err)
    showError(error.value)
  } finally {
    saving.value = false
  }
}
</script>
