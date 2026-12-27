<template>
  <div class="flex flex-col h-full p-3.5 sm:p-4 lg:min-h-0 min-w-0">
    <div class="flex items-center gap-2.5 mb-3 sm:mb-4 shrink-0 pb-3 border-b border-border-subtle">
      <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-primary/10 text-primary">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h14a2 2 0 012 2v14a2 2 0 01-2 2z" />
        </svg>
      </div>
      <h3 class="text-base font-semibold text-text">Resumen de cobro</h3>
    </div>

    <template v-if="selectedAppointment || isRetailOnly || isDirectService || isTipMode">
      <div class="scroll-thin flex-1 overflow-y-auto min-h-0 space-y-3 pr-1">
        <div class="border-b border-border-subtle pb-3">
          <template v-if="isTipMode">
            <div class="flex items-center justify-between text-sm">
               <span class="text-text-muted">{{ businessStore.terminology.employee }}</span>
               <span class="font-medium text-text">{{ tipEmployeeName ? toTitleCase(tipEmployeeName) : `Selecciona un ${businessStore.terminology.employee.toLowerCase()}` }}</span>
            </div>
          </template>
          <template v-else-if="isDirectService && !selectedAppointment">
            <div class="flex items-center justify-between text-sm mb-2 pb-2 border-b border-border">
               <span class="text-text-muted">{{ businessStore.terminology.client }}</span>
              <span class="font-medium text-text">{{ toTitleCase(retailClientName) || 'Servicio Directo' }}</span>
            </div>
            <div v-if="directServicesList && directServicesList.length > 0" class="space-y-2">
              <div
                v-for="(item, i) in directServicesList"
                :key="item.id || i"
                class="flex items-start justify-between text-sm"
              >
                <div class="flex-1 min-w-0 pr-2">
                  <p class="font-medium text-text text-xs truncate">{{ item.serviceName }}</p>
                  <p class="text-text-muted text-[11px] truncate">
                    {{ toTitleCase(item.employeeName) }}<template v-if="item.assistantEmployeeName"> + {{ toTitleCase(item.assistantEmployeeName) }}</template>
                  </p>
                </div>
                <span class="font-semibold text-text text-xs shrink-0 tabular-nums">${{ item.price }}</span>
              </div>
            </div>
            <p v-else class="text-xs text-text-muted text-center py-1">Sin servicios agregados</p>
          </template>
          <template v-else-if="isRetailOnly && !selectedAppointment">
            <div class="flex items-center justify-between text-sm">
               <span class="text-text-muted">{{ businessStore.terminology.client }}</span>
              <span class="font-medium text-text">{{ toTitleCase(retailClientName) || 'Venta Directa / Mostrador' }}</span>
            </div>
            <div class="flex items-center justify-between text-sm mt-1">
               <span class="text-text-muted">{{ businessStore.terminology.service }}</span>
              <span class="font-medium text-text-muted">—</span>
            </div>
          </template>
          <template v-else-if="selectedAppointment">
            <div class="flex items-center justify-between text-sm mt-1">
               <span class="text-text-muted">{{ businessStore.terminology.client }}</span>
              <span class="font-medium text-text">{{ toTitleCase(selectedAppointment.client?.full_name || selectedAppointment.clients?.full_name) || '—' }}</span>
            </div>
            <div v-if="selectedAppointment.appointment_date" class="flex items-center justify-between text-sm mt-1">
              <span class="text-text-muted">Fecha</span>
              <span class="font-medium text-text">{{ formatDate(selectedAppointment.appointment_date) }}</span>
            </div>
            <template v-if="selectedAppointment.members?.length">
              <div class="border-t border-border-subtle mt-2 pt-2 space-y-1">
                <div
                  v-for="(m, i) in selectedAppointment.members"
                  :key="i"
                  class="flex items-center justify-between gap-2 text-sm"
                >
                  <div class="flex min-w-0 flex-1 items-baseline gap-1">
                    <span class="min-w-0 truncate text-text">{{ m.serviceName }}</span>
                    <span class="shrink-0 text-xs text-text-muted">· {{ toTitleCase(m.employeeName) }}</span>
                  </div>
                  <span class="font-medium text-text text-xs shrink-0 tabular-nums">${{ m.price }}</span>
                </div>
              </div>
            </template>
            <template v-else>
              <div class="flex items-center justify-between text-sm mt-1">
                <span class="text-text-muted">Servicio</span>
                <span class="font-medium text-text">{{ (selectedAppointment.service?.name ?? selectedAppointment.services?.name) || '—' }}</span>
              </div>
              <div class="flex items-center justify-between text-sm mt-1">
                <span class="text-text-muted">Empleado</span>
                <span class="font-medium text-text">{{ toTitleCase(selectedAppointment.employee_profile?.full_name ?? selectedAppointment.profiles?.full_name) || '—' }}</span>
              </div>
              <div v-if="selectedAppointment.assistant_employee_id" class="flex items-center justify-between text-sm mt-1">
                <span class="text-text-muted">Asistente</span>
                <span class="font-medium text-text">{{ toTitleCase(selectedAppointment.assistant_profile?.full_name) || '—' }} ({{ selectedAppointment.assistant_percentage ?? 0 }}%)</span>
              </div>
            </template>
          </template>
        </div>

        <div v-if="cart.length > 0" class="border-t border-border-subtle pt-3">
          <div class="flex items-center justify-between mb-2">
            <h4 class="text-xs font-semibold text-text-muted uppercase tracking-wider">Productos</h4>
            <label v-if="!isRetailOnly" class="flex items-center gap-1.5 cursor-pointer">
              <span class="text-[11px] font-medium text-text-muted">
                <span class="hidden sm:inline">Incluidos (Exonerar precio)</span>
                <span class="sm:hidden">Incluidos</span>
              </span>
              <div
                class="relative inline-flex h-4 w-7 shrink-0 cursor-pointer items-center rounded-full transition-colors duration-200 ease-in-out focus:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                :class="props.areProductsIncluded ? 'bg-primary' : 'bg-bg-secondary border border-border'"
                @click="$emit('update:are-products-included', !props.areProductsIncluded)"
              >
                <span
                  class="inline-block h-3 w-3 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out"
                  :class="props.areProductsIncluded ? 'translate-x-3 bg-white' : 'translate-x-0.5 bg-border-strong'"
                />
              </div>
            </label>
          </div>
          <div class="space-y-1.5">
            <div
              v-for="(item, idx) in cart"
              :key="`${item.productId}:${item.variantId ?? ''}`"
              class="border-b border-border-subtle py-2 last:border-b-0"
            >
              <!-- Two lines per product: name gets its own full-width line so it's never
                   squeezed to nothing by the fixed-width controls below it (was happening in
                   the narrower tablet-landscape column, where P1/P2 + stepper + price + delete
                   alone could exceed the available width, leaving the name 0px wide). Second
                   line holds the P1/P2 toggle (retail-only), qty stepper, price, delete. -->
              <div class="flex items-start justify-between gap-2">
                <p class="min-w-0 flex-1 truncate text-sm font-medium text-text">
                  {{ item.productName }}<span v-if="item.variantName" class="text-text-muted"> ({{ item.variantName }})</span>
                </p>
                <button
                  @click="$emit('remove-item', idx)"
                  class="flex h-6 w-6 shrink-0 items-center justify-center rounded text-text-muted hover:text-danger hover:bg-danger/10 transition-theme"
                >
                  <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                  </svg>
                </button>
              </div>

              <div class="mt-1.5 flex items-center justify-between gap-2">
                <div
                  v-if="isRetailOnly && item.unitPrice2 != null && Number(item.unitPrice2) > 0"
                  class="inline-flex shrink-0 rounded border border-border p-0.5 bg-surface"
                >
                  <button
                    type="button"
                    @click.stop.prevent="$emit('set-price-index', idx, 1)"
                    class="px-1.5 py-0.5 text-[10px] font-bold rounded transition-colors cursor-pointer"
                    :class="item.priceIndex !== 2 ? 'bg-primary text-text-inverse shadow-2xs' : 'text-text-muted hover:text-text'"
                  >
                    P1
                  </button>
                  <button
                    type="button"
                    @click.stop.prevent="$emit('set-price-index', idx, 2)"
                    class="px-1.5 py-0.5 text-[10px] font-bold rounded transition-colors cursor-pointer"
                    :class="item.priceIndex === 2 ? 'bg-primary text-text-inverse shadow-2xs' : 'text-text-muted hover:text-text'"
                  >
                    P2
                  </button>
                </div>

                <div class="flex items-center gap-1 shrink-0">
                  <button
                    @click="$emit('decrement-qty', idx)"
                    class="flex h-7 w-7 items-center justify-center rounded-md border border-border text-sm font-bold text-text-muted hover:bg-surface hover:text-text active:scale-95 transition-theme"
                  >
                    −
                  </button>
                  <input
                    v-if="editingIdx === idx"
                    :ref="(el) => setQtyInputRef(el, idx)"
                    v-model="editingValue"
                    type="number"
                    inputmode="numeric"
                    min="1"
                    :max="item.availableQty"
                    class="w-9 h-7 rounded-md border border-primary bg-surface text-center text-xs font-bold text-text outline-none"
                    @blur="commitQtyEdit(idx)"
                    @keydown.enter.prevent="commitQtyEdit(idx)"
                    @keydown.escape="cancelQtyEdit"
                  />
                  <button
                    v-else
                    @click="startQtyEdit(idx, item.quantity)"
                    class="w-7 h-7 rounded-md text-sm font-bold text-text hover:bg-surface transition-theme"
                    title="Toca para escribir la cantidad exacta"
                  >
                    {{ item.quantity }}
                  </button>
                  <button
                    @click="$emit('increment-qty', idx)"
                    class="flex h-7 w-7 items-center justify-center rounded-md border border-border text-sm font-bold text-text-muted hover:bg-surface hover:text-text active:scale-95 transition-theme"
                  >
                    +
                  </button>
                </div>

                <div class="text-right leading-tight shrink-0">
                  <span v-if="props.areProductsIncluded" class="block text-xs font-bold text-success">Exonerado</span>
                  <template v-else>
                    <span class="block text-sm font-bold text-text">{{ formatUSD(item.subtotal) }}</span>
                    <span class="block text-[10px] text-text-muted">{{ formatVES(item.subtotal) }}</span>
                  </template>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div v-if="isRetailOnly && suggestedProducts.length > 0" class="rounded-lg border border-dashed border-border bg-bg-secondary/40 p-2.5 space-y-1.5">
          <p class="text-xs font-medium text-text-secondary">También suelen llevar</p>
          <div
            v-for="product in suggestedProducts"
            :key="product.id"
            class="flex items-center justify-between gap-2 text-sm"
          >
            <div class="min-w-0 flex-1">
              <p class="truncate text-text">{{ product.name }}</p>
              <p class="text-xs text-text-muted">{{ formatDual(Number(product.unit_price ?? 0)) }}</p>
            </div>
            <button
              type="button"
              @click="$emit('add-suggested-product', product)"
              class="shrink-0 rounded-lg border border-primary/30 px-2.5 py-1 text-xs font-medium text-primary transition-theme hover:bg-primary/10"
            >
              + Agregar
            </button>
          </div>
        </div>

        <div class="border-t border-border-subtle pt-3 space-y-2">
          <div v-if="!isTipMode" class="flex items-center justify-between text-sm">
            <span class="text-text-muted">Subtotal servicios</span>
            <span class="font-medium text-text">{{ formatDual(servicePrice) }}</span>
          </div>
          <div v-if="!isTipMode && productsTotal > 0" class="flex items-center justify-between text-sm">
            <span class="text-text-muted">Subtotal productos ({{ cartCount }})</span>
            <span class="font-medium text-text">{{ formatDual(productsTotal) }}</span>
          </div>
          <div v-if="!isRetailOnly" :class="isTipMode ? 'space-y-1.5' : 'space-y-1.5 border-t border-border pt-2'">
            <div class="flex items-center justify-between gap-2">
              <label class="block text-sm font-medium text-text">Propina {{ tipAmount > 0 ? '(' + formatDual(tipAmount) + ')' : '' }}</label>
              <button
                v-if="tipParticipants.length > 1"
                type="button"
                @click="$emit('toggle-tip-adjust')"
                class="rounded-md border border-border px-2 py-0.5 text-[11px] font-medium text-text-secondary transition-theme hover:bg-bg-secondary shrink-0"
              >
                <span class="hidden sm:inline">Ajustar por empleado</span>
                <span class="sm:hidden">Ajustar</span>
              </button>
            </div>
            <div class="flex items-center gap-2">
              <input
                :value="tipRawInput"
                @input="handleTipInput"
                type="number" min="0" step="0.01"
                placeholder="0.00"
                class="flex-1 min-w-0 rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text outline-none transition-theme placeholder:text-text-muted focus:border-primary"
              />
              <div v-if="businessStore.features.payroll_locked_exchange_rate" class="flex shrink-0 rounded-lg border border-border bg-bg-secondary/50 p-0.5">
                <button
                  type="button"
                  @click="handleTipCurrencyChange('USD')"
                  class="rounded-md px-2.5 py-1.5 text-xs font-semibold transition-theme"
                  :class="tipCurrency === 'VES' ? 'text-text-muted hover:text-text' : 'bg-[var(--color-nav-active)] text-[var(--color-nav-active-text)]'"
                >$</button>
                <button
                  type="button"
                  @click="handleTipCurrencyChange('VES')"
                  class="rounded-md px-2.5 py-1.5 text-xs font-semibold transition-theme"
                  :class="tipCurrency === 'VES' ? 'bg-[var(--color-nav-active)] text-[var(--color-nav-active-text)]' : 'text-text-muted hover:text-text'"
                >Bs</button>
              </div>
            </div>
            <p v-if="businessStore.features.payroll_locked_exchange_rate && tipCurrency === 'VES'" class="text-[11px] text-text-muted">
              Propina registrada en bolívares — equivale a {{ formatUSD(tipAmount) }} a la tasa de hoy ({{ exchangeRate.toLocaleString('es-VE') }} Bs/$).
            </p>

            <div v-if="showTipAdjust && tipParticipants.length > 0" class="rounded-lg bg-bg-secondary/50 p-2.5 space-y-2">
              <div class="flex items-center justify-between text-xs">
                <span class="font-medium text-text"><span class="hidden sm:inline">Distribución de propina</span><span class="sm:hidden">Distribución</span></span>
                <button
                  type="button"
                  @click="$emit('set-equal-tip')"
                  class="text-primary hover:text-primary-hover font-medium"
                >
                  Repartir igual
                </button>
              </div>
              <div v-for="participant in tipParticipants" :key="participant.employeeId" class="grid grid-cols-[1fr_auto] items-center gap-2">
                <span class="text-xs text-text truncate">{{ toTitleCase(participant.employeeName) }}</span>
                <input
                  :value="tipAllocations[participant.employeeId] ?? 0"
                  @input="$emit('update:tip-allocation', participant.employeeId, Number(($event.target as HTMLInputElement).value) || 0)"
                  type="number"
                  min="0"
                  step="0.01"
                  class="w-20 sm:w-24 rounded-md border border-border bg-surface px-2 py-1 text-xs text-right text-text outline-none focus:border-primary"
                />
              </div>
              <div class="flex items-center justify-between text-xs">
                <span class="text-text-muted">Asignado</span>
                <span class="font-medium text-text">{{ formatDual(tipAllocatedTotal) }}</span>
              </div>
              <div class="flex items-center justify-between text-xs">
                <span class="text-text-muted">Restante</span>
                <span :class="Math.abs(tipRemaining) < 0.01 ? 'text-success font-medium' : 'text-warning font-medium'">
                  {{ formatDual(tipRemaining) }}
                </span>
              </div>
            </div>
          </div>
          <div v-if="isRetailOnly" class="flex flex-col gap-2 border-t border-border pt-3 mt-1">
            <div class="flex items-center justify-between text-sm">
              <span class="font-medium text-text">{{ showRetailDiscountTax ? 'Subtotal productos' : 'Total Calculado' }}</span>
              <div class="text-right leading-tight">
                <span class="block font-semibold text-text">{{ formatUSD(productsTotal) }}</span>
                <span class="block text-[10px] text-text-muted">{{ formatVES(productsTotal) }}</span>
              </div>
            </div>
            <POSRetailDiscountTax
              v-if="showRetailDiscountTax && retailCheckout && !retailCheckout.isManualOverride"
              :discount-type="retailDiscountType ?? 'percent'"
              :discount-value="retailDiscountValue ?? 0"
              :checkout="retailCheckout"
              @update:discount-type="$emit('update:retail-discount-type', $event)"
              @update:discount-value="$emit('update:retail-discount-value', $event)"
            />
            <div v-if="showRetailDiscountTax && retailCheckout && !retailCheckout.isManualOverride && (retailCheckout.discountAmount > 0 || retailCheckout.taxAmount > 0)" class="flex items-center justify-between text-sm">
              <span class="font-medium text-text">Total Calculado</span>
              <div class="text-right leading-tight">
                <span class="block font-semibold text-text">{{ formatUSD(retailCheckout.total) }}</span>
                <span class="block text-[10px] text-text-muted">{{ formatVES(retailCheckout.total) }}</span>
              </div>
            </div>
            <span class="text-base font-bold text-text">Total a Cobrar</span>
            <div class="flex items-center gap-2">
              <select
                :value="customTotalCurrency"
                @change="$emit('update:custom-total-currency', ($event.target as HTMLSelectElement).value)"
                class="shrink-0 rounded-lg border border-border bg-surface px-2 py-2 text-sm font-bold text-text outline-none focus:border-primary w-20"
              >
                <option value="USD">USD</option>
                <option value="VES">VES</option>
              </select>
              <input
                :value="customTotalAmount ?? ''"
                @input="$emit('update:custom-total-amount', ($event.target as HTMLInputElement).value ? Number(($event.target as HTMLInputElement).value) : null)"
                type="number" step="0.01" min="0" placeholder="Automático"
                class="min-w-0 flex-1 rounded-lg border border-border bg-surface px-3 py-2 text-lg font-bold text-primary text-right outline-none focus:border-primary placeholder:text-text-muted/50 placeholder:text-sm"
              />
            </div>
          </div>
          <POSDiscountField
            v-if="discountAllowed && !isRetailOnly && !isTipMode"
            :percent="discountPercent ?? 0"
            :amount="discountAmount ?? 0"
            :base="servicePrice"
            @update:percent="$emit('update:discount-percent', $event)"
          />
          <div v-if="!isRetailOnly && !isTipMode" class="flex items-center justify-between border-t border-border pt-2 mt-1">
            <span class="text-base font-bold text-text">Total</span>
            <DualAmount :amount="grandTotal" orientation="stack" size="lg" primary-class="text-xl font-bold text-primary" />
          </div>
        </div>

        <div class="space-y-2 border-t border-border-subtle pt-3">
          <label class="block text-xs sm:text-sm font-medium text-text">Método de pago</label>
          <div class="grid grid-cols-2 gap-2 lg:grid-cols-3">
            <button
              v-for="pm in paymentMethods"
              :key="pm.value"
              @click="$emit('select-method', pm.value)"
              :class="[
                'rounded-lg border p-2 text-xs sm:text-sm font-medium transition-theme text-center relative flex items-center justify-center min-h-[42px] gap-1 px-2.5',
                paymentMethod === pm.value
                  ? 'border-primary bg-primary/10 text-primary font-semibold shadow-2xs'
                  : 'border-border text-text-secondary hover:bg-bg-secondary'
              ]"
            >
              <span class="truncate">{{ pm.label }}</span>
              <span
                v-if="(pm as any).currency"
                class="shrink-0 inline-flex items-center justify-center rounded px-1.5 py-0.5 font-mono text-[9px] font-semibold tracking-wide"
                :class="(pm as any).currency === 'USD' ? 'bg-success/10 text-success' : 'bg-warning/15 text-warning'"
              >{{ (pm as any).currency === 'USD' ? '$' : 'Bs' }}</span>
            </button>
          </div>
        </div>

        <div v-if="isBankMethod?.(paymentMethod) && banks && banks.length > 0" class="space-y-2 mt-4">
          <label class="block text-xs sm:text-sm font-medium text-text">Banco (opcional)</label>
          <select
            :value="selectedBankId ?? ''"
            @change="$emit('update:selected-bank-id', ($event.target as HTMLSelectElement).value || null)"
            class="w-full rounded-lg border border-border bg-surface px-3 py-2 text-xs sm:text-sm font-medium text-text outline-none focus:border-primary"
          >
            <option value="">-- Selecciona un banco --</option>
            <option v-for="b in banks" :key="b.id" :value="b.id">{{ b.name }}</option>
          </select>
        </div>

        <div v-if="canBackdate" class="space-y-1.5 mt-4">
          <label class="block text-xs sm:text-sm font-medium text-text" for="pos-paid-date">Fecha del cobro</label>
          <div class="flex items-center gap-2">
            <input
              id="pos-paid-date"
              type="date"
              :value="paidDate ?? ''"
              :max="new Date().toLocaleDateString('en-CA')"
              @change="$emit('update:paid-date', ($event.target as HTMLInputElement).value)"
              class="w-full rounded-lg border border-border bg-surface px-3 py-2 text-xs sm:text-sm font-medium text-text outline-none focus:border-primary"
            />
            <button
              v-if="paidDate"
              type="button"
              class="shrink-0 rounded-lg border border-border px-2.5 py-2 text-xs font-medium text-text-secondary transition-theme hover:bg-bg-secondary"
              @click="$emit('update:paid-date', '')"
            >Hoy</button>
          </div>
          <p v-if="paidDate" class="text-[11px] text-warning">
            Este cobro se registrará con la fecha {{ paidDate }}: contará en los reportes de ese día, no en el de hoy.
          </p>
          <p v-else class="text-[11px] text-text-muted">Déjalo vacío para cobrar con la fecha de hoy.</p>
        </div>

        <!-- Cashea: monto cobrado, comisión del día e inicial; la venta queda por cobrar a Cashea -->
        <CasheaFields v-if="paymentMethod === 'cashea' && !isTipMode" :base="casheaBase ?? (servicePrice + (areProductsIncluded ? 0 : productsTotal))" />

        <div v-if="paymentMethod === 'other'" class="space-y-2 mt-4">
          <label class="block text-xs sm:text-sm font-medium text-text">Moneda</label>
          <div class="flex rounded-lg border border-border bg-bg-secondary/50 p-0.5">
            <button
              @click="$emit('update:otherCurrency', 'USD')"
              class="flex-1 rounded-md py-1.5 text-xs font-medium transition-theme"
              :class="otherCurrency === 'USD' ? 'bg-[var(--color-nav-active)] text-[var(--color-nav-active-text)]' : 'text-text-muted hover:text-text'"
            >USD ($)</button>
            <button
              @click="$emit('update:otherCurrency', 'VES')"
              class="flex-1 rounded-md py-1.5 text-xs font-medium transition-theme"
              :class="otherCurrency === 'VES' ? 'bg-[var(--color-nav-active)] text-[var(--color-nav-active-text)]' : 'text-text-muted hover:text-text'"
            >VES (Bs)</button>
          </div>
        </div>

        <POSGiftCardSelector
          v-if="businessStore.features.gift_cards && paymentMethod === 'gift_card'"
          :selected-gift-card-ids="resolvedGiftCardIds"
          :active-gift-cards="resolvedActiveGiftCards"
          :grand-total="grandTotal"
          @update:slot="onGiftCardSlotUpdate"
          @add-slot="$emit('add-gift-card-slot')"
          @remove-slot="$emit('remove-gift-card-slot', $event)"
          @complete-with-mixed="$emit('complete-gift-cards-mixed')"
        />

        <div v-if="paymentMethod === 'mixed'" class="space-y-2 border-t border-border-subtle pt-3 mt-4">
          <label class="block text-xs sm:text-sm font-medium text-text">Distribución del pago</label>
          <template v-for="(split, idx) in paymentsBreakdown" :key="idx">
          <div class="grid grid-cols-[1fr_3.8rem_1fr_auto] gap-1.5 items-center">
            <select
              v-model="split.method"
              @change="onSplitMethodChange(idx)"
              class="w-full min-w-0 rounded-lg border border-border bg-surface px-2 py-2 text-xs text-text outline-none focus:border-primary truncate"
            >
              <option v-for="m in mixedMethods" :key="m.value" :value="m.value">{{ m.label }}</option>
            </select>
            <select
              v-model="split.currency"
              class="w-full rounded-lg border border-border bg-surface px-1 py-2 text-xs text-text outline-none focus:border-primary text-center font-medium"
            >
              <option value="USD">USD</option>
              <option value="VES">Bs</option>
            </select>
            <input
              v-model.number="split.inputAmount"
              type="number" step="0.01" min="0"
              placeholder="0.00"
              class="w-full rounded-lg border border-border bg-surface px-2 py-2 text-xs text-text outline-none placeholder:text-text-muted focus:border-primary text-right font-medium tabular-nums min-w-0"
            />
            <button
              v-if="paymentsBreakdown.length > 1"
              @click="$emit('remove-split', idx)"
              class="flex h-8 w-8 shrink-0 items-center justify-center rounded p-1 text-text-muted hover:text-danger hover:bg-danger/10 transition-theme"
            >
              <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
              </svg>
            </button>
          </div>
          <select
            v-if="isBankMethod?.(split.method as PaymentMethod) && banks && banks.length > 0"
            :value="split.bank_id ?? ''"
            @change="onSplitBankChange(idx, ($event.target as HTMLSelectElement).value)"
            class="w-full rounded-lg border border-border bg-surface px-2 py-2 text-xs text-text outline-none focus:border-primary"
          >
            <option value="">-- Banco (opcional) --</option>
            <option v-for="b in banks" :key="b.id" :value="b.id">{{ b.name }}</option>
          </select>
          <div v-if="split.method === 'gift_card' && businessStore.features.gift_cards" class="space-y-1">
            <select
              :value="split.gift_card_id ?? split.giftCardId ?? ''"
              @change="onSplitGiftCardChange(idx, ($event.target as HTMLSelectElement).value)"
              class="w-full rounded-lg border bg-surface px-2 py-2 text-xs text-text outline-none focus:border-primary truncate"
              :class="mixedGiftCardErrorFor(idx) ? 'border-danger' : 'border-border'"
            >
              <option value="">-- Selecciona Gift Card --</option>
              <option v-for="gc in resolvedActiveGiftCards" :key="gc.id" :value="gc.id">
                [{{ gc.code || 'SIN CÓDIGO' }}] {{ gc.recipientName || 'Cliente' }} — Saldo: ${{ Number(gc.amount).toFixed(2) }}
              </option>
            </select>
            <p v-if="mixedGiftCardHintFor(idx)" class="px-1 text-[11px] tabular-nums" :class="mixedGiftCardErrorFor(idx) ? 'text-danger font-medium' : 'text-text-muted'">
              {{ mixedGiftCardHintFor(idx) }}
            </p>
          </div>
          </template>
          <div class="flex items-center justify-between text-xs pt-1">
            <button @click="$emit('add-split')" class="text-primary hover:text-primary-hover transition-theme font-medium">
              + Agregar método
            </button>
            <span :class="splitRemaining === 0 ? 'text-success font-medium' : 'text-warning font-medium'" class="tabular-nums">
              Restante: {{ formatDual(splitRemaining) }}
            </span>
          </div>
        </div>

        <textarea
          :value="notes"
          @input="$emit('update:notes', ($event.target as HTMLTextAreaElement).value)"
          placeholder="Notas del pago (opcional)"
          rows="2"
          class="w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text outline-none transition-theme placeholder:text-text-muted focus:border-primary mt-4"
        ></textarea>
      </div>

      <div class="pt-3 shrink-0 border-t border-border-subtle space-y-2">
        <button
          v-if="isRetailOnly && hasRetailModule(businessStore.nicheType, businessStore.features) && cart.length > 0"
          type="button"
          @click="$emit('hold-sale')"
          :disabled="isProcessing"
          class="w-full flex items-center justify-center gap-2 rounded-md border border-border bg-surface px-4 py-2 text-sm font-semibold text-text-secondary transition-theme hover:bg-bg-secondary disabled:opacity-50"
        >
          <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
          </svg>
          En espera
        </button>
        <button
          v-if="isTipMode"
          @click="$emit('process-tip')"
          :disabled="isProcessing || !canPay"
          class="w-full flex items-center justify-center gap-2 rounded-md bg-primary px-4 py-2.5 text-sm font-semibold text-text-inverse transition-theme hover:bg-primary-hover disabled:opacity-50"
        >
          <svg v-if="isProcessing" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
          </svg>
          {{ isProcessing ? 'Procesando...' : `Registrar propina ${formatDual(tipAmount)}` }}
        </button>
        <button
          v-else
          @click="$emit('process-payment')"
          :disabled="isProcessing || !canPay"
          class="w-full flex items-center justify-center gap-2 rounded-md bg-primary px-4 py-2.5 text-sm font-semibold text-text-inverse transition-theme hover:bg-primary-hover disabled:opacity-50"
        >
          <svg v-if="isProcessing" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
          </svg>
          {{ isProcessing ? 'Procesando...' : `Cobrar ${formatDual(grandTotal)}` }}
        </button>
      </div>
    </template>

    <div v-else class="flex-1 flex items-center justify-center text-center text-sm text-text-muted py-6">
      <div>
        <div class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-bg-secondary mb-2">
          <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 15l-2 5L9 9l11 4-5 2zm0 0l5 5M7.188 2.239l.777 2.897M5.136 7.965l-2.898-.777M13.95 4.05l-2.122 2.122m-5.657 5.656l-2.12 2.122" />
          </svg>
        </div>
        <p class="text-xs sm:text-sm">Selecciona una cita pendiente<br>o inicia una venta directa</p>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import POSDiscountField from './POSDiscountField.vue'
