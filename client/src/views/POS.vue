<template>
  <FeatureGate feature="pos">
  <!-- En escritorio todo el POS es UNA sola tarjeta (encabezado + lista + resumen de cobro); lo que
       antes eran tarjetas sueltas ahora son secciones separadas por líneas finas. En móvil se
       mantiene plano, sin marco. -->
  <div class="lg:flex lg:flex-col lg:h-[calc(100dvh-var(--header-total)-3rem)] lg:overflow-hidden lg:rounded-lg lg:border lg:border-border lg:bg-surface">
  <header class="mb-4 lg:mb-0 lg:shrink-0 lg:border-b lg:border-border-strong/60 lg:bg-bg-secondary/50 lg:px-4 lg:py-3">
    <div class="grid grid-cols-1 items-center gap-3 lg:grid-cols-[1fr_auto_1fr]">
      <div class="flex items-center gap-2 text-xs text-primary">
        <NavPosIcon class="h-4 w-4 shrink-0" />
        <span class="font-semibold uppercase tracking-wider">Punto de Venta</span>
      </div>

      <div v-if="!isTiendaNiche(businessStore.nicheType)" class="flex justify-center">
        <div class="flex rounded-md border border-border bg-surface p-0.5 w-fit">
          <button
            v-if="businessStore.features.agenda"
            @click="showAppointmentsTab"
            class="flex items-center justify-center gap-1.5 rounded-[5px] px-3.5 py-1.5 text-sm font-medium transition-all duration-200"
            :class="tabButtonClass('appointment')"
          >
            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
            Citas
          </button>
          <button
            v-if="businessStore.features.pos_direct_service_sale"
            @click="startDirectService"
            class="flex items-center justify-center gap-1.5 rounded-[5px] px-3.5 py-1.5 text-sm font-medium transition-all duration-200"
            :class="tabButtonClass('direct_service')"
          >
            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
            Servicio directo
          </button>
          <button
            @click="startRetailOnly"
            class="flex items-center justify-center gap-1.5 rounded-[5px] px-3.5 py-1.5 text-sm font-medium transition-all duration-200"
            :class="tabButtonClass('retail_only')"
          >
            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6m0 0v6m0-6h6m-6 0H6" /></svg>
            {{ businessStore.features.agenda ? 'Venta directa' : 'Nueva factura' }}
          </button>
          <button
            v-if="businessStore.hasCapability('pos.standalone_tips')"
            @click="startTip"
            class="flex items-center justify-center gap-1.5 rounded-[5px] px-3.5 py-1.5 text-sm font-medium transition-all duration-200"
            :class="tabButtonClass('tip')"
          >
            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .672-3 1.5S10.343 11 12 11s3 .672 3 1.5-1.343 1.5-3 1.5m0-6c1.11 0 2.08.402 2.599 1M12 8V6.5m0 1.5v6m0 0V17m0-1.5c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            Propina
          </button>
        </div>
      </div>

      <!-- Sin pestañas (nicho tienda) el centro queda vacío para que los controles sigan a la derecha. -->
      <div v-else class="hidden lg:block" />

      <!-- Impresora, tasa del día y ventas en espera viven SIEMPRE aquí, en todos los modos: antes
           "Venta directa" los mostraba en una barra aparte dentro del panel izquierdo. -->
      <div class="flex flex-wrap items-center justify-start gap-2 lg:justify-end">
        <CatalogOrdersPosButton
          v-if="activeSaleType === 'retail_only' && businessStore.hasCapability('commerce.catalog')"
          @select="loadCatalogOrderIntoPos"
        />
        <HeldSalesPanel
          v-if="activeSaleType === 'retail_only' && hasRetail"
          :held-sales="heldSales"
          :is-loading="heldSalesLoading"
          @resume="resumeHeldSaleAction"
          @cancel="cancelHeldSaleAction"
        />
        <button type="button" title="Configurar impresora térmica"
          class="rounded-md border border-border bg-surface p-2 text-text-muted transition-theme hover:bg-bg-secondary hover:text-primary"
          @click="showPrinterSettings = true">
          <PrinterIcon class="h-4 w-4" />
        </button>
        <ExchangeRateCard
          :is-editable="isRateEditable"
          :edit-rate-value="editRateValue"
          :updating-rate="updatingRate"
          :display-rate="displayRate"
          @update:edit-rate-value="editRateValue = $event"
          @update-rate="handleRateUpdate"
        />
      </div>
    </div>
  </header>

  <PrinterSettingsModal v-if="showPrinterSettings" @close="showPrinterSettings = false" />

  <div v-if="queryError" class="mb-4 rounded-lg border border-danger/30 bg-danger/5 p-3 text-sm text-danger lg:mx-4 lg:mt-3">Error al cargar citas: {{ queryError }}</div>

  <div
    class="grid grid-cols-1 gap-4 lg:gap-0 lg:flex-1 lg:min-h-0"
    :class="activeSaleType === 'retail_only' ? 'lg:grid-cols-[minmax(0,2fr)_minmax(360px,1fr)]' : 'lg:grid-cols-2'"
  >
    <!-- LEFT PANEL -->
    <div class="scroll-thin min-w-0 space-y-4 lg:h-full lg:overflow-y-auto lg:p-4">
      <!-- DIRECT SERVICE PANEL -->
      <div v-if="activeSaleType === 'direct_service'" class="space-y-4 mb-4 border-b border-border pb-4">
        <div class="flex items-center justify-between gap-2 border-b border-border pb-3">
          <div class="flex items-center gap-2.5 min-w-0">
            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md bg-primary/10 text-primary">
              <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
              </svg>
            </div>
            <div class="min-w-0">
              <h3 class="text-sm font-bold text-text">Cobro Directo de Servicios</h3>
              <p class="hidden text-xs text-text-muted sm:block">Agrega múltiples servicios y modifica sus montos fácilmente</p>
            </div>
          </div>
          <button @click="cancelDirectService" class="shrink-0 rounded-lg p-1.5 text-text-muted hover:bg-bg-secondary hover:text-text" title="Cancelar servicio directo">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
          </button>
        </div>

        <!-- Formulario para agregar un servicio -->
        <div class="rounded-lg bg-bg-secondary/50 p-3 sm:p-4">
          <div class="grid gap-3" style="grid-template-columns: repeat(auto-fit, minmax(160px, 1fr))">
            <div>
              <label class="mb-1 flex items-center gap-1 text-[11px] font-semibold text-text-secondary">
                <StarIcon class="h-3 w-3" /> Servicio *
              </label>
              <select
                v-model="pendingServiceId"
                @change="onPendingServiceChange"
                class="w-full rounded-md border border-border bg-surface px-3 py-2 text-sm text-text outline-none focus:border-primary"
              >
                <option value="" disabled>Selecciona un servicio</option>
                <option v-for="s in posServiciosList" :key="s.id" :value="s.id">
                  {{ s.name }} (${{ s.price }})
                </option>
              </select>
            </div>

            <div>
              <label class="mb-1 flex items-center gap-1 text-[11px] font-semibold text-text-secondary">
                <DollarIcon class="h-3 w-3" /> Precio ($) *
              </label>
              <input
                type="number"
                step="0.01"
                min="0"
                v-model.number="pendingServicePrice"
                placeholder="0.00"
                class="w-full rounded-md border border-border bg-surface px-3 py-2 text-sm text-text font-medium outline-none focus:border-primary"
              />
            </div>

            <div>
              <label class="mb-1 flex items-center gap-1 text-[11px] font-semibold text-text-secondary">
                <UserIcon class="h-3 w-3" /> Empleado *
              </label>
              <select
                v-model="pendingEmployeeId"
                class="w-full rounded-md border border-border bg-surface px-3 py-2 text-sm text-text outline-none focus:border-primary"
              >
                <option value="" disabled>Selecciona empleado</option>
                <option v-for="e in posEmpleadosList" :key="e.id" :value="e.id">
                  {{ e.name }}
                </option>
              </select>
            </div>

            <div>
              <label class="mb-1 flex items-center gap-1 text-[11px] font-semibold text-text-secondary">
                <UsersGroupRoundedIcon class="h-3 w-3" /> Asistente (opcional)
              </label>
              <select
                v-model="pendingAssistantId"
                class="w-full rounded-md border border-border bg-surface px-3 py-2 text-sm text-text outline-none focus:border-primary"
              >
                <option value="">Sin asistente</option>
                <option v-for="e in posEmpleadosList.filter((x: any) => x.id !== pendingEmployeeId)" :key="e.id" :value="e.id">
                  {{ e.name }}
                </option>
              </select>
            </div>
          </div>

          <button
            @click="addDirectServiceToList"
            :disabled="!pendingServiceId || !pendingEmployeeId || pendingServicePrice < 0"
            class="mt-3 flex w-full items-center justify-center gap-1.5 rounded-md bg-primary px-3 py-2 text-sm font-semibold text-text-inverse transition-all hover:bg-primary-hover disabled:opacity-50 disabled:cursor-not-allowed"
          >
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6m0 0v6m0-6h6m-6 0H6" /></svg>
            Agregar servicio a la cuenta
          </button>
        </div>

        <!-- Lista de Servicios Agregados -->
        <div v-if="directServicesList.length > 0" class="space-y-2">
          <div class="flex flex-wrap items-center justify-between gap-1">
            <h4 class="text-xs font-bold text-text uppercase tracking-wider">Servicios Agregados ({{ directServicesList.length }})</h4>
            <span class="text-xs font-bold text-primary tabular-nums">Subtotal: ${{ servicePrice.toFixed(2) }}</span>
          </div>

          <div class="space-y-1.5 max-h-56 overflow-y-auto pr-1">
            <div
              v-for="(item, idx) in directServicesList"
              :key="item.id"
              class="flex items-center justify-between gap-2 border-b border-border-subtle py-2.5 last:border-b-0 sm:gap-3"
            >
              <div class="flex-1 min-w-0">
                <p class="text-xs font-semibold text-text truncate sm:text-sm">{{ item.serviceName }}</p>
                <p class="text-[11px] text-text-muted truncate">
                  Por: <span class="font-medium text-text">{{ item.employeeName }}</span>
                  <template v-if="item.assistantEmployeeName"> | Asistente: <span class="font-medium text-text">{{ item.assistantEmployeeName }}</span></template>
                </p>
              </div>

              <div class="flex items-center gap-1.5 shrink-0 sm:gap-2">
                <div class="flex items-center gap-1 bg-bg-secondary px-2 py-1.5 rounded-lg border border-border">
                  <span class="text-xs text-text-muted">$</span>
                  <input
                    type="number"
                    step="0.01"
                    min="0"
                    :value="item.price"
                    @input="updateDirectServicePrice(idx, ($event.target as HTMLInputElement).valueAsNumber)"
                    class="w-14 bg-transparent text-right text-xs font-bold text-text outline-none sm:w-16"
                  />
                </div>

                <button
                  @click="removeDirectServiceFromList(idx)"
                  class="rounded-lg p-1.5 text-text-muted hover:bg-danger/10 hover:text-danger transition-colors"
                  title="Eliminar servicio"
                >
                  <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- Cliente Opcional -->
        <div class="border-t border-border pt-3">
          <label class="block text-xs font-semibold text-text-secondary mb-1">Cliente asignado (opcional)</label>
          <RetailClientSearch
            ref="directServiceClientSearchRef"
            :client-suggestions="directServiceClientSuggestions"
            :branch-id="branchId"
            :show-inline-phone-fallback="false"
            @select-client="selectDirectServiceClient"
            @clear-client="clearDirectServiceClient"
            @search-clients="onDirectServiceSearchClients"
            @update:client-name="directServiceClientSearch = $event; directServiceClientId = null"
          />
        </div>
      </div>

      <!-- STANDALONE TIP PANEL -->
      <div v-if="activeSaleType === 'tip'" class="space-y-4 mb-4">
        <div class="flex items-center gap-2.5 border-b border-border pb-3">
          <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md bg-primary/10 text-primary">
            <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .672-3 1.5S10.343 11 12 11s3 .672 3 1.5-1.343 1.5-3 1.5m0-6c1.11 0 2.08.402 2.599 1M12 8V6.5m0 1.5v6m0 0V17m0-1.5c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
          </div>
          <div class="min-w-0 flex-1">
            <h3 class="text-sm font-bold text-text">Propina directa</h3>
            <p class="hidden text-xs text-text-muted sm:block">Dale una propina a un empleado, encargado o cualquier persona del equipo sin necesidad de un servicio</p>
          </div>
          <button @click="cancelTip" class="shrink-0 rounded-lg p-1.5 text-text-muted hover:bg-bg-secondary hover:text-text" title="Cancelar propina">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
          </button>
        </div>

        <div>
          <label class="mb-1 flex items-center gap-1 text-[11px] font-semibold text-text-secondary">
            <UserIcon class="h-3 w-3" /> Empleado *
          </label>
          <select
            v-model="tipEmployeeId"
            class="w-full rounded-md border border-border bg-surface px-3 py-2 text-sm text-text outline-none focus:border-primary"
          >
            <option value="" disabled>Selecciona a quién se le da la propina</option>
            <option v-for="e in posEmpleadosList" :key="e.id" :value="e.id">
              {{ e.name }}
            </option>
          </select>
        </div>
      </div>

      <div v-if="activeSaleType === 'retail_only'" class="flex flex-col h-full space-y-3">
        <div
          v-if="activeCatalogOrder"
          class="flex items-center justify-between gap-2 rounded-md border border-primary/35 bg-primary/10 px-3.5 py-2 text-xs"
        >
          <div class="min-w-0">
            <span class="font-bold text-primary">Pedido {{ activeCatalogOrder.order_code }}</span>
            <span class="text-text-secondary"> · {{ activeCatalogOrder.customer_name }}</span>
            <span v-if="activeCatalogOrder.stock_reserved" class="ml-1.5 rounded bg-[var(--color-nav-active)] px-1.5 py-0.5 text-[10px] font-semibold text-[var(--color-nav-active-text)]">
              Stock apartado
            </span>
          </div>
          <button
            type="button"
            class="shrink-0 rounded-md px-2 py-1 font-semibold text-text-muted transition-colors hover:bg-surface hover:text-text"
            @click="clearActiveCatalogOrder"
          >
            Quitar
          </button>
        </div>
        <RetailClientSearch
          ref="retailClientSearchRef"
          :client-suggestions="retailClientSuggestions"
          :branch-id="branchId"
          @select-client="selectRetailClient"
          @clear-client="clearRetailClient"
          @search-clients="onRetailSearchClients"
          @update:client-name="retailClientSearch = $event; retailClientId = null"
          @update:client-phone="retailClientPhone = $event"
        />
        <RetailProductGrid
          ref="retailGridRef"
          :products="products"
          :is-loading="productsLoading"
          :is-retail-only="activeSaleType === 'retail_only'"
          :cart-quantities="cartQuantities"
          @add-product="addRetailProduct"
          class="flex-1"
        />
      </div>

      <AppointmentList
        v-if="businessStore.features.agenda && activeSaleType === 'appointment'"
        :overdue="overdueAppointments"
        :upcoming="upcomingAppointments"
        :total-count="filteredAppointments.length"
        :selected-id="selectedId"
        :products="products"
        :cart="cart"
        :show-go-to-calendar="!authStore.isCajeroProfile"
        @select="onSelectAppointment"
        @go-to-calendar="goToAppointmentInCalendar"
        @update:search="appointmentSearch = $event"
        @open-add-product="showAddProductModal = true"
      />
    </div>

    <!-- RIGHT PANEL (desktop & tablet landscape) -->
    <div class="hidden lg:flex lg:flex-col lg:h-full lg:overflow-hidden lg:border-l lg:border-border lg:bg-bg-secondary/30">
      <POSPaymentPanel
        :selected-appointment="selectedAppointment"
        :cart="cart" :service-price="servicePrice"
        :products-total="productsTotal" :cart-count="cart.length"
        :grand-total="grandTotal" :payment-method="paymentMethod"
        :other-currency="otherCurrency" :payment-methods="paymentMethods"
        :mixed-methods="mixedMethods" :payments-breakdown="paymentsBreakdown"
        :split-remaining="splitRemaining" :is-processing="isProcessing" :can-pay="canPay"
        :notes="paymentNotes" :tip-amount="tipAmount" :tip-currency="tipCurrency"
        :tip-participants="tipParticipants" :tip-allocations="tipAllocations"
        :tip-allocated-total="tipAllocatedTotal" :tip-remaining="tipRemaining"
        :show-tip-adjust="showTipAdjust" :is-retail-only="activeSaleType === 'retail_only'"
        :retail-client-name="activeSaleType === 'retail_only' ? retailClientSearch : directServiceClientSearch"
        :selected-gift-card-id="selectedGiftCardId"
        :selected-gift-card-ids="selectedGiftCardIds"
        :active-gift-cards="activeGiftCards"
        :selected-bank-id="selectedBankId" :banks="banks" :is-bank-method="isBankMethod"
        :can-backdate="canBackdate" :paid-date="paidDate"
        :custom-total-amount="customTotalAmount"
        :cashea-base="saleBase"
        :custom-total-currency="customTotalCurrency"
        :is-direct-service="activeSaleType === 'direct_service'"
        :direct-services-list="directServicesList"
        :is-tip-mode="activeSaleType === 'tip'"
        :tip-employee-name="tipEmployeeName"
        :are-products-included="areProductsIncluded"
        :discount-allowed="discountAllowed" :discount-percent="discountPercent" :discount-amount="discountAmount"
        :show-retail-discount-tax="isTiendaRetail"
        :retail-discount-type="retailDiscountType"
        :retail-discount-value="retailDiscountValue"
        :retail-checkout="retailCheckout"
        @update:discount-percent="discountPercent = $event"
        @update:retail-discount-type="retailDiscountType = $event"
        @update:retail-discount-value="retailDiscountValue = $event"
        @update:custom-total-amount="customTotalAmount = $event"
        @update:custom-total-currency="customTotalCurrency = $event"
        @update:selected-gift-card-id="selectedGiftCardId = $event"
        @update:gift-card-slot="setGiftCardSlot"
        @add-gift-card-slot="addGiftCardSlot"
        @remove-gift-card-slot="removeGiftCardSlot"
        @complete-gift-cards-mixed="convertGiftCardsToMixed(activeGiftCards, grandTotal)"
        @update:selected-bank-id="selectedBankId = $event"
        @update:paid-date="paidDate = $event"
        @update:are-products-included="areProductsIncluded = $event"
        @select-method="selectMethod"
        @update:other-currency="otherCurrency = $event"
        @add-split="addSplit" @remove-split="removeSplit"
        @update:notes="paymentNotes = $event"
        @update:tip-amount="tipAmount = $event"
        @update:tip-currency="tipCurrency = $event"
        @toggle-tip-adjust="showTipAdjust = !showTipAdjust"
        @set-equal-tip="setEqualTipAllocation"
        @update:tip-allocation="setTipAllocation"
        @process-payment="handleProcessPayment"
        @process-payment-print="handleProcessPaymentPrint"
        @process-tip="handleStandaloneTip"
        @set-price-index="setPriceIndex"
        @increment-qty="incrementQty" @decrement-qty="decrementQty" @set-quantity="setQuantity" @remove-item="removeItem"
        @add-suggested-product="addProduct"
        @hold-sale="holdCurrentSale"
      />
    </div>
  </div>
  </div>

  <!-- MOBILE / TABLET PAYMENT DRAWER -->
  <Teleport to="body">
    <Transition
      enter-active-class="transition ease-out duration-200"
      enter-from-class="opacity-0 translate-y-full"
      enter-to-class="opacity-100 translate-y-0"
      leave-active-class="transition ease-in duration-200"
      leave-from-class="opacity-100 translate-y-0"
      leave-to-class="opacity-0 translate-y-full"
    >
      <div
        v-if="isMobile && mobilePaymentOpen"
        class="fixed inset-0 z-50 flex flex-col bg-bg lg:hidden"
      >
        <div class="flex items-center justify-between border-b border-border bg-surface px-4 py-3">
          <h2 class="text-base font-semibold text-text">{{ activeSaleType === 'tip' ? 'Propina' : 'Cobrar' }}</h2>
          <button
            @click="closeMobilePayment"
            class="rounded-lg p-2 text-text-muted transition-theme hover:bg-bg-secondary hover:text-text"
          >
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>
        </div>
        <div class="flex-1 overflow-hidden p-3 sm:p-4 flex justify-center">
          <div class="w-full max-w-lg h-full flex flex-col min-w-0">
          <POSPaymentPanel
            :selected-appointment="selectedAppointment"
            :cart="cart" :service-price="servicePrice"
            :products-total="productsTotal" :cart-count="cart.length"
            :grand-total="grandTotal" :payment-method="paymentMethod"
            :other-currency="otherCurrency" :payment-methods="paymentMethods"
            :mixed-methods="mixedMethods" :payments-breakdown="paymentsBreakdown"
            :split-remaining="splitRemaining" :is-processing="isProcessing" :can-pay="canPay"
            :notes="paymentNotes" :tip-amount="tipAmount" :tip-currency="tipCurrency"
            :tip-participants="tipParticipants" :tip-allocations="tipAllocations"
            :tip-allocated-total="tipAllocatedTotal" :tip-remaining="tipRemaining"
            :show-tip-adjust="showTipAdjust" :is-retail-only="activeSaleType === 'retail_only'"
            :retail-client-name="activeSaleType === 'retail_only' ? retailClientSearch : directServiceClientSearch"
            :selected-gift-card-id="selectedGiftCardId"
            :selected-gift-card-ids="selectedGiftCardIds"
            :active-gift-cards="activeGiftCards"
            :selected-bank-id="selectedBankId" :banks="banks" :is-bank-method="isBankMethod"
            :can-backdate="canBackdate" :paid-date="paidDate"
            :custom-total-amount="customTotalAmount"
            :cashea-base="saleBase"
            :custom-total-currency="customTotalCurrency"
            :is-direct-service="activeSaleType === 'direct_service'"
            :direct-services-list="directServicesList"
            :is-tip-mode="activeSaleType === 'tip'"
            :tip-employee-name="tipEmployeeName"
            :are-products-included="areProductsIncluded"
        :discount-allowed="discountAllowed" :discount-percent="discountPercent" :discount-amount="discountAmount"
        :show-retail-discount-tax="isTiendaRetail"
        :retail-discount-type="retailDiscountType"
        :retail-discount-value="retailDiscountValue"
        :retail-checkout="retailCheckout"
        @update:discount-percent="discountPercent = $event"
        @update:retail-discount-type="retailDiscountType = $event"
        @update:retail-discount-value="retailDiscountValue = $event"
            @update:custom-total-amount="customTotalAmount = $event"
            @update:custom-total-currency="customTotalCurrency = $event"
            @update:selected-gift-card-id="selectedGiftCardId = $event"
            @update:gift-card-slot="setGiftCardSlot"
            @add-gift-card-slot="addGiftCardSlot"
            @remove-gift-card-slot="removeGiftCardSlot"
            @complete-gift-cards-mixed="convertGiftCardsToMixed(activeGiftCards, grandTotal)"
            @update:selected-bank-id="selectedBankId = $event"
            @update:paid-date="paidDate = $event"
            @update:are-products-included="areProductsIncluded = $event"
            @select-method="selectMethod"
            @update:other-currency="otherCurrency = $event"
            @add-split="addSplit" @remove-split="removeSplit"
            @update:notes="paymentNotes = $event"
            @update:tip-amount="tipAmount = $event"
            @update:tip-currency="tipCurrency = $event"
            @toggle-tip-adjust="showTipAdjust = !showTipAdjust"
            @set-equal-tip="setEqualTipAllocation"
            @update:tip-allocation="setTipAllocation"
            @process-payment="handleMobileProcessPayment"
            @process-payment-print="handleMobileProcessPaymentPrint"
            @process-tip="handleStandaloneTip"
            @set-price-index="setPriceIndex"
            @increment-qty="incrementQty" @decrement-qty="decrementQty" @set-quantity="setQuantity" @remove-item="removeItem"
            @add-suggested-product="addProduct"
            @hold-sale="holdCurrentSale"
          />
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>

  <!-- Mobile floating pay button when drawer is closed -->
  <button
    v-if="isMobile && !mobilePaymentOpen && hasPaymentContext"
    @click="mobilePaymentOpen = true"
    class="fixed bottom-4 right-4 z-20 flex items-center gap-2 rounded-md bg-primary px-4 py-2.5 text-sm font-semibold text-text-inverse shadow-md transition-theme hover:bg-primary-hover lg:hidden"
  >
    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
      <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
    </svg>
    {{ activeSaleType === 'tip' ? 'Propina' : 'Cobrar' }}
  </button>
  </FeatureGate>

  <POSConfirmModal
    :show="showConfirmModal" :grand-total="grandTotal"
    :client-name="confirmClientName" :is-processing="isProcessing"
    @cancel="cancelPayment" @confirm="confirmPayment"
  />

  <CitaFormModal
    ref="posCitaModalRef"
    :servicios="posServiciosList"
    :empleados="posEmpleadosList"
    @save="handleSaveCita"
    @delete="handleDeleteCita"
  />

  <AddProductModal
    :show="showAddProductModal"
    :products="products"
    :cart-quantities="cartQuantities"
    :client-name="confirmClientName"
    @add-product="addAppointmentProduct"
    @close="showAddProductModal = false"
  />
