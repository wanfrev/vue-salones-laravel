<template>
  <div class="relative w-full">
    <!-- Selected client chip -->
    <div
      v-if="selectedClient"
      class="flex items-center justify-between gap-2 rounded-lg border border-primary/30 bg-[var(--color-nav-active)] px-3 py-2"
    >
      <div class="min-w-0 flex-1">
        <div class="flex items-center gap-1.5 min-w-0">
          <span class="truncate text-sm font-semibold text-text">{{ selectedClient.full_name }}</span>
          <span
            v-if="selectedClient.client_code"
            class="shrink-0 rounded bg-primary/15 px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wide text-primary"
          >
            {{ selectedClient.client_code }}
          </span>
        </div>
        <p class="truncate text-xs text-text-muted">
          <span v-if="selectedClient.document_id">CI: {{ selectedClient.document_id }}</span>
          <span v-if="selectedClient.document_id && selectedClient.phone"> · </span>
          <span v-if="selectedClient.phone">{{ selectedClient.phone }}</span>
        </p>
      </div>
      <button
        type="button"
        aria-label="Quitar cliente"
        class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md text-text-muted transition-colors hover:bg-surface hover:text-text"
        @click="clearSelectedClient"
      >
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
        </svg>
      </button>
    </div>

    <!-- Search input + always-visible "+ Nuevo" button -->
    <template v-else>
      <div class="flex items-center gap-2">
        <div class="relative min-w-0 flex-1">
          <input
            v-model="localClientSearch"
            type="text"
            :placeholder="`Buscar ${clientLabelLower} por nombre, cédula o teléfono (opcional)...`"
            class="w-full rounded-md border border-border bg-surface pl-9 pr-3 py-2 text-sm text-text outline-none transition-theme placeholder:text-text-muted focus:border-primary focus:ring-2 focus:ring-primary/15"
            @focus="showClientDropdown = true"
            @blur="onClientBlur"
            @input="onClientInput"
          />
          <div class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-text-muted">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
          </div>
        </div>

        <button
          type="button"
          class="shrink-0 inline-flex items-center gap-1 rounded-md border border-primary/35 bg-[var(--color-nav-active)] px-2.5 py-2 text-xs font-semibold text-[var(--color-nav-active-text)] transition-colors hover:bg-primary/15"
          :title="`Crear nuevo ${clientLabelLower}`"
          @click="openCreateModal"
        >
          <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
          </svg>
          <span>Nuevo</span>
        </button>
      </div>

      <div
        v-if="showClientDropdown && (clientSuggestions.length > 0 || trimmedSearch.length >= 2)"
        class="absolute z-50 mt-1 w-full rounded-lg border border-border bg-surface shadow-md max-h-60 overflow-y-auto touch-pan-y overscroll-contain"
        style="overflow-x: clip; -webkit-overflow-scrolling: touch;"
      >
        <button
          v-for="client in clientSuggestions"
          :key="client.id"
          type="button"
          class="flex w-full items-center gap-2 px-3 py-2 text-left text-sm transition-colors hover:bg-bg-secondary border-b border-border last:border-b-0"
          @mousedown.prevent="onSelectClient(client)"
        >
          <div class="flex-1 min-w-0">
            <div class="flex items-center gap-1.5 min-w-0">
              <span class="text-text truncate">{{ client.full_name }}</span>
              <span
                v-if="client.client_code"
                class="shrink-0 rounded px-1 py-0.5 text-[9px] font-bold uppercase tracking-wide text-primary bg-primary/10"
              >
                {{ client.client_code }}
              </span>
            </div>
            <p class="truncate text-xs text-text-muted">
              <span v-if="client.document_id">CI: {{ client.document_id }}</span>
              <span v-if="client.document_id && client.phone"> · </span>
              <span v-if="client.phone">{{ client.phone }}</span>
            </p>
          </div>
        </button>

        <button
          v-if="trimmedSearch.length >= 2"
          type="button"
          class="flex w-full items-center gap-1.5 px-3 py-2.5 text-left text-xs font-semibold text-primary transition-colors hover:bg-primary/10 border-t border-border"
          @mousedown.prevent="openCreateModal"
        >
          <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
          </svg>
          <span class="truncate">Crear "{{ trimmedSearch }}" como nuevo {{ clientLabelLower }}</span>
        </button>
      </div>

      <input
        v-if="showInlinePhoneFallback && localClientSearch"
        v-model="localClientPhone"
        type="text"
        placeholder="Teléfono (opcional)..."
        class="mt-2 w-full rounded-md border border-border bg-surface pl-3 pr-3 py-2 text-sm text-text outline-none transition-theme placeholder:text-text-muted focus:border-primary focus:ring-2 focus:ring-primary/15"
        @input="$emit('update:client-phone', localClientPhone)"
      />
    </template>

    <QuickCreateClientModal
      :show="showCreateModal"
      :initial-name="prefill.fullName"
      :initial-document-id="prefill.documentId"
      :initial-phone="prefill.phone"
      :branch-id="branchId"
      @close="showCreateModal = false"
      @created="handleClientCreated"
    />
  </div>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import { useBusinessStore } from '../../store/business'