import { computed, nextTick, ref, watch } from 'vue'
import { useCurrency } from '../../composables/common/useCurrency'
import { DualAmount } from '../common'
import CasheaFields from './CasheaFields.vue'
import POSGiftCardSelector, { type POSGiftCardOption } from './POSGiftCardSelector.vue'
import { validateMixedGiftCardSplits } from '../../business/giftCardAllocation'
import { formatDate, toTitleCase } from '../../lib/formatters'
import { useAuth } from '../../composables/common/useAuth'
import { useGiftCards } from '../../composables/giftCards/useGiftCards'
import { useProductSuggestions } from '../../composables/pos/useProductSuggestions'
import { useBusinessStore } from '../../store/business'
import { hasRetailModule } from '../../config/niches'
import type { PaymentMethod } from '../../types/database'
import type { PaymentBreakdownItem, POSProductItem } from '../../types/pos'
import type { RetailCheckoutResult, RetailDiscountType } from '../../business/retailCheckout'
import POSRetailDiscountTax from './POSRetailDiscountTax.vue'

interface TipParticipant {
  employeeId: string
  employeeName: string
}

const props = defineProps<{
  selectedAppointment: any
  cart: POSProductItem[]
  servicePrice: number
  productsTotal: number
  cartCount: number
  grandTotal: number
  areProductsIncluded?: boolean
  paymentMethod: PaymentMethod
  otherCurrency: 'USD' | 'VES'
  paymentMethods: { label: string; value: PaymentMethod }[]
  mixedMethods: { label: string; value: PaymentMethod }[]
  paymentsBreakdown: PaymentBreakdownItem[]
  splitRemaining: number
  isProcessing: boolean
  canPay: boolean
  notes: string
  tipAmount: number
  tipCurrency?: 'USD' | 'VES'
  tipParticipants: TipParticipant[]
  tipAllocations: Record<string, number>
  tipAllocatedTotal: number
  tipRemaining: number
  showTipAdjust: boolean
  isRetailOnly?: boolean
  retailClientName?: string | null
  selectedGiftCardId?: string | null
  selectedGiftCardIds?: string[]
  activeGiftCards?: POSGiftCardOption[]
  selectedBankId?: string | null
  banks?: { id: string; name: string }[]
  isBankMethod?: (method: PaymentMethod) => boolean
  canBackdate?: boolean
  paidDate?: string
  customTotalAmount?: number | null
  customTotalCurrency?: 'USD' | 'VES'
  /** Descuento por %: el campo solo se ofrece si el negocio lo activó y el método de pago lo admite. */
  discountAllowed?: boolean
  discountPercent?: number
  discountAmount?: number
  showRetailDiscountTax?: boolean
  retailDiscountType?: RetailDiscountType
  retailDiscountValue?: number
  retailCheckout?: RetailCheckoutResult | null
  /** Lo que cuesta la venta antes de Cashea (servicio + productos, sin propina). */
  casheaBase?: number
  isDirectService?: boolean
  isTipMode?: boolean
  tipEmployeeName?: string | null
  directServiceName?: string | null
  directServiceEmployeeName?: string | null
  directServiceAssistantName?: string | null
  directServicesList?: Array<{
    id?: string
    serviceName: string
    employeeName: string
    assistantEmployeeName?: string | null
    price: number
  }>
}>()

