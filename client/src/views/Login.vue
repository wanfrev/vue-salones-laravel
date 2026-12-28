<template>
  <div class="login-page relative flex min-h-dvh w-full flex-col justify-between overflow-hidden bg-bg px-5 py-6 sm:px-8 sm:py-8">
    <!-- Refined ambient sage aura (standard % radii so every browser renders and scales it cleanly) -->
    <div class="login-aura pointer-events-none absolute inset-0" aria-hidden="true"></div>

    <!-- Discrete top-right theme toggle -->
    <div class="relative z-10 flex items-center justify-end">
      <button
        type="button"
        class="rounded-xl border border-border-subtle bg-surface/60 p-2 text-text-muted backdrop-blur-sm transition-theme hover:border-border hover:text-text"
        :aria-label="themeStore.isDark ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro'"
        :title="themeStore.isDark ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro'"
        @click="toggleTheme"
      >
        <svg v-if="themeStore.isDark" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
        </svg>
        <svg v-else class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
          <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.718 9.718 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z" />
        </svg>
      </button>
    </div>

    <!-- Centered minimal form — no outer card -->
    <div class="login-form relative z-10 mx-auto my-auto flex w-full max-w-[400px] flex-col py-8 sm:py-10">
      <div class="text-center">
        <img :src="lumaLogo" alt="Luma" class="login-logo mx-auto h-11 w-auto object-contain sm:h-12" />
        <div class="login-divider mx-auto my-6 h-px w-10 bg-border"></div>
        <h1 class="login-title font-luxe text-[1.85rem] uppercase leading-tight text-text sm:text-[2.1rem]">Bienvenido</h1>
        <p class="login-subtitle mt-2 text-sm text-text-muted">Inicia sesión para gestionar tu negocio.</p>
      </div>

      <form class="login-fields mt-8 flex flex-col gap-4" @submit.prevent="submitLogin">
        <div>
          <label for="email" class="login-label mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.09em] text-text-secondary">Correo electrónico</label>
          <div class="relative">
            <LetterIcon class="login-icon pointer-events-none absolute left-3.5 top-1/2 z-10 h-4 w-4 -translate-y-1/2 text-text-muted" />
            <input
              id="email"
              v-model="email"
              type="email"
              autocomplete="email"
              placeholder="tu@correo.com"
              class="login-input w-full rounded-xl border border-border bg-surface/85 py-3 pl-11 pr-4 text-sm text-text outline-none backdrop-blur-sm transition-theme placeholder:text-text-muted/75 focus:border-primary focus:bg-surface focus:ring-4 focus:ring-primary/15"
            />
          </div>
        </div>

        <div>
          <label for="password" class="login-label mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.09em] text-text-secondary">Contraseña</label>
          <div class="relative">
            <LockKeyholeMinimalisticIcon class="login-icon pointer-events-none absolute left-3.5 top-1/2 z-10 h-4 w-4 -translate-y-1/2 text-text-muted" />
            <input
              id="password"
              v-model="password"
              :type="showPassword ? 'text' : 'password'"
              autocomplete="current-password"
              placeholder="••••••••"
              class="login-input login-input-pass w-full rounded-xl border border-border bg-surface/85 py-3 pl-11 pr-12 text-sm text-text outline-none backdrop-blur-sm transition-theme placeholder:text-text-muted/75 focus:border-primary focus:bg-surface focus:ring-4 focus:ring-primary/15"
            />
            <button
              type="button"
              class="absolute right-3 top-1/2 z-10 -translate-y-1/2 rounded-lg p-1 text-text-muted transition-theme hover:text-text"
              :aria-label="showPassword ? 'Ocultar contraseña' : 'Mostrar contraseña'"
              @click="showPassword = !showPassword"
            >
              <EyeClosedIcon v-if="showPassword" class="login-icon h-4 w-4" />
              <EyeIcon v-else class="login-icon h-4 w-4" />
            </button>
          </div>
        </div>

        <div v-if="validationError || errorMessage" class="flex items-start gap-2 rounded-xl border border-danger/25 bg-danger-light px-3.5 py-2.5">
          <DangerTriangleIcon class="mt-0.5 h-4 w-4 shrink-0 text-danger" />
          <p class="text-xs font-medium text-danger">{{ validationError || errorMessage }}</p>
        </div>

        <button
          type="submit"
          :disabled="loading"
          class="login-submit mt-2 flex w-full items-center justify-center gap-2 rounded-xl bg-text px-4 py-3 text-sm font-semibold text-text-inverse shadow-lg shadow-text/10 transition-theme hover:opacity-90 active:translate-y-[0.5px] disabled:cursor-not-allowed disabled:opacity-60"
        >
          <svg v-if="loading" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
          </svg>
          {{ loading ? 'Ingresando…' : 'Iniciar sesión' }}
        </button>
      </form>

      <div class="login-footer mt-8 border-t border-border-subtle pt-5 text-center">
        <p class="text-xs text-text-muted">¿Problemas para acceder? Contacta a tu administrador.</p>
      </div>
    </div>

    <div class="h-3" aria-hidden="true"></div>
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

