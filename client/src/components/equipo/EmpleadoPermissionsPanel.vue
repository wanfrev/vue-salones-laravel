<template>
  <div class="space-y-2.5 pt-2 border-t border-border-subtle">
    <p class="text-xs font-semibold uppercase tracking-wider text-text-secondary">Permisos</p>
    <div class="rounded-xl border border-border bg-bg/60 px-4 divide-y divide-border-subtle">
      <div v-if="formData.systemRole !== 'cajero'" class="py-3">
        <FormToggle
          :model-value="formData.disableAgenda"
          label="Desactivar agenda"
          hint="Oculta Calendario y Agenda para este empleado"
          @update:model-value="update('disableAgenda', $event)"
        />
      </div>

      <div v-if="formData.systemRole !== 'cajero'" class="py-3">
        <FormToggle
          :model-value="formData.canCreateAppointments"
          label="Puede agendar citas"
          hint="Permite crear y gestionar citas desde su perfil"
          @update:model-value="update('canCreateAppointments', $event)"
        />
      </div>

      <div v-if="formData.systemRole !== 'cajero' && features.enable_public_booking" class="py-3">
        <FormToggle
          :model-value="formData.showInPublicBooking"
          label="Visible en reserva pública"
          :hint="`Aparece como opción cuando el ${(terminology.client || 'cliente').toLowerCase()} elige &quot;cualquier ${(terminology.employee || 'empleado').toLowerCase()}&quot; en el link de reserva. Desactívalo para puestos que no atienden ${(terminology.clientPlural || 'clientes').toLowerCase()} (mantenimiento, limpieza, etc).`"
          @update:model-value="update('showInPublicBooking', $event)"
        />
      </div>

      <div v-if="formData.systemRole !== 'cajero'" class="py-3">
        <FormToggle
          :model-value="formData.canCreateClients"
          :label="`Puede crear ${(terminology.clientPlural || 'clientes').toLowerCase()}`"
          :hint="`Permite registrar nuevos ${(terminology.clientPlural || 'clientes').toLowerCase()} desde su perfil`"
          @update:model-value="update('canCreateClients', $event)"
        />
      </div>

      <div v-if="formData.systemRole !== 'cajero' && isPetNicheBusiness" class="py-3">
        <FormToggle
          :model-value="formData.canAccessConsultorio"
          label="Puede ver Consultorio"
          hint="Permite acceder al módulo de historia clínica veterinaria"
          @update:model-value="update('canAccessConsultorio', $event)"
        />
      </div>

      <div v-if="formData.systemRole !== 'cajero' && isDentalNicheBusiness" class="py-3">
        <FormToggle
          :model-value="formData.canAccessDentalClinical"
          label="Puede ver Expediente Dental"
          hint="Permite acceder al odontograma, historia clínica y anexos"
          @update:model-value="update('canAccessDentalClinical', $event)"
        />
      </div>

      <!-- Nicho psicologia: mismo flag de perfil (can_access_dental_clinical, genérico de "expediente
           clínico"), con texto propio. El servidor lo impone en los endpoints clinical.*. -->
      <div v-if="formData.systemRole !== 'cajero' && isClinicalNicheBusiness" class="py-3">
        <FormToggle
          :model-value="formData.canAccessDentalClinical"
          label="Puede ver Expediente Clínico"
          hint="Permite acceder a historias clínicas, notas de sesión, planes y evaluaciones (información confidencial)"
          @update:model-value="update('canAccessDentalClinical', $event)"
        />
      </div>

      <div v-if="formData.systemRole !== 'cajero' && isDentalNicheBusiness && formData.canAccessDentalClinical" class="py-3 pl-4 border-l-2 border-primary/25">
        <FormToggle
          :model-value="formData.gabineteMode"
          label="Modo Gabinete"
          hint="Simplifica su menú a solo Agenda del día y Pacientes — para el odontólogo, no para recepción"
          @update:model-value="update('gabineteMode', $event)"
        />
      </div>

      <!-- Store Permissions -->
      <div v-if="formData.systemRole !== 'encargado' && features.inventario" class="py-3">
        <FormToggle
          :model-value="formData.canAccessInventory"
          label="Puede acceder a Inventario"
          hint="Permite consultar el inventario (solo lectura)"
          @update:model-value="update('canAccessInventory', $event)"
        />
      </div>

      <div v-if="formData.systemRole !== 'encargado' && features.inventario && formData.canAccessInventory" class="py-3 pl-4 border-l-2 border-primary/25">
        <FormToggle
          :model-value="!formData.disableInventoryEdit"
          label="Puede editar inventario"
          hint="Si está apagado, solo puede consultar — no crear, editar ni ajustar stock"
          @update:model-value="update('disableInventoryEdit', !$event)"
        />
      </div>

      <div v-if="formData.systemRole !== 'encargado' && features.inventario && formData.canAccessInventory && !formData.disableInventoryEdit" class="py-3 pl-4 border-l-2 border-primary/25">
        <FormToggle
          :model-value="formData.canAddPurchaseInvoice"
          label="Puede agregar facturas de compra"
          hint="Permite registrar facturas de mercancía entrante y generar su PDF"
          @update:model-value="update('canAddPurchaseInvoice', $event)"
        />
      </div>

      <div v-if="formData.systemRole !== 'encargado' && features.pos" class="py-3">
        <FormToggle
          :model-value="formData.canAccessPos"
          label="Puede acceder al POS"
          hint="Permite procesar ventas en el Punto de Venta"
          @update:model-value="update('canAccessPos', $event)"
        />
      </div>

      <div v-if="formData.systemRole !== 'encargado' && features.proveedores" class="py-3">
        <FormToggle
          :model-value="formData.canAccessSuppliers"
          label="Puede gestionar Proveedores"
          hint="Permite ver y editar la lista de proveedores"
          @update:model-value="update('canAccessSuppliers', $event)"
        />
      </div>

      <div v-if="formData.systemRole !== 'encargado' && isTienda" class="py-3">
        <FormToggle
          :model-value="formData.canAccessFinanzas"
          label="Puede acceder a Finanzas"
          hint="Permite ver el módulo de finanzas de la tienda"
          @update:model-value="update('canAccessFinanzas', $event)"
        />
      </div>

      <div v-if="formData.systemRole !== 'encargado' && isTienda" class="py-3">
        <FormToggle
          :model-value="formData.canAccessRequirements"
          label="Puede acceder a Requerimientos"
          hint="Permite ver y registrar productos faltantes"
          @update:model-value="update('canAccessRequirements', $event)"
        />
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import type { EmpleadoFormData } from '../../types/empleado'
import { FormToggle } from '../forms'

const props = defineProps<{
  formData: EmpleadoFormData
  isPetNicheBusiness: boolean
  isDentalNicheBusiness: boolean
  isClinicalNicheBusiness: boolean
  isTienda: boolean
  features: Record<string, any>
  terminology: Record<string, string>
}>()

const emit = defineEmits<{
  'update:modelValue': [value: EmpleadoFormData]
}>()

const update = <K extends keyof EmpleadoFormData>(key: K, value: EmpleadoFormData[K]) => {
  emit('update:modelValue', { ...props.formData, [key]: value })
}
</script>