const emit = defineEmits<{
  'update:discount-percent': [percent: number]
  'update:retail-discount-type': [type: RetailDiscountType]
  'update:retail-discount-value': [value: number]
  'select-method': [method: PaymentMethod]
  'update:otherCurrency': [currency: 'USD' | 'VES']
  'add-split': []
  'remove-split': [idx: number]
  'update:notes': [value: string]
  'update:tipAmount': [value: number]
  'update:tip-currency': [currency: 'USD' | 'VES']
  'toggle-tip-adjust': []
  'set-equal-tip': []
  'update:tip-allocation': [employeeId: string, value: number]
  'process-payment': []
  'process-payment-print': []
  'process-tip': []
  'set-price-index': [idx: number, priceIndex: 1 | 2]
  'increment-qty': [idx: number]
  'decrement-qty': [idx: number]
  'set-quantity': [idx: number, quantity: number]
  'remove-item': [idx: number]
  'update:are-products-included': [value: boolean]
  'update:selected-gift-card-id': [value: string | null]
  'update:gift-card-slot': [idx: number, id: string]
  'add-gift-card-slot': []
  'remove-gift-card-slot': [idx: number]
  'complete-gift-cards-mixed': []
  'update:selected-bank-id': [value: string | null]
  'update:paid-date': [value: string]
  'add-suggested-product': [product: any]
  'hold-sale': []
}>()

