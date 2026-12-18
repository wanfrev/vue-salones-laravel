<template>
  <div class="flex h-full flex-col gap-2 sm:gap-3">
    <!-- Barra superior: navegación de fecha, vista y filtros en una sola tarjeta glass -->
    <div class="luma-glass-bar rounded-2xl border border-border/80 bg-surface/85 backdrop-blur-xl">
      <div class="flex flex-wrap items-center gap-x-3 gap-y-2 px-3 py-2.5 sm:px-4">
        <div class="inline-flex items-center gap-0.5 rounded-xl border border-border/70 bg-bg-secondary/50 p-0.5">
          <button @click="navigate(-1)" aria-label="Anterior"
            class="flex h-8 w-8 items-center justify-center rounded-lg text-text-secondary transition-all hover:bg-surface hover:text-text hover:shadow-sm active:scale-95">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
            </svg>
          </button>
          <button @click="navigate(1)" aria-label="Siguiente"
            class="flex h-8 w-8 items-center justify-center rounded-lg text-text-secondary transition-all hover:bg-surface hover:text-text hover:shadow-sm active:scale-95">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
            </svg>
          </button>
        </div>
        <h2 class="min-w-0 flex-1 truncate text-base font-bold tracking-tight text-text sm:text-xl">{{ titleText }}</h2>
        <button @click="goToday"
          class="rounded-xl border border-primary/25 bg-primary/10 px-3 py-1.5 text-xs font-semibold text-primary transition-all hover:bg-primary/15 hover:border-primary/40 active:scale-95">Hoy</button>

        <div class="flex w-full items-center justify-between gap-2 sm:ml-auto sm:w-auto sm:justify-end">
          <div class="inline-flex items-center gap-0.5 rounded-xl border border-border/60 bg-bg-secondary/65 p-1 text-xs font-medium">
            <button v-for="v in viewOptions" :key="v.value" @click="viewMode = v.value"
              class="rounded-lg px-2.5 py-1.5 transition-all"
              :class="viewMode === v.value ? 'bg-surface font-semibold text-primary shadow-sm ring-1 ring-border/50 dark:bg-surface-elevated' : 'text-text-secondary hover:text-text'">{{
                v.shortLabel }}</button>
          </div>
          <FreeSlotFinder :employees="employees ?? []" @select="onFinderSelect" />
          <div ref="occupancyDropdownRef" class="relative">
            <button @click="occupancyOpen = !occupancyOpen; if (occupancyOpen) empDropdownOpen = false"
              class="flex items-center gap-1.5 rounded-xl border border-border/80 bg-surface/70 px-3 py-2 text-xs font-semibold text-text-secondary backdrop-blur-sm transition-all hover:bg-bg-secondary/80 hover:border-border-strong hover:text-text"
              :class="{ 'border-primary/40 text-primary bg-primary/10 shadow-sm': occupancyOpen }">
              <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z" />
              </svg>
              <span class="hidden sm:inline">Disponibilidad</span>
            </button>
            <Transition enter-active-class="transition ease-out duration-150" enter-from-class="opacity-0 scale-95 -translate-y-1" enter-to-class="opacity-100 scale-100 translate-y-0" leave-active-class="transition ease-in duration-100" leave-from-class="opacity-100 scale-100 translate-y-0" leave-to-class="opacity-0 scale-95 -translate-y-1">
              <div v-if="occupancyOpen"
                class="scroll-thin absolute right-0 top-full z-50 mt-2 w-[min(20rem,92vw)] max-h-96 overflow-y-auto rounded-2xl border border-border/80 bg-surface/92 p-2.5 shadow-2xl backdrop-blur-2xl ring-1 ring-black/[0.03] dark:ring-white/[0.06]" @click.stop>
                <p class="px-2 py-1.5 text-[11px] font-bold text-text-muted uppercase tracking-wide">{{ selectedDayLabel }}</p>
                 <div v-if="!occupancyRows.length" class="px-2 py-3 text-xs text-text-muted">Sin {{ businessStore.terminology.employeePlural?.toLowerCase() || 'empleados' }} para mostrar.</div>
                <div v-for="row in occupancyRows" :key="row.id" class="px-2 py-2 border-b border-border-subtle last:border-b-0" :class="{ 'opacity-60': row.dayOff }">
                  <div class="flex items-center justify-between gap-2" :class="row.dayOff ? '' : 'mb-1'">
                    <span class="text-sm font-semibold text-text truncate">{{ row.name }}</span>
                    <span v-if="row.dayOff" class="shrink-0 text-xs font-medium text-text-muted italic">No trabaja hoy</span>
                    <span v-else class="shrink-0 text-xs font-bold"
                      :class="row.pctBooked >= 80 ? 'text-danger' : row.pctBooked >= 50 ? 'text-warning' : 'text-success'">{{ row.pctBooked }}% ocupado</span>
                  </div>
                  <template v-if="!row.dayOff">
                    <div class="h-1.5 rounded-full bg-bg-secondary overflow-hidden mb-1.5">
                      <div class="h-full rounded-full transition-all"
                        :class="row.pctBooked >= 80 ? 'bg-danger' : row.pctBooked >= 50 ? 'bg-warning' : 'bg-success'"
                        :style="{ width: `${Math.min(100, row.pctBooked)}%` }" />
                    </div>
                    <div v-if="row.gaps.length" class="flex flex-wrap gap-1">
                      <span v-for="(g, i) in row.gaps" :key="i"
                        class="rounded-full bg-bg-secondary px-2 py-0.5 text-[10px] font-medium text-text-secondary">{{ g.label }}</span>
                    </div>
                    <p v-else class="text-[10px] text-text-muted italic">Sin huecos libres</p>
                  </template>
                </div>
              </div>
            </Transition>
          </div>
        </div>
      </div>

      <div class="flex flex-col gap-2 rounded-b-2xl border-t border-border/50 bg-bg-secondary/25 px-3 py-2 sm:px-4 lg:flex-row lg:items-center lg:justify-between">
      <div class="flex min-w-0 items-center gap-2">
        <div v-if="isAdmin" class="flex max-w-[46%] items-center gap-2 sm:max-w-none">
          <div ref="empDropdownRef" class="relative flex-1 min-w-0 sm:flex-none">
            <button @click="empDropdownOpen = !empDropdownOpen; if (empDropdownOpen) occupancyOpen = false"
              class="flex items-center gap-2 w-full rounded-xl border border-border/80 bg-surface/80 pl-2 pr-3 py-1.5 text-sm font-medium text-text outline-none backdrop-blur-sm transition-all hover:border-primary/40 hover:bg-surface focus:border-primary focus:ring-2 focus:ring-primary/15 sm:w-auto"
              :disabled="loadingEmployees">
              <div class="flex h-6 w-6 items-center justify-center rounded-full bg-primary/15 text-[10px] font-bold text-primary ring-1 ring-primary/20 flex-shrink-0">
                {{ selectedEmployeeName ? getInitials(selectedEmployeeName) : '✦' }}
              </div>
              <span class="truncate max-w-[120px] sm:max-w-[160px]">{{ selectedEmployeeName || 'Todos' }}</span>
              <svg class="h-3.5 w-3.5 flex-shrink-0 text-text-muted transition-transform" :class="{ 'rotate-180': empDropdownOpen }" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
              </svg>
            </button>
            <Transition enter-active-class="transition ease-out duration-150" enter-from-class="opacity-0 scale-95 -translate-y-1" enter-to-class="opacity-100 scale-100 translate-y-0" leave-active-class="transition ease-in duration-100" leave-from-class="opacity-100 scale-100 translate-y-0" leave-to-class="opacity-0 scale-95 -translate-y-1">
              <div v-if="empDropdownOpen" class="absolute left-0 top-full z-50 mt-2 w-[min(16rem,92vw)] rounded-2xl border border-border/80 bg-surface/92 p-1.5 shadow-2xl backdrop-blur-2xl ring-1 ring-black/[0.03] dark:ring-white/[0.06]" @click.stop>
                <button @click="selectedEmployeeId = 'all'; empDropdownOpen = false"
                  class="flex items-center gap-2.5 w-full rounded-lg px-2.5 py-2 text-sm font-medium transition-colors"
                  :class="selectedEmployeeId === 'all' ? 'bg-primary/10 text-primary' : 'text-text hover:bg-bg-secondary'">
                  <div class="flex h-7 w-7 items-center justify-center rounded-full bg-primary/10">
                    <svg class="h-3.5 w-3.5 text-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                  </div>
                   Todos los {{ (businessStore.terminology.employeePlural || 'Empleados').toLowerCase() }}
                </button>
                <div class="my-1 h-px bg-border"></div>
                <div class="max-h-64 overflow-y-auto touch-pan-y overscroll-contain" style="-webkit-overflow-scrolling: touch;">
                  <button v-for="emp in employees" :key="emp.id"
                    @click="selectedEmployeeId = emp.id; empDropdownOpen = false"
                    class="flex items-center gap-2.5 w-full rounded-lg px-2.5 py-2 text-sm transition-colors"
                    :class="selectedEmployeeId === emp.id ? 'bg-primary/10 text-primary font-medium' : 'text-text hover:bg-bg-secondary'">
                    <div class="flex h-7 w-7 items-center justify-center rounded-full flex-shrink-0 text-[10px] font-bold"
                      :class="selectedEmployeeId === emp.id ? 'bg-primary/20 text-primary' : 'bg-bg-secondary text-text-secondary'">
                      {{ getInitials(emp.full_name) }}
                    </div>
                    <span class="truncate">{{ emp.full_name }}</span>
                    <svg v-if="selectedEmployeeId === emp.id" class="h-4 w-4 ml-auto flex-shrink-0 text-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                  </button>
                </div>
              </div>
            </Transition>
          </div>
        </div>
        <div v-else class="flex items-center gap-2 px-1">
          <div class="flex h-6 w-6 items-center justify-center rounded-full bg-primary/10">
            <svg class="h-3.5 w-3.5 text-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor"
              stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round"
                d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
            </svg>
          </div>
          <span class="text-sm font-medium text-text">{{ authStore.profile?.full_name }}</span>
        </div>
        <div class="hidden h-5 w-px bg-border sm:block"></div>
        <div class="relative min-w-0 flex-1 sm:w-48 sm:flex-none lg:w-56">
           <input v-model="searchQuery" type="text" :placeholder="`Buscar ${businessStore.terminology.client?.toLowerCase() || 'cliente'}...`"
            @focus="searchDropdownOpen = true" @blur="searchDropdownOpen = false"
            class="w-full rounded-xl border border-border bg-bg-secondary/40 pl-8 pr-3 py-2 text-sm text-text outline-none transition-theme placeholder:text-text-muted focus:border-primary focus:bg-surface focus:ring-2 focus:ring-primary/15" />
          <div class="absolute left-2.5 top-1/2 -translate-y-1/2 text-text-muted">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
          </div>
          <div v-if="searchDropdownOpen && globalSearchEnabled"
            class="scroll-thin absolute left-0 top-full z-50 mt-2 w-[min(20rem,92vw)] max-h-80 overflow-y-auto rounded-2xl border border-border/80 bg-surface/92 p-1.5 shadow-2xl backdrop-blur-2xl ring-1 ring-black/[0.03] dark:ring-white/[0.06]">
            <div v-if="globalSearchLoading" class="px-3 py-2 text-xs text-text-muted">Buscando...</div>
             <div v-else-if="!globalSearchRows.length" class="px-3 py-2 text-xs text-text-muted">Sin {{ businessStore.terminology.appointmentPlural?.toLowerCase() || 'citas' }} para "{{ debouncedSearch }}"</div>
            <button v-for="r in globalSearchRows" :key="r.id" type="button"
              @mousedown.prevent="selectGlobalResult(r.raw)"
              class="flex w-full items-center justify-between gap-2 rounded-lg px-2.5 py-2 text-left text-sm transition-colors hover:bg-bg-secondary">
              <div class="min-w-0">
                <p class="truncate font-medium text-text">{{ r.clientName }}</p>
                <p class="truncate text-xs text-text-muted">{{ r.serviceName }}</p>
              </div>
              <div class="shrink-0 text-right">
                <p class="text-xs font-semibold text-text">{{ r.dateLabel }}</p>
                <p class="text-[11px] text-text-muted">{{ r.time }}</p>
              </div>
            </button>
          </div>
        </div>
      </div>
      <div class="flex flex-wrap items-center gap-1.5">
        <ShareLinkButton :employees="shareLinkEmployees" />
        <div class="hidden items-center gap-2 rounded-xl border border-border/50 bg-surface/60 px-2.5 py-1 backdrop-blur-sm sm:flex">
          <span v-for="l in legend" :key="l.label" class="inline-flex items-center gap-1.5">
            <span class="h-2 w-2 rounded-full ring-2 ring-surface" :style="{ background: l.color }"></span>
            <span class="text-[11px] font-medium text-text-secondary">{{ l.label }}</span>
          </span>
        </div>
      </div>
      </div>
    </div>

    <AgendaPeriodSummary :total="periodSummary.total" :pending="periodSummary.pending" :occupancy="periodOccupancy" />

    <!-- Celular: cómo moverse por la grilla (solo hasta que se cierra una vez) -->
    <div
      v-if="showSwipeHint"
      class="flex items-center gap-2 rounded-lg border border-primary/20 bg-primary-light px-2.5 py-1.5 text-xs text-primary"
      data-testid="swipe-hint"
    >
      <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7l-5 5m0 0l5 5m-5-5h18m-5-5l5 5m0 0l-5 5" />
      </svg>
      <span class="flex-1 font-medium">Desliza para ver a más profesionales y, desde el borde, para cambiar de día.</span>
      <button type="button" class="shrink-0 rounded-md px-1.5 py-0.5 font-semibold hover:bg-primary/10" data-testid="swipe-hint-close" @click="dismissSwipeHint">Entendido</button>
    </div>

    <!-- Error state -->
    <div v-if="appointmentsError" class="rounded-xl border border-danger/30 bg-danger/5 p-4">
      <div class="flex items-start gap-3">
        <svg class="h-5 w-5 text-danger shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z" />
        </svg>
        <div>
          <p class="text-sm font-semibold text-danger">Error al cargar citas del calendario</p>
          <p class="text-xs text-danger/70 mt-0.5">{{ typeof appointmentsError === 'object' && appointmentsError !== null ? ((appointmentsError as any).message || String(appointmentsError)) : String(appointmentsError) }}</p>
        </div>
      </div>
    </div>

    <!-- ============================================================
         MONTH VIEW
         ============================================================ -->
    <AgendaMonthView v-if="viewMode === 'month'" :appointments="appointments ?? []" :services="services ?? []"
      :employees="employees ?? []" :employeeId="selectedEmployeeId" :selectedDate="selectedDate" :todayIso="todayIso"
      @event-click="emitEventClick" @go-to-date="goToDate" @hover="onMonthHover" @leave="hoverLeave()" />

    <!-- ============================================================
         YEAR VIEW
         ============================================================ -->
    <AgendaYearView v-else-if="viewMode === 'year'" :appointments="appointments ?? []" :employeeId="selectedEmployeeId"
      :selectedDate="selectedDate" :todayIso="todayIso" @go-to-month="goToMonth" @go-to-date="goToDate" />

    <!-- SEMANA con todo el equipo: tablero de siete columnas (con una sola profesional se usa la grilla por horas) -->
    <div v-else-if="showWeekBoard" ref="boardContainer"
      class="luma-glass-frame flex-1 overflow-hidden rounded-2xl border border-border/80 bg-surface/90"
      @touchstart.passive="onSwipeStart" @touchend.passive="onSwipeEnd" @scroll.capture.passive="hoverHide()">
      <AgendaWeekBoard :columns="gridColumns" :compact="isCompact" :now-ms="nowMs"
        @select="showDetailPopup" @hover="onBoardHover" @leave="hoverLeave()" @go-day="goToDate" />
    </div>

    <!-- ============================================================
         DAY / WEEK — Time Grid
         ============================================================ -->
    <div v-else class="luma-glass-frame flex-1 min-h-0 overflow-hidden rounded-2xl border border-border/80 bg-surface/90">
      <div class="scroll-thin relative h-full overflow-auto" :class="isCompact ? 'snap-x snap-proximity' : ''" ref="gridContainer"
        @touchstart.passive="onSwipeStart" @touchend.passive="onSwipeEnd" @scroll.passive="hoverHide()">
        <div class="relative" :style="{ minWidth: gridMinWidth ? `${gridMinWidth}px` : undefined }">
          <!-- Sticky header (frosted glass) -->
          <div class="sticky top-0 z-30 flex border-b border-border/80 bg-surface/85 backdrop-blur-xl">
            <!-- Esquina fija superior izquierda (tapa encabezados y horas al hacer scroll) -->
            <div class="sticky left-0 z-40 flex-shrink-0 border-r border-border/60 bg-surface/95 backdrop-blur-xl"
              :style="{ width: `${timeColWidth}px` }" />
            <div v-for="col in gridColumns" :key="col.key"
              class="flex min-w-0 scroll-ml-10 snap-start flex-col items-center justify-center gap-1 border-r border-border-subtle/80 px-1.5 py-2.5 last:border-r-0 sm:px-2"
              :class="col.isToday ? 'bg-primary/[0.08]' : ''" :style="{ width: `${col.widthPercent}%` }">
              <template v-if="col.number !== undefined">
                <span
                  class="text-[9px] font-semibold text-text-muted uppercase tracking-wider leading-none sm:text-[10px]">{{
                  col.label }}</span>
                <span class="flex h-7 w-7 items-center justify-center rounded-full text-xs font-bold leading-none tabular-nums transition-colors sm:text-sm"
                  :class="col.isToday ? 'bg-primary text-text-inverse shadow-sm shadow-primary/35' : 'text-text'">{{ col.number }}</span>
              </template>
              <template v-else>
                <div v-if="col.avatar"
                  class="flex h-6 w-6 items-center justify-center rounded-full text-[9px] font-bold text-white shrink-0 ring-2 ring-primary/20 shadow-sm sm:h-7 sm:w-7 sm:text-[11px]"
                  style="background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-primary-dark) 100%)">{{ col.avatar }}</div>
                <span class="max-w-full text-[11px] font-semibold tracking-tight text-text truncate sm:text-xs">{{ col.label }}</span>
              </template>
            </div>
          </div>

          <!-- Grid body -->
          <div class="flex" :style="{ minHeight: `${totalGridHeight}px` }">
            <!-- Time labels -->
            <div class="sticky left-0 z-20 flex-shrink-0 border-r border-border/60 bg-surface/85 backdrop-blur-md" :style="{ width: `${timeColWidth}px` }">
              <div v-for="hourIdx in totalHours" :key="'t' + hourIdx" class="flex items-start justify-end pr-2 sm:pr-2.5"
                :style="{ height: `${HOUR_HEIGHT}px` }">
                <span
                  class="whitespace-nowrap text-[9px] font-semibold tracking-tight text-text-muted/85 leading-none tabular-nums sm:text-[11px]"
                  :class="hourIdx === 1 ? 'mt-1.5' : '-mt-1.5'">{{
                  hourSlots[hourIdx - 1] }}</span>
              </div>
            </div>

            <!-- Columns -->
            <div class="flex flex-1 relative">
              <!-- Línea de «ahora» continua en vista Día (detrás de las tarjetas opacas para no rayar el texto) -->
              <div v-if="viewMode === 'day' && isToday && nowLineTop >= 0"
                class="pointer-events-none absolute left-0 right-0 z-[1]"
                :style="{ top: `${nowLineTop}px` }">
                <div class="absolute -left-[5px] -top-[4px] z-[15] h-2.5 w-2.5 rounded-full bg-primary ring-4 ring-primary/20" />
                <div class="luma-now-line h-[1.5px] w-full bg-primary/75" />
              </div>

              <div v-for="col in gridColumns" :key="col.key"
                class="relative border-r border-border-subtle/80 last:border-r-0"
                :class="col.isToday ? 'bg-primary/[0.028]' : ''"
                :style="{ width: `${col.widthPercent}%` }" @click="onColumnClick(col, $event)">
                <!-- Hour lines -->
                <div v-for="h in totalHours" :key="'r' + h" class="border-b border-border/45"
                  :style="{ height: `${HOUR_HEIGHT}px` }" />
                <!-- Half-hour lines -->
                <div v-for="h in totalHours" :key="'m' + h"
                  class="pointer-events-none absolute left-0 right-0 border-b border-dashed border-border-subtle/60"
                  :style="{ top: `${(h - 1) * HOUR_HEIGHT + HOUR_HEIGHT / 2}px` }" />
                <!-- Línea de «ahora» en vista Semana: solo en la columna de hoy -->
                <div v-if="viewMode === 'week' && col.isToday && nowLineTop >= 0"
                  class="pointer-events-none absolute left-0 right-0 z-[1]"
                  :style="{ top: `${nowLineTop}px` }">
                  <div class="absolute -left-[4px] -top-[3.5px] h-2 w-2 rounded-full bg-primary ring-4 ring-primary/20" />
                  <div class="luma-now-line h-[1.5px] w-full bg-primary/75" />
                </div>
                <!-- Cards -->
                <div v-for="appt in col.appointments" :key="appt.id"
                  v-memo="[appt.id, appt.status, appt.clientName, appt.service, appt.petName, appt.employeeName, appt.time, appt.segKey, appt.top, appt.height, appt.left, appt.width, dragState?.apptId === appt.id && dragState.moved, dragState?.apptId === appt.id ? dragState.previewTop : null]"
                  data-testid="calendar-card"
                  class="cal-card group absolute z-[2] select-none overflow-hidden hover:z-[12]"
                  :class="[
                    appt.height < 42 ? 'rounded-lg' : 'rounded-xl',
                    cardBgClass(appt.status),
                    dragState?.apptId === appt.id && dragState.moved ? 'ring-2 ring-primary shadow-2xl scale-[1.01] z-[25] cursor-grabbing' : 'transition-[transform,box-shadow] duration-150 hover:-translate-y-[1px] hover:shadow-md',
                    isDraggable(appt) ? (dragState?.apptId === appt.id ? '' : 'cursor-grab') : 'cursor-pointer'
                  ]"
                  :style="{ top: `${dragState?.apptId === appt.id ? dragState.previewTop : appt.top}px`, height: `${Math.max(Math.round(appt.height) - 3, MIN_CARD_HEIGHT)}px`, left: `calc(${appt.left}% + 3px)`, width: `calc(${appt.width}% - 6px)` }"
                  @pointerenter="hoverEnter(appt.id, () => appt, $event.currentTarget as Element)"
                  @pointerleave="hoverLeave()"
                  @pointerdown="onCardPointerDown(appt, col, $event)"
                  @click.stop="showDetailPopup(appt, $event)"
                  @contextmenu.prevent="toggleStatusMenu(appt, $event)">
                  <div class="absolute left-1 top-1.5 bottom-1.5 w-[3px] rounded-full"
                    :class="statusStripeClass(appt.status)" />
                  <!-- Ultra-compacta (< 42px, ej. 15–20 min): 1 renglón limpio -->
                  <div v-if="appt.height < 42" class="flex h-full items-center gap-1.5 pl-3 pr-2 text-[11px] leading-none">
                    <span class="shrink-0 font-semibold tabular-nums whitespace-nowrap text-text-secondary">{{
                      dragState?.apptId === appt.id && dragState.moved ? dragPreviewLabel() : appt.time }}</span>
                    <span class="h-1.5 w-1.5 flex-shrink-0 rounded-full" :class="statusDotClass(appt.status)" />
                    <span class="min-w-0 flex-1 truncate font-bold text-text"
                      :class="isInactiveStatus(appt.status) ? 'line-through text-text-muted' : ''">{{ appt.clientName }}</span>
                    <span v-if="appt.employeeInitials"
                      class="flex h-4 w-4 flex-shrink-0 items-center justify-center rounded-full text-[8px] font-bold text-white ring-1 ring-white/40 shadow-sm"
                      :style="{ background: appt.employeeColor }">{{ appt.employeeInitials }}</span>
                  </div>
                  <!-- Compacta (42px–61px, ej. 30 min): 2 renglones con hora, cliente y servicio -->
                  <div v-else-if="appt.height < 62" class="flex h-full flex-col justify-center gap-0.5 pl-3 pr-2 py-0.5 text-xs leading-tight">
                    <div class="flex min-w-0 items-center justify-between gap-1">
                      <div class="flex min-w-0 items-center gap-1.5">
                        <span class="text-[10.5px] font-semibold tabular-nums whitespace-nowrap text-text-secondary">{{
                          dragState?.apptId === appt.id && dragState.moved ? dragPreviewLabel() : appt.time }}</span>
                        <span class="h-1.5 w-1.5 flex-shrink-0 rounded-full" :class="statusDotClass(appt.status)" />
                        <span v-if="appt.employeeInitials"
                          class="flex h-4 w-4 flex-shrink-0 items-center justify-center rounded-full text-[8px] font-bold text-white ring-1 ring-white/40 shadow-sm"
                          :style="{ background: appt.employeeColor }">{{ appt.employeeInitials }}</span>
                      </div>
                      <button v-if="appt.status !== 'paid' && !isInactiveStatus(appt.status)"
                        class="flex h-4 w-4 flex-shrink-0 items-center justify-center rounded-md transition-all active:scale-95"
                        :class="checkoutBtnClass(appt.status)" title="Cobrar" @click.stop="emitCheckout(appt.raw.id)">
                        <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"
                          stroke-linecap="round" stroke-linejoin="round">
                          <path d="M12 2v20M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6" />
                        </svg>
                      </button>
                    </div>
                    <div class="flex min-w-0 items-baseline gap-1">
                      <span class="truncate text-[12px] font-bold tracking-tight text-text"
                        :class="isInactiveStatus(appt.status) ? 'line-through text-text-muted' : ''">{{ appt.clientName }}</span>
                      <span class="truncate text-[10px] text-text-secondary">· {{ appt.groupServices?.length ? appt.groupServices.join(' + ') : appt.service }}</span>
                    </div>
                  </div>
                  <!-- Media (62px–87px, ej. 45 min): 3 renglones con botón cobrar -->
                  <div v-else-if="appt.height < CARD_FULL_MIN_HEIGHT" class="flex h-full flex-col justify-center gap-0.5 pl-3 pr-2 py-1 text-xs leading-tight">
                    <div class="flex min-w-0 items-center justify-between gap-1">
                      <div class="flex min-w-0 items-center gap-1.5">
                        <span class="text-[10.5px] font-semibold tabular-nums whitespace-nowrap text-text-secondary">{{
                          dragState?.apptId === appt.id && dragState.moved ? dragPreviewLabel() : appt.time }}</span>
                        <span class="h-2 w-2 flex-shrink-0 rounded-full" :class="statusDotClass(appt.status)" />
                        <span v-if="appt.employeeInitials"
                          class="flex h-4 w-4 flex-shrink-0 items-center justify-center rounded-full text-[8px] font-bold text-white ring-1 ring-white/40 shadow-sm"
                          :style="{ background: appt.employeeColor }">{{ appt.employeeInitials }}</span>
                      </div>
                      <button v-if="appt.status !== 'paid' && !isInactiveStatus(appt.status)"
                        class="flex h-5 w-5 flex-shrink-0 items-center justify-center rounded-lg transition-all active:scale-95"
                        :class="checkoutBtnClass(appt.status)" title="Cobrar" @click.stop="emitCheckout(appt.raw.id)">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"
                          stroke-linecap="round" stroke-linejoin="round">
                          <path d="M12 2v20M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6" />
                        </svg>
                      </button>
                    </div>
                    <div class="truncate text-[12.5px] font-bold tracking-tight text-text sm:text-[13px]"
                      :class="isInactiveStatus(appt.status) ? 'line-through text-text-muted' : ''">{{ appt.clientName }}</div>
                    <div class="truncate text-[11px] text-text-secondary">{{ appt.groupServices?.length ? appt.groupServices.join(' + ') : appt.service }}</div>
                  </div>
                  <!-- Completa (>= 88px, ej. 60 min+): cabecera + cliente + mascota/servicios + profesional -->
                  <div v-else class="flex h-full flex-col pl-3 pr-2 py-1.5 text-xs leading-tight sm:pl-3.5 sm:pr-2.5 sm:py-2">
                    <div class="flex items-center justify-between gap-1 min-w-0">
                      <div class="flex items-center gap-1.5 min-w-0">
                        <span
                          class="text-[10.5px] font-semibold text-text-secondary tabular-nums whitespace-nowrap sm:text-[11px]">{{
                          dragState?.apptId === appt.id && dragState.moved ? dragPreviewLabel() : appt.time }}</span>
                        <span class="h-2 w-2 rounded-full flex-shrink-0"
                          :class="statusDotClass(appt.status)" />
                        <span v-if="appt.employeeInitials"
                          class="flex h-4 w-4 flex-shrink-0 items-center justify-center rounded-full text-[8px] font-bold text-white ring-1 ring-white/40 shadow-sm"
                          :style="{ background: appt.employeeColor }">{{ appt.employeeInitials }}</span>
                      </div>
                      <button v-if="appt.status !== 'paid' && !isInactiveStatus(appt.status)"
                        class="flex h-5 w-5 items-center justify-center rounded-lg transition-all active:scale-95 flex-shrink-0"
                        :class="checkoutBtnClass(appt.status)" title="Cobrar" @click.stop="emitCheckout(appt.raw.id)">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"
                          stroke-linecap="round" stroke-linejoin="round">
                          <path d="M12 2v20M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6" />
                        </svg>
                      </button>
                    </div>
                    <div class="mt-0.5 truncate text-[12.5px] font-bold tracking-tight text-text sm:text-[13px] leading-snug"
                      :class="isInactiveStatus(appt.status) ? 'line-through text-text-muted' : ''">{{ appt.clientName }}</div>
                    <div v-if="appt.petName" class="text-[10px] text-primary font-semibold truncate sm:text-[11px] leading-tight">{{ appt.petName }}</div>
                    <template v-if="appt.segments.length > 1">
                      <div v-for="sg in appt.segments.slice(0, appt.height >= 140 ? 3 : 2)" :key="sg.name + sg.endMs"
                        class="mt-0.5 truncate text-[10.5px] text-text-secondary sm:text-[11px] leading-tight">{{ sg.name }} <span class="text-text-muted tabular-nums">· {{ sg.minutes }}m</span></div>
                      <div v-if="appt.segments.length > (appt.height >= 140 ? 3 : 2)" class="text-[10px] text-text-muted leading-tight">+{{ appt.segments.length - (appt.height >= 140 ? 3 : 2) }} más</div>
                      <div v-if="appt.totalPrice != null && appt.height >= 120" class="mt-0.5 text-[10.5px] font-semibold text-text tabular-nums sm:text-[11px] leading-tight">${{ appt.totalPrice.toFixed(2) }} · {{ appt.totalMinutes }} min</div>
                    </template>
                    <div v-else class="mt-0.5 truncate text-[11px] text-text-secondary leading-tight">{{ appt.service }}</div>
                    <div v-if="appt.employeeName && appt.height >= 110" class="mt-auto pt-0.5 truncate text-[10px] font-medium text-text-muted leading-tight">{{ appt.employeeName }}</div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Status Dropdown -->
    <Teleport to="body">
      <div v-if="statusMenu" ref="statusMenuRef"
        class="fixed z-[100] rounded-xl border border-border/80 bg-surface/92 shadow-2xl backdrop-blur-2xl ring-1 ring-black/[0.03] dark:ring-white/[0.06] p-1.5 min-w-[150px] animate-in fade-in zoom-in-95 duration-100"
        :style="{ top: `${statusMenu.y}px`, left: `${statusMenu.x}px` }" @click.stop>
        <button v-for="opt in STATUS_OPTIONS" :key="opt.value"
          @click="changeStatus(statusMenu.appointmentId, opt.value)"
          class="flex items-center gap-2 w-full rounded-md px-2.5 py-1.5 text-[11px] font-medium text-text transition-colors hover:bg-bg-secondary"
          :class="{ 'bg-bg-secondary': statusMenu.currentStatus === opt.value }">
          <span class="h-2 w-2 rounded-full flex-shrink-0" :class="statusDotClass(opt.value)" />
          <span class="flex-1 text-left">{{ opt.label }}</span>
          <svg v-if="statusMenu.currentStatus === opt.value" class="h-3 w-3 text-primary flex-shrink-0"
            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"
            stroke-linejoin="round">
            <path d="M5 13l4 4L19 7" />
          </svg>
        </button>
        <template v-if="isDental">
          <div class="my-1 border-t border-border"></div>
          <button
            @click="toggleCheckIn"
            class="flex items-center gap-2 w-full rounded-md px-2.5 py-1.5 text-[11px] font-medium text-text transition-colors hover:bg-bg-secondary"
          >
            <span class="h-2 w-2 rounded-full flex-shrink-0" :class="statusMenu?.checkedIn ? 'bg-warning' : 'bg-border'" />
            <span class="flex-1 text-left">{{ statusMenu?.checkedIn ? 'Quitar de sala de espera' : 'Marcar en sala de espera' }}</span>
          </button>
        </template>
      </div>
    </Teleport>

    <!-- Detail Popup -->
    <Teleport to="body">
      <div v-if="detailPopup" class="fixed inset-0 z-[90] bg-black/10 backdrop-blur-[1px] dark:bg-black/25" @click="detailPopup = null"></div>
      <div v-if="detailPopup"
        class="scroll-thin fixed z-[100] max-h-[calc(100dvh-1rem)] overflow-y-auto rounded-2xl border border-border/80 bg-surface/92 shadow-2xl backdrop-blur-2xl ring-1 ring-white/50 dark:ring-white/[0.06] p-4 w-[min(19rem,calc(100vw-2rem))] animate-in fade-in zoom-in-95 duration-100"
        :style="{ top: `${detailPopup.y}px`, left: `${detailPopup.x}px` }" @click.stop>
        <div class="flex items-center gap-3 mb-3">
          <div
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-sm font-bold text-white ring-2 ring-primary/20 shadow-sm"
            style="background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-primary-dark) 100%)">
            {{ getInitials(detailPopup.appt.clientName) }}
          </div>
          <div class="min-w-0">
            <p class="text-sm font-bold tracking-tight text-text truncate">{{ detailPopup.appt.clientName }}</p>
            <p class="text-xs font-medium text-text-muted tabular-nums">{{ detailPopup.appt.time }}</p>
          </div>
        </div>
        <div class="space-y-1.5 mb-3 rounded-xl border border-border/50 bg-bg-secondary/45 p-2.5 text-sm">
           <div class="flex justify-between"><span class="text-text-muted">{{ businessStore.terminology.service }}</span><span
              class="font-medium text-text">{{ detailPopup.appt.service }}</span></div>
          <div
            v-if="detailPopup.appt.isGroup && detailPopup.appt.groupServices && detailPopup.appt.groupServices.length > 1"
            class="flex flex-col gap-0.5">
             <span class="text-text-muted text-xs">{{ businessStore.terminology.servicePlural }} incluidos</span>
            <span v-for="(gs, i) in detailPopup.appt.groupServices" :key="i" class="text-xs text-text pl-2">{{ gs
              }}</span>
          </div>
           <div class="flex justify-between"><span class="text-text-muted">{{ businessStore.terminology.employee }}</span><span
              class="font-medium text-text">{{ detailPopup.appt.employeeName }}</span></div>
          <div v-if="detailPopup.appt.raw.internal_notes" class="flex justify-between"><span
              class="text-text-muted">Notas</span><span class="font-medium text-text truncate max-w-[140px]">{{
                detailPopup.appt.raw.internal_notes }}</span></div>
          <div class="flex justify-between"><span class="text-text-muted">Estado</span><span class="font-medium"
              :class="statusTextClass(detailPopup.appt.status)">{{ getStatusLabel(detailPopup.appt.status) }}</span>
          </div>
        </div>
        <AppointmentProgramBadge v-if="canShowProgram" :key="`p-${detailPopup.appt.id}`" :appointment-id="detailPopup.appt.id" />
        <AppointmentCaseLink v-if="canLinkCases" :key="detailPopup.appt.id" :appointment-id="detailPopup.appt.id" :client-id="detailPopup.appt.raw?.client_id ?? null" @linked="popupCase = $event" />
        <div v-if="canWriteSessionNote" class="mb-2">
          <button @click="handleSessionNoteClick"
            class="w-full rounded-lg border border-primary/40 bg-primary/10 px-3 py-2 text-xs font-semibold text-primary hover:bg-primary/15 transition-colors">
            {{ popupCase ? 'Nota de sesión del caso' : 'Nota de sesión' }}</button>
        </div>
        <AppointmentQuickActions
          :key="'qa-' + detailPopup.appt.id"
          :appt="{
            status: detailPopup.appt.status,
            isGroup: !!detailPopup.appt.isGroup,
            clientId: detailPopup.appt.raw?.client_id ?? null,
            phone: detailPopup.appt.raw?.client?.phone ?? detailPopup.appt.raw?.clients?.phone ?? null,
            checkedIn: !!detailPopup.appt.raw?.checked_in_at,
            startIso: detailPopup.appt.raw?.start_time,
            endIso: detailPopup.appt.raw?.end_time,
          }"
          :is-dental="isDental"
          @confirm="quickConfirm"
          @pay="quickPay"
          @check-in="quickCheckIn"
          @reschedule="quickReschedule" />
        <div class="flex items-center gap-2 justify-end border-t border-border pt-3">
          <button @click="handleDeleteClick"
            class="rounded-lg border border-border px-3 py-1.5 text-xs font-semibold text-danger hover:bg-danger/10 transition-colors">Borrar
             {{ businessStore.terminology.appointment.toLowerCase() }}</button>
          <button @click="handleEditClick"
            class="rounded-lg bg-primary px-3 py-1.5 text-xs font-semibold text-text-inverse hover:bg-primary-hover transition-colors">Editar
             {{ businessStore.terminology.appointment.toLowerCase() }}</button>
        </div>
      </div>
    </Teleport>

    <AppointmentHoverCard :state="hoverState" />
  </div>
