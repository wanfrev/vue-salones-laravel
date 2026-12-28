<template>
  <ModalBase
    :is-open="isOpen"
    :title="isEditing ? `Editar ${t.appointment}` : `Nueva ${t.appointment}`"
    :subtitle="isEditing ? `Modifica los detalles de la ${t.appointment.toLowerCase()}` : `Agenda una nueva ${t.appointment.toLowerCase()} para un ${t.client.toLowerCase()}`"
    :icon="isEditing ? 'M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z' : 'M12 6v6m0 0v6m0-6h6m-6 0H6'"
    size="xl"
    :is-loading="isLoading"
    :is-confirm-disabled="isReadOnly || !isFormValid || saveInProgress"
    :confirm-text="confirmButtonLabel"
    @close="handleClose"
    @confirm="formRef?.requestSubmit()"
  >
    <form ref="formRef" @submit.prevent="handleSubmit" novalidate class="space-y-5">
      <p v-if="isReadOnly" class="rounded-lg bg-bg-secondary px-3 py-2 text-xs text-text-muted">
         Solo puedes ver esta {{ t.appointment.toLowerCase() }} — tu perfil no tiene permiso para agendar/editar {{ t.appointmentPlural.toLowerCase() }}.
      </p>
      <!-- Disables every input/select/textarea/button below in one shot (native <fieldset>
           behavior) rather than threading :disabled through every field individually — the
           backend's appointments-edit gate is what actually blocks the write, this is just the
           UI half so it doesn't read as editable and then 403 on submit. -->
      <fieldset :disabled="isReadOnly" class="border-0 p-0 m-0 min-w-0 space-y-5">
      <!-- BLOQUE 1: DATOS GENERALES -->
      <div class="space-y-3">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
          <CitaClientSearch
            v-model="formData.clientName"
            v-model:client-phone="formData.clientPhone"
            :business-id="businessId"
            :branch-id="branchId"
            :t="t"
            :can-create-clients="canCreateClients"
            :error="errors.clientName"
            @blur="handleBlur('clientName')"
            @select-client="onClientSelected"
          />
          <FormInput v-if="!hidePhoneFromEmployee" v-model="formData.clientPhone" label="Teléfono" type="tel" placeholder="+58 412 1234567" required
            prefix-icon="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"
            :error="errors.clientPhone" 
            @blur="handleBlur('clientPhone')" />
        </div>
         <FormInput v-if="!hidePhoneFromEmployee && !formData.clientId" v-model="formData.clientEmail" label="Correo Electrónico (Opcional)" type="email" :placeholder="`${t.client.toLowerCase()}@correo.com`"
            prefix-icon="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
        <FormDropdown
          v-if="showPetSelector"
          :model-value="formData.petId ?? ''"
          :label="t.pet"
          :placeholder="`Seleccionar ${(t.pet || 'mascota').toLowerCase()}`"
          :options="petOptions"
          size="sm"
          @update:model-value="formData.petId = String($event)"
        />
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-[1fr_160px]">
          <div class="space-y-3">
            <FormInput v-model="formData.date" label="Fecha" type="date" required
              prefix-icon="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" :error="errors.date" 
              @blur="handleBlur('date')" />
            <FormTime v-model="formData.time" label="Hora" required :error="errors.time" 
              @blur="handleBlur('time')" />
          </div>
          <FormDropdown v-model="formData.status" label="Estado" :options="statusOptions" required :error="errors.status" />
        </div>
      </div>

      <!-- BLOQUE 2: TABLA DE SERVICIOS -->
      <div class="space-y-2.5 border-t border-border-subtle pt-4">
        <div class="flex items-center justify-between gap-2">
          <label class="text-xs font-semibold uppercase tracking-wider text-text-secondary">{{ t.servicePlural }}</label>
          <button type="button" @click="addServiceRow" class="flex items-center gap-1.5 rounded-xl border border-primary/30 px-3 py-1.5 text-xs font-semibold text-primary hover:bg-primary/5 transition-colors">
            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6m0 0v6m0-6h6m-6 0H6" /></svg>
            Agregar {{ t.service.toLowerCase() }}
          </button>
        </div>
        <div class="hidden sm:grid grid-cols-[2fr_1.4fr_1fr_92px_68px_36px_36px] gap-2 px-1">
          <span class="text-xs font-medium text-text-muted uppercase tracking-wider">{{ t.service }}</span>
          <span class="text-xs font-medium text-text-muted uppercase tracking-wider">{{ t.employee }}</span>
          <span class="text-xs font-medium text-text-muted uppercase tracking-wider">Asistente</span>
          <span class="text-xs font-medium text-text-muted uppercase tracking-wider text-right">Precio</span>
          <span class="text-xs font-medium text-text-muted uppercase tracking-wider text-right">Min</span>
          <span></span><span></span>
        </div>

        <div v-for="(row, index) in serviceRows" :key="index" class="rounded-xl border border-border bg-bg/60">
          <div class="grid grid-cols-1 sm:grid-cols-[2fr_1.4fr_1fr_92px_68px_36px_36px] gap-2 p-2.5 items-start">
            <div class="min-w-0">
              <span class="mb-1 block text-xs font-medium text-text-muted sm:hidden">{{ t.service }}</span>
              <FormDropdown :model-value="row.serviceId" :placeholder="`Seleccionar ${t.service.toLowerCase()}`" :options="serviceOptions" :error="getRowError(index, 'serviceId')" size="sm" searchable @update:model-value="updateServiceRow(index, 'serviceId', $event)" />
            </div>
            <div class="min-w-0">
              <span class="mb-1 block text-xs font-medium text-text-muted sm:hidden">{{ t.employee }}</span>
              <FormDropdown :model-value="row.employeeId" :placeholder="t.employee" :options="employeeOptions" :error="getRowError(index, 'employeeId')" size="sm" searchable @update:model-value="updateServiceRow(index, 'employeeId', $event)" />
            </div>
            <div class="min-w-0">
              <span class="mb-1 block text-xs font-medium text-text-muted sm:hidden">Asistente</span>
              <FormDropdown :model-value="row.assistantEmployeeId" placeholder="Sin asist." :options="assistantOptions" :error="getRowError(index, 'assistantEmployeeId')" size="sm" @update:model-value="updateServiceRow(index, 'assistantEmployeeId', $event)" />
            </div>
            <div>
              <span class="mb-1 block text-xs font-medium text-text-muted sm:hidden">Precio ($)</span>
              <div class="relative"><span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-text-muted text-sm font-medium">$</span>
                <input :value="String(row.price)" @input="setRowPrice(index, ($event.target as HTMLInputElement).value)" type="number" min="0" step="0.01" class="w-full rounded-xl border bg-surface text-text tabular-nums outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/20 py-1.5 pl-6 pr-2 text-base sm:text-sm border-border hover:border-border-strong text-right" />
              </div>
              <p v-if="getRowError(index, 'price')" class="text-xs text-danger mt-0.5">{{ getRowError(index, 'price') }}</p>
            </div>
            <div>
              <span class="mb-1 block text-xs font-medium text-text-muted sm:hidden">Min</span>
              <input :value="String(row.duration)" @input="setRowDuration(index, ($event.target as HTMLInputElement).value)" type="number" class="w-full rounded-xl border bg-surface text-text tabular-nums outline-none transition-theme focus:border-primary focus:ring-2 focus:ring-primary/20 py-1.5 px-2 text-base sm:text-sm border-border hover:border-border-strong text-right" />
            </div>
            <div class="flex items-center justify-end gap-1 sm:contents">
              <button v-if="!disableCommissionEdit && (getEmployeeDefaultPercentage(row.employeeId) != null || isServiceFixedCommission(row.serviceId) || row.assistantEmployeeId)" type="button" @click="toggleCommissionDetail(index)" class="flex h-9 w-9 sm:h-8 sm:w-8 items-center justify-center rounded-xl transition-colors" :class="commissionDetailOpen.has(index) ? 'bg-primary/10 text-primary' : 'text-text-muted hover:bg-bg-secondary hover:text-text'" :title="commissionDetailOpen.has(index) ? 'Ocultar comisión' : 'Personalizar comisión'" :aria-label="commissionDetailOpen.has(index) ? 'Ocultar comisión' : 'Personalizar comisión'">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
              </button>
              <span v-else class="hidden sm:block sm:w-8"></span>
              <button v-if="serviceRows.length > 1" type="button" @click="removeServiceRow(index)" class="flex h-9 w-9 sm:h-8 sm:w-8 items-center justify-center rounded-xl text-text-muted hover:bg-danger/10 hover:text-danger transition-colors" title="Eliminar servicio" aria-label="Eliminar servicio">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
              </button>
              <span v-else class="hidden sm:block sm:w-8"></span>
            </div>
          </div>

          <!-- Commission panel -->
          <div v-if="!disableCommissionEdit && commissionDetailOpen.has(index) && (getEmployeeDefaultPercentage(row.employeeId) != null || isServiceFixedCommission(row.serviceId) || row.assistantEmployeeId)" class="border-t border-border-subtle px-3 py-2.5 space-y-3 bg-surface rounded-b-xl">
            <!-- Employee Commission -->
            <div class="flex items-center gap-3 text-xs flex-wrap">
              <span class="text-text-muted font-medium w-20">{{ t.employee }}:</span>
              <div class="flex items-center gap-2 border-l border-border pl-3">
                <label class="flex items-center gap-1 cursor-pointer">
                  <input type="radio" :name="'emp_comm_type_' + index" :value="false" :checked="!getIsEmployeeFixedOverride(index)" @change="setEmployeeCommType(index, 'percent')" class="text-primary focus:ring-primary h-3.5 w-3.5" /> %
                </label>
                <label class="flex items-center gap-1 cursor-pointer">
                  <input type="radio" :name="'emp_comm_type_' + index" :value="true" :checked="getIsEmployeeFixedOverride(index)" @change="setEmployeeCommType(index, 'fixed')" class="text-primary focus:ring-primary h-3.5 w-3.5" /> Monto fijo
                </label>
              </div>
              
              <input v-if="!getIsEmployeeFixedOverride(index)" :value="getEmployeePercentageOverrideValue(index)" @input="setEmployeePercentageOverride(index, ($event.target as HTMLInputElement).value)" type="number" min="0" max="100" placeholder="%" class="w-16 rounded-lg border border-border bg-bg px-2 py-1 text-base sm:text-xs tabular-nums text-text focus:border-primary focus:ring-1 focus:ring-primary" />
              <div v-else class="relative">
                <span class="pointer-events-none absolute left-2 top-1/2 -translate-y-1/2 text-text-muted">$</span>
                <input :value="getEmployeeAmountOverrideValue(index)" @input="setEmployeeAmountOverride(index, ($event.target as HTMLInputElement).value)" type="number" min="0" step="0.01" placeholder="0.00" class="w-24 rounded-lg border border-border bg-bg pl-5 pr-2 py-1 text-base sm:text-xs tabular-nums text-text focus:border-primary focus:ring-1 focus:ring-primary" />
              </div>
            </div>

            <!-- Assistant Commission -->
            <div v-if="row.assistantEmployeeId" class="flex items-center gap-3 text-xs flex-wrap">
              <span class="text-text-muted font-medium w-20">Asistente:</span>
              <div class="flex items-center gap-2 border-l border-border pl-3">
                <label class="flex items-center gap-1 cursor-pointer">
                  <input type="radio" :name="'asst_comm_type_' + index" :value="false" :checked="!getIsAssistantFixedOverride(index)" @change="setAssistantCommType(index, 'percent')" class="text-primary focus:ring-primary h-3.5 w-3.5" /> %
                </label>
                <label class="flex items-center gap-1 cursor-pointer">
                  <input type="radio" :name="'asst_comm_type_' + index" :value="true" :checked="getIsAssistantFixedOverride(index)" @change="setAssistantCommType(index, 'fixed')" class="text-primary focus:ring-primary h-3.5 w-3.5" /> Monto fijo
                </label>
              </div>
              
              <input v-if="!getIsAssistantFixedOverride(index)" :value="getAssistantPercentageValue(index)" @input="setAssistantPercentage(index, ($event.target as HTMLInputElement).value)" type="number" min="0" max="100" placeholder="%" class="w-16 rounded-lg border border-border bg-bg px-2 py-1 text-base sm:text-xs tabular-nums text-text focus:border-primary focus:ring-1 focus:ring-primary" />
              <div v-else class="relative">
                <span class="pointer-events-none absolute left-2 top-1/2 -translate-y-1/2 text-text-muted">$</span>
                <input :value="getAssistantAmountOverrideValue(index)" @input="setAssistantAmountOverride(index, ($event.target as HTMLInputElement).value)" type="number" min="0" step="0.01" placeholder="0.00" class="w-24 rounded-lg border border-border bg-bg pl-5 pr-2 py-1 text-base sm:text-xs tabular-nums text-text focus:border-primary focus:ring-1 focus:ring-primary" />
              </div>
            </div>

            <div class="flex justify-end gap-2 border-t border-border-subtle pt-2">
              <button type="button" @click="cancelCommissionDetail(index)" class="rounded-lg px-2.5 py-1 text-xs font-semibold text-text-muted hover:bg-bg-secondary hover:text-text transition-colors">
                Cancelar
              </button>
              <button type="button" @click="confirmCommissionDetail(index)" class="rounded-lg bg-primary px-2.5 py-1 text-xs font-semibold text-text-inverse hover:bg-primary-hover transition-colors">
                Guardar
              </button>
            </div>
          </div>
        </div>

        <!-- Totales -->
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-primary/15 bg-primary-light/70 px-4 py-3">
          <div class="flex items-center gap-2">
            <span class="text-sm font-semibold text-text">Total:</span>
            <DualAmount :amount="totalPrice" orientation="inline" size="sm" primary-class="text-primary font-bold tabular-nums" />
          </div>
          <div class="flex items-center gap-1.5">
            <span class="text-sm font-medium text-text-muted">Duración:</span>
            <input :value="editableDuration" @input="onTotalDurationChange(($event.target as HTMLInputElement).value)" @blur="onTotalDurationBlur" type="number" class="w-16 rounded-lg border border-border bg-surface px-2 py-1 text-base sm:text-sm font-semibold text-text text-center tabular-nums outline-none focus:border-primary" />
            <span class="text-sm text-text-muted">min</span>
          </div>
        </div>
      </div>

      <!-- BLOQUE 3: NOTAS -->
      <div class="border-t border-border-subtle pt-4">
        <FormTextarea v-model="formData.notes" label="Notas" :placeholder="`Notas adicionales sobre la ${t.appointment.toLowerCase()}...`" :rows="2" :error="errors.notes" />
      </div>

      <!-- BLOQUE HISTORIA CLÍNICA VETERINARIA -->
      <div v-if="showPetSelector && formData.petId" class="space-y-4 border-t border-border-subtle pt-4">
        <div class="flex items-center gap-2">
          <svg class="h-4 w-4 text-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
          </svg>
          <h3 class="text-xs font-semibold uppercase tracking-wider text-text-secondary">Historia Clínica Específica</h3>
        </div>
        
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <FormInput v-model="formData.clinicalHistory['Oftálmico']" label="Oftálmico / Ojos" placeholder="Hallazgos..." />
          <FormInput v-model="formData.clinicalHistory['Otológico']" label="Otológico / Oídos" placeholder="Hallazgos..." />
          <FormInput v-model="formData.clinicalHistory['Tegumentario']" label="Tegumentario / Piel" placeholder="Hallazgos..." />
          <FormInput v-model="formData.clinicalHistory['Músculo-Esquelético']" label="Músculo-Esquelético" placeholder="Hallazgos..." />
          <FormInput v-model="formData.clinicalHistory['Respiratorio']" label="Respiratorio" placeholder="Hallazgos..." />
          <FormInput v-model="formData.clinicalHistory['Cardiovascular']" label="Cardiovascular" placeholder="Hallazgos..." />
          <FormInput v-model="formData.clinicalHistory['Gastrointestinal']" label="Gastrointestinal" placeholder="Hallazgos..." />
          <FormInput v-model="formData.clinicalHistory['Genitourinario']" label="Genitourinario" placeholder="Hallazgos..." />
          <FormInput v-model="formData.clinicalHistory['Nervioso']" label="Nervioso / Neurológico" placeholder="Hallazgos..." />
          <FormInput v-model="formData.clinicalHistory['Linfático']" label="Linfático / Inmunológico" placeholder="Hallazgos..." />
        </div>
        <FormTextarea v-model="formData.clinicalHistory['Otros']" label="Otros diagnósticos" placeholder="Cualquier otro hallazgo relevante..." :rows="2" />
        
        <div class="border-t border-border-subtle pt-4">
          <FormTextarea v-model="formData.treatment" label="Tratamiento" placeholder="Procedimiento, medicamentos, indicaciones..." :rows="3" />
        </div>
      </div>

      <!-- BLOQUE 4: PRODUCTOS / INSUMOS ASOCIADOS (Vet y Odontología) -->
      <div v-if="showAssociatedProducts" class="space-y-3 border-t border-border-subtle pt-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div>
            <label class="text-xs font-semibold uppercase tracking-wider text-text-secondary">Productos / Insumos a usar en la cita</label>
            <p class="text-xs text-text-muted">Se cargarán automáticamente al cobrar en el Punto de Venta (el empleado no gana comisión por productos).</p>
          </div>
          <button type="button" @click="addAssociatedProductRow" class="flex items-center gap-1.5 rounded-xl border border-primary/30 px-3 py-1.5 text-xs font-semibold text-primary hover:bg-primary/5 transition-colors">
            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6m0 0v6m0-6h6m-6 0H6" /></svg>
            Agregar producto
          </button>
        </div>

        <div v-if="formData.associatedProducts && formData.associatedProducts.length > 0" class="space-y-2">
          <div v-for="(pRow, pIdx) in formData.associatedProducts" :key="pIdx" class="flex flex-wrap sm:flex-nowrap items-center gap-2 rounded-xl border border-border bg-bg/60 p-2.5">
            <div class="w-full sm:flex-1 min-w-0">
              <select :value="pRow.productId" @change="updateAssociatedProductRow(pIdx, 'productId', ($event.target as HTMLSelectElement).value)" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-base sm:text-sm text-text outline-none transition-theme focus:border-primary">
                <option value="">-- Seleccionar producto --</option>
                <option v-for="prod in availableProducts" :key="prod.id" :value="prod.id">
                  {{ prod.name }} (Stock: {{ prod.available_qty ?? 0 }}) - ${{ Number(prod.unit_price ?? prod.price ?? 0).toFixed(2) }}
                </option>
              </select>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
              <span class="text-xs text-text-muted font-medium">Cant:</span>
              <input type="number" min="1" :value="pRow.quantity" @input="updateAssociatedProductRow(pIdx, 'quantity', ($event.target as HTMLInputElement).value)" class="w-16 rounded-xl border border-border bg-surface px-2 py-1.5 text-base sm:text-sm font-semibold text-text text-center tabular-nums outline-none focus:border-primary" />
            </div>
            <div class="w-20 shrink-0 text-right text-sm font-bold text-text tabular-nums ml-auto sm:ml-0">
              ${{ (Number(pRow.unitPrice || 0) * Number(pRow.quantity || 1)).toFixed(2) }}
            </div>
            <button type="button" @click="removeAssociatedProductRow(pIdx)" aria-label="Quitar producto" class="rounded-xl p-1.5 text-text-muted hover:bg-danger/10 hover:text-danger transition-colors">
              <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
            </button>
          </div>
        </div>
        <p v-else class="text-xs text-text-muted italic">No hay productos asociados a esta cita.</p>
      </div>

      <PaymentEditor ref="paymentEditorRef" />
      </fieldset>

      <div v-if="isEditing && !isReadOnly" class="border-t border-border-subtle pt-4">
        <button type="button" class="rounded-xl border border-danger/30 px-4 py-2 text-sm font-semibold text-danger transition-theme hover:bg-danger/10" @click="confirmDelete">
          Eliminar {{ t.appointment.toLowerCase() }}
        </button>
      </div>
    </form>
  </ModalBase>