</template>

<script setup lang="ts">
import { ref, computed, watch, nextTick, onMounted, onUnmounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useQuery, useQueryClient } from '@tanstack/vue-query'
import { useAuth } from '../composables/common/useAuth'
import { useCurrency } from '../composables/common/useCurrency'
import { useNotification } from '../composables/common/useNotification'
import { useBusinessStore } from '../store/business'
import { listPendingAppointments, listSaleableProducts, posKeys, groupPendingAppointments, listHeldSales, holdSale, resumeHeldSale, cancelHeldSale, type HeldSale } from '../services/posService'
import { searchClients } from '../services/clientesService'
import { listServicios } from '../services/serviciosService'
import { listEquipo } from '../services/equipoService'
import { usePOSCart } from '../composables/pos/usePOSCart'
import { usePOSPayment } from '../composables/pos/usePOSPayment'
import { useCasheaDraft } from '../composables/pos/useCasheaDraft'
import { casheaProblem } from '../components/pos/cashea'
import { calculateRetailTotals, type RetailDiscountType } from '../business/retailCheckout'
import { FeatureGate } from '../components/common'
import { CitaFormModal } from '../components/modals'
import POSPaymentPanel from '../components/pos/POSPaymentPanel.vue'
import POSConfirmModal from '../components/pos/POSConfirmModal.vue'
import RetailClientSearch from '../components/pos/RetailClientSearch.vue'
import RetailProductGrid from '../components/pos/RetailProductGrid.vue'
import HeldSalesPanel from '../components/pos/HeldSalesPanel.vue'
import CatalogOrdersPosButton from '../components/pos/CatalogOrdersPosButton.vue'
import { getCatalogOrder, type CatalogOrderRecord } from '../services/catalogService'
import { hasRetailModule, isTiendaNiche } from '../config/niches'
import { confirmAction } from '../lib/confirmDialog'
import AppointmentList from '../components/pos/AppointmentList.vue'
import AddProductModal from '../components/pos/AddProductModal.vue'
import ExchangeRateCard from '../components/finanzas/ExchangeRateCard.vue'
import { useExchangeRate } from '../composables/finanzas/useExchangeRate'
import { useGiftCards } from '../composables/giftCards/useGiftCards'
import { validateMixedGiftCardSplits } from '../business/giftCardAllocation'
import { toISODate, minutesToHHmm, formatDate as fDate } from '../lib/formatters'
import { hasCreditPortion } from '../lib/uncollected'
import { mapAppointmentToCita } from '../mappers/agendaMapper'
import { useAppointmentMutations } from '../composables/agenda/useAppointmentMutations'
import { printReceipt, type ReceiptData } from '../lib/receiptPrinter'
import PrinterSettingsModal from '../components/pos/PrinterSettingsModal.vue'
import { StarIcon, DollarIcon, UserIcon, UsersGroupRoundedIcon, PrinterIcon } from '@solar-icons/vue/linear'
import { NavPosIcon } from '../components/layout/navIcons'
import type { PaymentMethod } from '../types/database'
import type { Cita } from '../types/cita'