</template>

<script setup lang="ts">
import { computed, ref, watch, onMounted, onUnmounted, nextTick } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useQuery } from '@tanstack/vue-query'
import { useAgenda } from '../../composables/agenda/useAgenda'
import { useAuthStore } from '../../store/auth'
import { useBusinessStore } from '../../store/business'
import { isAdminPanelRole } from '../../constants/roles'
import { isDentalNiche, isClinicalNiche } from '../../config/niches'
import { useClinicalAccess } from '../../composables/clinical/useClinicalToolsNavTabs'
import AppointmentCaseLink from '../clinical/AppointmentCaseLink.vue'
import AppointmentProgramBadge from '../clinical/AppointmentProgramBadge.vue'
import type { CaseOfAppointment } from '../../types/database'
import { normalizeAppointmentStatus, getStatusLabel, dateToHHmm12, toISODate, getInitials, parseLocalDate } from '../../lib/formatters'
import { mapAppointmentToCita } from '../../mappers/agendaMapper'
import { searchAppointmentsGlobal } from '../../services/agendaService'
import ShareLinkButton from './ShareLinkButton.vue'
import { groupBlockEndMs, groupBlockSegments } from './groupBlock'
import AppointmentQuickActions from './AppointmentQuickActions.vue'
import FreeSlotFinder from './FreeSlotFinder.vue'
import { swipeDirection } from './swipe'
import AgendaMonthView from './AgendaMonthView.vue'
import AgendaYearView from './AgendaYearView.vue'
import AgendaWeekBoard from './AgendaWeekBoard.vue'
import AppointmentHoverCard from './AppointmentHoverCard.vue'
import { useHoverCard } from './useHoverCard'
import { layoutOverlaps, buildDisplayAppointments, buildGroupMemberMap, clickYToSlot, clampToViewport } from './gridLayout'
import { computeOccupancyRows, teamOccupancy } from './occupancy'
import AgendaPeriodSummary from './AgendaPeriodSummary.vue'
import { summarizePeriod } from './periodSummary'
import { monthApptSource } from './hoverCard'
import type { DisplayAppointment, GridColumn } from './gridTypes'
import type { Cita } from '../../types/cita'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()
const businessStore = useBusinessStore()
const isAdmin = computed(() => isAdminPanelRole(authStore.role ?? undefined))
const isDental = computed(() => isDentalNiche(businessStore.nicheType))

