<template>
  <ModalBase
    :is-open="isOpen"
    title="Catálogo público y marca"
    subtitle="Personaliza tu tienda online con tu logo, colores y link propio"
    icon="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 100 4 2 2 0 000-4z"
    size="lg"
    :is-loading="isSaving"
    confirm-text="Guardar cambios"
    @close="close"
    @confirm="handleSubmit"
  >
    <div class="space-y-4">
      <!-- Tabs subrayadas -->
      <div class="flex gap-1 border-b border-border-subtle">
        <button
          type="button"
          class="relative px-3.5 py-2.5 text-sm font-medium transition-colors"
          :class="activeTab === 'general' ? 'text-primary' : 'text-text-muted hover:text-text'"
          @click="activeTab = 'general'"
        >
          General y link
          <span v-if="activeTab === 'general'" class="absolute inset-x-2 bottom-0 h-0.5 rounded-full bg-primary" />
        </button>
        <button
          type="button"
          class="relative px-3.5 py-2.5 text-sm font-medium transition-colors"
          :class="activeTab === 'branding' ? 'text-primary' : 'text-text-muted hover:text-text'"
          @click="activeTab = 'branding'"
        >
          Logo, colores y diseño
          <span v-if="activeTab === 'branding'" class="absolute inset-x-2 bottom-0 h-0.5 rounded-full bg-primary" />
        </button>
      </div>

      <!-- TAB 1: General y Link -->
      <div v-show="activeTab === 'general'" class="space-y-4">
        <FormToggle
          v-model="form.catalog_enabled"
          label="Activar catálogo público"
          description="Habilita el link público para que los clientes vean los productos marcados para catálogo"
        />

        <!-- Link público -->
        <div class="rounded-xl border border-border bg-bg-secondary/40 p-3.5 space-y-2.5">
          <div class="flex items-center justify-between gap-2">
            <span class="text-xs font-semibold uppercase tracking-wider text-text-muted">Link de tu catálogo</span>
            <span
              class="inline-flex items-center gap-1.5 text-xs font-semibold"
              :class="form.catalog_enabled ? 'text-success' : 'text-text-muted'"
            >
              <span class="h-1.5 w-1.5 rounded-full" :class="form.catalog_enabled ? 'bg-success' : 'bg-text-muted'" />
              {{ form.catalog_enabled ? 'Activo' : 'Desactivado' }}
            </span>
          </div>

          <div v-if="businessStore.isMultiBranch && businessStore.branches.length > 1" class="flex items-center gap-2">
            <label class="text-xs text-text-secondary shrink-0">Sucursal del link:</label>
            <select
              v-model="selectedBranchForLink"
              class="flex-1 rounded-lg border border-border bg-surface px-2.5 py-1.5 text-xs text-text outline-none focus:border-primary"
            >
              <option value="">Todas (el cliente elige)</option>
              <option v-for="b in businessStore.branches" :key="b.id" :value="b.id">{{ b.name }}</option>
            </select>
          </div>

          <div class="flex items-center gap-2">
            <input
              type="text"
              readonly
              :value="catalogUrl"
              class="min-w-0 flex-1 rounded-lg border border-border bg-surface px-3 py-2 font-mono text-xs text-text outline-none"
            />
            <button
              type="button"
              @click="copyLink"
              class="shrink-0 rounded-lg bg-primary px-3 py-2 text-xs font-semibold text-text-inverse transition-colors hover:bg-primary-hover"
            >
              {{ copied ? 'Copiado' : 'Copiar' }}
            </button>
            <a
              v-if="form.catalog_enabled"
              :href="catalogUrl"
              target="_blank"
              rel="noopener"
              class="shrink-0 rounded-lg border border-border bg-surface px-2.5 py-2 text-xs font-medium text-text-secondary transition-colors hover:bg-bg-secondary hover:text-text"
              title="Abrir catálogo en nueva pestaña"
            >
              Abrir
            </a>
          </div>
          <p class="text-[11px] text-text-muted">
            En <strong>Inventario</strong> activa el ícono de ojo en cada producto que quieras mostrar.
          </p>
        </div>

        <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
          <FormInput
            v-model="form.whatsapp_phone"
            label="WhatsApp para pedidos"
            placeholder="Ej: 584141234567"
          />
          <FormInput
            v-model="form.instagram_handle"
            label="Instagram (opcional)"
            placeholder="Ej: @mitienda"
          />
          <FormInput
            v-model="form.business_hours"
            label="Horario de atención (opcional)"
            placeholder="Ej: Lun–Sáb 9:00 AM – 7:00 PM"
          />
          <FormInput
            v-model="form.welcome_message"
            label="Descripción corta / bio (opcional)"
            placeholder="Ej: Envíos a toda la ciudad"
          />
        </div>

        <div class="rounded-xl border border-border bg-bg/60 px-4 divide-y divide-border-subtle">
          <div class="py-3">
            <FormToggle
              v-model="form.allow_pickup"
              label="Permitir retiro en tienda"
              description="El cliente puede solicitar retirar su pedido en el local"
            />
          </div>
          <div class="py-3">
            <FormToggle
              v-model="form.allow_delivery"
              label="Permitir envío / delivery"
              description="El cliente puede indicar su dirección de entrega"
            />
          </div>
          <div class="py-3">
            <FormToggle
              v-model="form.show_ves_prices"
              label="Mostrar precios también en Bs"
              description="Calculados con la tasa del día configurada en tu negocio"
            />
          </div>
          <div class="py-3">
            <FormToggle
              v-model="form.show_stock_count"
              label="Mostrar cantidad exacta en stock"
              description="Si está apagado, solo mostrará Disponible o Agotado"
            />
          </div>
        </div>
      </div>

      <!-- TAB 2: Logo, Colores y Diseño -->
      <div v-show="activeTab === 'branding'">
        <CatalogBrandingFields
          :business-name="businessStore.business?.name || 'Tu tienda'"
          :welcome-message="form.welcome_message"
          :logo-url="businessStore.business?.catalog_logo_url ?? null"
          :banner-url="businessStore.business?.catalog_banner_url ?? null"
          v-model:brand-color="form.brand_color"
          v-model:theme-mode="form.theme_mode"
          v-model:layout-mode="form.layout_mode"
          :uploading-logo="uploadingLogo"
          :uploading-banner="uploadingBanner"
          @upload-media="handleUploadMedia"
          @delete-media="handleDeleteMedia"
        />
      </div>
    </div>
  </ModalBase>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useModal } from '../../composables/common/useModal'