interface TipParticipant { employeeId: string; employeeName: string }

const { authStore } = useAuth()
const route = useRoute()
const router = useRouter()
const { exchangeRate, formatDual } = useCurrency()
const { error: showError, success: showSuccess } = useNotification()
const businessStore = useBusinessStore()
const queryClient = useQueryClient()
const {
  isEditable: isRateEditable,
  editRateValue,
  updatingRate,
  displayRate,
  handleUpdate: handleRateUpdate,
} = useExchangeRate()
const businessId = computed(() => authStore.businessId)
const branchId = computed(() => businessStore.currentBranchId)
const { activeGiftCards } = useGiftCards(businessId)

const {
  cart,
  productsTotal,
  addProduct,
  setPriceIndex,
  incrementQty,
  decrementQty,
  setQuantity,
  removeItem,
  clearCart,
  loadCart,
} = usePOSCart()

const {
  paymentMethod,
  otherCurrency,
  paymentNotes,
  tipAmount,
  tipCurrency,
  selectedGiftCardId,
  selectedGiftCardIds,
  addGiftCardSlot,
  removeGiftCardSlot,
  setGiftCardSlot,
  convertGiftCardsToMixed,
  selectedBankId,
  isBankMethod,
  banks,
  paidDate,
  canBackdate,
  discountPercent,
  discountAllowed,
  discountFor,
  isProcessing: posIsProcessing,
  paymentMethods,
  mixedMethods,
  paymentsBreakdown,
  selectMethod,
  addSplit,
  removeSplit,
  processPayment,
  processDirectSale,
  processDirectServiceSale,
  processStandaloneTip,
  reset: resetPayment,
  loadState: loadPaymentState,
} = usePOSPayment()