</template>

<script setup lang="ts">
import { ref, reactive, computed, watch, nextTick } from 'vue'
import { useQueryClient } from '@tanstack/vue-query'
import { busySlotsFrom, describeConflict, findConflicts } from '../agenda/conflicts'
import { useModal } from '../../composables/common/useModal'
import { useNotification } from '../../composables/common/useNotification'
import { useAuthStore } from '../../store/auth'
import { useBusinessStore } from '../../store/business'
import { toISODate, minutesToHHmm, getInitials } from '../../lib/formatters'
import { citaFormSchema } from '../../lib/validation'
import { useFormValidation } from '../../composables/common/useFormValidation'
import { listCitaGroupMembers } from '../../services/agendaService'
import type { Cita, CitaFormData, CitaFormServiceItem, PaymentEditContext } from '../../types/cita'
import type { Pet } from '../../types/database'
import ModalBase from '../common/ModalBase.vue'
import { DualAmount } from '../common'
import { FormInput, FormSelect, FormDropdown, FormTextarea, FormTime } from '../forms'
import CitaClientSearch from '../forms/CitaClientSearch.vue'
import PaymentEditor from './PaymentEditor.vue'
import { isPetNiche as checkPetNiche } from '../../config/nicheFields'
import { isDentalNiche as checkDentalNiche } from '../../config/niches'
import { listPetsByClient } from '../../services/petService'
import { listSaleableProducts } from '../../services/posService'

