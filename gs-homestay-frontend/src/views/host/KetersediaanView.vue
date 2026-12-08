<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AvailabilityMatrix from '@/components/host/AvailabilityMatrix.vue'
import MonthCalendar from '@/components/host/MonthCalendar.vue'
import ReservationDetailModal from '@/components/host/ReservationDetailModal.vue'
import BaseSelect from '@/components/common/BaseSelect.vue'
import BaseSpinner from '@/components/common/BaseSpinner.vue'
import BaseButton from '@/components/common/BaseButton.vue'
import AlertMessage from '@/components/common/AlertMessage.vue'
import EmptyState from '@/components/common/EmptyState.vue'
import { parseApiError } from '@/composables/useApiError'
import { availabilityService } from '@/services/availabilityService'
import { hostHomestayService } from '@/services/hostHomestayService'
import { ROOM_TYPES } from '@/utils/constants'
import { currentMonth, formatBulanTahun, shiftMonth } from '@/utils/format'
import { CALENDAR_STATUS } from '@/utils/statusMap'

const route = useRoute()
const router = useRouter()

const str = (k) => (typeof route.query[k] === 'string' ? route.query[k] : '')
const month = computed(() => (/^\d{4}-\d{2}$/.test(str('month')) ? str('month') : currentMonth()))
// Tampilan: 'kamar' (kalender per kamar, bawaan) atau 'semua' (matriks seluruh kamar + filter homestay/tipe).
const view = computed(() => (str('tampilan') === 'semua' ? 'semua' : 'kamar'))
const roomIdQuery = computed(() => str('room_id'))
const homestayId = computed(() => (view.value === 'semua' ? str('homestay_id') : ''))
const roomType = computed(() => (view.value === 'semua' ? str('room_type') : ''))

const homestays = ref([])
const homestayOptions = computed(() => homestays.value.map((h) => ({ value: h.id, label: h.name })))
const result = ref(null)
const loading = ref(true)
const error = ref('')
const bookingId = ref(null)
const detailOpen = ref(false)
let reqId = 0

async function load() {
  if (route.name !== 'host-ketersediaan') return
  const id = ++reqId
  loading.value = true
  error.value = ''
  try {
    const data = await availabilityService.get({ month: month.value, homestay_id: homestayId.value, room_type: roomType.value })
    if (id === reqId) result.value = data
  } catch (e) {
    if (id === reqId) error.value = parseApiError(e).message
  } finally {
    if (id === reqId) loading.value = false
  }
}
// Pilihan kamar pada tampilan per kamar tidak memicu permintaan baru (data satu bulan sudah lengkap).
watch(() => [month.value, homestayId.value, roomType.value, view.value], load, { immediate: true })
onMounted(async () => {
  try {
    homestays.value = await hostHomestayService.all()
  } catch {
    /* filter homestay opsional */
  }
})

const roomOptions = computed(() => (result.value?.rooms ?? []).map((r) => ({ value: r.roomId, label: `${r.room} – ${r.homestayName}` })))
const selectedRoom = computed(() => result.value?.rooms.find((r) => String(r.roomId) === roomIdQuery.value) || result.value?.rooms[0] || null)
const filtered = computed(() => !!(homestayId.value || roomType.value))

function pushQuery(patch) {
  const q = { ...route.query, ...patch }
  for (const k of Object.keys(q)) if (q[k] === '' || q[k] == null) delete q[k]
  router.push({ name: 'host-ketersediaan', query: q })
}
const go = (delta) => pushQuery({ month: shiftMonth(month.value, delta) })
const toToday = () => pushQuery({ month: undefined })
const setView = (v) => pushQuery({ tampilan: v === 'semua' ? 'semua' : undefined })

function openBooking(id) {
  bookingId.value = id
  detailOpen.value = true
}
</script>

