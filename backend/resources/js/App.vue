<script setup>
import { computed } from 'vue'
import { RouterLink, RouterView, useRouter, useRoute } from 'vue-router'
import { auth } from './stores/auth'

const router = useRouter()
const route = useRoute()
const authed = computed(() => auth.isAuthenticated())
const userInitial = computed(() => auth.user?.name?.[0]?.toUpperCase() ?? auth.user?.email?.[0]?.toUpperCase() ?? '?')

async function handleLogout() {
  await auth.logout()
  router.push('/login')
}
</script>

<template>
  <!-- Auth layout (centered) -->
  <div v-if="!authed" class="min-h-screen flex items-center justify-center bg-gradient-to-br from-indigo-50 via-white to-slate-100 px-4">
    <RouterView />
  </div>

  <!-- App layout with sidebar -->
  <div v-else class="min-h-screen flex">
    <aside class="w-64 bg-slate-900 text-slate-200 flex flex-col">
      <div class="px-6 py-5 border-b border-slate-800 flex items-center gap-3">
        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-violet-600 flex items-center justify-center text-white font-bold text-sm">TL</div>
        <div>
          <div class="text-sm font-bold text-white">Time &amp; Leave</div>
          <div class="text-xs text-slate-400">Internal tools</div>
        </div>
      </div>

      <nav class="flex-1 px-3 py-4 space-y-1">
        <RouterLink to="/time-logs" class="nav-item" :class="{ active: route.path.startsWith('/time-logs') }">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
          Time Logs
        </RouterLink>
        <RouterLink to="/leaves" class="nav-item" :class="{ active: route.path.startsWith('/leaves') }">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
          Leaves
        </RouterLink>
      </nav>

      <div class="px-4 py-4 border-t border-slate-800">
        <div class="flex items-center gap-3">
          <div class="w-9 h-9 rounded-full bg-indigo-500 flex items-center justify-center text-white text-sm font-semibold">
            {{ userInitial }}
          </div>
          <div class="flex-1 min-w-0">
            <div class="text-sm font-medium text-white truncate">{{ auth.user?.name || 'User' }}</div>
            <div class="text-xs text-slate-400 truncate">{{ auth.user?.email }}</div>
          </div>
          <button @click="handleLogout" class="text-slate-400 hover:text-white transition-colors p-1.5 rounded hover:bg-slate-800" title="Sign out">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
          </button>
        </div>
      </div>
    </aside>

    <main class="flex-1 overflow-auto">
      <RouterView />
    </main>
  </div>
</template>

<style scoped>
.nav-item {
  @apply flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium text-slate-300 hover:bg-slate-800 hover:text-white transition-colors;
}
.nav-item.active {
  @apply bg-indigo-600 text-white hover:bg-indigo-600;
}
</style>