const MODAL_ID = 'cita-form-modal'

const props = defineProps<{
  servicios?: { id: string; name: string; price: number; duration: number; is_fixed_commission?: boolean; fixed_commission_amount?: number; fixed_commission_assistant_amount?: number }[]
  empleados?: { id: string; name: string; payType?: string; payPercentage?: number; disableAgenda?: boolean }[]
  productos?: { id: string; name: string; price?: number; unit_price?: number; unit_cost?: number; available_qty?: number }[]
}>()

const emit = defineEmits<{
  save: [cita: CitaFormData & { id?: string; clientPhone?: string; clientEmail?: string; paymentData?: PaymentEditContext }]
  delete: [citaId: string]
}>()

const saveInProgress = ref(false)
const formRef = ref<HTMLFormElement | null>(null)
const { isOpen, modalData, close } = useModal(MODAL_ID)
const { error: showError } = useNotification()
const authStore = useAuthStore()
const businessStore = useBusinessStore()
const queryClient = useQueryClient()
const isEmployee = computed(() => authStore.role === 'empleado')
// "Puede agendar citas" off: an empleado can still open an existing appointment to read it, but
// every field, the delete button, and Guardar are disabled — mirrors the backend's
// appointments-edit gate (BusinessContext::canEditAppointments), which is the one that actually
// stops the write; this is the UI half so it doesn't just fail with a 403 after they try.
const isReadOnly = computed(() => isEmployee.value && authStore.profile?.can_create_appointments === false)
const canCreateClients = computed(() => {
  if (!isEmployee.value) return true
  const profileCanCreate = authStore.profile?.can_create_clients ?? true
  const businessCanCreate = businessStore.hasFeature('employees_create_clients')
  return profileCanCreate && businessCanCreate
})
const hidePhoneFromEmployee = computed(() => isEmployee.value && businessStore.hasFeature('hide_client_phone_from_employees') && !canCreateClients.value)
const disableCommissionEdit = computed(() => {
  const role = authStore.role
  if (role === 'admin' || role === 'superadmin') return false
  return businessStore.hasFeature('disable_employee_commission_edit')
})
const t = computed(() => businessStore.terminology)
const nicheType = computed(() => businessStore.nicheType)
const showPetSelector = computed(() => checkPetNiche(nicheType.value))
// Insumos/productos usados en la cita — mismo mecanismo que veterinaria (Appointment.associated_
// products, ya genérico en backend/POS), extendido a odontología. NO incluye el bloque de
// "Historia Clínica Veterinaria" ni el selector de mascota, que siguen siendo solo showPetSelector.
const showAssociatedProducts = computed(() => showPetSelector.value || checkDentalNiche(nicheType.value))
const businessId = computed(() => authStore.businessId)
const branchId = computed(() => businessStore.currentBranchId)