// Nicho psicologia: desde la cita se abre la nota de esa sesión en el expediente (ya vinculada).
const hasClinicalAccess = useClinicalAccess()
const canWriteSessionNote = computed(() =>
  isClinicalNiche(businessStore.nicheType) && hasClinicalAccess.value && !!detailPopup.value?.appt.raw?.client_id,
)
// El conteo de un programa no es contenido clínico: lo ve también recepción.
const canShowProgram = computed(() => isClinicalNiche(businessStore.nicheType) && businessStore.hasCapability('clinical.programs'))
const canLinkCases = computed(() => canWriteSessionNote.value && businessStore.hasCapability('clinical.cases'))
// Caso al que está vinculada la cita abierta (lo informa AppointmentCaseLink); decide a dónde va «Nota de sesión».
const popupCase = ref<CaseOfAppointment | null>(null)
const businessId = computed(() => authStore.businessId)
const currentBranchId = computed(() => businessStore.currentBranchId)

const props = defineProps<{
  initialDate?: string
}>()

const emit = defineEmits<{
  eventClick: [event: { id: string; title: string; start: Date; end: Date; status?: string; citaData?: Omit<Cita, 'paymentStatus' | 'statusLabel' | 'statusColor'> }]
  statusChange: [payload: { id: string; status: 'pending' | 'confirmed' | 'paid' }]
  eventChange: [payload: { id: string; start: string; end: string; employeeId?: string }]
  slotSelect: [payload: { start: Date; end: Date; employeeId?: string }]
  checkout: [appointmentId: string]
  delete: [id: string]
  checkInToggle: [payload: { id: string; clientId: string; checkedIn: boolean }]
}>()

