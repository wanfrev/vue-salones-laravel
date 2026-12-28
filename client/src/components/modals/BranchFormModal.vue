<template>
  <ModalBase
    :is-open="isOpen"
    :title="isEditing ? 'Editar sucursal' : 'Nueva sucursal'"
    :subtitle="isEditing ? 'Modifica los datos de la sucursal' : 'Agrega una nueva ubicación física'"
    icon="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"
    size="sm"
    :is-confirm-disabled="!form.name.trim() || saveMutation.isPending.value"
    confirm-text="Guardar"
    @close="$emit('close')"
    @confirm="handleSubmit"
  >
    <form class="space-y-4" @submit.prevent="handleSubmit">
      <div>
        <label class="mb-1.5 block text-sm font-medium text-text-secondary" for="branch-name">Nombre</label>
        <input
          id="branch-name"
          v-model="form.name"
          type="text"
          class="w-full rounded-xl border border-border bg-surface-elevated px-3.5 py-2.5 text-base sm:text-sm text-text outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/20"
          placeholder="Ej: Salón Bella Vista"
          required
        />
      </div>
      <div>
        <label class="mb-1.5 block text-sm font-medium text-text-secondary" for="branch-address">Dirección</label>
        <input
          id="branch-address"
          v-model="form.address"
          type="text"
          class="w-full rounded-xl border border-border bg-surface-elevated px-3.5 py-2.5 text-base sm:text-sm text-text outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/20"
          placeholder="Calle, número, ciudad"
        />
      </div>
      <div>
        <label class="mb-1.5 block text-sm font-medium text-text-secondary" for="branch-phone">Teléfono</label>
        <input
          id="branch-phone"
          v-model="form.phone"
          type="tel"
          class="w-full rounded-xl border border-border bg-surface-elevated px-3.5 py-2.5 text-base sm:text-sm text-text outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/20"
          placeholder="+58 414 123 4567"
        />
      </div>
      <div class="rounded-xl border border-border bg-bg/60 px-4 py-3">
        <FormToggle v-model="form.isDefault" label="Sucursal principal" />
      </div>
      <p v-if="saveError" class="text-sm text-danger">{{ saveError }}</p>
    </form>
  </ModalBase>
</template>

<script setup lang="ts">
import { ModalBase } from '../common'
import { FormToggle } from '../forms'
import type { BranchFormData } from '../../services/branchesService'

const props = defineProps<{
  isOpen: boolean
  isEditing: boolean
  form: BranchFormData
  saveError: string
  saveMutation: { isPending: { value: boolean } }
}>()

const emit = defineEmits<{
  close: []
  save: []
}>()

const handleSubmit = () => {
  if (!props.form.name.trim() || props.saveMutation.isPending.value) return
  emit('save')
}
</script>