const commissionDetailOpen = reactive(new Set<number>())
// Snapshot of a row's override fields taken the moment its commission panel opens, so
// "Cancelar" can put back exactly what was there before — typing into % / monto fijo edits
// formData live (see setEmployeeCommType and friends below), there's otherwise no way to
// back out of it once opened.
const commissionSnapshots = reactive(new Map<number, {
  isFixedCommissionOverride: boolean
  employeePercentageOverride: number | undefined
  employeeAmountOverride: number | undefined
  assistantPercentage: number
  assistantAmountOverride: number | undefined
}>())
const clientPets = ref<Pet[]>([])
const availableProducts = ref<any[]>([])

const loadAvailableProducts = async () => {
  if (props.productos && props.productos.length > 0) {
    availableProducts.value = props.productos
    return
  }
  if (!showAssociatedProducts.value || !businessId.value) return
  try {
    const list = await listSaleableProducts(businessId.value, branchId.value)
    availableProducts.value = list ?? []
  } catch {
    availableProducts.value = []
  }
}

const petOptions = computed(() => {
  const opts = [{ value: '', label: `Sin ${(t.value.pet || 'mascota').toLowerCase()}` }]
  return [...opts, ...clientPets.value.map(p => ({ value: p.id, label: p.name }))]
})

const onClientSelected = (client: { id: string, phone?: string, email?: string }) => {
  formData.value.clientId = client.id
  loadedClientPhone.value = (client.phone ?? formData.value.clientPhone ?? '').trim()
  if (client.email) {
    formData.value.clientEmail = client.email
  }
  if (showPetSelector.value) {
    loadClientPets(client.id)
  }
}

const loadClientPets = async (clientId: string) => {
  try {
    clientPets.value = await listPetsByClient(clientId)
    const currentPetId = formData.value.petId
    if (currentPetId && !clientPets.value.some(p => p.id === currentPetId)) {
      formData.value.petId = undefined
    }
  } catch {
    clientPets.value = []
  }
}

const isLoading = computed(() => saveInProgress.value)
const isEditing = computed(() => !!(modalData.value?.cita?.id))

const serviceOptions = computed(() => (props.servicios ?? []).map(s => ({ value: s.id, label: s.name, sublabel: `$${s.price} · ${s.duration} min` })))
const employeeOptions = computed(() => {
  const empList = (props.empleados ?? []).filter(e => !e.disableAgenda)
  if (isEmployee.value) { const me = empList.find(e => e.id === (authStore.profile?.id ?? '')); return me ? [{ value: me.id, label: me.name, icon: getInitials(me.name) }] : [] }
  return empList.map(e => ({ value: e.id, label: e.name, icon: getInitials(e.name) }))
})
const assistantOptions = computed(() => {
  const empList = (props.empleados ?? []).filter(e => !e.disableAgenda)
  if (isEmployee.value) return [{ value: '', label: 'Sin asistente' }]
  return [{ value: '', label: 'Sin asistente' }, ...empList.map(e => ({ value: e.id, label: e.name, icon: getInitials(e.name) }))]
})
const statusOptions = [
  { value: 'pending', label: 'Pendiente', icon: '◉' },
  { value: 'confirmed', label: 'Confirmada', icon: '✓' },
  { value: 'paid', label: 'Pagada', icon: '$' },
]

const emptyServiceRow = (): CitaFormServiceItem => ({
  serviceId: '', employeeId: isEmployee.value ? (authStore.profile?.id ?? '') : '', assistantEmployeeId: '', assistantPercentage: 0, duration: 30, price: 0, isFixedCommissionOverride: false, employeePercentageOverride: undefined, employeeAmountOverride: undefined, assistantAmountOverride: undefined,
})

const defaultFormData = (): CitaFormData & { extraServices: CitaFormServiceItem[] } => {
  const today = toISODate(new Date())
  const now = new Date()
  const minutes = now.getHours() * 60 + now.getMinutes()
  const nextSlot = Math.ceil(minutes / 30) * 30
  const myId = isEmployee.value ? (authStore.profile?.id ?? '') : ''
  return { clientId: undefined, clientName: '', clientPhone: '', clientEmail: '', petId: '', service: '', employee: myId, assistantEmployee: '', assistantPercentage: 0, duration: 30, price: 0, isFixedCommissionOverride: false, employeePercentageOverride: undefined, employeeAmountOverride: undefined, assistantAmountOverride: undefined, extraServices: [], date: today, time: minutesToHHmm(nextSlot), status: 'pending', notes: '', diagnosis: '', treatment: '', associatedProducts: [], clinicalHistory: {} }
}

const addAssociatedProductRow = () => {
  if (!formData.value.associatedProducts) formData.value.associatedProducts = []
  formData.value.associatedProducts.push({
    productId: '',
    productName: '',
    quantity: 1,
    unitPrice: 0,
    unitCost: 0,
  })
}

const removeAssociatedProductRow = (index: number) => {
  if (!formData.value.associatedProducts) return
  formData.value.associatedProducts.splice(index, 1)
}

const updateAssociatedProductRow = (index: number, field: string, value: any) => {
  if (!formData.value.associatedProducts || !formData.value.associatedProducts[index]) return
  const item = formData.value.associatedProducts[index]
  if (field === 'productId') {
    item.productId = value
    const prod = availableProducts.value.find(p => p.id === value)
    if (prod) {
      item.productName = prod.name
      item.unitPrice = Number(prod.unit_price ?? prod.price ?? 0)
      item.unitCost = Number(prod.unit_cost ?? 0)
    }
  } else if (field === 'quantity') {
    item.quantity = Math.max(1, Number(value) || 1)
  }
}