<template>
  <div>
    <h1 class="text-3xl font-bold text-ink">Ketersediaan Kamar</h1>

    <div class="mt-4 inline-flex rounded-full border border-line bg-surface p-1" role="group" aria-label="Tampilan kalender">
      <button type="button" :aria-pressed="view === 'kamar'" :class="['rounded-full px-4 py-1.5 text-sm font-medium transition', view === 'kamar' ? 'bg-primary text-on-primary' : 'text-ink hover:bg-field']" @click="setView('kamar')">Per kamar</button>
      <button type="button" :aria-pressed="view === 'semua'" :class="['rounded-full px-4 py-1.5 text-sm font-medium transition', view === 'semua' ? 'bg-primary text-on-primary' : 'text-ink hover:bg-field']" @click="setView('semua')">Semua kamar</button>
    </div>

    <div class="mt-5 flex flex-wrap items-end justify-between gap-4">
      <div class="flex w-full flex-wrap gap-3 sm:w-auto">
        <div v-if="view === 'kamar'" class="w-full sm:w-[22rem]">
          <BaseSelect :model-value="selectedRoom?.roomId ?? ''" label="Kamar" placeholder="Pilih kamar" :options="roomOptions" :disabled="!roomOptions.length" @update:model-value="(v) => pushQuery({ room_id: v })" />
        </div>
        <template v-else>
          <div class="w-full sm:w-56"><BaseSelect :model-value="homestayId" label="Homestay" placeholder="Semua homestay" :options="homestayOptions" @update:model-value="(v) => pushQuery({ homestay_id: v })" /></div>
          <div class="w-full sm:w-44"><BaseSelect :model-value="roomType" label="Tipe kamar" placeholder="Semua tipe" :options="ROOM_TYPES" @update:model-value="(v) => pushQuery({ room_type: v })" /></div>
        </template>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <BaseButton variant="outline" size="sm" @click="go(-1)">← Sebelumnya</BaseButton>
        <p class="min-w-36 text-center font-bold text-ink" aria-live="polite">{{ formatBulanTahun(month) }}</p>
        <BaseButton variant="outline" size="sm" @click="go(1)">Berikutnya →</BaseButton>
        <BaseButton variant="ghost" size="sm" @click="toToday">Bulan ini</BaseButton>
      </div>
    </div>

    <section class="mt-5" aria-live="polite">
      <div v-if="loading && !result" class="flex items-center justify-center gap-3 py-16 text-muted"><BaseSpinner size="lg" /> <span>Memuat kalender…</span></div>

      <div v-else-if="error" class="space-y-3">
        <AlertMessage type="error" :message="error" />
        <BaseButton variant="outline" size="sm" @click="load">Coba lagi</BaseButton>
      </div>

      <EmptyState v-else-if="result && result.totalRooms === 0 && !filtered" title="Anda belum memiliki kamar" description="Tambahkan kamar terlebih dahulu agar ketersediaan dapat dipantau.">
        <RouterLink :to="{ name: 'host-kamar' }" class="inline-flex rounded-xl bg-primary px-5 py-3 font-semibold text-on-primary hover:bg-primary-hover">Ke halaman Kamar</RouterLink>
      </EmptyState>

      <EmptyState v-else-if="result && !result.rooms.length" title="Tidak ada kamar yang cocok" description="Coba ubah filter homestay atau tipe kamar." />

      <div v-else-if="result" :class="loading ? 'opacity-60 transition' : 'transition'">
        <div v-if="view === 'kamar' && selectedRoom" class="rounded-2xl border border-line bg-surface p-3 sm:p-5">
          <MonthCalendar :room="selectedRoom" :month="month" @select="openBooking" />
          <ul class="mt-5 flex flex-wrap items-center gap-x-4 gap-y-2 text-sm text-ink" aria-label="Keterangan status">
            <li class="flex items-center gap-2"><span class="rounded-full border border-line px-3 py-1 text-xs font-semibold text-muted">Kosong</span></li>
            <li class="flex items-center gap-2"><span class="rounded-full bg-info-bg px-3 py-1 text-xs font-semibold text-info-fg">Terisi</span> reservasi terkonfirmasi</li>
            <li class="flex items-center gap-2"><span class="rounded-full bg-amber-bg px-3 py-1 text-xs font-semibold text-amber-fg">Ditahan</span> menunggu bayar / verifikasi / konfirmasi</li>
            <li class="flex items-center gap-2"><span class="rounded-full bg-neutral-bg px-3 py-1 text-xs font-semibold text-neutral-fg">Nonaktif</span></li>
          </ul>
        </div>

        <template v-else-if="view === 'semua'">
          <ul class="mb-3 flex flex-wrap gap-x-5 gap-y-2 text-sm text-ink" aria-label="Keterangan warna">
            <li v-for="(s, key) in CALENDAR_STATUS" :key="key" class="flex items-center gap-2">
              <span :class="['grid size-6 place-items-center rounded-md text-xs font-bold', s.cell]">{{ s.mark }}</span> {{ s.label }}
            </li>
          </ul>
          <AvailabilityMatrix :rooms="result.rooms" :month="month" @select="openBooking" />
        </template>
      </div>
    </section>

    <ReservationDetailModal v-model="detailOpen" :booking-id="bookingId" />
  </div>
</template>