const { formatDual, formatUSD, formatVES, exchangeRate } = useCurrency()
const { authStore } = useAuth()
const businessId = computed(() => authStore.businessId)
const { activeGiftCards: fetchedActiveGiftCards } = useGiftCards(businessId)
const businessStore = useBusinessStore()

const resolvedActiveGiftCards = computed<POSGiftCardOption[]>(() =>
  props.activeGiftCards ?? fetchedActiveGiftCards.value,
)
const resolvedGiftCardIds = computed<string[]>(() => {
  if (props.selectedGiftCardIds) return props.selectedGiftCardIds
  return props.selectedGiftCardId ? [props.selectedGiftCardId] : ['']
})
const onGiftCardSlotUpdate = (idx: number, id: string) => {
  emit('update:gift-card-slot', idx, id)
  if (idx === 0) emit('update:selected-gift-card-id', id || null)
}

const cartRef = computed(() => props.cart)
const { suggestions: suggestedProducts } = useProductSuggestions(cartRef)

// Igual que split.method/split.currency arriba (v-model directo sobre el array que llega por
// prop) -- pero bank_name tambien hay que resolverlo aqui mismo, ya que a diferencia del pago
// unico (que lo resuelve usePOSPayment.ts al armar el breakdown), cada linea de un pago mixto
// se edita directamente en este componente.
const onSplitBankChange = (idx: number, bankId: string) => {
  const split = props.paymentsBreakdown[idx]
  if (!split) return
  split.bank_id = bankId || null
  split.bank_name = bankId ? (props.banks ?? []).find(b => b.id === bankId)?.name ?? null : null
}