const activeSaleType = ref<'appointment' | 'retail_only' | 'direct_service' | 'tip'>(businessStore.features.agenda ? 'appointment' : 'retail_only')
const selectedAppointment = ref<any>(null)

const tipEmployeeId = ref('')
const tipEmployeeName = computed(() => posEmpleadosList.value.find((e: any) => e.id === tipEmployeeId.value)?.name ?? null)

const startTip = () => {
  selectedAppointment.value = null
  activeSaleType.value = 'tip'
  clearCart()
  resetPayment()
  tipEmployeeId.value = ''
}

const cancelTip = () => {
  activeSaleType.value = businessStore.features.agenda ? 'appointment' : 'retail_only'
  tipEmployeeId.value = ''
  resetPayment()
}

interface DirectServiceItem {
  id: string
  serviceId: string
  serviceName: string
  employeeId: string
  employeeName: string
  assistantEmployeeId?: string | null
  assistantEmployeeName?: string | null
  price: number
}

const directServicesList = ref<DirectServiceItem[]>([])
const pendingServiceId = ref('')
const pendingServicePrice = ref<number>(0)
const pendingEmployeeId = ref('')
const pendingAssistantId = ref('')
const directServiceClientId = ref<string | null>(null)
const directServiceClientSearch = ref('')
const directServiceClientSuggestions = ref<{ id: string; full_name: string; phone: string; client_code?: string | null; document_id?: string | null }[]>([])
const directServiceClientSearchRef = ref<InstanceType<typeof RetailClientSearch> | null>(null)
let directServiceSearchSeq = 0

const onPendingServiceChange = () => {
  const svc = posServiciosList.value.find((s: any) => s.id === pendingServiceId.value)
  if (svc) {
    pendingServicePrice.value = Number(svc.price ?? 0)
  }
}

const addDirectServiceToList = () => {
  if (!pendingServiceId.value || !pendingEmployeeId.value) return
  const svc = posServiciosList.value.find((s: any) => s.id === pendingServiceId.value)
  const emp = posEmpleadosList.value.find((e: any) => e.id === pendingEmployeeId.value)
  const asst = pendingAssistantId.value ? posEmpleadosList.value.find((e: any) => e.id === pendingAssistantId.value) : null

  directServicesList.value.push({
    id: 'ds_' + Date.now() + '_' + Math.random().toString(36).substr(2, 4),
    serviceId: pendingServiceId.value,
    serviceName: svc?.name ?? 'Servicio',
    employeeId: pendingEmployeeId.value,
    employeeName: emp?.name ?? 'Empleado',
    assistantEmployeeId: pendingAssistantId.value || null,
    assistantEmployeeName: asst?.name ?? null,
    price: Number(pendingServicePrice.value || 0),
  })

  pendingServiceId.value = ''
  pendingServicePrice.value = 0
  pendingAssistantId.value = ''
}

const removeDirectServiceFromList = (index: number) => {
  directServicesList.value.splice(index, 1)
}

const updateDirectServicePrice = (index: number, newPrice: number) => {
  if (directServicesList.value[index]) {
    directServicesList.value[index].price = Math.max(0, Number(newPrice || 0))
  }
}

const startDirectService = () => {
  selectedAppointment.value = null
  activeSaleType.value = 'direct_service'
  clearCart()
  resetPayment()
  directServicesList.value = []
  pendingServiceId.value = ''
  pendingServicePrice.value = 0
  pendingEmployeeId.value = ''
  pendingAssistantId.value = ''
  directServiceClientId.value = null
  directServiceClientSearch.value = ''
  directServiceClientSuggestions.value = []
  directServiceClientSearchRef.value?.reset()
  tipAllocations.value = {}
  tipManual.value = false
  showTipAdjust.value = false
  areProductsIncluded.value = false
}

const cancelDirectService = () => {
  activeSaleType.value = businessStore.features.agenda ? 'appointment' : 'retail_only'
  directServicesList.value = []
  pendingServiceId.value = ''
  pendingServicePrice.value = 0
  pendingEmployeeId.value = ''
  pendingAssistantId.value = ''
  directServiceClientId.value = null
  directServiceClientSearch.value = ''
  directServiceClientSuggestions.value = []
  directServiceClientSearchRef.value?.reset()
  resetPayment()
  clearCart()
}

const selectDirectServiceClient = (client: { id: string; full_name: string; phone: string; client_code?: string | null; document_id?: string | null }) => {
  directServiceClientId.value = client.id
  directServiceClientSearch.value = client.full_name
  directServiceClientSuggestions.value = []
}

const clearDirectServiceClient = () => {
  directServiceClientId.value = null
  directServiceClientSearch.value = ''
  directServiceClientSuggestions.value = []
}

const onDirectServiceSearchClients = async (query: string) => {
  if (!businessId.value || !query.trim()) {
    directServiceClientSuggestions.value = []
    return
  }
  const seq = ++directServiceSearchSeq
  try {
    const results = await searchClients(businessId.value, query, branchId.value)
    if (seq === directServiceSearchSeq) {
      directServiceClientSuggestions.value = results
    }
  } catch {
    if (seq === directServiceSearchSeq) {
      directServiceClientSuggestions.value = []
    }
  }
}

const mobilePaymentOpen = ref(false)
const windowWidth = ref(window.innerWidth)
const isMobile = computed(() => windowWidth.value < 1024)
const onResize = () => { windowWidth.value = window.innerWidth }
onMounted(() => window.addEventListener('resize', onResize))
onUnmounted(() => window.removeEventListener('resize', onResize))

const hasPaymentContext = computed(() => selectedAppointment.value !== null || activeSaleType.value === 'retail_only' || activeSaleType.value === 'direct_service' || activeSaleType.value === 'tip')
const queryError = ref<string | null>(null)
const appointmentSearch = ref('')
const showAddProductModal = ref(false)
const showTipAdjust = ref(false)
const tipAllocations = ref<Record<string, number>>({})
const tipManual = ref(false)

const retailClientSearch = ref('')
const retailClientId = ref<string | null>(null)
const retailClientPhone = ref('')
const retailClientSuggestions = ref<{ id: string; full_name: string; phone: string; client_code?: string | null; document_id?: string | null }[]>([])
let retailSearchSeq = 0
const retailClientSearchRef = ref<InstanceType<typeof RetailClientSearch> | null>(null)
const retailGridRef = ref<InstanceType<typeof RetailProductGrid> | null>(null)

const { data: appointmentsData, refetch: refetchAppointments } = useQuery({
  queryKey: computed(() => posKeys.pending(businessId.value, branchId.value)),
  queryFn: async () => {
    try { queryError.value = null; return await listPendingAppointments(businessId.value!, branchId.value) }
    catch (err) { queryError.value = (err as any)?.message ?? String(err); return [] }
  },
  enabled: computed(() => !!businessId.value && businessStore.features.agenda), staleTime: 0,
})
const { data: productsData, isLoading: productsLoading } = useQuery({
  queryKey: computed(() => posKeys.products(businessId.value, branchId.value)),
  queryFn: () => listSaleableProducts(businessId.value!, branchId.value),
  enabled: computed(() => !!businessId.value), staleTime: 0,
})

const hasRetail = computed(() => hasRetailModule(businessStore.nicheType, businessStore.features))

const { data: heldSalesData, isLoading: heldSalesLoading } = useQuery({
  queryKey: computed(() => posKeys.heldSales(businessId.value, branchId.value)),
  queryFn: () => listHeldSales(businessId.value!, branchId.value),
  enabled: computed(() => !!businessId.value && hasRetail.value),
  staleTime: 0,
})
const heldSales = computed(() => heldSalesData.value ?? [])

const invalidateHeldSales = () => queryClient.invalidateQueries({ queryKey: posKeys.heldSales(businessId.value, branchId.value) })

const holdCurrentSale = async () => {
  if (cart.value.length === 0) return
  try {
    await holdSale({
      branchId: branchId.value,
      clientId: retailClientId.value,
      clientName: retailClientSearch.value || null,
      clientPhone: retailClientPhone.value || null,
      cart: cart.value,
      paymentMethod: paymentMethod.value,
      paymentCurrency: otherCurrency.value,
      paymentsBreakdown: paymentsBreakdown.value,
      tipAmount: tipAmount.value,
      tipCurrency: tipCurrency.value,
      notes: paymentNotes.value,
      customTotalAmount: customTotalAmount.value,
      customTotalCurrency: customTotalCurrency.value,
      areProductsIncluded: areProductsIncluded.value,
    })
    startRetailOnly()
    await invalidateHeldSales()
    showSuccess('Venta puesta en espera')
  } catch (err: any) {
    showError(err?.message ?? 'No se pudo poner la venta en espera')
  }
}

