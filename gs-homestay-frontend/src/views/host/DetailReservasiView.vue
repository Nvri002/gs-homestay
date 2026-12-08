<script setup>
import { computed, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import InfoRows from '@/components/common/InfoRows.vue'
import StatusBadge from '@/components/common/StatusBadge.vue'
import BaseSpinner from '@/components/common/BaseSpinner.vue'
import BaseButton from '@/components/common/BaseButton.vue'
import AlertMessage from '@/components/common/AlertMessage.vue'
import EmptyState from '@/components/common/EmptyState.vue'
import ModalKonfirmasi from '@/components/common/ModalKonfirmasi.vue'
import ModalAlasanTolak from '@/components/common/ModalAlasanTolak.vue'
import StatusTimeline from '@/components/booking/StatusTimeline.vue'
import PaymentProofPreview from '@/components/booking/PaymentProofPreview.vue'
import { useAsyncAction } from '@/composables/useAsyncAction'
import { parseApiError } from '@/composables/useApiError'
import { refreshPendingCount } from '@/composables/usePendingCount'
import { hostBookingService } from '@/services/hostBookingService'
import { useUiStore } from '@/stores/ui'
import { buildHostDetailRows } from '@/utils/bookingRows'
import { buildTimeline } from '@/utils/timeline'

const route = useRoute()
const ui = useUiStore()

const booking = ref(null)
const loading = ref(true)
const error = ref('')
const notFound = ref(false)
const actionError = ref('')
const confirmOpen = ref(false)
const rejectOpen = ref(false)
const rejectError = ref('')
let reqId = 0

async function load({ quiet = false } = {}) {
  if (route.name !== 'host-reservasi-detail') return
  const id = ++reqId
  if (!quiet) loading.value = true
  error.value = ''
  notFound.value = false
  try {
    const data = await hostBookingService.detail(route.params.id)
    if (id === reqId) booking.value = data
  } catch (e) {
    if (id !== reqId) return
    const parsed = parseApiError(e)
    if (parsed.status === 404) notFound.value = true
    else error.value = parsed.message
  } finally {
    if (id === reqId) loading.value = false
  }
}
watch(() => route.params.id, () => load(), { immediate: true })

const rows = computed(() => (booking.value ? buildHostDetailRows(booking.value) : []))
const steps = computed(() => (booking.value ? buildTimeline(booking.value) : []))
const canDecide = computed(() => booking.value?.status === 'pembayaran_terverifikasi')

// 409 = status sudah berubah (klik ganda / diproses di tab lain): tampilkan pesan lalu segarkan data.
function handleConflict(parsed) {
  actionError.value = parsed.message
  confirmOpen.value = false
  rejectOpen.value = false
  load({ quiet: true })
  refreshPendingCount()
}

const { loading: confirming, run: confirmBooking } = useAsyncAction(async () => {
  actionError.value = ''
  try {
    const res = await hostBookingService.confirm(booking.value.id)
    ui.notify(res?.message || 'Reservasi dikonfirmasi.', 'success')
    confirmOpen.value = false
    load({ quiet: true })
    refreshPendingCount()
  } catch (e) {
    const parsed = parseApiError(e)
    if (parsed.status === 409) handleConflict(parsed)
    else {
      confirmOpen.value = false
      actionError.value = parsed.message
    }
  }
})

const { loading: rejecting, run: rejectBooking } = useAsyncAction(async (reason) => {
  rejectError.value = ''
  actionError.value = ''
  try {
    const res = await hostBookingService.reject(booking.value.id, reason)
    ui.notify(res?.message || 'Reservasi ditolak.', 'success')
    rejectOpen.value = false
    load({ quiet: true })
    refreshPendingCount()
  } catch (e) {
    const parsed = parseApiError(e)
    if (parsed.status === 409) handleConflict(parsed)
    else rejectError.value = parsed.errors.reason?.[0] || parsed.message
  }
})

function openReject() {
  rejectError.value = ''
  rejectOpen.value = true
}
</script>

<template>
  <div>
    <RouterLink :to="{ name: 'host-reservasi' }" class="flex w-full items-center justify-center rounded-xl border border-primary px-4 py-2.5 text-sm font-semibold text-primary hover:bg-primary-soft">← Reservasi</RouterLink>

    <div v-if="loading" class="flex items-center justify-center gap-3 py-24 text-muted"><BaseSpinner size="lg" /> <span>Memuat reservasi…</span></div>

    <div v-else-if="error" class="mt-6 space-y-3">
      <AlertMessage type="error" :message="error" />
      <BaseButton variant="outline" size="sm" @click="load()">Coba lagi</BaseButton>
    </div>

    <EmptyState v-else-if="notFound" class="mt-6" title="Reservasi tidak ditemukan" description="Reservasi ini tidak ada atau bukan milik homestay Anda." />

    <template v-else-if="booking">
      <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
        <h1 class="break-all text-3xl font-bold text-ink">{{ booking.code }}</h1>
        <StatusBadge :status="booking.status" staff />
      </div>

      <AlertMessage v-if="actionError" type="error" class="mt-4" :message="actionError" />

      <div class="mt-5 grid items-start gap-6 lg:grid-cols-[1fr_22rem]">
        <div class="space-y-5">
          <section class="rounded-2xl border border-line bg-surface p-6">
            <InfoRows :rows="rows" />
          </section>

          <section class="rounded-2xl border border-line bg-surface p-6">
            <h2 class="mb-4 text-xl font-bold text-ink">Bukti pembayaran</h2>
            <PaymentProofPreview v-if="booking.proof" :booking-id="booking.id" :file-name="booking.proof.fileName" :mime-type="booking.proof.mimeType" :uploaded-at="booking.proof.uploadedAt" />
            <p v-else class="text-muted">Belum ada bukti pembayaran.</p>
          </section>

          <template v-if="canDecide">
            <AlertMessage type="amber" message="Pembayaran sudah diverifikasi Pengawas. Konfirmasi atau tolak pemesanan ini." />
            <div class="flex flex-wrap gap-3">
              <BaseButton @click="confirmOpen = true">Konfirmasi Pemesanan</BaseButton>
              <BaseButton variant="danger" @click="openReject">Tolak</BaseButton>
            </div>
          </template>
        </div>

        <aside class="rounded-2xl border border-line bg-surface p-6">
          <h2 class="mb-4 text-xl font-bold text-ink">Riwayat status</h2>
          <StatusTimeline :steps="steps" />
        </aside>
      </div>
    </template>

    <ModalKonfirmasi v-model="confirmOpen" title="Konfirmasi pemesanan?" message="Reservasi akan berstatus Terkonfirmasi dan kamar terpesan untuk tamu." confirm-text="Ya, konfirmasi" :loading="confirming" @confirm="confirmBooking" />
    <ModalAlasanTolak v-model="rejectOpen" title="Tolak reservasi" label="Alasan penolakan" submit-text="Tolak reservasi" :loading="rejecting" :error="rejectError" @submit="rejectBooking" />
  </div>
</template>