const { selectedEmployeeId, setDateRange, employees, loadingEmployees, services, appointments, appointmentsError, schedules } = useAgenda()

const shareLinkEmployees = computed(() =>
  (employees.value ?? [])
    .filter((e: any) => e.show_in_public_booking !== false)
    .map((e: any) => ({ id: e.id, label: e.full_name }))
)

const serviceMap = computed(() => new Map((services.value ?? []).map((s: any) => [s.id, s])))
const employeeMap = computed(() => new Map((employees.value ?? []).map((e: any) => [e.id, e])))

// One consistent color per employee (assigned by list order, not a hash, so two
// employees never collide onto the same color while the palette has room) — used
// for the avatar badge on appointment cards so you can tell who's who at a glance
// without reading the name, independent of the status color (border/dot).
const EMPLOYEE_COLOR_PALETTE = [
  '#6b72b5', '#5a9ac0', '#c19a4b', '#bd6288', '#5f9a76', '#8a74b0',
  '#bd5f66', '#4f9a93', '#c2804a', '#5f86bb', '#8aa04d', '#9a70b0',
]
const DEFAULT_EMPLOYEE_COLOR = '#71717a'
const employeeColorMap = computed(() => {
  const map = new Map<string, string>()
  ;(employees.value ?? []).forEach((e: any, i: number) => {
    map.set(e.id, EMPLOYEE_COLOR_PALETTE[i % EMPLOYEE_COLOR_PALETTE.length])
  })
  return map
})

