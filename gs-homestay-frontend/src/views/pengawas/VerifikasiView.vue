<script setup>
import { onMounted, ref } from 'vue'
import TableCard from '@/components/common/TableCard.vue'
import Pagination from '@/components/common/Pagination.vue'
import BaseSpinner from '@/components/common/BaseSpinner.vue'
import BaseButton from '@/components/common/BaseButton.vue'
import AlertMessage from '@/components/common/AlertMessage.vue'
import { parseApiError } from '@/composables/useApiError'
import { verificationService } from '@/services/verificationService'
import { formatRupiah, formatTanggalWaktu } from '@/utils/format'

const items = ref([])
const meta = ref(null)
const page = ref(1)
const loading = ref(true)
const error = ref('')
let reqId = 0

async function load() {
  const id = ++reqId
  loading.value = true
  error.value = ''
  try {
    const result = await verificationService.list(page.value)
    if (id !== reqId) return
    items.value = result.items
    meta.value = result.meta
  } catch (e) {
    if (id !== reqId) return
    error.value = parseApiError(e).message
  } finally {
    if (id === reqId) loading.value = false
  }
}
onMounted(load)

function goPage(p) {
  page.value = p
  load()
  window.scrollTo({ top: 0, behavior: 'smooth' })
}
</script>

<template>
  <div>
    <h1 class="text-3xl font-bold text-ink">Verifikasi Pembayaran</h1>
    <p class="mt-3 text-muted">Periksa bukti transfer dari tamu.</p>

    <section class="mt-5" aria-live="polite">
      <div v-if="loading" class="flex items-center justify-center gap-3 py-16 text-muted"><BaseSpinner size="lg" /> <span>Memuat antrean…</span></div>

      <div v-else-if="error" class="space-y-3">
        <AlertMessage type="error" :message="error" />
        <BaseButton variant="outline" size="sm" @click="load">Coba lagi</BaseButton>
      </div>

      <template v-else>
        <TableCard label="Tabel antrean verifikasi">
          <table class="tbl">
            <thead><tr><th>Kode</th><th>Tamu</th><th>Total</th><th>Diunggah</th><th><span class="sr-only">Aksi</span></th></tr></thead>
            <tbody>
              <tr v-if="!items.length"><td colspan="5" class="font-semibold">Antrean kosong. Tidak ada pembayaran yang menunggu verifikasi.</td></tr>
              <tr v-for="b in items" :key="b.id">
                <td class="nowrap font-bold">{{ b.code }}</td>
                <td>{{ b.guest?.name }}</td>
                <td class="nowrap">{{ formatRupiah(b.totalPrice) }}</td>
                <td class="nowrap">{{ b.proof?.uploadedAt ? formatTanggalWaktu(b.proof.uploadedAt) : '-' }}</td>
                <td class="text-right">
                  <RouterLink :to="{ name: 'pengawas-verifikasi-detail', params: { id: b.id } }" class="inline-flex rounded-xl bg-primary px-4 py-2 text-sm font-semibold text-on-primary hover:bg-primary-hover">Periksa</RouterLink>
                </td>
              </tr>
            </tbody>
          </table>
        </TableCard>
        <Pagination :meta="meta" @change="goPage" />
      </template>
    </section>
  </div>
</template>