const onSplitMethodChange = (idx: number) => {
  const split = props.paymentsBreakdown[idx]
  if (!split) return
  if (split.method === 'gift_card') {
    split.currency = 'USD'
  } else {
    split.gift_card_id = null
    split.giftCardId = null
  }
}

const onSplitGiftCardChange = (idx: number, gcId: string) => {
  const split = props.paymentsBreakdown[idx]
  if (!split) return
  split.gift_card_id = gcId || null
  split.giftCardId = gcId || null
  if (!gcId) return

  split.currency = 'USD'
  const card = resolvedActiveGiftCards.value.find(g => g.id === gcId)
  if (!card) return

  if (!split.inputAmount || split.inputAmount <= 0) {
    const safeRate = exchangeRate.value > 0 ? exchangeRate.value : 1
    let usedOnSameCard = 0
    let otherSplitsUsd = 0
    props.paymentsBreakdown.forEach((other, i) => {
      if (i === idx) return
      const otherUsd = other.currency === 'VES' ? (Number(other.inputAmount) || 0) / safeRate : (Number(other.inputAmount) || 0)
      otherSplitsUsd += otherUsd
      if (other.method === 'gift_card' && (other.gift_card_id ?? other.giftCardId) === gcId) {
        usedOnSameCard += otherUsd
      }
    })
    const cardAvailable = Math.max(0, Number(card.amount) - usedOnSameCard)
    const remainingToCover = Math.max(0, props.grandTotal - otherSplitsUsd)
    split.inputAmount = Math.round(Math.min(cardAvailable, remainingToCover) * 100) / 100
  }
}

