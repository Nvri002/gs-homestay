<script setup>
// Isi sidebar dashboard (Host & Pengawas): judul, peran · nama, menu, Keluar.
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { pendingCount, refreshPendingCount } from '@/composables/usePendingCount'
import { useAuthStore } from '@/stores/auth'
import { useBookingDraftStore } from '@/stores/bookingDraft'
import { useUiStore } from '@/stores/ui'
import { ROLE_LABEL, ROLES } from '@/utils/constants'

const emit = defineEmits(['navigate'])
const auth = useAuthStore()
const ui = useUiStore()
const route = useRoute()
const router = useRouter()

const MENUS = {
  [ROLES.HOST]: [
    { label: 'Reservasi', to: { name: 'host-reservasi' }, badge: true },
    { label: 'Homestay', to: { name: 'host-homestay' } },
    { label: 'Kamar', to: { name: 'host-kamar' } },
    { label: 'Ketersediaan', to: { name: 'host-ketersediaan' } },
    { label: 'Laporan', to: { name: 'host-laporan' } },
  ],
  [ROLES.PENGAWAS]: [
    { label: 'Verifikasi Pembayaran', to: { name: 'pengawas-verifikasi' }, badge: true },
    { label: 'Kelola Akun', to: { name: 'pengawas-akun' } },
    { label: 'Laporan', to: { name: 'pengawas-laporan' } },
  ],
}

const items = computed(() => MENUS[auth.role] || [])
const subtitle = computed(() => `${ROLE_LABEL[auth.role] || ''} · ${auth.user?.name || ''}`)

// Menu tetap menyala pada halaman turunannya (detail, tambah, ubah).
const isActive = (item) => {
  const base = router.resolve(item.to).path
  return route.path === base || route.path.startsWith(`${base}/`)
}

onMounted(refreshPendingCount)
watch(() => route.name, refreshPendingCount) // segarkan badge saat pindah halaman

const base = 'flex w-full items-center justify-between rounded-xl px-4 py-3 text-left font-medium transition focus-visible:outline-2 focus-visible:outline-primary'
const idle = 'text-ink hover:bg-field'
const active = 'bg-primary-soft font-semibold text-primary'

const loggingOut = ref(false)
async function logout() {
  if (loggingOut.value) return
  loggingOut.value = true
  await auth.logout()
  useBookingDraftStore().clear()
  loggingOut.value = false
  emit('navigate')
  ui.notify('Anda telah keluar.', 'success')
  router.push({ name: 'login' })
}
</script>

<template>
  <div class="flex flex-col px-4 py-6">
    <RouterLink :to="auth.homeRoute" class="text-center text-2xl font-bold tracking-tight text-primary" @click="emit('navigate')">GS Homestay</RouterLink>
    <p class="mt-3 px-1 text-xs text-muted">{{ subtitle }}</p>

    <nav class="mt-5 flex flex-col gap-1" aria-label="Menu dashboard">
      <RouterLink
        v-for="item in items"
        :key="item.label"
        :to="item.to"
        :class="[base, isActive(item) ? active : idle]"
        :aria-current="isActive(item) ? 'page' : undefined"
        @click="emit('navigate')"
      >
        <span>{{ item.label }}</span>
        <span v-if="item.badge && pendingCount > 0" class="grid min-w-6 place-items-center rounded-full bg-primary px-2 py-0.5 text-xs font-bold text-on-primary" :aria-label="`${pendingCount} menunggu`">{{ pendingCount }}</span>
      </RouterLink>

      <button type="button" :class="[base, idle]" :disabled="loggingOut" @click="logout">{{ loggingOut ? 'Keluar…' : 'Keluar' }}</button>
    </nav>
  </div>
</template>