const formData = ref<CitaFormData & { extraServices: CitaFormServiceItem[] }>(defaultFormData())
const loadedClientPhone = ref('')
const activeEmployeeOverrides = reactive(new Set<number>())

const paymentEditorRef = ref<InstanceType<typeof PaymentEditor> | null>(null)

const isInitialSetup = ref(false)

const servicesLoaded = computed(() => (props.servicios?.length ?? 0) > 0)
const employeesLoaded = computed(() => (props.empleados?.length ?? 0) > 0)

const serviceRows = computed<CitaFormServiceItem[]>(() => {
  return [{ serviceId: formData.value.service, employeeId: formData.value.employee, assistantEmployeeId: formData.value.assistantEmployee, assistantPercentage: formData.value.assistantPercentage, duration: formData.value.duration, price: formData.value.price, isFixedCommissionOverride: formData.value.isFixedCommissionOverride, employeePercentageOverride: formData.value.employeePercentageOverride, employeeAmountOverride: formData.value.employeeAmountOverride, assistantAmountOverride: formData.value.assistantAmountOverride }, ...formData.value.extraServices]
})

const addServiceRow = () => formData.value.extraServices.push(emptyServiceRow())
const removeServiceRow = (index: number) => {
  if (index === 0) {
    if (formData.value.extraServices.length === 0) return
    const next = formData.value.extraServices.shift()!
    formData.value.service = next.serviceId
    formData.value.employee = next.employeeId
    formData.value.assistantEmployee = next.assistantEmployeeId
    formData.value.assistantPercentage = next.assistantPercentage
    formData.value.isFixedCommissionOverride = next.isFixedCommissionOverride
    formData.value.employeePercentageOverride = next.employeePercentageOverride
    formData.value.employeeAmountOverride = next.employeeAmountOverride
    formData.value.assistantAmountOverride = next.assistantAmountOverride
    formData.value.duration = next.duration
    formData.value.price = next.price
    activeEmployeeOverrides.clear()
    commissionDetailOpen.clear()
    commissionSnapshots.clear()
  } else {
    const ei = index - 1
    if (ei >= 0 && ei < formData.value.extraServices.length) {
      formData.value.extraServices.splice(ei, 1)
      const shiftSet = (set: Set<number>) => {
        const next = new Set<number>()
        for (const k of set) {
          if (k < index) next.add(k)
          else if (k > index) next.add(k - 1)
        }
        set.clear()
        for (const k of next) set.add(k)
      }
      shiftSet(activeEmployeeOverrides)
      shiftSet(commissionDetailOpen)
      const nextSnaps = new Map<number, (typeof commissionSnapshots extends Map<number, infer V> ? V : never)>()
      for (const [k, v] of commissionSnapshots.entries()) {
        if (k < index) nextSnaps.set(k, v)
        else if (k > index) nextSnaps.set(k - 1, v)
      }
      commissionSnapshots.clear()
      for (const [k, v] of nextSnaps.entries()) commissionSnapshots.set(k, v)
    }
  }
}

const updateServiceRow = (index: number, field: keyof CitaFormServiceItem, value: string) => {
  const set = (target: any, f: string, v: any) => {
    if (f === 'serviceId') { 
      target[f] = v; 
      const svc = props.servicios?.find(s => s.id === v); 
      if (svc) { 
        target.price = svc.price; 
        target.duration = svc.duration;
        if (svc.is_fixed_commission) {
          target.isFixedCommissionOverride = true;
          target.employeeAmountOverride = svc.fixed_commission_amount ?? 0;
          target.assistantAmountOverride = svc.fixed_commission_assistant_amount ?? 0;
          target.employeePercentageOverride = undefined;
        } else {
          target.isFixedCommissionOverride = false;
          target.employeeAmountOverride = undefined;
          target.assistantAmountOverride = undefined;
        }
      } 
    }
    else if (f === 'assistantEmployeeId') {
      target[f] = v
      if (!v) {
        target.assistantPercentage = 0
        target.assistantAmountOverride = undefined
      } else {
        const sid = target.serviceId || target.service
        const svc = props.servicios?.find(s => s.id === sid)
        if (svc?.is_fixed_commission) {
          target.isFixedCommissionOverride = true
          target.assistantAmountOverride = svc.fixed_commission_assistant_amount ?? 0
        }
      }
    }
    else if (f === 'assistantPercentage') target[f] = Number(v) || 0
    else if (f === 'price') target[f] = Number(v) || 0
    else if (f === 'duration') target[f] = Math.max(1, Number(v) || 1)
    else target[f] = v
  }
  if (index === 0) {
    const fd = formData.value; const map: Record<string, keyof typeof fd> = { serviceId: 'service', employeeId: 'employee', assistantEmployeeId: 'assistantEmployee', assistantPercentage: 'assistantPercentage', price: 'price', duration: 'duration' }
    const k = map[field]; if (k) set(fd, k, value)
  } else {
    const extra = formData.value.extraServices[index - 1]
    if (extra) set(extra, field, value)
  }
}

const setRowPrice = (index: number, val: string) => updateServiceRow(index, 'price', String(val === '' ? 0 : Number(val)))
const setRowDuration = (index: number, val: string) => { if (val !== '' && !isNaN(Number(val))) updateServiceRow(index, 'duration', String(Number(val))); else if (val === '') updateServiceRow(index, 'duration', '0') }
type RowConflict = { employee?: string; assistant?: string }

/** Choques de cada fila con las citas ya agendadas (caché de TanStack Query), por la duración de cada servicio. */
const computeRowConflicts = (): Record<number, RowConflict> => {
  const fd = formData.value
  if (!fd.date || !fd.time) return {}
  const start = new Date(`${fd.date}T${fd.time}:00`).getTime()
  if (!Number.isFinite(start)) return {}

  const cached = queryClient.getQueriesData<any[]>({ queryKey: ['appointments'], exact: false })
    .flatMap(([, data]) => (Array.isArray(data) ? data : []))
  const busy = busySlotsFrom(cached)
  const ignore = { id: modalData.value?.cita?.id, groupId: modalData.value?.cita?.groupId }

  const result: Record<number, RowConflict> = {}
  serviceRows.value.forEach((row, index) => {
    const end = start + Math.max(1, Number(row.duration) || 30) * 60_000
    const employee = row.employeeId ? findConflicts(row.employeeId, start, end, busy, ignore) : []
    const assistant = row.assistantEmployeeId ? findConflicts(row.assistantEmployeeId, start, end, busy, ignore) : []
    if (employee.length || assistant.length) {
      result[index] = {
        employee: employee.length ? describeConflict(employee) : undefined,
        assistant: assistant.length ? describeConflict(assistant, 'asistente') : undefined,
      }
    }
  })

  return result
}

// Aviso en vivo, antes de guardar. La caché no es reactiva, pero esto se recalcula al cambiar fecha, hora,
// profesional, asistente o minutos de cualquier fila.
const liveConflicts = computed(() => computeRowConflicts())

const getRowError = (index: number, field: string): string | undefined => {
  const submitted = (errors.value as any)?.rowErrors?.[index]?.[field]
  if (submitted) return submitted
  if (field === 'employeeId') return liveConflicts.value[index]?.employee
  if (field === 'assistantEmployeeId') return liveConflicts.value[index]?.assistant
  return undefined
}

const rowFor = (index: number) => index === 0 ? formData.value : formData.value.extraServices[index - 1]

