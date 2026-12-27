<template>
  <div ref="bellRef" class="relative">
    <button @click="isOpen = !isOpen"
      class="relative rounded-md p-1.5 text-text-muted transition-colors hover:bg-bg-secondary hover:text-text">
      <BellIcon :size="19" />
      <span v-if="unreadCount > 0"
        class="absolute right-0 top-0 flex h-4 min-w-4 items-center justify-center rounded-full bg-danger px-1 text-[9px] font-bold leading-none text-white">
        {{ unreadCount > 9 ? '9+' : unreadCount }}
      </span>
    </button>
    <NotificationDropdown v-if="isOpen" @close="isOpen = false" />
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, onBeforeUnmount } from 'vue'
import { BellIcon } from '@solar-icons/vue/linear'
import { useNotifications } from '../../composables/common/useNotifications'
import NotificationDropdown from './NotificationDropdown.vue'

const { unreadCount } = useNotifications()
const isOpen = ref(false)
const bellRef = ref<HTMLElement | null>(null)

const handleClickOutside = (e: MouseEvent) => {
  if (!bellRef.value) return
  if (!bellRef.value.contains(e.target as Node)) {
    isOpen.value = false
  }
}

onMounted(() => document.addEventListener('click', handleClickOutside))
onBeforeUnmount(() => document.removeEventListener('click', handleClickOutside))
</script>
