<template>
  <div class="login-page relative flex min-h-screen w-full items-center overflow-hidden bg-bg">
    <!-- Full-bleed background image, faded out toward the form side with gentle breathing drift -->
    <div
      class="login-image pointer-events-none absolute inset-0"
      :style="{ '--login-image': `url('${loginBackground}')` }"
      aria-hidden="true"
    ></div>

    <!-- Subtle full-viewport herbal line-art veil (pure CSS/SVG, GPU-light) -->
    <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
      <svg
        class="login-sprig-left absolute -bottom-10 -left-8 h-[42vh] max-h-[380px] w-auto opacity-80 sm:h-[46vh]"
        viewBox="0 0 220 340"
        fill="none"
        stroke="var(--login-veil-stroke)"
        stroke-linecap="round"
        stroke-linejoin="round"
      >
        <path pathLength="1" class="login-draw" style="animation-delay: 80ms" d="M22 336 C46 250 74 172 138 66 C152 44 166 28 178 16" stroke-width="1.2" />
        <path pathLength="1" class="login-draw" style="animation-delay: 180ms" d="M52 260 C28 248 16 226 18 206 C38 214 52 234 52 260Z" fill="var(--login-veil-stroke)" fill-opacity="0.16" stroke-width="0.95" />
        <path pathLength="1" class="login-draw" style="animation-delay: 260ms" d="M68 228 C94 226 116 212 126 192 C100 190 78 204 68 228Z" fill="var(--login-veil-stroke)" fill-opacity="0.14" stroke-width="0.95" />
        <path pathLength="1" class="login-draw" style="animation-delay: 340ms" d="M88 182 C62 174 44 154 44 134 C66 140 84 158 88 182Z" fill="var(--login-veil-stroke)" fill-opacity="0.16" stroke-width="0.95" />
        <path pathLength="1" class="login-draw" style="animation-delay: 420ms" d="M108 142 C136 140 158 124 168 104 C142 102 120 118 108 142Z" fill="var(--login-veil-stroke)" fill-opacity="0.14" stroke-width="0.95" />
        <path pathLength="1" class="login-draw" style="animation-delay: 500ms" d="M132 100 C112 86 106 66 112 48 C128 58 136 78 132 100Z" fill="var(--login-veil-stroke)" fill-opacity="0.16" stroke-width="0.95" />
        <path pathLength="1" class="login-draw" style="animation-delay: 580ms" d="M178 16 C168 32 162 46 164 58 C176 50 184 34 178 16Z" fill="var(--login-veil-stroke)" fill-opacity="0.18" stroke-width="0.9" />
      </svg>

      <svg
        class="login-sprig-right absolute -right-8 -top-8 h-[40vh] max-h-[360px] w-auto opacity-85 sm:h-[48vh]"
        viewBox="0 0 220 300"
        fill="none"
        stroke="var(--login-veil-stroke)"
        stroke-linecap="round"
        stroke-linejoin="round"
      >
        <path pathLength="1" class="login-draw" style="animation-delay: 140ms" d="M206 10 C174 78 136 144 74 224 C58 244 46 258 34 270" stroke-width="1.2" />
        <path pathLength="1" class="login-draw" style="animation-delay: 240ms" d="M168 80 C142 74 122 58 118 38 C142 42 162 58 168 80Z" fill="var(--login-veil-stroke)" fill-opacity="0.16" stroke-width="0.95" />
        <path pathLength="1" class="login-draw" style="animation-delay: 320ms" d="M148 116 C174 116 196 106 208 90 C184 86 162 96 148 116Z" fill="var(--login-veil-stroke)" fill-opacity="0.14" stroke-width="0.95" />
        <path pathLength="1" class="login-draw" style="animation-delay: 400ms" d="M120 158 C94 150 74 132 72 112 C96 118 116 136 120 158Z" fill="var(--login-veil-stroke)" fill-opacity="0.16" stroke-width="0.95" />
        <path pathLength="1" class="login-draw" style="animation-delay: 480ms" d="M98 192 C124 192 146 182 158 164 C134 162 112 174 98 192Z" fill="var(--login-veil-stroke)" fill-opacity="0.14" stroke-width="0.95" />
        <path pathLength="1" class="login-draw" style="animation-delay: 560ms" d="M34 270 C50 264 62 252 66 238 C50 242 38 256 34 270Z" fill="var(--login-veil-stroke)" fill-opacity="0.18" stroke-width="0.9" />
      </svg>
    </div>

    <!-- Form — nudged off the left edge from lg up, so the image/blend reads
         as roughly half the screen instead of a thin right-hand strip. -->
    <div class="login-form relative z-10 flex w-full flex-col px-5 py-8 sm:px-10 sm:py-12 md:px-14 lg:w-[420px] lg:px-0 lg:py-14 lg:ml-[6vw] xl:w-[480px] xl:ml-[8vw] 2xl:w-[540px] 2xl:ml-[10vw]">
      <img :src="lumaLogo" alt="Luma" class="login-rise h-10 w-auto self-start object-contain sm:h-12 lg:h-14" style="animation-delay: 0ms" />

      <div class="flex flex-1 flex-col justify-center py-8 sm:py-10 lg:py-8">
        <div class="login-rise" style="animation-delay: 70ms">
          <h1 class="font-luxe text-[1.75rem] leading-tight text-text sm:text-[2rem]">Bienvenido</h1>
          <p class="mt-1.5 text-sm text-text-muted">Inicia sesión para gestionar tu negocio.</p>
        </div>

        <form class="login-rise mt-8 space-y-5" style="animation-delay: 140ms" @submit.prevent="submitLogin">
          <div>
            <label for="email" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-text-secondary">Correo electrónico</label>
            <div class="relative">
              <LetterIcon class="pointer-events-none absolute left-3.5 top-1/2 h-4.5 w-4.5 -translate-y-1/2 text-text-muted" />
              <input
                id="email"
                v-model="email"
                type="email"
                autocomplete="email"
                placeholder="tu@correo.com"
                class="w-full rounded-md border border-border bg-surface py-3 pl-10 pr-4 text-sm text-text outline-none transition-theme placeholder:text-text-muted/70 focus:border-primary focus:ring-2 focus:ring-primary/15"
              />
            </div>
          </div>

          <div>
            <label for="password" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-text-secondary">Contraseña</label>
            <div class="relative">
              <LockKeyholeMinimalisticIcon class="pointer-events-none absolute left-3.5 top-1/2 h-4.5 w-4.5 -translate-y-1/2 text-text-muted" />
              <input
                id="password"
                v-model="password"
                :type="showPassword ? 'text' : 'password'"
                autocomplete="current-password"
                placeholder="••••••••"
                class="w-full rounded-md border border-border bg-surface py-3 pl-10 pr-11 text-sm text-text outline-none transition-theme placeholder:text-text-muted/70 focus:border-primary focus:ring-2 focus:ring-primary/15"
              />
              <button
                type="button"
                class="absolute right-3 top-1/2 -translate-y-1/2 rounded-md p-1 text-text-muted transition-theme hover:text-text"
                :aria-label="showPassword ? 'Ocultar contraseña' : 'Mostrar contraseña'"
                @click="showPassword = !showPassword"
              >
                <EyeClosedIcon v-if="showPassword" class="h-4.5 w-4.5" />
                <EyeIcon v-else class="h-4.5 w-4.5" />
              </button>
            </div>
          </div>

          <div v-if="validationError || errorMessage" class="flex items-start gap-2 rounded-md border border-danger/25 bg-danger-light px-3.5 py-2.5">
            <DangerTriangleIcon class="mt-0.5 h-4 w-4 shrink-0 text-danger" />
            <p class="text-xs font-medium text-danger">{{ validationError || errorMessage }}</p>
          </div>

          <button
            type="submit"
            :disabled="loading"
            class="login-cta flex w-full items-center justify-center gap-2 rounded-md bg-primary px-4 py-3 text-sm font-semibold text-text-inverse transition-theme hover:bg-primary-hover disabled:cursor-not-allowed disabled:opacity-60"
          >
            <svg v-if="loading" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <span>{{ loading ? 'Ingresando…' : 'Iniciar sesión' }}</span>
            <span v-if="!loading" class="cta-arrow inline-block" aria-hidden="true">→</span>
          </button>
        </form>
      </div>

      <div class="login-rise border-t border-border-subtle pt-5" style="animation-delay: 220ms">
        <p class="text-xs text-text-muted">¿Problemas para acceder? Contacta a tu administrador.</p>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed } from 'vue'