const toggleCommissionDetail = (index: number) => {
  if (commissionDetailOpen.has(index)) {
    commissionDetailOpen.delete(index)
    commissionSnapshots.delete(index)
    return
  }
  const row = rowFor(index)
  if (row) {
    commissionSnapshots.set(index, {
      isFixedCommissionOverride: row.isFixedCommissionOverride,
      employeePercentageOverride: row.employeePercentageOverride,
      employeeAmountOverride: row.employeeAmountOverride,
      assistantPercentage: row.assistantPercentage,
      assistantAmountOverride: row.assistantAmountOverride,
    })
  }
  commissionDetailOpen.add(index)
}

const confirmCommissionDetail = (index: number) => {
  commissionDetailOpen.delete(index)
  commissionSnapshots.delete(index)
}

const cancelCommissionDetail = (index: number) => {
  const snap = commissionSnapshots.get(index)
  const row = rowFor(index)
  if (snap && row) {
    row.isFixedCommissionOverride = snap.isFixedCommissionOverride
    row.employeePercentageOverride = snap.employeePercentageOverride
    row.employeeAmountOverride = snap.employeeAmountOverride
    row.assistantPercentage = snap.assistantPercentage
    row.assistantAmountOverride = snap.assistantAmountOverride
  }
  commissionDetailOpen.delete(index)
  commissionSnapshots.delete(index)
}
const getEmployeeDefaultPercentage = (eid: string): number | undefined => { if (!eid) return undefined; const emp = props.empleados?.find(e => e.id === eid); if (!emp || emp.payType === 'salary') return undefined; return emp.payPercentage ?? 0 }
const isServiceFixedCommission = (serviceId: string): boolean => { return props.servicios?.find(s => s.id === serviceId)?.is_fixed_commission || false }

const getIsEmployeeFixedOverride = (index: number): boolean => {
  const row = index === 0 ? formData.value : formData.value.extraServices[index - 1]
  if (row.employeeAmountOverride != null) return true;
  if (row.employeePercentageOverride != null) return false;
  const sid = index === 0 ? formData.value.service : formData.value.extraServices[index - 1]?.serviceId;
  return isServiceFixedCommission(sid);
}

const getIsAssistantFixedOverride = (index: number): boolean => {
  const row = index === 0 ? formData.value : formData.value.extraServices[index - 1]
  if (row.assistantAmountOverride != null) return true;
  if (row.assistantPercentage != null && row.assistantPercentage > 0) return false;
  const sid = index === 0 ? formData.value.service : formData.value.extraServices[index - 1]?.serviceId;
  if (isServiceFixedCommission(sid) && row.assistantPercentage === 0) return true;
  return false;
}

const setEmployeeCommType = (index: number, type: 'percent' | 'fixed') => {
  const row = index === 0 ? formData.value : formData.value.extraServices[index - 1];
  const sid = index === 0 ? formData.value.service : formData.value.extraServices[index - 1]?.serviceId;
  const svc = props.servicios?.find(s => s.id === sid);

  if (type === 'percent') {
    row.employeeAmountOverride = undefined;
    if (svc?.is_fixed_commission) row.employeePercentageOverride = getEmployeeDefaultPercentage(row.employeeId) ?? 0;
    else row.employeePercentageOverride = undefined;
  } else {
    row.employeePercentageOverride = undefined;
    if (svc?.is_fixed_commission) row.employeeAmountOverride = undefined;
    else row.employeeAmountOverride = 0;
  }
}

const setAssistantCommType = (index: number, type: 'percent' | 'fixed') => {
  const row = index === 0 ? formData.value : formData.value.extraServices[index - 1];
  const sid = index === 0 ? formData.value.service : formData.value.extraServices[index - 1]?.serviceId;
  const svc = props.servicios?.find(s => s.id === sid);

  if (type === 'percent') {
    row.assistantAmountOverride = undefined;
    row.assistantPercentage = 0;
  } else {
    row.assistantPercentage = 0;
    if (svc?.is_fixed_commission) row.assistantAmountOverride = undefined;
    else row.assistantAmountOverride = 0;
  }
}

const getEmployeePercentageOverrideValue = (index: number): string => {
  const row = index === 0 ? formData.value : formData.value.extraServices[index - 1]
  if (row.employeePercentageOverride != null) return String(row.employeePercentageOverride)
  const defaultPct = getEmployeeDefaultPercentage(row.employeeId)
  return defaultPct != null ? String(defaultPct) : '0'
}

const setEmployeePercentageOverride = (index: number, value: string) => {
  const num = value === '' ? undefined : Math.max(0, Math.min(100, Number(value) || 0))
  if (index === 0) formData.value.employeePercentageOverride = num
  else { const extra = formData.value.extraServices[index - 1]; if (extra) extra.employeePercentageOverride = num }
}

const getEmployeeAmountOverrideValue = (index: number): string => {
  const row = index === 0 ? formData.value : formData.value.extraServices[index - 1]
  if (row.employeeAmountOverride != null) return String(row.employeeAmountOverride)
  const sid = index === 0 ? formData.value.service : formData.value.extraServices[index - 1]?.serviceId;
  const svc = props.servicios?.find(s => s.id === sid)
  return String(svc?.fixed_commission_amount ?? 0)
}

const setEmployeeAmountOverride = (index: number, value: string) => {
  const num = value === '' ? undefined : Math.max(0, Number(value) || 0)
  if (index === 0) formData.value.employeeAmountOverride = num
  else { const extra = formData.value.extraServices[index - 1]; if (extra) extra.employeeAmountOverride = num }
}

const getAssistantPercentageValue = (index: number): string => {
  const row = index === 0 ? formData.value : formData.value.extraServices[index - 1]
  return row.assistantPercentage != null ? String(row.assistantPercentage) : '0'
}

const setAssistantPercentage = (index: number, value: string) => {
  const num = value === '' ? 0 : Math.max(0, Math.min(100, Number(value) || 0))
  if (index === 0) formData.value.assistantPercentage = num
  else { const extra = formData.value.extraServices[index - 1]; if (extra) extra.assistantPercentage = num }
}

const getAssistantAmountOverrideValue = (index: number): string => {
  const row = index === 0 ? formData.value : formData.value.extraServices[index - 1]
  if (row.assistantAmountOverride != null) return String(row.assistantAmountOverride)
  const sid = index === 0 ? formData.value.service : formData.value.extraServices[index - 1]?.serviceId;
  const svc = props.servicios?.find(s => s.id === sid)
  return String(svc?.fixed_commission_assistant_amount ?? 0)
}

const setAssistantAmountOverride = (index: number, value: string) => {
  const num = value === '' ? undefined : Math.max(0, Number(value) || 0)
  if (index === 0) formData.value.assistantAmountOverride = num
  else { const extra = formData.value.extraServices[index - 1]; if (extra) extra.assistantAmountOverride = num }
}

watch(() => formData.value.service, (serviceId) => {
  if (isInitialSetup.value || !serviceId) return
  const svc = props.servicios?.find(s => s.id === serviceId)
  if (svc) { 
    formData.value.price = svc.price; 
    formData.value.duration = svc.duration;
    if (svc.is_fixed_commission) {
      formData.value.isFixedCommissionOverride = true;
      formData.value.employeeAmountOverride = svc.fixed_commission_amount ?? 0;
      formData.value.assistantAmountOverride = svc.fixed_commission_assistant_amount ?? 0;
      formData.value.employeePercentageOverride = undefined;
    } else {
      formData.value.isFixedCommissionOverride = false;
      formData.value.employeeAmountOverride = undefined;
      formData.value.assistantAmountOverride = undefined;
    }
  }
})