const resumeHeldSaleAction = async (sale: HeldSale) => {
  if (cart.value.length > 0 || retailClientSearch.value) {
    const confirmed = await confirmAction('Vas a retomar esta venta en espera. Se reemplazará lo que tengas armado ahora mismo. ¿Continuar?')
    if (!confirmed) return
  }
  try {
    const full = await resumeHeldSale(sale.id)
    activeSaleType.value = 'retail_only'
    loadCart(full.cart)
    loadPaymentState({
      paymentMethod: full.payment_method ?? 'cash',
      otherCurrency: full.payment_currency ?? 'USD',
      paymentNotes: full.notes ?? '',
      tipAmount: full.tip_amount,
      tipCurrency: full.tip_currency ?? 'USD',
      paymentsBreakdown: full.payments_breakdown ?? [],
      selectedGiftCardId: null,
    })
    retailClientSearch.value = full.client_name ?? ''
    retailClientId.value = full.client_id
    retailClientPhone.value = full.client_phone ?? ''
    retailClientSearchRef.value?.setClient({ id: full.client_id, name: full.client_name ?? '', phone: full.client_phone ?? '' })
    customTotalAmount.value = full.custom_total_amount
    customTotalCurrency.value = full.custom_total_currency ?? 'USD'
    areProductsIncluded.value = full.are_products_included
    await invalidateHeldSales()
  } catch (err: any) {
    showError(err?.message ?? 'No se pudo retomar la venta en espera')
  }
}

const cancelHeldSaleAction = async (sale: HeldSale) => {
  const confirmed = await confirmAction(`¿Cancelar la venta en espera de "${sale.client_name || 'cliente sin nombre'}"? El stock reservado se liberará.`)
  if (!confirmed) return
  try {
    await cancelHeldSale(sale.id)
    await invalidateHeldSales()
    showSuccess('Venta en espera cancelada')
  } catch (err: any) {
    showError(err?.message ?? 'No se pudo cancelar la venta en espera')
  }
}

const activeCatalogOrder = ref<CatalogOrderRecord | null>(null)

const clearActiveCatalogOrder = () => {
  activeCatalogOrder.value = null
}

const loadCatalogOrderIntoPos = async (order: CatalogOrderRecord) => {
  if (cart.value.length > 0 && activeCatalogOrder.value?.id !== order.id) {
    const confirmed = await confirmAction(`Vas a cargar el pedido ${order.order_code} (${order.customer_name}). Se reemplazará el carrito actual. ¿Continuar?`)
    if (!confirmed) return
  }

  activeSaleType.value = 'retail_only'
  selectedAppointment.value = null
  clearCustomTotal()
  retailDiscountValue.value = 0

  const catalogProductsById = new Map<string, any>()
  for (const p of products.value) catalogProductsById.set(p.id, p)

  const loadedItems = order.items.map(item => {
    const liveProduct = catalogProductsById.get(item.product_id)
    const liveVariant = item.variant_id && liveProduct?.variants
      ? liveProduct.variants.find((v: any) => v.id === item.variant_id)
      : null
    const liveAvail = Number(liveVariant ? liveVariant.available_qty : (liveProduct?.available_qty ?? 0))
    // Si el pedido ya apartó el stock, esas unidades están disponibles para este cobro.
    const effectiveAvail = order.stock_reserved ? liveAvail + Number(item.quantity) : Math.max(liveAvail, Number(item.quantity))

    return {
      productId: item.product_id,
      productName: item.product_name,
      availableQty: effectiveAvail,
      variantId: item.variant_id,
      variantName: item.variant_name,
      quantity: Number(item.quantity),
      unitPrice: Number(item.unit_price),
      unitPrice1: Number(item.unit_price),
      unitPrice2: liveProduct?.unit_price_2 != null ? Number(liveProduct.unit_price_2) : null,
      unitCost: Number(item.unit_cost || liveVariant?.unit_cost || liveProduct?.unit_cost || 0),
      subtotal: Number(item.line_subtotal),
      priceIndex: 1 as const,
      taxExempt: Boolean(item.tax_exempt),
    }
  })

  loadCart(loadedItems)
  activeCatalogOrder.value = order
  retailClientId.value = null
  retailClientSearch.value = order.customer_name
  retailClientPhone.value = order.customer_phone
  retailClientSearchRef.value?.setClient({ name: order.customer_name, phone: order.customer_phone })

  const validMethods = ['cash', 'card', 'transfer', 'zelle', 'pago_movil', 'binance', 'cashea']
  const preferredMethod = order.payment_method_hint && validMethods.includes(order.payment_method_hint)
    ? (order.payment_method_hint as PaymentMethod)
    : 'cash'
  loadPaymentState({
    paymentMethod: preferredMethod,
    otherCurrency: 'USD',
    paymentNotes: order.notes ? `Pedido ${order.order_code} · ${order.notes}` : `Pedido ${order.order_code}`,
    tipAmount: 0,
    tipCurrency: 'USD',
    paymentsBreakdown: [],
    selectedGiftCardId: null,
  })
}

watch(
  () => route.query.order,
  async (orderId) => {
    if (!orderId || typeof orderId !== 'string' || !businessStore.hasCapability('commerce.catalog')) return
    try {
      const order = await getCatalogOrder(orderId)
      if (order.status === 'completed' || order.status === 'cancelled') {
        showError(`El pedido ${order.order_code} ya no está disponible para cobrar.`)
      } else {
        await loadCatalogOrderIntoPos(order)
      }
    } catch (err: any) {
      showError(err?.message ?? 'No se pudo cargar el pedido en el POS')
    } finally {
      const nextQuery = { ...route.query }
      delete nextQuery.order
      router.replace({ query: nextQuery })
    }
  },
  { immediate: true },
)

const posCitaModalRef = ref<InstanceType<typeof CitaFormModal> | null>(null)

const { data: posServiciosData } = useQuery({
  queryKey: computed(() => ['pos-servicios', businessId.value, branchId.value]),
  queryFn: () => listServicios(businessId.value!, branchId.value),
  enabled: computed(() => !!businessId.value && businessStore.features.servicios),
  staleTime: 5 * 60 * 1000,
})
const posServiciosList = computed(() => (posServiciosData.value ?? []).map((s: any) => ({
  id: s.id, name: s.name, price: s.price, duration: s.duration, is_fixed_commission: s.is_fixed_commission, fixed_commission_amount: s.fixed_commission_amount, fixed_commission_assistant_amount: s.fixed_commission_assistant_amount,
})))

const { data: posEmpleadosData } = useQuery({
  queryKey: computed(() => ['pos-empleados', businessId.value, branchId.value]),
  queryFn: () => listEquipo(businessId.value!, branchId.value),
  enabled: computed(() =>
    !!businessId.value &&
    (businessStore.features.agenda ||
      businessStore.features.pos_direct_service_sale ||
      businessStore.hasCapability('pos.standalone_tips'))
  ),
  staleTime: 5 * 60 * 1000,
})
const posEmpleadosList = computed(() => (posEmpleadosData.value ?? []).map((e: any) => ({
  id: e.id, name: e.name, payType: e.payType, payPercentage: e.payPercentage, disableAgenda: e.disableAgenda,
})))

const appointments = computed(() => groupPendingAppointments(appointmentsData.value ?? []))
const products = computed(() => productsData.value ?? [])
const selectedId = computed(() => selectedAppointment.value?.id ?? null)

// Live "already in cart" badge for the retail grid — productId -> quantity.
const cartQuantities = computed(() => {
  const map: Record<string, number> = {}
  for (const item of cart.value) map[item.productId] = (map[item.productId] ?? 0) + item.quantity
  return map
})

const normalize = (s: string): string => (s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '')
const filteredAppointments = computed(() => {
  if (!appointmentSearch.value) return appointments.value
  const q = normalize(appointmentSearch.value)
  const rawQ = appointmentSearch.value.toLowerCase()
  return appointments.value.filter((a: any) => {
    const name = normalize((a.client?.full_name ?? a.clients?.full_name) ?? '')
    const phone = (a.client?.phone ?? a.clients?.phone ?? '').replace(/\D/g, '')
    return name.startsWith(q) || phone.startsWith(rawQ) || normalize((a.service?.name ?? a.services?.name) ?? '').startsWith(q)
  })
})
const now = computed(() => new Date())
const overdueAppointments = computed(() => filteredAppointments.value.filter(a => new Date(a.start_time) <= now.value))
const upcomingAppointments = computed(() => filteredAppointments.value.filter(a => new Date(a.start_time) > now.value))

const tabButtonClass = (tab: typeof activeSaleType.value) =>
  activeSaleType.value === tab
    ? 'bg-[var(--color-nav-active)] font-semibold text-[var(--color-nav-active-text)]'
    : 'text-text-secondary hover:text-text hover:bg-bg-secondary'

const showAppointmentsTab = () => {
  selectedAppointment.value = null
  activeSaleType.value = 'appointment'
  clearCart()
  resetPayment()
  areProductsIncluded.value = false
}

const addRetailProduct = (product: any) => {
  addProduct(product)
}
const addAppointmentProduct = (product: any) => {
  addProduct(product)
  showAddProductModal.value = false
}

const selectRetailClient = (client: { id: string; full_name: string; phone: string; client_code?: string | null; document_id?: string | null }) => {
  retailClientId.value = client.id
  retailClientSearch.value = client.full_name
  retailClientPhone.value = client.phone
  retailClientSuggestions.value = []
}

