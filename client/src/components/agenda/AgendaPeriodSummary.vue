<template>
  <p class="flex flex-wrap items-center gap-x-5 gap-y-1.5 rounded-xl border border-border/60 bg-surface/65 px-3.5 py-1.5 text-xs text-text-secondary backdrop-blur-md" data-testid="period-summary">
    <span class="inline-flex items-baseline gap-1.5">
      <i class="inline-block h-1.5 w-1.5 self-center rounded-full bg-primary/80" aria-hidden="true" /><b class="text-sm font-bold tabular-nums text-text">{{ total }}</b> {{ total === 1 ? 'cita' : 'citas' }}
    </span>
    <span v-if="occupancy !== null" class="inline-flex items-center gap-2">
      <b class="text-sm font-bold tabular-nums text-text">{{ occupancy }}%</b> ocupación
      <i class="hidden h-1.5 w-14 overflow-hidden rounded-full bg-bg-secondary sm:inline-block" aria-hidden="true">
        <i class="block h-full rounded-full transition-all duration-300"
          :class="occupancy >= 80 ? 'bg-danger' : occupancy >= 50 ? 'bg-warning' : 'bg-primary'"
          :style="{ width: `${Math.min(100, occupancy)}%` }" />
      </i>
    </span>
    <span class="inline-flex items-baseline gap-1.5" :class="pending ? 'text-danger' : ''">
      <i v-if="pending" class="inline-block h-1.5 w-1.5 self-center rounded-full bg-danger" aria-hidden="true" /><b class="text-sm font-bold tabular-nums" :class="pending ? '' : 'text-text'">{{ pending }}</b> {{ pending === 1 ? 'pendiente' : 'pendientes' }}
    </span>
  </p>
</template>

<script setup lang="ts">
defineProps<{
  total: number
  pending: number
  /** Ocupación media del día (0–100); `null` donde no aplica (semana, mes, año). */
  occupancy: number | null
}>()
</script>