// Una cita de grupo (varios servicios reservados en la misma visita) comparte
// group_id entre varias filas de `appointments` — se juntan en un solo resultado
// del dropdown en vez de mostrar cada servicio como si fuera una cita aparte,
// igual que ya hace la grilla del calendario (buildDisplayAppointments).
const globalSearchRows = computed(() => {
  const raws = globalSearchResults.value ?? []
  const rows: { raw: any; id: string; clientName: string; serviceName: string; dateLabel: string; time: string }[] = []
  const groupRowIndex = new Map<string, number>()
  const groupServiceNames = new Map<string, string[]>()

  for (const a of raws as any[]) {
     const serviceName = serviceMap.value.get(a.service_id)?.name || businessStore.terminology.service
    if (a.group_id && groupRowIndex.has(a.group_id)) {
      const idx = groupRowIndex.get(a.group_id)!
      const names = groupServiceNames.get(a.group_id)!
      names.push(serviceName)
      rows[idx].serviceName = `${names[0]} +${names.length - 1} más`
      continue
    }
    const start = new Date(a.start_time)
    rows.push({
      raw: a,
      id: a.id,
       clientName: a.client?.full_name || a.clients?.full_name || businessStore.terminology.client,
      serviceName,
      dateLabel: start.toLocaleDateString('es-VE', { day: 'numeric', month: 'short' }),
      time: dateToHHmm12(start),
    })
    if (a.group_id) {
      groupRowIndex.set(a.group_id, rows.length - 1)
      groupServiceNames.set(a.group_id, [serviceName])
    }
  }
  return rows
})

// ---- Constants ----
const DEFAULT_START_HOUR = 7
const DEFAULT_END_HOUR = 21
const HOUR_HEIGHT = 96
// Por debajo de 88px la tarjeta no cabe completa; con 88px toda cita de 1 hora (96px) sí muestra la vista completa.
const CARD_FULL_MIN_HEIGHT = 88
// 24px = 15 min a HOUR_HEIGHT=96: evita que citas cortas seguidas se solapen visualmente.
const MIN_CARD_HEIGHT = 24
const MIN_VISUAL_DURATION_MS = 15 * 60_000

// La grilla arrancaba fija a las 7am: cualquier cita antes de esa hora quedaba con
// `top: Math.max(0, ...)` clampeado a 0 en mapAppt(), así que dos citas tempranas (ej. 5am y
// 6am) terminaban una encima de la otra en vez de en su posición real. Se extiende la grilla
// hacia atrás/adelante según la cita más temprana/tardía del período visible, sin encogerse
// nunca por debajo del rango por defecto.
const START_HOUR = computed(() => {
  let min = DEFAULT_START_HOUR
  for (const a of (appointments.value ?? []) as any[]) {
    const h = new Date(a.start_time).getHours()
    if (h < min) min = h
  }
  return min
})
const END_HOUR = computed(() => {
  let max = DEFAULT_END_HOUR
  for (const a of (appointments.value ?? []) as any[]) {
    const end = new Date(a.end_time)
    const h = end.getHours() + (end.getMinutes() > 0 ? 1 : 0)
    if (h > max) max = h
  }
  return Math.min(max, 24)
})
const totalGridHeight = computed(() => (END_HOUR.value - START_HOUR.value) * HOUR_HEIGHT)
const totalHours = computed(() => END_HOUR.value - START_HOUR.value)

const legend = [
  { label: 'Pendiente', color: 'var(--color-danger)' },
  { label: 'Confirmada', color: 'var(--color-warning)' },
  { label: 'Pagada', color: 'var(--color-success)' },
]

const STATUS_OPTIONS = [
  { value: 'pending', label: 'Pendiente' },
  { value: 'confirmed', label: 'Confirmada' },
  { value: 'paid', label: 'Pagada' },
] as const

// ---- State ----
const searchQuery = ref('')
const debouncedSearch = ref('')
let searchTimer: ReturnType<typeof setTimeout> | null = null
watch(searchQuery, (val) => {
  if (searchTimer) clearTimeout(searchTimer)
  searchTimer = setTimeout(() => { debouncedSearch.value = val }, 250)
})
const searchDropdownOpen = ref(false)
const globalSearchEnabled = computed(() => debouncedSearch.value.trim().length >= 2)
const { data: globalSearchResults, isFetching: globalSearchLoading } = useQuery({
  queryKey: computed(() => ['agenda-search', businessId.value, currentBranchId.value, debouncedSearch.value.trim()]),
  queryFn: () => searchAppointmentsGlobal(businessId.value!, debouncedSearch.value.trim(), currentBranchId.value),
  enabled: computed(() => !!businessId.value && globalSearchEnabled.value),
  staleTime: 15000,
})
const viewMode = ref<'day' | 'week' | 'month' | 'year'>('day')
const selectedDate = ref(toISODate(new Date()))
const gridContainer = ref<HTMLElement | null>(null)
const boardContainer = ref<HTMLElement | null>(null)

// Semana con todo el equipo = tablero; con una profesional elegida, la grilla por horas de siempre.
const showWeekBoard = computed(() => viewMode.value === 'week' && selectedEmployeeId.value === 'all')

// «Ahora» para la línea del tablero; se refresca cada minuto.
const nowMs = ref(Date.now())
let nowTimer: ReturnType<typeof setInterval> | null = null
onMounted(() => { nowTimer = setInterval(() => { nowMs.value = Date.now() }, 60_000) })
onUnmounted(() => { if (nowTimer) clearInterval(nowTimer) })

// Tarjeta flotante con el resumen de la cita al pasar el cursor (solo con ratón; en táctil el toque abre el detalle).
const { state: hoverState, enter: hoverEnter, leave: hoverLeave, hide: hoverHide } = useHoverCard({
  suppressed: () => !!detailPopup.value || !!dragState.value,
})
function onBoardHover(appt: DisplayAppointment, el: Element) { hoverEnter(appt.id, () => appt, el) }
function onMonthHover(a: Parameters<typeof monthApptSource>[0] & { id: string }, el: Element) { hoverEnter(a.id, () => monthApptSource(a), el) }
const statusMenu = ref<{ appointmentId: string; currentStatus: string; clientId: string; checkedIn: boolean; x: number; y: number } | null>(null)
const empDropdownOpen = ref(false)
const empDropdownRef = ref<HTMLElement | null>(null)
const occupancyDropdownRef = ref<HTMLElement | null>(null)
const statusMenuRef = ref<HTMLElement | null>(null)