const clearRetailClient = () => {
  retailClientId.value = null
  retailClientSearch.value = ''
  retailClientPhone.value = ''
  retailClientSuggestions.value = []
}

const onRetailSearchClients = async (query: string) => {
  if (!businessId.value) return
  const seq = ++retailSearchSeq
  try {
    const results = await searchClients(businessId.value, query, branchId.value)
    if (seq === retailSearchSeq) {
      retailClientSuggestions.value = results
    }
  } catch {
    if (seq === retailSearchSeq) {
      retailClientSuggestions.value = []
    }
  }
}

const servicePrice = computed(() => {
  if (activeSaleType.value === 'direct_service') {
    return directServicesList.value.reduce((sum, item) => sum + Number(item.price || 0), 0)
  }
  const appt = selectedAppointment.value
  if (!appt) return 0
  if (Array.isArray(appt.members) && appt.members.length > 0) return appt.members.reduce((sum: number, m: any) => sum + Number(m.price ?? 0), 0)
  if (appt.groupPrice != null) return appt.groupPrice
  return appt.price_override != null ? Number(appt.price_override) : Number(appt.service?.price ?? appt.services?.price ?? 0)
})

const areProductsIncluded = ref(false)
const effectiveProductsTotal = computed(() => areProductsIncluded.value ? 0 : productsTotal.value)

const customTotalAmount = ref<number | null>(null)
const customTotalCurrency = ref<'USD' | 'VES'>('USD')
const retailDiscountType = ref<RetailDiscountType>('percent')
const retailDiscountValue = ref<number>(0)

const isTiendaRetail = computed(() => !businessStore.features.agenda && activeSaleType.value === 'retail_only')
const customTotalUsd = computed(() => {
  if (customTotalAmount.value == null || customTotalAmount.value <= 0) return null
  return customTotalCurrency.value === 'VES'
    ? Number((customTotalAmount.value / exchangeRate.value).toFixed(2))
    : customTotalAmount.value
})
const retailCheckout = computed(() => calculateRetailTotals({
  items: cart.value,
  discountType: retailDiscountType.value,
  discountValue: retailDiscountValue.value,
  taxEnabled: businessStore.hasCapability('commerce.tax') && Boolean(businessStore.business?.tax_enabled),
  taxRate: Number(businessStore.business?.tax_rate ?? 0),
  customTotalUsd: customTotalUsd.value,
}))

/** Lo que cuesta la venta, sin propina (servicio + productos, o el total calculado/escrito en tienda). */
const saleBase = computed(() => {
  if (isTiendaRetail.value) {
    return retailCheckout.value.total
  }
  return servicePrice.value + effectiveProductsTotal.value
})
const tipInTotal = computed(() => (!businessStore.features.agenda && activeSaleType.value === 'retail_only' ? 0 : tipAmount.value))

// Con Cashea se cobra el monto de Cashea (suele ser mayor que el precio: 122, 124...), no el precio de lista.
const { draft: casheaDraft } = useCasheaDraft()
const isCasheaSale = computed(() => paymentMethod.value === 'cashea' && activeSaleType.value !== 'tip')
const casheaIssue = computed(() => (isCasheaSale.value
  ? casheaProblem(casheaDraft.total ?? saleBase.value, saleBase.value, casheaDraft.feePercentage, casheaDraft.downPaymentPercentage, casheaDraft.downPaymentMethod)
  : null))

// Descuento por % sobre el PRECIO del servicio: baja lo que se cobra, no la comisión (ver usePOSPayment / SaleDiscount).
const discountAmount = computed(() =>
  activeSaleType.value === 'retail_only' || activeSaleType.value === 'tip' ? 0 : discountFor(servicePrice.value))

const grandTotal = computed(() => {
  const base = isCasheaSale.value ? (casheaDraft.total ?? saleBase.value) : saleBase.value
  return base - discountAmount.value + tipInTotal.value
})

const tipParticipants = computed<TipParticipant[]>(() => {
  if (activeSaleType.value === 'retail_only') return []
  if (activeSaleType.value === 'direct_service') {
    const map = new Map<string, string>()
    for (const item of directServicesList.value) {
      if (item.employeeId && !map.has(item.employeeId)) map.set(item.employeeId, item.employeeName)
      if (item.assistantEmployeeId && !map.has(item.assistantEmployeeId)) map.set(item.assistantEmployeeId, item.assistantEmployeeName ?? 'Asistente')
    }
    return Array.from(map.entries()).map(([id, name]) => ({ employeeId: id, employeeName: name }))
  }
  const appt = selectedAppointment.value
  if (!appt) return []
  if (appt.isGroup && Array.isArray(appt.members)) {
    const map = new Map<string, string>()
    for (const m of appt.members) { if (m.employeeId && !map.has(m.employeeId)) map.set(m.employeeId, m.employeeName ?? 'Empleado') }
    return Array.from(map.entries()).map(([id, name]) => ({ employeeId: id, employeeName: name }))
  }
  const result: TipParticipant[] = []
  if (appt.employee_id) result.push({ employeeId: appt.employee_id, employeeName: appt.employee_profile?.full_name ?? appt.profiles?.full_name ?? 'Empleado' })
  if (appt.assistant_employee_id) result.push({ employeeId: appt.assistant_employee_id, employeeName: appt.assistant_profile?.full_name ?? 'Asistente' })
  return [...new Map(result.map(p => [p.employeeId, p])).values()]
})

const distributeEqualTip = (total: number, participants: TipParticipant[]): Record<string, number> => {
  if (!participants.length || total <= 0) return {}
  const cents = Math.round(total * 100), base = Math.floor(cents / participants.length), rem = cents % participants.length
  const next: Record<string, number> = {}; participants.forEach((p, i) => { next[p.employeeId] = (base + (i < rem ? 1 : 0)) / 100 })
  return next
}
const setEqualTipAllocation = () => { tipAllocations.value = distributeEqualTip(tipAmount.value, tipParticipants.value); tipManual.value = false }
const tipAllocatedTotal = computed(() => tipParticipants.value.reduce((sum, p) => sum + Number(tipAllocations.value[p.employeeId] ?? 0), 0))
const tipRemaining = computed(() => Number((tipAmount.value - tipAllocatedTotal.value).toFixed(2)))
const normalizedTipAllocations = computed(() => tipParticipants.value.map(p => ({ employee_id: p.employeeId, amount: Number((tipAllocations.value[p.employeeId] ?? 0).toFixed(2)) })).filter(x => x.amount > 0))

watch([tipParticipants, () => selectedId.value], () => { setEqualTipAllocation(); showTipAdjust.value = false }, { immediate: true })
watch(() => tipAmount.value, () => { if (!tipManual.value) setEqualTipAllocation() })

const splitRemaining = computed(() =>
  paymentMethod.value === 'mixed'
    ? Math.max(0, grandTotal.value - paymentsBreakdown.value.reduce((sum: number, s: any) => sum + (s.currency === 'VES' ? (s.inputAmount || 0) / exchangeRate.value : (s.inputAmount || 0)), 0))
    : 0
)
const isProcessing = computed(() => posIsProcessing.value)
const canPay = computed(() => {
  if (grandTotal.value <= 0) return false
  if (casheaIssue.value) return false
  if (activeSaleType.value === 'direct_service') {
    if (directServicesList.value.length === 0) return false
  }
  if (activeSaleType.value === 'tip') {
    if (!tipEmployeeId.value) return false
  }
  if (activeSaleType.value !== 'retail_only' && tipAmount.value > 0 && tipParticipants.value.length > 0 && Math.abs(tipRemaining.value) >= 0.01) return false
  // Un crédito (entero o una línea del pago mixto) necesita saber a quién se le fía.
  if (hasCreditPortion(paymentMethod.value, paymentsBreakdown.value)) {
    if (activeSaleType.value === 'retail_only') {
      if (!retailClientId.value && (!retailClientSearch.value || !retailClientPhone.value)) return false
    } else if (activeSaleType.value === 'direct_service') {
      if (!directServiceClientId.value && (!directServiceClientSearch.value)) return false
    } else {
      if (!selectedAppointment.value) return false
    }
  }

  if (paymentMethod.value === 'gift_card' && businessStore.features.gift_cards) {
    const activeSet = new Set(activeGiftCards.value.map(g => g.id))
    const hasValidSelected = selectedGiftCardIds.value.some(id => id && (activeSet.size === 0 || activeSet.has(id)))
    if (!hasValidSelected) return false
  }

  if (paymentMethod.value === 'mixed') {
    const total = paymentsBreakdown.value.reduce((sum: number, s: any) => sum + (s.currency === 'VES' ? (s.inputAmount || 0) / exchangeRate.value : (s.inputAmount || 0)), 0)
    if (Math.abs(total - grandTotal.value) >= 0.01 || paymentsBreakdown.value.length === 0) return false
    if (businessStore.features.gift_cards && paymentsBreakdown.value.some((s: any) => s.method === 'gift_card')) {
      if (!validateMixedGiftCardSplits(paymentsBreakdown.value, activeGiftCards.value, exchangeRate.value).valid) return false
    }
    return true
  }
  return true
})