import type { QuickClientResult } from '../../services/clientesService'
import { prefillQuickClientFromQuery } from '../../business/posQuickClient'
import QuickCreateClientModal from './QuickCreateClientModal.vue'

const businessStore = useBusinessStore()

const props = withDefaults(defineProps<{
  clientSuggestions: QuickClientResult[]
  branchId?: string | null
  showInlinePhoneFallback?: boolean
}>(), {
  branchId: null,
  showInlinePhoneFallback: true,
})

const emit = defineEmits<{
  'select-client': [client: QuickClientResult]
  'clear-client': []
  'search-clients': [query: string]
  'update:client-name': [name: string]
  'update:client-phone': [phone: string]
}>()

const clientLabelLower = computed(() => businessStore.terminology.client.toLowerCase())

const localClientSearch = ref('')
const localClientPhone = ref('')
const selectedClient = ref<QuickClientResult | null>(null)
const showClientDropdown = ref(false)
const showCreateModal = ref(false)
const prefill = ref({ fullName: '', documentId: '', phone: '' })
let clientTimeout: ReturnType<typeof setTimeout> | null = null

const trimmedSearch = computed(() => localClientSearch.value.trim())

const onClientBlur = () => {
  setTimeout(() => { showClientDropdown.value = false }, 150)
}

const onClientInput = () => {
  selectedClient.value = null
  emit('update:client-name', localClientSearch.value)
  if (clientTimeout) clearTimeout(clientTimeout)
  const q = localClientSearch.value.trim()
  if (q.length < 1) {
    showClientDropdown.value = false
    return
  }
  showClientDropdown.value = true
  clientTimeout = setTimeout(() => emit('search-clients', q), 200)
}

const applySelectedClient = (client: QuickClientResult) => {
  selectedClient.value = client
  localClientSearch.value = client.full_name
  localClientPhone.value = client.phone
  showClientDropdown.value = false
  emit('select-client', client)
}

const onSelectClient = (client: QuickClientResult) => {
  applySelectedClient(client)
}

const clearSelectedClient = () => {
  selectedClient.value = null
  localClientSearch.value = ''
  localClientPhone.value = ''
  showClientDropdown.value = false
  emit('clear-client')
}

const openCreateModal = () => {
  if (clientTimeout) clearTimeout(clientTimeout)
  showClientDropdown.value = false
  prefill.value = prefillQuickClientFromQuery(localClientSearch.value, localClientPhone.value)
  showCreateModal.value = true
}

const handleClientCreated = (client: QuickClientResult) => {
  showCreateModal.value = false
  applySelectedClient(client)
}

defineExpose({
  reset() {
    if (clientTimeout) clearTimeout(clientTimeout)
    localClientSearch.value = ''
    localClientPhone.value = ''
    selectedClient.value = null
    showClientDropdown.value = false
    showCreateModal.value = false
  },
  /** Impose a client from the parent — used when resuming a held sale or loading a catalog order. */
  setClient({
    id,
    name,
    phone,
    documentId,
    clientCode,
  }: {
    id?: string | null
    name: string
    phone: string
    documentId?: string | null
    clientCode?: string | null
  }) {
    if (clientTimeout) clearTimeout(clientTimeout)
    showClientDropdown.value = false
    localClientSearch.value = name
    localClientPhone.value = phone
    if (id) {
      selectedClient.value = {
        id,
        full_name: name,
        phone,
        client_code: clientCode ?? null,
        document_id: documentId ?? null,
      }
    } else {
      selectedClient.value = null
    }
  },
})
</script>
