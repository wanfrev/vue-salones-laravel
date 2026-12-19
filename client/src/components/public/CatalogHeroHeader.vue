<template>
  <section class="mb-6 overflow-hidden rounded-3xl border border-[var(--sf-border)] bg-[var(--sf-surface)] shadow-xs">
    <!-- Portada panorámica (solo si el negocio subió banner) -->
    <div v-if="resolvedBanner" class="relative h-36 w-full overflow-hidden sm:h-52">
      <img
        :src="resolvedBanner"
        :alt="`Portada de ${businessName}`"
        class="h-full w-full object-cover"
      />
      <div class="absolute inset-0 bg-gradient-to-t from-black/55 via-black/15 to-transparent" />
    </div>
    <div
      v-else
      class="h-14 w-full sm:h-16"
      :style="{ background: `linear-gradient(120deg, ${brandColor}, ${brandColor}cc)` }"
    />

    <!-- Identidad de la tienda -->
    <div class="px-4 pb-5 sm:px-6">
      <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div class="flex items-end gap-3.5 min-w-0">
          <div
            class="-mt-10 flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-2xl border-4 border-[var(--sf-surface)] shadow-md sm:-mt-12 sm:h-24 sm:w-24"
            :style="!resolvedLogo ? { backgroundColor: brandColor, color: brandContrast } : { backgroundColor: '#ffffff' }"
          >
            <img
              v-if="resolvedLogo"
              :src="resolvedLogo"
              :alt="businessName"
              class="h-full w-full object-cover"
            />
            <span v-else class="text-2xl font-bold tracking-tight sm:text-3xl">{{ initials }}</span>
          </div>

          <div class="min-w-0 pb-0.5">
            <h1 class="truncate text-xl font-bold tracking-tight text-[var(--sf-text)] sm:text-2xl">
              {{ businessName }}
            </h1>
            <p v-if="welcomeMessage" class="mt-0.5 line-clamp-2 text-xs leading-relaxed text-[var(--sf-text-secondary)] sm:text-sm">
              {{ welcomeMessage }}
            </p>
          </div>
        </div>

        <!-- Enlaces directos de contacto -->
        <div v-if="whatsappHref || instagram" class="flex shrink-0 flex-wrap items-center gap-2">
          <a
            v-if="whatsappHref"
            :href="whatsappHref"
            target="_blank"
            rel="noopener"
            class="inline-flex items-center gap-1.5 rounded-xl border border-[var(--sf-border)] bg-[var(--sf-surface-muted)] px-3 py-2 text-xs font-semibold text-[var(--sf-text)] transition-opacity hover:opacity-85"
          >
            <svg class="h-3.5 w-3.5 text-[#25D366]" viewBox="0 0 24 24" fill="currentColor">
              <path d="M12.03 2C6.5 2 2 6.48 2 12c0 1.97.57 3.8 1.56 5.34L2.5 22l4.82-1.03A9.96 9.96 0 0012.03 22C17.56 22 22 17.52 22 12S17.56 2 12.03 2zm5.82 14.12c-.24.68-1.41 1.3-1.95 1.38-.5.07-1.14.1-1.84-.12-.43-.14-.98-.32-1.69-.63-2.98-1.29-4.92-4.3-5.07-4.5-.15-.2-1.21-1.61-1.21-3.07 0-1.46.76-2.18 1.03-2.48.27-.3.59-.37.79-.37.2 0 .4 0 .57.01.18.01.43-.07.67.51.24.59.84 2.04.91 2.19.07.15.12.32.02.52-.1.2-.15.32-.3.5-.15.17-.31.38-.44.51-.15.15-.3.31-.13.61.17.3.77 1.27 1.66 2.06 1.14 1.01 2.1 1.33 2.4 1.48.3.15.47.12.64-.07.17-.2.74-.86.94-1.16.2-.3.4-.25.67-.15.27.1 1.72.81 2.01.96.3.15.5.22.57.34.07.12.07.72-.17 1.4z" />
            </svg>
            <span>WhatsApp</span>
          </a>
          <a
            v-if="instagram"
            :href="instagram.url"
            target="_blank"
            rel="noopener"
            class="inline-flex items-center gap-1.5 rounded-xl border border-[var(--sf-border)] bg-[var(--sf-surface-muted)] px-3 py-2 text-xs font-semibold text-[var(--sf-text)] transition-opacity hover:opacity-85"
          >
            <svg class="h-3.5 w-3.5 text-[var(--sf-text-secondary)]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
              <rect x="3" y="3" width="18" height="18" rx="5" />
              <circle cx="12" cy="12" r="4" />
              <circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none" />
            </svg>
            <span>{{ instagram.handle }}</span>
          </a>
        </div>
      </div>

      <!-- Datos útiles (horario, dirección, modalidades) -->
      <div
        v-if="businessHours || address || allowPickup || allowDelivery"
        class="mt-3.5 flex flex-wrap items-center gap-x-4 gap-y-1.5 border-t border-[var(--sf-border)] pt-3 text-xs text-[var(--sf-text-secondary)]"
      >
        <span v-if="businessHours" class="inline-flex items-center gap-1.5">
          <svg class="h-3.5 w-3.5 shrink-0 text-[var(--sf-text-muted)]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
          </svg>
          {{ businessHours }}
        </span>
        <span v-if="address" class="inline-flex items-center gap-1.5">
          <svg class="h-3.5 w-3.5 shrink-0 text-[var(--sf-text-muted)]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
          </svg>
          {{ address }}
        </span>
        <span v-if="deliveryModesLabel" class="inline-flex items-center gap-1.5">
          <svg class="h-3.5 w-3.5 shrink-0 text-[var(--sf-text-muted)]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 01-1.12-1.243l1.264-12A1.125 1.125 0 015.513 7.5h12.974c.576 0 1.059.435 1.119 1.007z" />
          </svg>
          {{ deliveryModesLabel }}
        </span>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { resolveApiUrl } from '../../lib/api'
import { getStoreInitials, normalizeInstagram } from '../../business/catalogBranding'
import { sanitizeWhatsAppPhone } from '../../business/catalogCart'

const props = defineProps<{
  businessName: string
  welcomeMessage?: string | null
  logoUrl?: string | null
  bannerUrl?: string | null
  phone?: string | null
  instagramHandle?: string | null
  businessHours?: string | null
  address?: string | null
  allowPickup: boolean
  allowDelivery: boolean
  brandColor: string
  brandContrast: string
}>()

const resolvedLogo = computed(() => resolveApiUrl(props.logoUrl))
const resolvedBanner = computed(() => resolveApiUrl(props.bannerUrl))
const initials = computed(() => getStoreInitials(props.businessName))
const instagram = computed(() => normalizeInstagram(props.instagramHandle))

const whatsappHref = computed(() => {
  const clean = sanitizeWhatsAppPhone(props.phone)
  if (!clean) return null
  return `https://wa.me/${clean}?text=${encodeURIComponent(`Hola ${props.businessName}, estoy viendo su catálogo online.`)}`
})

const deliveryModesLabel = computed(() => {
  if (props.allowPickup && props.allowDelivery) return 'Retiro en tienda y Delivery'
  if (props.allowPickup) return 'Retiro en tienda'
  if (props.allowDelivery) return 'Envíos / Delivery'
  return ''
})
</script>