const selectAppointment = (appt: any) => {
  if (selectedAppointment.value?.id === appt.id) { selectedAppointment.value = null; clearCart(); resetPayment(); areProductsIncluded.value = false; return }
  selectedAppointment.value = appt; activeSaleType.value = 'appointment'
  clearCart()
  areProductsIncluded.value = false

  const rawProducts: any[] = []
  if (appt.isGroup && Array.isArray(appt.members)) {
    for (const m of appt.members) {
      const memberProds = Array.isArray(m.associated_products)
        ? m.associated_products
        : (Array.isArray(m.associatedProducts) ? m.associatedProducts : [])
      if (memberProds.length > 0) {
        rawProducts.push(...memberProds)
        break
      }
    }
  } else if (appt.associated_products && Array.isArray(appt.associated_products)) {
    rawProducts.push(...appt.associated_products)
  } else if (appt.associatedProducts && Array.isArray(appt.associatedProducts)) {
    rawProducts.push(...appt.associatedProducts)
  }

  for (const item of rawProducts) {
    const pid = item.productId || item.product_id
    if (!pid) continue
    const qty = Number(item.quantity || 1)
    const uPrice = Number(item.unitPrice ?? item.unit_price ?? item.price ?? 0)
    const uCost = Number(item.unitCost ?? item.unit_cost ?? 0)
    const pName = item.productName || item.product_name || item.name || 'Producto'

    const existing = cart.value.find(c => c.productId === pid)
    if (existing) {
      existing.quantity += qty
      existing.subtotal = existing.unitPrice * existing.quantity
    } else {
      cart.value.push({
        productId: pid,
        productName: pName,
        availableQty: 999,
        variantId: item.variantId || item.variant_id || null,
        variantName: item.variantName || item.variant_name || null,
        quantity: qty,
        unitPrice: uPrice,
        unitCost: uCost,
        subtotal: uPrice * qty,
      })
    }
  }

  setEqualTipAllocation()
}

const onSelectAppointment = (appt: any) => {
  selectAppointment(appt)
  if (selectedAppointment.value && isMobile.value) mobilePaymentOpen.value = true
}

const closeMobilePayment = () => {
  mobilePaymentOpen.value = false
}

const handleMobileProcessPayment = () => {
  if (grandTotal.value <= 0) return
  shouldPrintReceipt.value = false
  showConfirmModal.value = true
}

const handleMobileProcessPaymentPrint = () => {
  if (grandTotal.value <= 0) return
  shouldPrintReceipt.value = true
  showConfirmModal.value = true
}

watch(() => appointments.value, (list) => {
  if (!selectedAppointment.value) return
  const updated = list.find((a: any) => a.id === selectedAppointment.value.id)
  if (updated) {
    selectedAppointment.value = updated
  } else if (activeSaleType.value === 'appointment') {
    selectedAppointment.value = null
    clearCart()
    resetPayment()
    areProductsIncluded.value = false
  }
})
const goToAppointmentInCalendar = (appt: any) => {
  const cita = mapAppointmentToCita(appt)
  posCitaModalRef.value?.open(cita)
}
const startRetailOnly = () => {
  selectedAppointment.value = null; activeSaleType.value = 'retail_only'; clearCart(); resetPayment(); retailClientSearch.value = ''; retailClientPhone.value = ''; retailClientId.value = null; retailClientSuggestions.value = []; retailClientSearchRef.value?.reset(); retailGridRef.value?.reset(); tipAllocations.value = {}; tipManual.value = false; showTipAdjust.value = false; areProductsIncluded.value = false; customTotalAmount.value = null; customTotalCurrency.value = 'USD'; retailDiscountValue.value = 0; activeCatalogOrder.value = null
}
const setTipAllocation = (employeeId: string, value: number) => { tipManual.value = true; tipAllocations.value = { ...tipAllocations.value, [employeeId]: Math.max(0, Number(value || 0)) } }

const retailSaleExtraFields = () => {
  const orderField = activeCatalogOrder.value ? { catalogOrderId: activeCatalogOrder.value.id } : {}
  if (!isTiendaRetail.value || retailCheckout.value.isManualOverride) return orderField
  return {
    ...orderField,
    subtotalAmount: retailCheckout.value.subtotal,
    discountType: retailCheckout.value.discountType,
    discountValue: retailCheckout.value.discountValue,
    discountAmount: retailCheckout.value.discountAmount,
    taxRate: retailCheckout.value.taxRate,
    taxAmount: retailCheckout.value.taxAmount,
  }
}

const handleRetailPayment = async () => {
  const ok = await processDirectSale({
    totalAmount: grandTotal.value,
    products: cart.value,
    exchangeRate: exchangeRate.value,
    clientId: retailClientId.value,
    clientNameInput: !retailClientId.value ? retailClientSearch.value : undefined,
    clientPhoneInput: !retailClientId.value ? retailClientPhone.value : undefined,
    ...retailSaleExtraFields(),
  })
  if (ok) {
    clearCart()
    resetPayment()
    clearCustomTotal()
    retailDiscountValue.value = 0
    activeCatalogOrder.value = null
    retailClientSearch.value = ''
    retailClientPhone.value = ''
    retailClientId.value = null
    retailClientSuggestions.value = []
    retailClientSearchRef.value?.reset()
    retailGridRef.value?.reset()
    mobilePaymentOpen.value = false
  }
}

const handleDirectServicePayment = async () => {
  if (isProcessing.value || directServicesList.value.length === 0) return
  const ok = await processDirectServiceSale({
    services: directServicesList.value.map(s => ({
      serviceId: s.serviceId,
      employeeId: s.employeeId,
      assistantEmployeeId: s.assistantEmployeeId || null,
      price: s.price,
    })),
    clientId: directServiceClientId.value || null,
    serviceAmount: servicePrice.value,
    productsAmount: effectiveProductsTotal.value,
    products: cart.value,
    exchangeRate: exchangeRate.value,
    tipAmount: tipAmount.value,
    giftCards: activeGiftCards.value,
  })
  if (ok) {
    selectedAppointment.value = null
    clearCart()
    resetPayment()
    cancelDirectService()
    mobilePaymentOpen.value = false
  }
}

const showConfirmModal = ref(false)
const shouldPrintReceipt = ref(false)
const showPrinterSettings = ref(false)

const receiptBranchName = computed(() => {
  if (!businessStore.isMultiBranch || businessStore.branches.length <= 1) {
    return undefined
  }
  const branch = businessStore.branches.find(b => b.id === branchId.value)
  if (!branch?.name) return undefined

  const bName = (businessStore.business?.name || '').trim().toLowerCase()
  const brName = branch.name.trim().toLowerCase()

  if (brName === bName || brName.includes(bName) || brName === 'principal' || brName === 'sucursal principal') {
    return undefined
  }

  return branch.name
})

const confirmClientName = computed(() => {
  if (activeSaleType.value === 'retail_only') {
    return retailClientSearch.value?.trim() || null
  }
  if (activeSaleType.value === 'direct_service') {
    return directServiceClientSearch.value?.trim() || null
  }
  const appt = selectedAppointment.value
  if (!appt) return null
  return appt.client?.full_name || appt.clients?.full_name || appt.client_name || appt.client_full_name || null
})

const confirmEmployeeName = computed(() => {
  if (activeSaleType.value === 'direct_service') {
    if (directServicesList.value.length === 0) return authStore.profile?.full_name || null
    const names = [...new Set(directServicesList.value.map(s => s.employeeName).filter(Boolean))]
    return names.length > 0 ? names.join(', ') : (authStore.profile?.full_name || null)
  }

  if (activeSaleType.value === 'appointment' && selectedAppointment.value) {
    const appt = selectedAppointment.value
    if (appt.isGroup && Array.isArray(appt.members) && appt.members.length > 0) {
      const names = [...new Set(appt.members.map((m: any) => m.employeeName).filter(Boolean))]
      return names.length > 0 ? names.join(', ') : null
    }
    const empName = appt.employee_profile?.full_name ?? appt.profiles?.full_name ?? appt.employee_name
    const asstName = appt.assistant_profile?.full_name ?? appt.assistant_name
    if (empName && asstName) return `${empName} (+ ${asstName})`
    return empName || authStore.profile?.full_name || null
  }

  return authStore.profile?.full_name || null
})

const handleProcessPayment = () => { 
  if (grandTotal.value > 0) {
    shouldPrintReceipt.value = false
    showConfirmModal.value = true 
  }
}

const handleProcessPaymentPrint = () => {
  if (grandTotal.value > 0) {
    shouldPrintReceipt.value = true
    showConfirmModal.value = true
  }
}

const cancelPayment = () => { showConfirmModal.value = false }

const handleStandaloneTip = async () => {
  if (!tipEmployeeId.value || tipAmount.value <= 0) return
  const result = await processStandaloneTip({
    employeeId: tipEmployeeId.value,
    tipAmount: tipAmount.value,
    tipCurrency: tipCurrency.value,
    method: paymentMethod.value,
    notes: paymentNotes.value,
    exchangeRate: exchangeRate.value,
    paymentsBreakdown: paymentsBreakdown.value,
  })
  if (result.success) {
    cancelTip()
    if (isMobile.value) mobilePaymentOpen.value = false
  }
}

/**
 * Receipt product lines. When the cashier overrode the total manually (retail only), the lines are
 * rescaled proportionally so they add up to the price actually charged — otherwise the ticket shows
 * the catalog price on the line and a different amount on the total. The last line absorbs the
 * rounding remainder. Without an override this is exactly the previous behaviour.
 */
const receiptProductLines = () => {
  const lines = cart.value
  const overridden = !businessStore.features.agenda
    && activeSaleType.value === 'retail_only'
    && customTotalAmount.value != null && customTotalAmount.value > 0
  const base = effectiveProductsTotal.value
  if (!overridden || base <= 0 || lines.length === 0) {
    return lines.map(c => ({ name: c.productName, qty: c.quantity, price: c.unitPrice }))
  }
  let remaining = grandTotal.value
  return lines.map((c, i) => {
    const lineTotal = i === lines.length - 1
      ? remaining
      : Number(((c.unitPrice * c.quantity / base) * grandTotal.value).toFixed(2))
    remaining = Number((remaining - lineTotal).toFixed(2))
    return { name: c.productName, qty: c.quantity, price: lineTotal }
  })
}