const totalPrice = computed(() => formData.value.price + formData.value.extraServices.reduce((s, e) => s + e.price, 0))
const maxDuration = computed(() => Math.max(formData.value.duration, ...formData.value.extraServices.map(e => e.duration)))
const editableDuration = ref<number | string>(maxDuration.value)
let syncDurationGuard = false

watch(maxDuration, (val) => { if (!syncDurationGuard) editableDuration.value = val }, { immediate: true })

const onTotalDurationChange = (val: string) => {
  if (val === '') { editableDuration.value = ''; return }
  const num = Number(val); if (isNaN(num)) return
  editableDuration.value = num; syncDurationGuard = true
  formData.value.duration = num; formData.value.extraServices.forEach(e => e.duration = num)
  setTimeout(() => { syncDurationGuard = false }, 0)
}
const onTotalDurationBlur = () => { if (editableDuration.value === '' || Number(editableDuration.value) <= 0) editableDuration.value = maxDuration.value }

const isFormValid = computed(() => {
  const hp = formData.value.service !== '' && formData.value.employee !== ''
  const ev = formData.value.extraServices.every(e => e.serviceId !== '' && e.employeeId !== '')
  const hc = canCreateClients.value || !!formData.value.clientId
  const vp = hidePhoneFromEmployee.value ? true : formData.value.clientPhone.trim().length >= 7
  return formData.value.clientName.trim().length >= 2 && vp && hp && ev && hc && formData.value.date !== '' && formData.value.time !== ''
})

const confirmButtonLabel = computed(() => {
  if (saveInProgress.value) return 'Guardando...'
  if (!formData.value.date) return 'Falta la fecha'
  if (!formData.value.time) return 'Falta la hora'
   if (formData.value.clientName.trim().length < 2) return `Falta nombre del ${t.value.client.toLowerCase()}`
  if (!hidePhoneFromEmployee.value && formData.value.clientPhone.trim().length < 7) return 'Falta teléfono'
   if (!formData.value.service) return `Falta seleccionar ${t.value.service.toLowerCase()}`
   if (!formData.value.employee) return `Falta seleccionar ${t.value.employee.toLowerCase()}`
   if (formData.value.extraServices.some(e => !e.serviceId || !e.employeeId)) return `Falta completar ${t.value.servicePlural.toLowerCase()} adicionales`
   if (!canCreateClients.value && !formData.value.clientId) return `${t.value.client} no válido`
  return isEditing.value ? `Actualizar ${t.value.appointment}` : `Agendar ${t.value.appointment}`
})

watch([isOpen, () => modalData.value?.cita, () => modalData.value?.paymentData], async ([open, cita, paymentData]) => {
  if (!open) {
    saveInProgress.value = false
    return
  }
  saveInProgress.value = false
  commissionDetailOpen.clear(); commissionSnapshots.clear(); activeEmployeeOverrides.clear()
  if (showAssociatedProducts.value) {
    loadAvailableProducts()
  }
  if (cita) {
    let phone = ''
    let groupMembers: CitaFormServiceItem[] = []
    let primaryDuration = cita.duration || 30
    let primaryPrice = cita.price || 0

    isInitialSetup.value = true

    if (primaryPrice === 0 && cita.serviceId) {
      const svc = props.servicios?.find(s => s.id === cita.serviceId)
      if (svc) primaryPrice = svc.price
    }

    const initialAssociated = (cita as any).associatedProducts
      ? JSON.parse(JSON.stringify((cita as any).associatedProducts))
      : ((cita as any).associated_products ? JSON.parse(JSON.stringify((cita as any).associated_products)) : [])

    const incomingPetId: string | undefined = (cita as any).petId || (cita as any).pet_id || undefined
    const incomingClinicalHistory = (cita as any).clinicalHistory || (cita as any).clinical_history || {}
    loadedClientPhone.value = (cita.clientPhone || '').trim()
    formData.value = { clientId: cita.clientId || undefined, clientName: cita.clientName || '', clientPhone: cita.clientPhone || '', clientEmail: (cita as any).clientEmail || '', petId: incomingPetId, service: cita.serviceId || cita.service || '', employee: cita.employeeId || cita.employee || (isEmployee.value ? (authStore.profile?.id ?? '') : ''), assistantEmployee: cita.assistantId || '', assistantPercentage: Number(cita.assistantPercentage ?? 0), isFixedCommissionOverride: cita.isFixedCommissionOverride ?? false, employeePercentageOverride: cita.employeePercentageOverride != null ? Number(cita.employeePercentageOverride) : undefined, employeeAmountOverride: cita.employeeAmountOverride != null ? Number(cita.employeeAmountOverride) : undefined, assistantAmountOverride: cita.assistantAmountOverride != null ? Number(cita.assistantAmountOverride) : undefined, duration: primaryDuration, price: primaryPrice, extraServices: groupMembers, date: cita.date || toISODate(new Date()), time: cita.time || '09:00', status: cita.status || 'pending', notes: cita.notes || '', diagnosis: (cita as any).diagnosis || '', treatment: (cita as any).treatment || '', associatedProducts: initialAssociated, clinicalHistory: JSON.parse(JSON.stringify(incomingClinicalHistory)) }

    const clientTask = (cita.clientId && !cita.clientPhone && businessId.value) ? (async () => {
      try {
        const { searchClients } = await import('../../services/clientesService')
        const r = await searchClients(businessId.value!, cita.clientName, branchId.value)
        const m = r.find(c => c.id === cita.clientId)
        if (m) {
          formData.value.clientPhone = m.phone
          loadedClientPhone.value = (m.phone || '').trim()
          formData.value.clientEmail = (m as any).email || ''
        }
      } catch {}
    })() : Promise.resolve()

    const groupTask = cita.groupId ? (async () => {
      try {
        const members = await listCitaGroupMembers(cita.groupId)
        const selectedMember =
          members.find(m => m.id === cita.id) ??
          members.find(m =>
            m.service_id === cita.serviceId &&
            m.employee_id === cita.employeeId &&
            toISODate(new Date(m.start_time)) === cita.date &&
            minutesToHHmm(new Date(m.start_time).getHours() * 60 + new Date(m.start_time).getMinutes()) === cita.time
          )
        if (selectedMember) {
          primaryDuration = selectedMember.duration_override != null
            ? Number(selectedMember.duration_override)
            : Math.round((new Date(selectedMember.end_time).getTime() - new Date(selectedMember.start_time).getTime()) / 60000) || (selectedMember.services?.duration_minutes ?? 30)
          primaryPrice = selectedMember.price_override != null
            ? Number(selectedMember.price_override)
            : (cita.price || Number(selectedMember.services?.price ?? props.servicios?.find(s => s.id === cita.serviceId)?.price ?? 0))
        }
        const selectedMemberId = selectedMember?.id
        const serviciosMap = props.servicios ?? []
        groupMembers = members
          .filter(m => m.id !== selectedMemberId)
          .map(m => {
            const svcFromProps = serviciosMap.find(s => s.id === m.service_id)
            return {
              serviceId: m.service_id,
              employeeId: m.employee_id,
              assistantEmployeeId: m.assistant_employee_id ?? '',
              assistantPercentage: Number(m.assistant_percentage ?? 0),
              isFixedCommissionOverride: m.is_fixed_commission_override ?? false,
              employeePercentageOverride: m.employee_percentage_override != null ? Number(m.employee_percentage_override) : undefined,
              employeeAmountOverride: m.employee_amount_override != null ? Number(m.employee_amount_override) : undefined,
              assistantAmountOverride: m.assistant_amount_override != null ? Number(m.assistant_amount_override) : undefined,
              duration: Math.round((new Date(m.end_time).getTime() - new Date(m.start_time).getTime()) / 60000) || (m.services?.duration_minutes ?? svcFromProps?.duration ?? 30),
              price: Number(m.price_override ?? m.services?.price ?? svcFromProps?.price ?? 0),
            }
          })
        formData.value.extraServices = groupMembers
        formData.value.duration = primaryDuration
        formData.value.price = primaryPrice
      } catch {}
    })() : Promise.resolve()

    const petsTask = (formData.value.clientId && showPetSelector.value) ? (async () => {
      await loadClientPets(formData.value.clientId!)
      if (incomingPetId && clientPets.value.some(p => p.id === incomingPetId)) {
        formData.value.petId = incomingPetId
      }
    })() : Promise.resolve()

    await Promise.allSettled([clientTask, groupTask, petsTask])
  } else {
    isInitialSetup.value = true
    loadedClientPhone.value = ''
    formData.value = defaultFormData()
  }
  await nextTick()
  paymentEditorRef.value?.setPaymentContext(paymentData as PaymentEditContext | null)
  activeEmployeeOverrides.clear()
  commissionDetailOpen.clear()
  commissionSnapshots.clear()
  if (formData.value.employeePercentageOverride != null || formData.value.employeeAmountOverride != null || formData.value.isFixedCommissionOverride) { activeEmployeeOverrides.add(0); commissionDetailOpen.add(0) }
  formData.value.extraServices.forEach((_, i) => { if (formData.value.extraServices[i]?.employeePercentageOverride != null || formData.value.extraServices[i]?.employeeAmountOverride != null || formData.value.extraServices[i]?.isFixedCommissionOverride) { activeEmployeeOverrides.add(i + 1); commissionDetailOpen.add(i + 1) } })
  clearErrors()
  nextTick(() => { isInitialSetup.value = false })
}, { immediate: true })

