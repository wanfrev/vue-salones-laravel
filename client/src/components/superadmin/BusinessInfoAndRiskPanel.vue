<template>
  <div class="space-y-6">
    <!-- Datos generales -->
    <section>
      <div class="mb-3 flex items-center justify-between gap-2">
        <h3 class="text-sm font-bold text-text">Datos del negocio</h3>
        <button
          v-if="!business.deleted_at"
          type="button"
          class="rounded-lg border border-border px-2.5 py-1 text-xs font-semibold text-text-secondary transition-colors hover:bg-bg-secondary hover:text-text"
          @click="emit('edit')"
        >
          Editar datos
        </button>
      </div>
      <dl class="grid grid-cols-2 gap-x-4 gap-y-3 rounded-xl border border-border-subtle p-4 sm:grid-cols-3">
        <div v-for="item in infoItems" :key="item.label" class="min-w-0">
          <dt class="text-[10px] font-semibold uppercase tracking-wider text-text-muted">{{ item.label }}</dt>
          <dd class="mt-0.5 truncate text-sm font-medium text-text" :title="item.value">{{ item.value }}</dd>
        </div>
      </dl>
    </section>

    <!-- Nomenclatura -->
    <section class="rounded-xl border border-border-subtle p-4">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
          <h3 class="text-sm font-bold text-text">Nomenclatura</h3>
          <p v-if="!hasTerminologyOverride" class="mt-0.5 text-xs text-text-muted">
            Usa los términos por defecto del nicho «{{ nicheLabel }}» (sin personalización).
          </p>
          <p v-else class="mt-0.5 text-xs text-text-muted">
            Este negocio tiene términos guardados que reemplazan los del nicho.
          </p>
        </div>
        <span v-if="hasTerminologyOverride" class="rounded-full bg-warning/10 px-2 py-0.5 text-[10px] font-bold uppercase text-warning">
          Personalizada
        </span>
      </div>

      <template v-if="hasTerminologyOverride">
        <div class="mt-3 flex flex-wrap gap-1.5">
          <span
            v-for="(value, key) in storedTerminology"
            :key="key"
            class="rounded-lg border border-border-subtle bg-bg-secondary/50 px-2 py-1 text-[11px] text-text-secondary"
          >
            <span class="font-semibold text-text">{{ key }}</span>: {{ value }}
          </span>
        </div>
        <button
          type="button"
          :disabled="isResettingTerminology"
          class="mt-3 rounded-xl border border-danger/20 px-3 py-2 text-xs font-semibold text-danger transition-colors hover:bg-danger/10 disabled:opacity-50"
          @click="emit('resetTerminology')"
        >
          {{ isResettingTerminology ? 'Restableciendo…' : 'Restablecer al nicho' }}
        </button>
      </template>
    </section>

    <!-- Actividad reciente -->
    <section>
      <h3 class="mb-2.5 text-sm font-bold text-text">Actividad reciente</h3>
      <div v-if="auditLogs.length === 0" class="rounded-xl border border-border-subtle px-4 py-5 text-center text-xs text-text-muted">
        Sin actividad registrada para este negocio.
      </div>
      <ul v-else class="divide-y divide-border-subtle rounded-xl border border-border-subtle">
        <li v-for="log in auditLogs.slice(0, 8)" :key="log.id" class="flex items-center justify-between gap-3 px-4 py-2.5">
          <div class="min-w-0">
            <p class="truncate text-xs font-semibold text-text">{{ describeAuditAction(log) }}</p>
            <p v-if="describeAuditChanges(log)" class="truncate text-[11px] text-text-muted">{{ describeAuditChanges(log) }}</p>
            <p v-else-if="typeof log.metadata?.admin_name === 'string'" class="truncate text-[11px] text-text-muted">
              {{ log.metadata.admin_name }}
            </p>
          </div>
          <span class="shrink-0 whitespace-nowrap text-[11px] tabular-nums text-text-muted">{{ formatDate(log.created_at) }}</span>
        </li>
      </ul>
    </section>

    <!-- Zona de riesgo -->
    <section class="rounded-xl border border-danger/25 bg-danger/5 p-4">
      <h3 class="text-sm font-bold text-danger">Zona de riesgo</h3>
      <p class="mt-0.5 text-[11px] text-text-secondary">
        {{ business.deleted_at
          ? 'Este negocio está eliminado. Puedes restaurarlo o purgar todos sus datos de forma definitiva.'
          : 'Acciones que afectan el acceso de todo el negocio. Piden confirmación antes de ejecutarse.' }}
      </p>
      <div class="mt-3 flex flex-wrap items-center gap-2">
        <template v-if="business.deleted_at">
          <button
            type="button"
            :disabled="isRestoring"
            class="rounded-xl bg-success/10 px-3 py-2 text-xs font-semibold text-success transition-colors hover:bg-success/20 disabled:opacity-50"
            @click="emit('restore')"
          >
            {{ isRestoring ? 'Restaurando…' : 'Restaurar negocio' }}
          </button>
          <button
            type="button"
            class="rounded-xl border border-danger/30 bg-surface px-3 py-2 text-xs font-semibold text-danger transition-colors hover:bg-danger/10"
            @click="emit('openPurge')"
          >
            Purgar permanentemente
          </button>
        </template>
        <template v-else>
          <button
            v-if="business.active"
            type="button"
            :disabled="isSuspending"
            class="rounded-xl border border-warning/30 bg-surface px-3 py-2 text-xs font-semibold text-warning transition-colors hover:bg-warning/10 disabled:opacity-50"
            @click="emit('suspend')"
          >
            {{ isSuspending ? 'Suspendiendo…' : 'Suspender servicio' }}
          </button>
          <button
            v-else
            type="button"
            :disabled="isResuming"
            class="rounded-xl bg-success/10 px-3 py-2 text-xs font-semibold text-success transition-colors hover:bg-success/20 disabled:opacity-50"
            @click="emit('resume')"
          >
            {{ isResuming ? 'Reactivando…' : 'Reactivar servicio' }}
          </button>
          <button
            type="button"
            :disabled="isDeleting"
            class="rounded-xl border border-danger/30 bg-surface px-3 py-2 text-xs font-semibold text-danger transition-colors hover:bg-danger/10 disabled:opacity-50"
            @click="emit('delete')"
          >
            {{ isDeleting ? 'Eliminando…' : 'Eliminar negocio' }}
          </button>
        </template>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import { formatDate } from '../../lib/formatters'
