<template>
  <div class="space-y-4">
    <!-- Vista previa en vivo del encabezado de la tienda -->
    <div
      class="overflow-hidden rounded-xl border border-border transition-colors"
      :class="previewDark ? 'bg-zinc-950 text-zinc-100' : 'bg-white text-zinc-900'"
    >
      <div
        class="relative h-20 w-full overflow-hidden"
        :style="!resolvedBanner ? { background: `linear-gradient(135deg, ${brandColor}, ${brandColor}cc)` } : {}"
      >
        <img
          v-if="resolvedBanner"
          :src="resolvedBanner"
          alt="Portada"
          class="h-full w-full object-cover"
        />
        <div v-if="resolvedBanner" class="absolute inset-0 bg-gradient-to-t from-black/50 via-black/15 to-transparent" />
      </div>
      <div class="relative flex items-center gap-3 px-3.5 pb-3 pt-2">
        <div
          class="-mt-8 flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-xl border-2 shadow-sm text-sm font-bold"
          :class="previewDark ? 'border-zinc-950' : 'border-white'"
          :style="!resolvedLogo ? { backgroundColor: brandColor, color: contrastText } : { backgroundColor: '#ffffff' }"
        >
          <img v-if="resolvedLogo" :src="resolvedLogo" :alt="businessName" class="h-full w-full object-cover" />
          <span v-else>{{ initials }}</span>
        </div>
        <div class="min-w-0 flex-1">
          <p class="truncate text-sm font-bold">{{ businessName }}</p>
          <p class="truncate text-[11px] opacity-65">
            {{ welcomeMessage || 'Vista previa de tu catálogo público' }}
          </p>
        </div>
        <span
          class="shrink-0 rounded-lg px-2.5 py-1 text-[10px] font-semibold"
          :style="{ backgroundColor: brandColor, color: contrastText }"
        >
          Carrito
        </span>
      </div>
    </div>

    <!-- Logo y Portada -->
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
      <!-- Logo -->
      <div class="rounded-xl border border-border bg-bg-secondary/30 p-3 space-y-2">
        <p class="text-xs font-semibold text-text">Logo de tu tienda</p>
        <p class="text-[11px] text-text-muted">Cuadrado (ej. 512×512) · máx. 5 MB</p>
        <div class="flex items-center gap-2 pt-0.5">
          <label
            class="cursor-pointer rounded-lg border border-border bg-surface px-2.5 py-1.5 text-xs font-semibold text-text transition-colors hover:bg-bg-secondary"
            :class="uploadingLogo ? 'pointer-events-none opacity-50' : ''"
          >
            {{ uploadingLogo ? 'Subiendo...' : (resolvedLogo ? 'Cambiar logo' : 'Subir logo') }}
            <input
              type="file"
              accept="image/jpeg,image/png,image/webp,image/heic,image/heif"
              class="hidden"
              :disabled="uploadingLogo"
              @change="onFilePick('logo', $event)"
            />
          </label>
          <button
            v-if="resolvedLogo"
            type="button"
            :disabled="uploadingLogo"
            class="rounded-lg px-2 py-1.5 text-xs font-medium text-danger hover:bg-danger/10 disabled:opacity-50"
            @click="$emit('deleteMedia', 'logo')"
          >
            Quitar
          </button>
        </div>
      </div>

      <!-- Portada / Banner -->
      <div class="rounded-xl border border-border bg-bg-secondary/30 p-3 space-y-2">
        <p class="text-xs font-semibold text-text">Portada / Banner (opcional)</p>
        <p class="text-[11px] text-text-muted">Horizontal (ej. 1200×400) · máx. 5 MB</p>
        <div class="flex items-center gap-2 pt-0.5">
          <label
            class="cursor-pointer rounded-lg border border-border bg-surface px-2.5 py-1.5 text-xs font-semibold text-text transition-colors hover:bg-bg-secondary"
            :class="uploadingBanner ? 'pointer-events-none opacity-50' : ''"
          >
            {{ uploadingBanner ? 'Subiendo...' : (resolvedBanner ? 'Cambiar portada' : 'Subir portada') }}
            <input
              type="file"
              accept="image/jpeg,image/png,image/webp,image/heic,image/heif"
              class="hidden"
              :disabled="uploadingBanner"
              @change="onFilePick('banner', $event)"
            />
          </label>
          <button
            v-if="resolvedBanner"
            type="button"
            :disabled="uploadingBanner"
            class="rounded-lg px-2 py-1.5 text-xs font-medium text-danger hover:bg-danger/10 disabled:opacity-50"
            @click="$emit('deleteMedia', 'banner')"
          >
            Quitar
          </button>
        </div>
      </div>
    </div>

    <!-- Color de marca -->
    <div class="space-y-2">
      <div class="flex items-center justify-between">
        <label class="text-xs font-semibold text-text">Color principal de tu marca</label>
        <span class="font-mono text-[11px] text-text-muted">{{ brandColor.toUpperCase() }}</span>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <button
          v-for="preset in BRAND_COLOR_PRESETS"
          :key="preset.hex"
          type="button"
          class="h-7 w-7 rounded-full border-2 transition-transform hover:scale-110"
          :class="brandColor.toLowerCase() === preset.hex.toLowerCase() ? 'border-text ring-2 ring-primary/30 scale-110' : 'border-transparent'"
          :style="{ backgroundColor: preset.hex }"
          :title="preset.label"
          :aria-label="preset.label"
          @click="$emit('update:brandColor', preset.hex)"
        />
        <label
          class="flex h-7 cursor-pointer items-center gap-1.5 rounded-full border border-border bg-surface px-2.5 text-[11px] font-medium text-text-secondary hover:bg-bg-secondary"
          title="Elegir color personalizado"
        >
          <span class="h-3.5 w-3.5 rounded-full border border-border" :style="{ backgroundColor: brandColor }" />
          <span>Otro</span>
          <input
            type="color"
            :value="brandColor"
            class="sr-only"
            @input="$emit('update:brandColor', ($event.target as HTMLInputElement).value)"
          />
        </label>
      </div>
    </div>

    <!-- Tema y formato de tarjetas -->
    <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
      <div class="space-y-1.5">
        <label class="text-xs font-semibold text-text">Tema inicial del catálogo</label>
        <div class="grid grid-cols-3 gap-1.5">
          <button
            v-for="opt in themeOptions"
            :key="opt.value"
            type="button"
            class="rounded-lg border px-2 py-2 text-xs font-semibold transition-colors"
            :class="themeMode === opt.value ? 'border-primary bg-primary/10 text-primary' : 'border-border bg-surface text-text-secondary hover:text-text'"
            @click="$emit('update:themeMode', opt.value)"
          >
            {{ opt.label }}
          </button>
        </div>
      </div>

      <div class="space-y-1.5">
        <label class="text-xs font-semibold text-text">Formato de productos</label>
        <div class="grid grid-cols-2 gap-1.5">
          <button
            v-for="opt in layoutOptions"
            :key="opt.value"
            type="button"
            class="rounded-lg border px-2.5 py-2 text-xs font-semibold transition-colors"
            :class="layoutMode === opt.value ? 'border-primary bg-primary/10 text-primary' : 'border-border bg-surface text-text-secondary hover:text-text'"
            @click="$emit('update:layoutMode', opt.value)"
          >
            {{ opt.label }}
          </button>
        </div>
        <p class="text-[11px] text-text-muted">
          {{ layoutMode === 'grid' ? 'Ideal para ropa, cosméticos y productos con foto.' : 'Ideal para repuestos, ferretería o listas largas.' }}
        </p>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { resolveApiUrl } from '../../lib/api'