const normalizePhone = (phone: string): string => { let d = phone.replace(/\D/g, ''); if (!d) return ''; if (d.startsWith('0')) d = d.slice(1); if (!d.startsWith('58')) d = '58' + d; return '+' + d }

const { errors, validate, clearErrors, handleBlur } = useFormValidation(citaFormSchema as any, formData as any) as any as ReturnType<typeof useFormValidation>

const validateForm = (): boolean => {
  const rowErrors: Record<number, Partial<Record<string, string>>> = {}

  // Use Zod for top-level field validation
  const baseValid = validate()

  let isPhoneValid = true
  if (!isEmployee.value && formData.value.clientPhone.trim().length < 7) {
     (errors as any).value.clientPhone = `El teléfono del ${t.value.client.toLowerCase()} debe tener al menos 7 dígitos`
    isPhoneValid = false
  }

  // Row-level validation (services table)
   if (!formData.value.service) rowErrors[0] = { ...rowErrors[0], serviceId: `Selecciona un ${t.value.service.toLowerCase()}` }
   if (!formData.value.employee) rowErrors[0] = { ...rowErrors[0], employeeId: `Selecciona un ${t.value.employee.toLowerCase()}` }
   if (formData.value.assistantEmployee && formData.value.assistantEmployee === formData.value.employee) rowErrors[0] = { ...rowErrors[0], assistantEmployeeId: `El asistente no puede ser el mismo ${t.value.employee.toLowerCase()}` }
  for (let i = 0; i < formData.value.extraServices.length; i++) {
    const e = formData.value.extraServices[i]; const idx = i + 1
    if (!e.serviceId) rowErrors[idx] = { ...rowErrors[idx], serviceId: 'Selecciona un servicio' }
    if (!e.employeeId) rowErrors[idx] = { ...rowErrors[idx], employeeId: 'Selecciona un empleado' }
    if (e.assistantEmployeeId && e.assistantEmployeeId === e.employeeId) rowErrors[idx] = { ...rowErrors[idx], assistantEmployeeId: 'El asistente no puede ser el mismo empleado' }
  }

  // Overlap check: cada servicio ocupa SU propia duración (antes todos usaban la del primero, y un servicio
  // de 120 min en otra profesional se medía como de 60).
  const rowConflicts = computeRowConflicts()
  Object.entries(rowConflicts).forEach(([key, c]) => {
    const idx = Number(key)
    if (c.employee) {
      rowErrors[idx] = { ...rowErrors[idx], employeeId: c.employee }
      if (idx === 0) (errors as any).value.time = c.employee
    }
    if (c.assistant) rowErrors[idx] = { ...rowErrors[idx], assistantEmployeeId: c.assistant }
  })

  if (Object.keys(rowErrors).length > 0) (errors as any).value.rowErrors = rowErrors
  return baseValid && isPhoneValid && Object.keys(rowErrors).length === 0
}

const handleSubmit = () => {
  if (saveInProgress.value) return
  if (!validateForm()) {
    const errObj = (errors.value || {}) as Record<string, any>
    const rowErrs = errObj.rowErrors as Record<number, Record<string, string>> | undefined
    const firstRowErr = rowErrs ? Object.values(rowErrs).flatMap(r => Object.values(r)).find(Boolean) : undefined
    const firstFieldErr = Object.entries(errObj).find(([k, v]) => k !== 'rowErrors' && typeof v === 'string' && v)?.[1] as string | undefined
    const firstMsg = firstFieldErr || firstRowErr
    if (firstMsg) showError(firstMsg)
    return
  }
  saveInProgress.value = true

  if (formData.value.associatedProducts && formData.value.associatedProducts.length > 0) {
    formData.value.associatedProducts = formData.value.associatedProducts
      .filter(p => !!p.productId)
      .map(p => {
        const prod = availableProducts.value.find(ap => ap.id === p.productId)
        return {
          productId: p.productId,
          productName: p.productName || prod?.name || 'Producto',
          quantity: Math.max(1, Number(p.quantity) || 1),
          unitPrice: Number(p.unitPrice ?? prod?.unit_price ?? prod?.price ?? 0),
          unitCost: Number(p.unitCost ?? prod?.unit_cost ?? 0),
        }
      })
  }

  const trimmedPhone = formData.value.clientPhone.trim()
  const clientPhoneChanged = Boolean(
    formData.value.clientId &&
    !hidePhoneFromEmployee.value &&
    trimmedPhone.length >= 7 &&
    trimmedPhone !== '0000000000' &&
    trimmedPhone !== loadedClientPhone.value
  )

  const citaData: CitaFormData & { id?: string; clientPhone?: string; clientPhoneChanged?: boolean; paymentData?: PaymentEditContext } = {
    ...formData.value,
    clientPhone: formData.value.clientPhone || (hidePhoneFromEmployee.value ? '0000000000' : ''),
    clientPhoneChanged,
  }

  if (modalData.value?.cita?.id) {
    citaData.id = modalData.value.cita.id
  }

  const paymentData = paymentEditorRef.value?.getPaymentData()
  if (paymentData) {
    citaData.paymentData = paymentData
  }

  emit('save', citaData)
}

const onSaveComplete = () => { saveInProgress.value = false }
const handleClose = () => {
  saveInProgress.value = false
  close()
}
const confirmDelete = () => { const id = modalData.value?.cita?.id; if (id) emit('delete', id) }
const open = (cita?: Cita, paymentData?: PaymentEditContext) => { useModal(MODAL_ID).open({ cita, paymentData }) }

defineExpose({ open, close, isOpen, onSaveComplete })
</script>
