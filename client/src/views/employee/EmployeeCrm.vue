<template>
  <AppLayout>
    <template v-if="isRecruiter">
      <div class="mb-4 scroll-thin flex gap-1 overflow-x-auto overflow-y-hidden border-b border-border-subtle" role="tablist" :aria-label="t('crm.tabsAria')">
        <button type="button" role="tab" :aria-selected="activeTab === 'recruits'"
          class="relative shrink-0 whitespace-nowrap px-3.5 py-2.5 text-sm font-semibold transition-colors"
          :class="activeTab === 'recruits' ? 'text-primary' : 'text-text-secondary hover:text-text'"
          @click="activeTab = 'recruits'">
          {{ t('recruiters.tab.recruits') }}
          <span v-if="activeTab === 'recruits'" class="absolute inset-x-2 bottom-0 h-0.5 rounded-full bg-primary" />
        </button>
        <button type="button" role="tab" :aria-selected="activeTab === 'commissions'"
          class="relative shrink-0 whitespace-nowrap px-3.5 py-2.5 text-sm font-semibold transition-colors"
          :class="activeTab === 'commissions' ? 'text-primary' : 'text-text-secondary hover:text-text'"
          @click="activeTab = 'commissions'">
          {{ t('recruiters.tab.commissions') }}
          <span v-if="activeTab === 'commissions'" class="absolute inset-x-2 bottom-0 h-0.5 rounded-full bg-primary" />
        </button>
      </div>

      <RecruitmentBoard v-if="activeTab === 'recruits'" :business-id="businessId" :is-admin="false" />
      <RecruiterSelfCommissionsPanel v-else :business-id="businessId" />
    </template>

    <LeadBoard v-else :business-id="businessId" />
  </AppLayout>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import { useAuth } from '../../composables/common/useAuth'
import AppLayout from '../../components/layout/AppLayout.vue'
import LeadBoard from '../../components/staffing/LeadBoard.vue'
import RecruitmentBoard from '../../components/staffing/RecruitmentBoard.vue'
import RecruiterSelfCommissionsPanel from '../../components/staffing/RecruiterSelfCommissionsPanel.vue'
import { useI18n } from '../../i18n'

const { t } = useI18n()
const { authStore } = useAuth()
const businessId = computed(() => authStore.businessId)
const isRecruiter = computed(() => Boolean(authStore.profile?.is_recruiter))
const activeTab = ref<'recruits' | 'commissions'>('recruits')
</script>