const mixedGiftCardValidation = computed(() =>
  props.paymentMethod === 'mixed'
    ? validateMixedGiftCardSplits(props.paymentsBreakdown, resolvedActiveGiftCards.value, exchangeRate.value)
    : { valid: true, missingCardIndices: [], exceededCardIds: {} },
)

const mixedGiftCardErrorFor = (idx: number): boolean => {
  if (mixedGiftCardValidation.value.missingCardIndices.includes(idx)) return true
  const split = props.paymentsBreakdown[idx]
  const gcId = split?.gift_card_id ?? split?.giftCardId ?? ''
  return Boolean(gcId && mixedGiftCardValidation.value.exceededCardIds[gcId])
}

const mixedGiftCardHintFor = (idx: number): string => {
  const split = props.paymentsBreakdown[idx]
  if (!split || split.method !== 'gift_card') return ''
  const gcId = split.gift_card_id ?? split.giftCardId ?? ''
  if (!gcId) return 'Selecciona una Gift Card para esta línea'
  const exceeded = mixedGiftCardValidation.value.exceededCardIds[gcId]
  if (exceeded) {
    return `Excede el saldo disponible (${formatUSD(exceeded.assigned)} asignados / ${formatUSD(exceeded.available)} disp.)`
  }
  const card = resolvedActiveGiftCards.value.find(g => g.id === gcId)
  return card ? `Saldo disponible: ${formatUSD(Number(card.amount))}` : ''
}