const clearCustomTotal = () => {
  customTotalAmount.value = null
  customTotalCurrency.value = 'USD'
}

// A manual price only makes sense for the items it was typed for: an emptied cart starts clean.
watch(() => cart.value.length, (len) => {
  if (len === 0) {
    clearCustomTotal()
    retailDiscountValue.value = 0
    activeCatalogOrder.value = null
  }
})

const performPrintReceipt = async (transactions?: Array<{ id: string, receipt_code?: string }>) => {
  if (!shouldPrintReceipt.value) return
  
  const tx = transactions && transactions.length > 0 ? transactions[0] : undefined
  const txId = tx?.id

  let servicesList: any[] = []
  if (activeSaleType.value === 'direct_service') {
    servicesList = directServicesList.value.map(s => ({ name: s.serviceName, qty: 1, price: Number(s.price) }))
  } else if (selectedAppointment.value) {
    const appt = selectedAppointment.value
    if (appt.isGroup && Array.isArray(appt.members)) {
      servicesList = appt.members.map((m: any) => ({
        name: m.serviceName,
        qty: 1,
        price: Number(m.price)
      }))
    } else {
      servicesList = [{
        name: appt.service?.name ?? appt.services?.name ?? 'Servicio',
        qty: 1,
        price: servicePrice.value
      }]
    }
  }

  const isRetailCheckout = isTiendaRetail.value && !retailCheckout.value.isManualOverride
  const receiptDiscount = isRetailCheckout ? retailCheckout.value.discountAmount : discountAmount.value
  const receiptTax = isRetailCheckout ? retailCheckout.value.taxAmount : 0
  const receiptTaxRate = isRetailCheckout && receiptTax > 0 ? retailCheckout.value.taxRate : undefined
  const receiptSubtotal = isRetailCheckout
    ? retailCheckout.value.subtotal
    : grandTotal.value - tipAmount.value + discountAmount.value

  const data: ReceiptData = {
    businessName: businessStore.business?.name ?? 'Negocio',
    branchName: receiptBranchName.value,
    receiptNumber: tx?.receipt_code || (txId ? txId.substring(0, 8).toUpperCase() : undefined),
    date: new Date().toLocaleString('es-VE'),
    clientName: confirmClientName.value || undefined,
    employeeName: confirmEmployeeName.value || undefined,
    services: servicesList,
    products: receiptProductLines(),
    subtotal: receiptSubtotal,
    discount: receiptDiscount > 0 ? receiptDiscount : undefined,
    tax: receiptTax > 0 ? receiptTax : undefined,
    taxRate: receiptTaxRate,
    tip: tipAmount.value > 0 ? tipAmount.value : undefined,
    total: grandTotal.value,
    method: paymentMethod.value,
    currency: 'VES',
    exchangeRate: exchangeRate.value
  }
  
  await printReceipt(data, `Factura_${data.receiptNumber ?? Date.now()}.txt`)
  shouldPrintReceipt.value = false
}

const confirmPayment = async (shouldPrint?: boolean) => {
  // Un cobro ya en marcha no se envía otra vez (doble toque): duplicaba el cobro y la comisión.
  if (isProcessing.value) return
  if (shouldPrint !== undefined) shouldPrintReceipt.value = shouldPrint
  showConfirmModal.value = false
  if (activeSaleType.value === 'retail_only' || (activeSaleType.value === 'appointment' && !selectedAppointment.value && cart.value.length > 0)) { 
    const result = await processDirectSale({
      totalAmount: grandTotal.value,
      products: cart.value,
      exchangeRate: exchangeRate.value,
      clientId: retailClientId.value,
      clientNameInput: !retailClientId.value ? retailClientSearch.value : undefined,
      clientPhoneInput: !retailClientId.value ? retailClientPhone.value : undefined,
      giftCards: activeGiftCards.value,
      ...retailSaleExtraFields(),
    })
    if (result.success) {
      performPrintReceipt(result.transactions)
      clearCart()
      resetPayment()
      clearCustomTotal()
      retailDiscountValue.value = 0
      activeCatalogOrder.value = null
      retailClientSearch.value = ''
      retailClientPhone.value = ''
      retailClientId.value = null
      retailClientSuggestions.value = []
      retailClientSearchRef.value?.reset()
      retailGridRef.value?.reset()
      mobilePaymentOpen.value = false
    }
    return 
  }
  if (activeSaleType.value === 'direct_service') { 
    if (isProcessing.value || directServicesList.value.length === 0) return
    const result = await processDirectServiceSale({
      services: directServicesList.value.map(s => ({
        serviceId: s.serviceId,
        employeeId: s.employeeId,
        assistantEmployeeId: s.assistantEmployeeId || null,
        price: s.price,
      })),
      clientId: directServiceClientId.value || null,
      serviceAmount: servicePrice.value,
      productsAmount: effectiveProductsTotal.value,
      products: cart.value,
      exchangeRate: exchangeRate.value,
      tipAmount: tipAmount.value,
      giftCards: activeGiftCards.value,
    })
    if (result.success) {
      performPrintReceipt(result.transactions)
      selectedAppointment.value = null
      clearCart()
      resetPayment()
      cancelDirectService()
      mobilePaymentOpen.value = false
    }
    return 
  }
  if (!selectedAppointment.value) return
  const appt = selectedAppointment.value
  const result = await processPayment({
    appointmentId: appt.id,
    serviceAmount: servicePrice.value,
    products: cart.value,
    exchangeRate: exchangeRate.value,
    tipAmount: tipAmount.value,
    productsAmount: effectiveProductsTotal.value,
    isGroup: !!(appt.isGroup && appt.groupIds?.length > 1),
    groupIds: appt.groupIds,
    members: appt.members,
    groupPrice: appt.groupPrice,
    tipAllocations: tipAllocations.value,
    giftCards: activeGiftCards.value,
  })
  if (result.success) { 
    performPrintReceipt(result.transactions)
    selectedAppointment.value = null; clearCart(); resetPayment(); areProductsIncluded.value = false; mobilePaymentOpen.value = false 
  }
}

const { handleSaveCita, handleDeleteCita } = useAppointmentMutations({
  businessId,
  createdBy: computed(() => authStore.profile?.id),
  modalRef: posCitaModalRef,
})

const tryAutoSelect = () => {
  const id = route.query.appointmentId as string | undefined
  if (!id) {
    if (sessionStorage.getItem('posPrefill')) {
      startRetailOnly()
      applyPrefill()
    }
    return
  }
  if (appointments.value.length === 0) return
  const found = appointments.value.find((a: any) =>
    a.id === id || (a.groupIds && a.groupIds.includes(id)),
  )
  if (found) {
    selectAppointment(found)
    if (isMobile.value) mobilePaymentOpen.value = true
    applyPrefill()
    router.replace({ query: {} })
  }
}

const applyPrefill = () => {
  const raw = sessionStorage.getItem('posPrefill')
  if (!raw) return
  sessionStorage.removeItem('posPrefill')

  let prefill: any
  try { prefill = JSON.parse(raw) } catch { return }
  if (!prefill) return

  const method = prefill.paymentMethod as PaymentMethod
  const isMixed = method === 'mixed' || (prefill.breakdown && prefill.breakdown.length > 1)

  paymentMethod.value = isMixed ? 'mixed' : method
  otherCurrency.value = prefill.paymentCurrency

  if (isMixed && prefill.breakdown && prefill.breakdown.length > 0) {
    paymentsBreakdown.value = [...prefill.breakdown]
  } else if (!isMixed && prefill.breakdown && prefill.breakdown.length === 1) {
    const b = prefill.breakdown[0]
    paymentMethod.value = b.method as PaymentMethod
    otherCurrency.value = b.currency
    if (b.method === 'gift_card') {
      const gcId = b.gift_card_id ?? b.giftCardId
      selectedGiftCardIds.value = gcId ? [gcId] : ['']
    }
  } else if (method === 'gift_card' && Array.isArray(prefill.breakdown) && prefill.breakdown.length > 0) {
    const ids = prefill.breakdown
      .filter((b: any) => b.method === 'gift_card')
      .map((b: any) => b.gift_card_id ?? b.giftCardId)
      .filter(Boolean)
    selectedGiftCardIds.value = ids.length > 0 ? ids : ['']
  } else {
    paymentsBreakdown.value = []
  }

  tipAmount.value = prefill.tipAmount ?? 0
  paymentNotes.value = prefill.notes ?? ''

  if (prefill.clientName) {
    retailClientSearch.value = prefill.clientName
  }

  if (prefill.products && prefill.products.length > 0) {
    clearCart()
    for (const p of prefill.products) {
      cart.value.push({
        productId: p.productId,
        productName: p.productName,
        variantId: null,
        variantName: null,
        quantity: p.quantity,
        unitPrice: p.unitCost,
        unitCost: p.unitCost,
        subtotal: p.unitCost * p.quantity,
        availableQty: 999,
      })
    }
  }
}

watch(appointments, () => { tryAutoSelect() }, { immediate: true })
watch(() => route.query.appointmentId, async (newId) => {
  if (!newId) return
  await nextTick()
  let found = appointments.value.find((a: any) =>
    a.id === newId || (a.groupIds && a.groupIds.includes(newId)),
  )
  if (!found) {
    await refetchAppointments()
    await nextTick()
    found = appointments.value.find((a: any) =>
      a.id === newId || (a.groupIds && a.groupIds.includes(newId)),
    )
  }
  if (found) {
    selectAppointment(found)
    if (isMobile.value) mobilePaymentOpen.value = true
    applyPrefill()
    router.replace({ query: {} })
  }
}, { immediate: true })
</script>