// ---- Drag to reschedule (vertical only — same day/employee column, just changes the time) ----
interface DragState {
  apptId: string
  raw: any
  startPointerY: number
  originalTop: number
  height: number
  durationMs: number
  columnDateIso: string
  employeeId: string | undefined
  moved: boolean
  previewTop: number
  snappedStartMs: number
}
const dragState = ref<DragState | null>(null)
const suppressNextClick = ref(false)
const DRAG_THRESHOLD_PX = 5

// Mobile viewport width for responsive decisions
const windowWidth = ref(window.innerWidth)
const onResize = () => { windowWidth.value = window.innerWidth }
onMounted(() => window.addEventListener('resize', onResize))
onUnmounted(() => window.removeEventListener('resize', onResize))

const isCompact = computed(() => windowWidth.value < 640)
const timeColWidth = computed(() => (isCompact.value ? 44 : 64))

// Cuántas columnas caben a la vez en el celular: 2 profesionales en el día, 3 días en la semana.
const visibleColumns = computed(() => (viewMode.value === 'week' ? 3 : 2))

const gridMinWidth = computed(() => {
  if ((viewMode.value === 'day' || viewMode.value === 'week') && isCompact.value) {
    const cols = gridColumns.value.length
    if (cols <= visibleColumns.value) return 0
    // 32 px de margen de la página. Antes eran columnas de 90–120 px donde el nombre de la clienta se cortaba.
    const colWidth = Math.floor((windowWidth.value - timeColWidth.value - 32) / visibleColumns.value)
    return timeColWidth.value + cols * colWidth
  }
  if (viewMode.value === 'week') return Math.max(760, timeColWidth.value + gridColumns.value.length * 110)
  if (viewMode.value === 'day' && gridColumns.value.length > 3) return Math.max(640, timeColWidth.value + gridColumns.value.length * 168)
  return 0
})

const selectedEmployeeName = computed(() => {
  if (selectedEmployeeId.value === 'all') return ''
  return employees.value?.find(e => e.id === selectedEmployeeId.value)?.full_name || ''
})

const viewOptions = [
  { value: 'day' as const, label: 'Día', shortLabel: 'D' },
  { value: 'week' as const, label: 'Semana', shortLabel: 'S' },
  { value: 'month' as const, label: 'Mes', shortLabel: 'M' },
  { value: 'year' as const, label: 'Año', shortLabel: 'A' },
]

// ---- Date helpers ----
const todayIso = computed(() => toISODate(new Date()))
const isToday = computed(() => selectedDate.value === todayIso.value)

const dayNames = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb']

const titleText = computed(() => {
  const d = parseLocalDate(selectedDate.value, 12, 0, 0)
  const monthNames = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre']
  const dayNamesFull = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado']
  if (viewMode.value === 'year') return `${d.getFullYear()}`
  if (viewMode.value === 'day') return `${dayNamesFull[d.getDay()]} ${d.getDate()} de ${monthNames[d.getMonth()]}, ${d.getFullYear()}`
  if (viewMode.value === 'week') {
    const sow = new Date(d); sow.setDate(d.getDate() - d.getDay())
    const eow = new Date(sow); eow.setDate(sow.getDate() + 6)
    if (sow.getMonth() === eow.getMonth()) return `${sow.getDate()} - ${eow.getDate()} de ${monthNames[sow.getMonth()]}, ${sow.getFullYear()}`
    return `${sow.getDate()} ${monthNames[sow.getMonth()]} - ${eow.getDate()} ${monthNames[eow.getMonth()]}, ${eow.getFullYear()}`
  }
  return `${monthNames[d.getMonth()]} ${d.getFullYear()}`
})

const nowLineTop = computed(() => {
  const now = new Date(nowMs.value)
  const m = now.getHours() * 60 + now.getMinutes()
  if (m < START_HOUR.value * 60 || m > END_HOUR.value * 60) return -1
  return ((m - START_HOUR.value * 60) / 60) * HOUR_HEIGHT
})

const hourSlots = computed(() => Array.from({ length: totalHours.value }, (_, h) => {
  const hour24 = START_HOUR.value + h
  const ampm = hour24 >= 12 ? 'PM' : 'AM'
  const h12 = hour24 % 12 || 12
  return isCompact.value ? `${h12} ${ampm}` : `${h12}:00 ${ampm}`
}))

// ---- Celular: deslizar para cambiar de día/semana y aviso de ayuda ----
const HINT_KEY = 'luma:calendar-swipe-hint-dismissed'
const hintDismissed = ref(false)
try { hintDismissed.value = localStorage.getItem(HINT_KEY) === '1' } catch { /* sin almacenamiento: se muestra cada vez */ }

const showSwipeHint = computed(() =>
  isCompact.value && !hintDismissed.value && !showWeekBoard.value && (viewMode.value === 'day' || viewMode.value === 'week') && gridColumns.value.length > visibleColumns.value)

function dismissSwipeHint() {
  hintDismissed.value = true
  try { localStorage.setItem(HINT_KEY, '1') } catch { /* se oculta solo en esta sesión */ }
}

let swipeStart: { x: number; y: number; t: number } | null = null
function onSwipeStart(e: TouchEvent) {
  const t = e.changedTouches[0]
  swipeStart = e.touches.length === 1 && t ? { x: t.clientX, y: t.clientY, t: Date.now() } : null
}
function onSwipeEnd(e: TouchEvent) {
  const start = swipeStart
  swipeStart = null
  const t = e.changedTouches[0]
  const el = gridContainer.value ?? boardContainer.value
  // Solo en el celular y en día/semana; si se está arrastrando una cita, el gesto es de la cita.
  if (!start || !t || !el || !isCompact.value || (viewMode.value !== 'day' && viewMode.value !== 'week') || dragState.value) return

  const dir = swipeDirection({
    dx: t.clientX - start.x, dy: t.clientY - start.y, ms: Date.now() - start.t,
    scrollLeft: el.scrollLeft, clientWidth: el.clientWidth, scrollWidth: el.scrollWidth,
  })
  if (dir) navigate(dir === 'next' ? 1 : -1)
}

// ---- Navigation ----
function navigate(dir: number) {
  const d = parseLocalDate(selectedDate.value, 12, 0, 0)
  if (viewMode.value === 'year') d.setFullYear(d.getFullYear() + dir)
  else if (viewMode.value === 'month') d.setMonth(d.getMonth() + dir)
  else if (viewMode.value === 'week') d.setDate(d.getDate() + dir * 7)
  else d.setDate(d.getDate() + dir)
  selectedDate.value = toISODate(d)
}

function goToday() { selectedDate.value = todayIso.value }
function goToDate(iso: string) { selectedDate.value = iso; viewMode.value = 'day' }

// Un hueco elegido en el buscador: se va a ese día y se abre la cita con la hora, la duración y la profesional del hueco.
function onFinderSelect(slot: { date: string; startMin: number; minutes: number; employeeId: string }) {
  goToDate(slot.date)
  const start = parseLocalDate(slot.date, 0, 0, 0)
  start.setMinutes(slot.startMin)
  emit('slotSelect', { start, end: new Date(start.getTime() + slot.minutes * 60_000), employeeId: slot.employeeId })
}
function goToMonth(m: number, y: number) { selectedDate.value = toISODate(new Date(y, m, 1)); viewMode.value = 'month' }

function selectGlobalResult(raw: any) {
  const iso = toISODate(new Date(raw.start_time))
  if (selectedEmployeeId.value !== 'all' && selectedEmployeeId.value !== raw.employee_id && selectedEmployeeId.value !== raw.assistant_employee_id) {
    selectedEmployeeId.value = 'all'
  }
  goToDate(iso)
  searchDropdownOpen.value = false
  searchQuery.value = ''
}

// ---- Date range sync ----
watch([selectedDate, viewMode], ([d, mode]) => {
  const base = parseLocalDate(d, 12, 0, 0)
  let start: Date, end: Date
  if (mode === 'year') { start = new Date(base.getFullYear(), 0, 1); end = new Date(base.getFullYear() + 1, 0, 1) }
  else if (mode === 'month') { start = new Date(base.getFullYear(), base.getMonth(), 1); end = new Date(base.getFullYear(), base.getMonth() + 1, 1) }
  else if (mode === 'week') { start = new Date(base); start.setDate(base.getDate() - base.getDay()); start.setHours(0, 0, 0, 0); end = new Date(start); end.setDate(start.getDate() + 7) }
  else { start = parseLocalDate(d, 0, 0, 0); end = new Date(start); end.setDate(end.getDate() + 1) }
  setDateRange(start, end)
}, { immediate: true })

// ---- Grid Columns (day & week) ----

function mapAppt(a: any, svcMap: Map<string, any>, empName: string, groupMemberMap: Map<string, any[]>, colorMap: Map<string, string>): DisplayAppointment {
  const start = new Date(a.start_time)
  const svc = svcMap.get(a.service_id)
  const topMin = (start.getHours() * 60 + start.getMinutes()) - (START_HOUR.value * 60)
  const groupAllMembers = a.group_id ? (groupMemberMap.get(a.group_id) ?? []) : []
  // El bloque llega hasta el servicio más largo de la visita (no solo el de la primera cita de la lista).
  const endMs = groupBlockEndMs(a, groupAllMembers)
  // Qué servicios hay en el bloque y cuánto dura cada uno (solo en visitas con varios servicios).
  const segments = groupAllMembers.length > 1
    ? groupBlockSegments(a, groupAllMembers, (m: any) => svcMap.get(m.service_id)?.name || businessStore.terminology.service, {
        extra: (m: any) => ({ price: Number(m.price_override ?? svcMap.get(m.service_id)?.price ?? 0) }),
      }).map(sg => ({ name: sg.name, minutes: sg.minutes, endMs: sg.end, endLabel: dateToHHmm12(new Date(sg.end)), price: sg.price }))
    : []
  const isGroup = groupAllMembers.length > 1
  const groupServices = isGroup
     ? groupAllMembers.map((m: any) => svcMap.get(m.service_id)?.name || businessStore.terminology.service)
    : undefined
  return {
    id: a.id,
    clientName: a.client?.full_name || a.clients?.full_name || 'Cliente',
     service: svc?.name || businessStore.terminology.service,
    time: dateToHHmm12(start),
    top: Math.max(0, (topMin / 60) * HOUR_HEIGHT + 1),
    height: ((endMs - start.getTime()) / 60000 / 60) * HOUR_HEIGHT,
    startMs: start.getTime(),
    endMs,
    left: 0,
    width: 100,
    status: normalizeAppointmentStatus(a),
    employeeInitials: getInitials(empName),
    employeeName: empName,
    employeeColor: colorMap.get(a.employee_id) || DEFAULT_EMPLOYEE_COLOR,
    raw: a,
    isGroup,
    groupServices,
    segments,
    segKey: segments.map(sg => `${sg.minutes}:${sg.price ?? ''}`).join('|'),
    totalPrice: segments.length > 1 ? segments.reduce((sum, sg) => sum + (sg.price ?? 0), 0) : undefined,
    totalMinutes: segments.length > 1 ? Math.round((endMs - start.getTime()) / 60000) : undefined,
  }
}