import { describeAuditAction, describeAuditChanges, listAuditLogs } from '../../services/superadminService'
import type { Business } from '../../types/database'

const props = defineProps<{
  business: Business
  nicheLabel: string
  isSuspending: boolean
  isResuming: boolean
  isDeleting: boolean
  isRestoring: boolean
  isResettingTerminology: boolean
}>()

const emit = defineEmits<{
  (e: 'edit'): void
  (e: 'resetTerminology'): void
  (e: 'suspend'): void
  (e: 'resume'): void
  (e: 'delete'): void
  (e: 'restore'): void
  (e: 'openPurge'): void
}>()

const infoItems = computed(() => [
  { label: 'Identificador', value: props.business.slug || '—' },
  { label: 'Nicho', value: props.nicheLabel },
  { label: 'Creado', value: formatDate(props.business.created_at) },
  { label: 'Zona horaria', value: props.business.timezone || '—' },
  { label: 'Moneda', value: props.business.currency || '—' },
  { label: 'Teléfono', value: props.business.phone || '—' },
  ...(props.business.address ? [{ label: 'Dirección', value: props.business.address }] : []),
])

const storedTerminology = computed<Record<string, string>>(() => (props.business as any)?.terminology ?? {})
const hasTerminologyOverride = computed(() => Object.keys(storedTerminology.value).length > 0)

const { data: auditLogsData } = useQuery({
  queryKey: computed(() => ['superadmin', 'audit-logs', props.business.id] as const),
  queryFn: () => listAuditLogs(props.business.id),
})
const auditLogs = computed(() => auditLogsData.value ?? [])
</script>