import { useRouter } from 'vue-router'
import { useAuth } from '../composables/common/useAuth'
import { resolveHomeByRole } from '../constants/roles'
import { useBusinessStore } from '../store/business'
import { useThemeStore } from '../store/theme'
import {
  LetterIcon,
  LockKeyholeMinimalisticIcon,
  EyeIcon,
  EyeClosedIcon,
  DangerTriangleIcon,
} from '@solar-icons/vue/linear'
import lumaLogoLight from '../assets/Luma.svg'
import lumaLogoDark from '../assets/Luma blanco.svg'
import loginBackground from '../assets/Fondo.jpg'

const router = useRouter()
const { loading, errorMessage, login, authStore } = useAuth()
const businessStore = useBusinessStore()
const themeStore = useThemeStore()

const email = ref('')
const password = ref('')
const showPassword = ref(false)
const validationError = ref('')
const lumaLogo = computed(() => (themeStore.isDark ? lumaLogoDark : lumaLogoLight))

const submitLogin = async () => {
  if (!email.value.trim() || !password.value.trim()) {
    validationError.value = 'Correo y contraseña son requeridos.'
    return
  }

  validationError.value = ''

  const ok = await login(email.value, password.value)
  if (ok) {
    router.push(resolveHomeByRole(
      authStore.role ?? undefined,
      authStore.profile?.disable_agenda,
      businessStore.hasFeature('agenda'),
      businessStore.hasFeature('pos'),
      businessStore.hasFeature('servicios'),
      businessStore.hasCapability('staffing.timesheets'),
      businessStore.hasFeature('employees_recibo_only'),
      !!authStore.profile?.gabinete_mode,
    ))
  }
}
</script>