const gridColumns = computed<GridColumn[]>(() => {
  if (viewMode.value === 'month' || viewMode.value === 'year') return []

  const emps = employees.value ?? []
  const empId = selectedEmployeeId.value
  const appts = buildDisplayAppointments(appointments.value ?? [])
  const svcMap = serviceMap.value
  const empMap = employeeMap.value
  const colorMap = employeeColorMap.value
  const groupMemberMap = buildGroupMemberMap(appointments.value ?? [])
  const q = debouncedSearch.value.toLowerCase()

  // Parse each appointment's date once instead of re-parsing it per day column / per employee column below.
  const isoDateByAppt = new Map<any, string>()
  for (const a of appts) {
    isoDateByAppt.set(a, toISODate(new Date(a.start_time)))
  }

  if (viewMode.value === 'week') {
    const sel = new Date(selectedDate.value + 'T12:00:00')
    const sow = new Date(sel); sow.setDate(sel.getDate() - sel.getDay())
    return Array.from({ length: 7 }, (_, i) => {
      const d = new Date(sow); d.setDate(sow.getDate() + i)
      const iso = toISODate(d)
      const dayAppts = layoutOverlaps(appts
        .filter(a => isoDateByAppt.get(a) === iso && (empId === 'all' || a.employee_id === empId) && (!q || ((a.client?.full_name || a.clients?.full_name) || '').toLowerCase().includes(q)))
        .map(a => mapAppt(a, svcMap, empMap.get(a.employee_id)?.full_name || '', groupMemberMap, colorMap)), MIN_VISUAL_DURATION_MS)
      const isT = iso === todayIso.value
      return { key: iso, label: dayNames[d.getDay()], number: d.getDate(), isToday: isT, widthPercent: 100 / 7, appointments: dayAppts }
    })
  }

  // Employees with a day off today shouldn't clutter the "todos" view with an empty column —
  // unless they still have an appointment that day (a manually-booked exception), in which case
  // hiding the column would hide that appointment too.
  const todayWeekday = parseLocalDate(selectedDate.value, 12, 0, 0).getDay()
  const withScheduleIds = new Set<string>()
  const workingTodayIds = new Set<string>()
  for (const s of (schedules.value ?? []) as any[]) {
    if (!s.employee_id) continue
    withScheduleIds.add(s.employee_id)
    if (s.weekday === todayWeekday) workingTodayIds.add(s.employee_id)
  }
  const empHasApptToday = new Set<string>()
  for (const a of appts) {
    if (isoDateByAppt.get(a) === selectedDate.value) empHasApptToday.add(a.employee_id)
  }
  const isOffToday = (id: string) => withScheduleIds.has(id) && !workingTodayIds.has(id) && !empHasApptToday.has(id)

  let cols = empId !== 'all'
    ? emps.filter(e => e.id === empId).map(e => ({ id: e.id, name: e.full_name }))
    : emps.filter(e => !isOffToday(e.id)).map(e => ({ id: e.id, name: e.full_name }))
   if (!cols.length) cols = [{ id: '__default__', name: businessStore.terminology.appointmentPlural }]

  return cols.map(c => {
    const cAppts = layoutOverlaps(appts
      .filter(a => (c.id === '__default__' || (isoDateByAppt.get(a) === selectedDate.value && a.employee_id === c.id)) && (!q || ((a.client?.full_name || a.clients?.full_name) || '').toLowerCase().includes(q)))
      .map(a => mapAppt(a, svcMap, c.name, groupMemberMap, colorMap)), MIN_VISUAL_DURATION_MS)
     return { key: c.id, label: c.id === '__default__' ? businessStore.terminology.appointmentPlural : c.name.split(' ')[0], avatar: c.id === '__default__' ? undefined : getInitials(c.name), widthPercent: 100 / cols.length, appointments: cAppts }
  })
})

// ---- Occupancy / gaps panel ----
const MONTH_NAMES_FULL = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre']
const DAY_NAMES_FULL = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado']

const occupancyOpen = ref(false)

const selectedDayLabel = computed(() => {
  const d = parseLocalDate(selectedDate.value, 12, 0, 0)
  return `${DAY_NAMES_FULL[d.getDay()]} ${d.getDate()} de ${MONTH_NAMES_FULL[d.getMonth()]}`
})

const occupancyRows = computed(() => computeOccupancyRows({
  employees: employees.value ?? [],
  schedules: schedules.value ?? [],
  appointments: appointments.value ?? [],
  dateIso: selectedDate.value,
  defaultStartHour: DEFAULT_START_HOUR,
  defaultEndHour: DEFAULT_END_HOUR,
}))

// Resumen de arriba: citas y pendientes del período; la ocupación solo tiene sentido en la vista Día (con una
// profesional elegida, la suya).
const periodSummary = computed(() => summarizePeriod(appointments.value ?? []))
const periodOccupancy = computed(() => {
  if (viewMode.value !== 'day') return null
  const rows = selectedEmployeeId.value === 'all' ? occupancyRows.value : occupancyRows.value.filter(r => r.id === selectedEmployeeId.value)
  return teamOccupancy(rows)
})

// ---- Card styling (superficies opacas luminosas con brillo superior, para que las líneas de la grilla nunca se transparenten) ----
const isInactiveStatus = (s: string) => s === 'cancelled' || s === 'no_show'
const statusColors: Record<string, { bg: string; dot: string; stripe: string; checkout: string }> = {
  confirmed: {
    bg: 'cal-card-warning border border-warning/30',
    dot: 'bg-warning',
    stripe: 'bg-warning',
    checkout: 'bg-warning/15 text-warning hover:bg-warning hover:text-text-inverse',
  },
  pending: {
    bg: 'cal-card-danger border border-danger/30',
    dot: 'bg-danger',
    stripe: 'bg-danger',
    checkout: 'bg-danger/15 text-danger hover:bg-danger hover:text-text-inverse',
  },
  paid: {
    bg: 'cal-card-success border border-success/30',
    dot: 'bg-success',
    stripe: 'bg-success',
    checkout: 'bg-transparent text-transparent',
  },
  cancelled: {
    bg: 'cal-card-muted border border-border text-text-muted',
    dot: 'bg-danger/60',
    stripe: 'bg-danger/50',
    checkout: 'bg-transparent text-transparent',
  },
  no_show: {
    bg: 'cal-card-muted border border-border text-text-muted',
    dot: 'bg-danger/60',
    stripe: 'bg-danger/50',
    checkout: 'bg-transparent text-transparent',
  },
}
const cardBgClass = (s: string) => statusColors[s]?.bg || 'cal-card-muted border border-border'
const statusDotClass = (s: string) => statusColors[s]?.dot || 'bg-primary'
const statusStripeClass = (s: string) => statusColors[s]?.stripe || 'bg-primary'
const checkoutBtnClass = (s: string) => statusColors[s]?.checkout || ''

// ---- Interactions ----
function onColumnClick(col: GridColumn, e: MouseEvent) {
  const colEl = e.currentTarget as HTMLElement | null
  if (!colEl) return
  const clickY = e.clientY - colEl.getBoundingClientRect().top
  const slot = clickYToSlot(clickY, HOUR_HEIGHT, START_HOUR.value, END_HOUR.value)
  if (!slot) return
  const dateStr = viewMode.value === 'week' ? col.key : selectedDate.value
  const start = new Date(dateStr + 'T12:00:00'); start.setHours(slot.hour, slot.minute, 0, 0)
  const end = new Date(start); end.setMinutes(end.getMinutes() + 30)
  emit('slotSelect', { start, end, employeeId: col.key !== '__default__' && viewMode.value !== 'week' ? col.key : undefined })
}

function isDraggable(appt: DisplayAppointment): boolean {
  return appt.status !== 'paid' && !isInactiveStatus(appt.status) && !appt.isGroup
}

function onCardPointerDown(appt: DisplayAppointment, col: GridColumn, e: PointerEvent) {
  if (e.button > 0) return
  if ((e.target as HTMLElement).closest('button')) return
  if (!isDraggable(appt)) return
  hoverHide()
  dragState.value = {
    apptId: appt.id,
    raw: appt.raw,
    startPointerY: e.clientY,
    originalTop: appt.top,
    height: appt.height,
    durationMs: new Date(appt.raw.end_time).getTime() - new Date(appt.raw.start_time).getTime(),
    columnDateIso: viewMode.value === 'week' ? col.key : selectedDate.value,
    employeeId: appt.raw.employee_id,
    moved: false,
    previewTop: appt.top,
    snappedStartMs: new Date(appt.raw.start_time).getTime(),
  }
  window.addEventListener('pointermove', onDragPointerMove)
  window.addEventListener('pointerup', onDragPointerEnd, { once: true })
  window.addEventListener('pointercancel', onDragPointerCancel, { once: true })
}