// The exact number the cashier typed, in whatever currency is currently selected — kept as
// local state so toggling $/Bs never rewrites what's on screen. `props.tipAmount` (always USD)
// is derived from this and emitted upward; it's re-synced from the prop only on an *external*
// reset/prefill (prop going to/from 0 while this box isn't already tracking something), never
// as a side effect of our own emits.
const tipRawInput = ref<number | ''>(props.tipAmount || '')

watch(() => props.tipAmount, (val) => {
  if (val === 0 && tipRawInput.value !== '' && Number(tipRawInput.value) !== 0) {
    tipRawInput.value = ''
  } else if (val > 0 && (tipRawInput.value === '' || Number(tipRawInput.value) === 0)) {
    tipRawInput.value = val
  }
})

const emitTipAmountFor = (currency: 'USD' | 'VES') => {
  const rawNum = tipRawInput.value === '' ? 0 : Number(tipRawInput.value)
  const usd = currency === 'VES' ? rawNum / exchangeRate.value : rawNum
  emit('update:tipAmount', Number(usd.toFixed(2)))
}

const handleTipInput = (e: Event) => {
  const value = (e.target as HTMLInputElement).value
  tipRawInput.value = value === '' ? '' : Number(value)
  emitTipAmountFor(props.tipCurrency ?? 'USD')
}