const router = useRouter()
const { loading, errorMessage, login, authStore } = useAuth()
const businessStore = useBusinessStore()
const themeStore = useThemeStore()

const email = ref('')
const password = ref('')
const showPassword = ref(false)
const validationError = ref('')
const lumaLogo = computed(() => (themeStore.isDark ? lumaLogoDark : lumaLogoLight))

const toggleTheme = () => {
  themeStore.setMode(themeStore.isDark ? 'light' : 'dark')
}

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
  /* Prevents decorative D/O kerning overlap in "BIENVENIDO" */
  letter-spacing: 0.055em;
  font-kerning: none;
}

/* Soft, noticeable ambient sage aura using standard percentage radii so every browser renders it cleanly. */
.login-aura {
  background:
    radial-gradient(ellipse 68% 54% at 50% 42%, rgba(123, 146, 121, 0.28) 0%, rgba(123, 146, 121, 0.08) 46%, transparent 74%),
    radial-gradient(ellipse 50% 42% at 82% 84%, rgba(164, 184, 160, 0.30) 0%, transparent 72%),
    radial-gradient(ellipse 42% 36% at 18% 18%, rgba(123, 146, 121, 0.14) 0%, transparent 70%);
}

.dark .login-aura {
  background:
    radial-gradient(ellipse 68% 54% at 50% 40%, rgba(143, 164, 140, 0.25) 0%, rgba(114, 138, 111, 0.09) 48%, transparent 75%),
    radial-gradient(ellipse 50% 42% at 82% 86%, rgba(102, 126, 99, 0.18) 0%, transparent 72%),
    radial-gradient(ellipse 42% 36% at 16% 18%, rgba(143, 164, 140, 0.12) 0%, transparent 70%);
}

/* Scale up ONLY on real large desktop monitors — keeps phones & laptops untouched. */
@media (min-width: 1700px) and (min-height: 900px) {
  .login-form {
    max-width: 490px;
  }
  .login-logo {
    height: 3.75rem;
  }
  .login-divider {
    width: 3.25rem;
    margin-top: 1.75rem;
    margin-bottom: 1.75rem;
  }
  .login-title {
    font-size: 2.75rem;
  }
  .login-subtitle {
    font-size: 1rem;
  }
  .login-fields {
    margin-top: 2.5rem;
    gap: 1.25rem;
  }
  .login-label {
    font-size: 0.75rem;
    margin-bottom: 0.5rem;
  }
  .login-input {
    padding-top: 0.9rem;
    padding-bottom: 0.9rem;
    padding-left: 3rem;
    font-size: 1rem;
  }
  .login-input-pass {
    padding-right: 3.25rem;
  }
  .login-icon {
    width: 1.25rem;
    height: 1.25rem;
  }
  .login-submit {
    padding-top: 0.95rem;
    padding-bottom: 0.95rem;
    font-size: 1rem;
  }
  .login-footer {
    margin-top: 2.5rem;
    padding-top: 1.5rem;
  }
  .login-footer p {
    font-size: 0.875rem;
  }
}

/* Landscape phones / short viewports: keep full form and footer comfortably framed. */
@media (max-height: 640px) {
  .login-page {
    padding-top: 1rem;
    padding-bottom: 1rem;
  }
  .login-form {
    padding-top: 1rem;
    padding-bottom: 1rem;
  }
}
</style>
