<template>
  <FeatureGate :gate="{ capability: 'staffing.crm' }">
    <!-- Underlined segment tabs: Sales (Leads) + Recruiters in the same CRM module -->
    <div class="mb-4 scroll-thin flex gap-1 overflow-x-auto overflow-y-hidden border-b border-border-subtle" role="tablist" :aria-label="t('crm.tabsAria')">
      <button type="button" role="tab" :aria-selected="activeTab === 'sales'"
        class="relative shrink-0 whitespace-nowrap px-3.5 py-2.5 text-sm font-semibold transition-colors"
        :class="activeTab === 'sales' ? 'text-primary' : 'text-text-secondary hover:text-text'"
        @click="setTab('sales')">
        {{ t('crm.tab.sales') }}
        <span v-if="activeTab === 'sales'" class="absolute inset-x-2 bottom-0 h-0.5 rounded-full bg-primary" />
      </button>
      <button type="button" role="tab" :aria-selected="activeTab === 'recruiters'"
        class="relative shrink-0 whitespace-nowrap px-3.5 py-2.5 text-sm font-semibold transition-colors"
        :class="activeTab === 'recruiters' ? 'text-primary' : 'text-text-secondary hover:text-text'"
        @click="setTab('recruiters')">
        {{ t('crm.tab.recruiters') }}
        <span v-if="activeTab === 'recruiters'" class="absolute inset-x-2 bottom-0 h-0.5 rounded-full bg-primary" />
      </button>
    </div>

    <div v-if="activeTab === 'sales'" class="flex flex-col gap-4 sm:flex-row">
      <CrmVendedoraSidebar v-model="selectedOwnerId" :business-id="businessId" />
      <div class="min-w-0 flex-1">
        <LeadBoard :business-id="businessId" :owner-id="selectedOwnerId" />
      </div>
    </div>

    <div v-else class="flex flex-col gap-4 sm:flex-row">
      <CrmRecruiterSidebar v-model="selectedRecruiterId" :business-id="businessId" />
      <div class="min-w-0 flex-1">
        <RecruitmentBoard
          :business-id="businessId"
          :owner-id="selectedRecruiterId"
          :is-admin="true"
          :recruiters="recruitersCtx.recruiters.value"
        />
      </div>
    </div>
  </FeatureGate>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuth } from '../composables/common/useAuth'
import { useRecruiters } from '../composables/staffing/useRecruiters'
import { FeatureGate } from '../components/common'
import LeadBoard from '../components/staffing/LeadBoard.vue'
import CrmVendedoraSidebar from '../components/staffing/CrmVendedoraSidebar.vue'
import CrmRecruiterSidebar from '../components/staffing/CrmRecruiterSidebar.vue'
import RecruitmentBoard from '../components/staffing/RecruitmentBoard.vue'
import { useI18n } from '../i18n'

type CrmTab = 'sales' | 'recruiters'

const route = useRoute()
const router = useRouter()
const { t } = useI18n()
const { authStore } = useAuth()
const businessId = computed(() => authStore.businessId)

const resolveInitialTab = (): CrmTab => (route.query.tab === 'reclutadores' || route.query.tab === 'recruiters' ? 'recruiters' : 'sales')
const activeTab = ref<CrmTab>(resolveInitialTab())

watch(() => route.query.tab, () => {
  activeTab.value = resolveInitialTab()
})

const setTab = (tab: CrmTab) => {
  activeTab.value = tab
  const nextQuery = { ...route.query }
  if (tab === 'recruiters') nextQuery.tab = 'reclutadores'
  else delete nextQuery.tab
  router.replace({ query: nextQuery })
}

// null = "Todos"
const selectedOwnerId = ref<string | null>(null)
const selectedRecruiterId = ref<string | null>(null)
const recruitersCtx = useRecruiters(businessId)
</script>
