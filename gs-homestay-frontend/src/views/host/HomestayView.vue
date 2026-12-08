<script setup>
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import ModalKonfirmasi from '@/components/common/ModalKonfirmasi.vue'
import StatusBadge from '@/components/common/StatusBadge.vue'
import TableCard from '@/components/common/TableCard.vue'
import Pagination from '@/components/common/Pagination.vue'
import BaseSpinner from '@/components/common/BaseSpinner.vue'
import BaseButton from '@/components/common/BaseButton.vue'
import AlertMessage from '@/components/common/AlertMessage.vue'
import { useAsyncAction } from '@/composables/useAsyncAction'
import { parseApiError } from '@/composables/useApiError'
import { hostHomestayService } from '@/services/hostHomestayService'
import { useUiStore } from '@/stores/ui'

const router = useRouter()
const ui = useUiStore()
const items = ref([])
const meta = ref(null)
const page = ref(1)
const loading = ref(true)
const error = ref('')
let reqId = 0

const target = ref(null) // homestay yang akan dinonaktifkan
const confirmOpen = ref(false)
const deactError = ref('')

async function load() {
  const id = ++reqId
  loading.value = true
  error.value = ''
  try {
    const result = await hostHomestayService.list(page.value)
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
}
function askDeactivate(h) {
  target.value = h
  deactError.value = ''
  confirmOpen.value = true
}

const { loading: deactivating, run: deactivate } = useAsyncAction(async () => {
  deactError.value = ''
  try {
    const res = await hostHomestayService.deactivate(target.value.id)
    ui.notify(res?.message || 'Homestay dinonaktifkan.', 'success')
    confirmOpen.value = false
    load()
  } catch (e) {
    // 409: masih ada reservasi aktif -> pesan dari API tampil di dalam modal.
    deactError.value = parseApiError(e).message
  }
})
</script>

<template>
  <div>
    <div class="flex flex-wrap items-center justify-between gap-3">
      <h1 class="text-3xl font-bold text-ink">Homestay</h1>
      <BaseButton @click="router.push({ name: 'host-homestay-tambah' })">+ Tambah Homestay</BaseButton>
    </div>

    <section class="mt-5" aria-live="polite">
      <div v-if="loading" class="flex items-center justify-center gap-3 py-16 text-muted"><BaseSpinner size="lg" /> <span>Memuat homestay…</span></div>

      <div v-else-if="error" class="space-y-3">
        <AlertMessage type="error" :message="error" />
        <BaseButton variant="outline" size="sm" @click="load">Coba lagi</BaseButton>
      </div>

      <template v-else>
        <TableCard label="Tabel homestay">
          <table class="tbl">
            <thead><tr><th>Nama</th><th>Alamat</th><th>Kamar</th><th>Status</th><th><span class="sr-only">Aksi</span></th></tr></thead>
            <tbody>
              <tr v-if="!items.length"><td colspan="5" class="font-semibold">Belum ada homestay.</td></tr>
              <tr v-for="h in items" :key="h.id">
                <td class="font-bold">{{ h.name }}</td>
                <td>{{ h.address }}</td>
                <td>{{ h.roomsCount }}</td>
                <td><StatusBadge :status="h.status" /></td>
                <td>
                  <div class="flex flex-wrap justify-end gap-2">
                    <RouterLink :to="{ name: 'host-homestay-ubah', params: { id: h.id } }" class="inline-flex rounded-xl border border-primary px-4 py-2 text-sm font-semibold text-primary hover:bg-primary-soft">Ubah</RouterLink>
                    <BaseButton v-if="h.status === 'aktif'" variant="outline" size="sm" @click="askDeactivate(h)">Nonaktifkan</BaseButton>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </TableCard>
        <Pagination :meta="meta" @change="goPage" />
      </template>
    </section>

    <ModalKonfirmasi v-model="confirmOpen" title="Nonaktifkan homestay?" confirm-text="Ya, nonaktifkan" danger :loading="deactivating" @confirm="deactivate">
      <p>Homestay <strong class="text-ink">{{ target?.name }}</strong> tidak akan tampil lagi bagi Tamu. Homestay yang masih memiliki reservasi aktif tidak dapat dinonaktifkan.</p>
      <AlertMessage v-if="deactError" type="error" class="mt-3" :message="deactError" />
    </ModalKonfirmasi>
  </div>
</template>