const handleTipCurrencyChange = (currency: 'USD' | 'VES') => {
  emit('update:tip-currency', currency)
  emitTipAmountFor(currency)
}

// Tap-to-type exact quantity (retail cart rows). Tapping the qty number swaps it for a
// numeric input; blur/Enter commits, Escape discards. One index editable at a time.
const editingIdx = ref<number | null>(null)
const editingValue = ref('')
let qtyInputEl: HTMLInputElement | null = null

const setQtyInputRef = (el: Element | { $el: Element } | null, idx: number) => {
  if (editingIdx.value !== idx || !el) return
  qtyInputEl = el as HTMLInputElement
}

const startQtyEdit = (idx: number, currentQty: number) => {
  editingIdx.value = idx
  editingValue.value = String(currentQty)
  nextTick(() => { qtyInputEl?.focus(); qtyInputEl?.select() })
}

const commitQtyEdit = (idx: number) => {
  if (editingIdx.value !== idx) return
  const parsed = Number(editingValue.value)
  if (Number.isFinite(parsed) && parsed > 0) {
    emit('set-quantity', idx, parsed)
  }
  editingIdx.value = null
  qtyInputEl = null
}

const cancelQtyEdit = () => {
  editingIdx.value = null
  qtyInputEl = null
}
</script>