function onDragPointerMove(e: PointerEvent) {
  const ds = dragState.value
  if (!ds) return
  const deltaY = e.clientY - ds.startPointerY
  if (!ds.moved && Math.abs(deltaY) < DRAG_THRESHOLD_PX) return
  ds.moved = true

  let newTop = ds.originalTop + deltaY
  newTop = Math.max(0, Math.min(newTop, totalGridHeight.value - ds.height))
  const minsFromStart = (newTop / HOUR_HEIGHT) * 60
  const snappedMins = Math.round(minsFromStart / 15) * 15
  ds.previewTop = (snappedMins / 60) * HOUR_HEIGHT

  const newStart = parseLocalDate(ds.columnDateIso, 0, 0, 0)
  newStart.setMinutes(START_HOUR.value * 60 + snappedMins)
  ds.snappedStartMs = newStart.getTime()
}

function cleanupDragListeners() {
  window.removeEventListener('pointermove', onDragPointerMove)
  window.removeEventListener('pointerup', onDragPointerEnd)
  window.removeEventListener('pointercancel', onDragPointerCancel)
}

function onDragPointerCancel() {
  cleanupDragListeners()
  dragState.value = null
}

function onDragPointerEnd() {
  cleanupDragListeners()
  const ds = dragState.value
  if (!ds) return
  if (ds.moved) {
    suppressNextClick.value = true
    const newStart = new Date(ds.snappedStartMs)
    const newEnd = new Date(ds.snappedStartMs + ds.durationMs)
    emit('eventChange', { id: ds.apptId, start: newStart.toISOString(), end: newEnd.toISOString(), employeeId: ds.employeeId })
  }
  dragState.value = null
}

function dragPreviewLabel(): string {
  const ds = dragState.value
  if (!ds) return ''
  const start = new Date(ds.snappedStartMs)
  const end = new Date(ds.snappedStartMs + ds.durationMs)
  return `${dateToHHmm12(start)} - ${dateToHHmm12(end)}`
}

function emitEventClick(raw: any) {
  const start = new Date(raw.start_time); const end = new Date(raw.end_time)
  const status = normalizeAppointmentStatus(raw)
  const citaData = mapAppointmentToCita(raw)
  emit('eventClick', {
     id: raw.id, title: raw.client?.full_name || raw.clients?.full_name || businessStore.terminology.client, start, end, status,
    citaData,
  })
}

function emitCheckout(id: string) { emit('checkout', id) }

function handleSessionNoteClick() {
  const popup = detailPopup.value
  const clientId = popup?.appt.raw?.client_id
  if (!popup || !clientId) return
  detailPopup.value = null
  const base = route.path.startsWith('/dashboard') ? '/dashboard' : '/admin'
  // Cita vinculada a un caso → la nota es conjunta y va en el caso; si no, en el expediente individual.
  const target = popupCase.value
    ? `${base}/casos/${popupCase.value.id}/sesiones`
    : `${base}/clientes/${clientId}/expediente-clinico/sesiones`
  popupCase.value = null
  router.push({ path: target, query: { cita: popup.appt.id } })
}

// ---- Status menu ----
function toggleStatusMenu(appt: DisplayAppointment, e: MouseEvent) {
  if (statusMenu.value?.appointmentId === appt.id) { statusMenu.value = null; return }
  const pos = clampToViewport(
    e.clientX,
    e.clientY + 4,
    160,
    isDental.value ? 180 : 120,
    window.innerWidth,
    window.innerHeight,
  )
  statusMenu.value = {
    appointmentId: appt.id,
    currentStatus: appt.status,
    clientId: appt.raw?.client_id,
    checkedIn: !!appt.raw?.checked_in_at,
    x: pos.x,
    y: pos.y,
  }
}

function changeStatus(id: string, s: string) {
  emit('statusChange', { id, status: s as 'pending' | 'confirmed' | 'paid' })
  statusMenu.value = null
}

function toggleCheckIn() {
  if (!statusMenu.value) return
  const { appointmentId, clientId, checkedIn } = statusMenu.value
  if (!clientId) return
  emit('checkInToggle', { id: appointmentId, clientId, checkedIn: !checkedIn })
  statusMenu.value = null
}

function onDocClick(e: MouseEvent) {
  const target = e.target as Node | null
  if (statusMenu.value && !statusMenuRef.value?.contains(target)) statusMenu.value = null
  if (empDropdownOpen.value && !empDropdownRef.value?.contains(target)) empDropdownOpen.value = false
  if (occupancyOpen.value && !occupancyDropdownRef.value?.contains(target)) occupancyOpen.value = false
}
onMounted(() => document.addEventListener('click', onDocClick))
onUnmounted(() => {
  document.removeEventListener('click', onDocClick)
  cleanupDragListeners()
})

// ---- Detail Popup ----
const detailPopup = ref<{ appt: DisplayAppointment; x: number; y: number } | null>(null)

const POPUP_HEIGHT = 340

function getPopupWidth(): number {
  return Math.min(288, window.innerWidth - 16)
}

function showDetailPopup(appt: DisplayAppointment, e: MouseEvent) {
  if (suppressNextClick.value) { suppressNextClick.value = false; return }
  hoverHide()
  const vw = window.innerWidth
  const vh = window.innerHeight
  const w = getPopupWidth()
  // Con teclado (Enter sobre una fila) el evento no trae coordenadas: el detalle se ancla a la propia cita.
  const box = e.detail === 0 && e.currentTarget instanceof Element ? e.currentTarget.getBoundingClientRect() : null
  const px = box ? box.left + box.width / 2 : e.clientX
  const py = box ? box.bottom - 8 : e.clientY
  let x = px - w / 2
  let y = py + 12

  // Right edge: anchor to right of screen
  if (x + w > vw - 8) x = vw - w - 8
  // Left edge: anchor to left
  if (x < 8) x = 8

  // Bottom edge: open above the click
  if (y + POPUP_HEIGHT > vh - 8) y = py - POPUP_HEIGHT - 12
  if (y < 8) y = 8

  detailPopup.value = { appt, x, y }
}

// ---- Acciones rápidas de la tarjeta (sin abrir el formulario completo) ----
function quickConfirm() {
  const p = detailPopup.value
  if (!p) return
  detailPopup.value = null
  emit('statusChange', { id: p.appt.id, status: 'confirmed' })
}

function quickPay() {
  const p = detailPopup.value
  if (!p) return
  detailPopup.value = null
  emitCheckout(p.appt.raw.id)
}

function quickCheckIn(next: boolean) {
  const p = detailPopup.value
  const clientId = p?.appt.raw?.client_id
  if (!p || !clientId) return
  detailPopup.value = null
  emit('checkInToggle', { id: p.appt.id, clientId, checkedIn: next })
}

function quickReschedule(range: { start: string; end: string }) {
  const p = detailPopup.value
  if (!p) return
  detailPopup.value = null
  emit('eventChange', { id: p.appt.id, start: range.start, end: range.end, employeeId: p.appt.raw?.employee_id })
}

function handleEditClick() {
  if (!detailPopup.value) return
  const raw = detailPopup.value.appt.raw
  detailPopup.value = null
  emitEventClick(raw)
}

function handleDeleteClick() {
  if (!detailPopup.value) return
  const id = detailPopup.value.appt.id
  detailPopup.value = null
  emit('delete', id)
}

function statusTextClass(status: string) {
  const map: Record<string, string> = {
    confirmed: 'text-warning', pending: 'text-danger', paid: 'text-success',
    cancelled: 'text-danger', no_show: 'text-danger',
  }
  return map[status] || 'text-text'
}

// ---- Init ----
onMounted(() => {
  const now = new Date()
  const m = now.getHours() * 60 + now.getMinutes()
  if (m >= START_HOUR.value * 60 && m <= END_HOUR.value * 60) {
    nextTick(() => {
      if (gridContainer.value) gridContainer.value.scrollTop = Math.max(0, ((m - START_HOUR.value * 60) / 60) * HOUR_HEIGHT - 200)
    })
  }
  if (!isAdmin.value && authStore.profile?.id) selectedEmployeeId.value = authStore.profile.id
  const ep = route.query.employee as string | undefined
  if (ep) selectedEmployeeId.value = ep
  if (props.initialDate) goToDate(props.initialDate)
})

</script>

<style scoped>
.scrollbar-hide {
  -ms-overflow-style: none;
  scrollbar-width: none;
}

.scrollbar-hide::-webkit-scrollbar {
  display: none;
}

.luma-glass-bar {
  box-shadow:
    0 2px 14px -4px rgba(15, 23, 42, 0.06),
    inset 0 1px 0 rgba(255, 255, 255, 0.7);
}

.luma-glass-frame {
  box-shadow:
    0 6px 26px -10px rgba(15, 23, 42, 0.08),
    inset 0 1px 0 rgba(255, 255, 255, 0.6);
}

.luma-now-line {
  box-shadow: 0 0 8px color-mix(in srgb, var(--color-primary) 50%, transparent);
}

/* Tarjetas de citas: 100% opacas con degradado sutil y brillo superior tipo cristal */
.cal-card {
  box-shadow:
    0 1px 3px rgba(15, 23, 42, 0.06),
    inset 0 1px 0 rgba(255, 255, 255, 0.75);
}

.cal-card-warning {
  background: linear-gradient(155deg, color-mix(in srgb, var(--color-warning-light) 82%, var(--color-surface)) 0%, var(--color-warning-light) 100%);
}

.cal-card-danger {
  background: linear-gradient(155deg, color-mix(in srgb, var(--color-danger-light) 82%, var(--color-surface)) 0%, var(--color-danger-light) 100%);
}

.cal-card-success {
  background: linear-gradient(155deg, color-mix(in srgb, var(--color-success-light) 82%, var(--color-surface)) 0%, var(--color-success-light) 100%);
}

.cal-card-muted {
  background: linear-gradient(155deg, var(--color-surface) 0%, var(--color-surface-muted) 100%);
}

:global(.dark) .luma-glass-bar,
:global(.dark) .luma-glass-frame {
  box-shadow:
    0 8px 28px -10px rgba(0, 0, 0, 0.55),
    inset 0 1px 0 rgba(255, 255, 255, 0.05);
}

:global(.dark) .cal-card {
  box-shadow:
    0 2px 8px rgba(0, 0, 0, 0.35),
    inset 0 1px 0 rgba(255, 255, 255, 0.08);
}
</style>