import {
  BRAND_COLOR_PRESETS,
  contrastTextForHex,
  getStoreInitials,
  type CatalogLayoutMode,
  type CatalogThemeMode,
} from '../../business/catalogBranding'

const props = defineProps<{
  businessName: string
  welcomeMessage: string
  logoUrl: string | null
  bannerUrl: string | null
  brandColor: string
  themeMode: CatalogThemeMode
  layoutMode: CatalogLayoutMode
  uploadingLogo: boolean
  uploadingBanner: boolean
}>()

const emit = defineEmits<{
  'update:brandColor': [value: string]
  'update:themeMode': [value: CatalogThemeMode]
  'update:layoutMode': [value: CatalogLayoutMode]
  uploadMedia: [type: 'logo' | 'banner', file: File]
  deleteMedia: [type: 'logo' | 'banner']
}>()

const resolvedLogo = computed(() => resolveApiUrl(props.logoUrl))
const resolvedBanner = computed(() => resolveApiUrl(props.bannerUrl))
const initials = computed(() => getStoreInitials(props.businessName))
const contrastText = computed(() => contrastTextForHex(props.brandColor))
const previewDark = computed(() => props.themeMode === 'dark')

const themeOptions: Array<{ value: CatalogThemeMode; label: string }> = [
  { value: 'light', label: 'Claro' },
  { value: 'dark', label: 'Oscuro' },
  { value: 'auto', label: 'Auto' },
]

const layoutOptions: Array<{ value: CatalogLayoutMode; label: string }> = [
  { value: 'grid', label: 'Cuadrícula' },
  { value: 'list', label: 'Lista compacta' },
]

const onFilePick = (type: 'logo' | 'banner', e: Event) => {
  const input = e.target as HTMLInputElement
  const file = input.files?.[0]
  if (!file) return
  emit('uploadMedia', type, file)
  input.value = ''
}
</script>