import { useNotification } from '../../composables/common/useNotification'
import { useBusinessStore } from '../../store/business'
import { useAuthStore } from '../../store/auth'
import { apiRequest } from '../../lib/api'
import {
  DEFAULT_BRAND_COLOR,
  type CatalogLayoutMode,
  type CatalogThemeMode,
} from '../../business/catalogBranding'
import {
  deleteBusinessCatalogMedia,
  uploadBusinessCatalogMedia,
} from '../../services/catalogService'
import type { Business } from '../../types/database'
import ModalBase from '../common/ModalBase.vue'
import { FormInput, FormToggle } from '../forms'
import CatalogBrandingFields from './CatalogBrandingFields.vue'

const MODAL_ID = 'catalog-settings-modal'
const { isOpen, close } = useModal(MODAL_ID)
const { success, error: showError } = useNotification()
const businessStore = useBusinessStore()
const authStore = useAuthStore()

const activeTab = ref<'general' | 'branding'>('general')
const isSaving = ref(false)
const uploadingLogo = ref(false)
const uploadingBanner = ref(false)
const copied = ref(false)
const selectedBranchForLink = ref('')

const form = ref({
  catalog_enabled: false,
  welcome_message: '',
  whatsapp_phone: '',
  instagram_handle: '',
  business_hours: '',
  brand_color: DEFAULT_BRAND_COLOR,
  theme_mode: 'light' as CatalogThemeMode,
  layout_mode: 'grid' as CatalogLayoutMode,
  allow_pickup: true,
  allow_delivery: true,
  show_ves_prices: true,
  show_stock_count: false,
})

const catalogUrl = computed(() => {
  const slug = businessStore.business?.slug || ''
  const origin = typeof window !== 'undefined' ? window.location.origin : ''
  const base = `${origin}/catalogo/${slug}`
  return selectedBranchForLink.value ? `${base}?sucursal=${selectedBranchForLink.value}` : base
})