<style>
@font-face {
  font-family: 'LaLuxes';
  src: url('../assets/fonts/LaLuxes.woff2') format('woff2');
  font-weight: normal;
  font-style: normal;
  font-display: swap;
}
</style>

<style scoped>
.font-luxe {
  font-family: 'LaLuxes', var(--font-sans);
}

/*
 * Full-bleed background, masked (not overlaid) so it dissolves straight into
 * bg-bg-secondary behind the form — no color to keep in sync across themes.
 * Stops are tuned so the image reaches full presence by the horizontal
 * midpoint of the screen (a ~50/50 balance) instead of living only in a
 * narrow strip on the far right.
 */
.login-image {
  background-image: var(--login-image);
  background-size: cover;
  background-position: center;
  filter: var(--login-img-filter);
  animation: login-bg-breathe 22s ease-in-out infinite;
  will-change: transform;
  -webkit-mask-image: linear-gradient(
    to right,
    transparent 0%,
    transparent 12%,
    rgba(0, 0, 0, 0.4) 28%,
    rgba(0, 0, 0, 0.85) 42%,
    #000 50%
  );
  mask-image: linear-gradient(
    to right,
    transparent 0%,
    transparent 12%,
    rgba(0, 0, 0, 0.4) 28%,
    rgba(0, 0, 0, 0.85) 42%,
    #000 50%
  );
}

@keyframes login-bg-breathe {
  0%, 100% {
    transform: scale(1.02) translate3d(0, 0, 0);
  }
  50% {
    transform: scale(1.045) translate3d(0, -10px, 0);
  }
}

@keyframes login-draw-stroke {
  from {
    stroke-dashoffset: 1;
    opacity: 0.1;
  }
  to {
    stroke-dashoffset: 0;
    opacity: 1;
  }
}

@keyframes login-sprig-sway-a {
  0%, 100% {
    transform: rotate(-1.2deg) translate3d(0, 0, 0);
  }
  50% {
    transform: rotate(1.3deg) translate3d(0, -3px, 0);
  }
}

@keyframes login-sprig-sway-b {
  0%, 100% {
    transform: rotate(1.1deg) translate3d(0, 0, 0);
  }
  50% {
    transform: rotate(-1.2deg) translate3d(0, -4px, 0);
  }
}

@keyframes login-rise-in {
  from {
    opacity: 0;
    transform: translate3d(0, 10px, 0);
  }
  to {
    opacity: 1;
    transform: translate3d(0, 0, 0);
  }
}

.login-draw {
  stroke-dasharray: 1;
  stroke-dashoffset: 1;
  animation: login-draw-stroke 1.7s cubic-bezier(0.22, 1, 0.36, 1) forwards;
}

.login-sprig-left {
  transform-origin: bottom left;
  animation: login-sprig-sway-a 11s ease-in-out infinite;
  will-change: transform;
}

.login-sprig-right {
  transform-origin: top right;
  animation: login-sprig-sway-b 14s ease-in-out infinite;
  will-change: transform;
}

.login-rise {
  animation: login-rise-in 520ms cubic-bezier(0.22, 1, 0.36, 1) both;
}

.cta-arrow {
  transition: transform 200ms cubic-bezier(0.22, 1, 0.36, 1);
}

.login-cta:hover:not(:disabled) .cta-arrow {
  transform: translateX(4px);
}

@media (prefers-reduced-motion: reduce) {
  .login-image,
  .login-draw,
  .login-sprig-left,
  .login-sprig-right,
  .login-rise {
    animation: none !important;
    opacity: 1 !important;
    stroke-dashoffset: 0 !important;
    transform: none !important;
  }
}

/* Below lg the two-column balance has no room to work with, so the form
 * takes the full width and the image drops to a faint full-width backdrop
 * instead of fighting the inputs for contrast. */
@media (max-width: 1023px) {
  .login-image {
    -webkit-mask-image: linear-gradient(to right, transparent 0%, transparent 30%, rgba(0, 0, 0, 0.65) 55%, #000 100%);
    mask-image: linear-gradient(to right, transparent 0%, transparent 30%, rgba(0, 0, 0, 0.65) 55%, #000 100%);
    opacity: 0.75;
  }
}

@media (max-width: 639px) {
  .login-image {
    opacity: 0.6;
  }
}

/* Landscape phones / short viewports: min-h-screen + centered content can
 * push the footer line off-screen before the user scrolls. Tighten vertical
 * rhythm instead of relying on scroll alone. */
@media (max-height: 640px) {
  .login-form {
    padding-top: 1.25rem;
    padding-bottom: 1.25rem;
  }
  .login-form > div:nth-child(2) {
    padding-top: 1.25rem;
    padding-bottom: 1.25rem;
  }
}
</style>