watch(isOpen, (open) => {
  if (!open) return
  activeTab.value = 'general'
  copied.value = false
  const biz = businessStore.business
  const cfg = biz?.catalog_config ?? {}
  form.value = {
    catalog_enabled: Boolean(biz?.catalog_enabled ?? false),
    welcome_message: cfg.welcome_message ?? '',
    whatsapp_phone: cfg.whatsapp_phone ?? biz?.phone ?? '',
    instagram_handle: cfg.instagram_handle ?? '',
    business_hours: cfg.business_hours ?? '',
    brand_color: cfg.brand_color || DEFAULT_BRAND_COLOR,
    theme_mode: (cfg.theme_mode as CatalogThemeMode) || 'light',
    layout_mode: (cfg.layout_mode as CatalogLayoutMode) || 'grid',
    allow_pickup: cfg.allow_pickup ?? true,
    allow_delivery: cfg.allow_delivery ?? true,
    show_ves_prices: cfg.show_ves_prices ?? true,
    show_stock_count: cfg.show_stock_count ?? false,
  }
  selectedBranchForLink.value = businessStore.currentBranchId ?? ''
})

const copyLink = async () => {
  try {
    await navigator.clipboard.writeText(catalogUrl.value)
    copied.value = true
    success('Link del catálogo copiado')
    setTimeout(() => { copied.value = false }, 2500)
  } catch {
    showError('No se pudo copiar automáticamente. Cópialo desde el campo.')
  }
}

const handleUploadMedia = async (type: 'logo' | 'banner', file: File) => {
  if (!authStore.businessId) return
  if (file.size > 5 * 1024 * 1024) {
    showError('La imagen supera el máximo de 5 MB.')
    return
  }

  const flag = type === 'logo' ? uploadingLogo : uploadingBanner
  flag.value = true
  try {
    const updated = await uploadBusinessCatalogMedia(authStore.businessId, type, file)
    businessStore.updateBusiness({
      catalog_config: updated.catalog_config,
      catalog_logo_url: updated.catalog_logo_url,
      catalog_banner_url: updated.catalog_banner_url,
    })
    success(type === 'logo' ? 'Logo actualizado' : 'Portada actualizada')
  } catch (err: any) {
    showError(err?.message || 'No se pudo subir la imagen')
  } finally {
    flag.value = false
  }
}

const handleDeleteMedia = async (type: 'logo' | 'banner') => {
  if (!authStore.businessId) return
  const flag = type === 'logo' ? uploadingLogo : uploadingBanner
  flag.value = true
  try {
    const updated = await deleteBusinessCatalogMedia(authStore.businessId, type)
    businessStore.updateBusiness({
      catalog_config: updated.catalog_config,
      catalog_logo_url: updated.catalog_logo_url,
      catalog_banner_url: updated.catalog_banner_url,
    })
    success(type === 'logo' ? 'Logo eliminado' : 'Portada eliminada')
  } catch (err: any) {
    showError(err?.message || 'No se pudo eliminar la imagen')
  } finally {
    flag.value = false
  }
}

const handleSubmit = async () => {
  if (isSaving.value) return
  if (!form.value.allow_pickup && !form.value.allow_delivery) {
    showError('Activa al menos una modalidad: retiro en tienda o delivery.')
    return
  }

  isSaving.value = true
  try {
    const payload = {
      catalog_enabled: form.value.catalog_enabled,
      catalog_config: {
        welcome_message: form.value.welcome_message.trim() || null,
        whatsapp_phone: form.value.whatsapp_phone.trim() || null,
        instagram_handle: form.value.instagram_handle.trim() || null,
        business_hours: form.value.business_hours.trim() || null,
        brand_color: form.value.brand_color || DEFAULT_BRAND_COLOR,
        theme_mode: form.value.theme_mode,
        layout_mode: form.value.layout_mode,
        allow_pickup: form.value.allow_pickup,
        allow_delivery: form.value.allow_delivery,
        show_ves_prices: form.value.show_ves_prices,
        show_stock_count: form.value.show_stock_count,
      },
    }

    const saved = await apiRequest<Business>('PUT', `/businesses/${authStore.businessId}`, payload)
    businessStore.updateBusiness({
      catalog_enabled: saved.catalog_enabled,
      catalog_config: saved.catalog_config,
      catalog_logo_url: saved.catalog_logo_url,
      catalog_banner_url: saved.catalog_banner_url,
    })
    success('Configuración del catálogo guardada')
    close()
  } catch (err: any) {
    showError(err?.message || 'Error al guardar configuración del catálogo')
  } finally {
    isSaving.value = false
  }
}

const open = () => useModal(MODAL_ID).open()
defineExpose({ open, close })
</script>
