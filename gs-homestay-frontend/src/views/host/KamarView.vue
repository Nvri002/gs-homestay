<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import ModalKonfirmasi from '@/components/common/ModalKonfirmasi.vue'
import StatusBadge from '@/components/common/StatusBadge.vue'
import TableCard from '@/components/common/TableCard.vue'
import Pagination from '@/components/common/Pagination.vue'
import BaseSelect from '@/components/common/BaseSelect.vue'
import BaseSpinner from '@/components/common/BaseSpinner.vue'
import BaseButton from '@/components/common/BaseButton.vue'
import AlertMessage from '@/components/common/AlertMessage.vue'
import EmptyState from '@/components/common/EmptyState.vue'
import { useAsyncAction } from '@/composables/useAsyncAction'
import { parseApiError } from '@/composables/useApiError'
import { setEditItem } from '@/composables/useEditCache'
import { hostHomestayService } from '@/services/hostHomestayService'
import { hostRoomService } from '@/services/hostRoomService'
import { useUiStore } from '@/stores/ui'
import { roomTypeLabel } from '@/utils/constants'
import { formatRupiah } from '@/utils/format'

const router = useRouter()
const ui = useUiStore()
const homestays = ref([])
const homestaysLoaded = ref(false)
const homestayFilter = ref('')
const items = ref([])
const meta = ref(null)
const page = ref(1)
const loading = ref(true)
const error = ref('')
let reqId = 0

const target = ref(null)
const confirmOpen = ref(false)
const deactError = ref('')

const homestayOptions = computed(() => homestays.value.map((h) => ({ value: h.id, label: h.name })))

async function load() {
  const id = ++reqId
  loading.value = true
  error.value = ''
  try {
    const result = await hostRoomService.list({ homestay_id: homestayFilter.value, page: page.value })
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

onMounted(async () => {
  try {
    homestays.value = await hostHomestayService.all()
  } catch (e) {
    error.value = parseApiError(e).message
  } finally {
    homestaysLoaded.value = true
  }
  if (homestays.value.length) load()
  else loading.value = false
})

watch(homestayFilter, () => {
  page.value = 1
  load()
})

function goPage(p) {
  page.value = p
  load()
}
function addRoom() {
  router.push({ name: 'host-kamar-tambah', query: homestayFilter.value ? { homestay_id: String(homestayFilter.value) } : {} })
}
function editRoom(r) {
  setEditItem('room', r)
  router.push({ name: 'host-kamar-ubah', params: { id: r.id } })
}
function askDeactivate(r) {
  target.value = r
  deactError.value = ''
  confirmOpen.value = true
}

const { loading: deactivating, run: deactivate } = useAsyncAction(async () => {
  deactError.value = ''
  try {
    const res = await hostRoomService.deactivate(target.value.id)
    ui.notify(res?.message || 'Kamar dinonaktifkan.', 'success')
    confirmOpen.value = false
    load()
  } catch (e) {
    deactError.value = parseApiError(e).message // 409: masih ada reservasi aktif
  }
})
</script>

<template>
  <div>
    <div class="flex flex-wrap items-center justify-between gap-3">
      <h1 class="text-3xl font-bold text-ink">Kamar</h1>
      <BaseButton v-if="homestays.length" @click="addRoom">+ Tambah Kamar</BaseButton>
    </div>

    <EmptyState v-if="homestaysLoaded && !homestays.length && !error" class="mt-6" title="Belum ada homestay" description="Buat homestay terlebih dahulu sebelum menambahkan kamar.">
      <RouterLink :to="{ name: 'host-homestay-tambah' }" class="inline-flex rounded-xl bg-primary px-5 py-3 font-semibold text-on-primary hover:bg-primary-hover">Tambah Homestay</RouterLink>
    </EmptyState>

    <template v-else>
      <div v-if="homestays.length" class="mt-5 max-w-sm">
        <BaseSelect v-model="homestayFilter" label="Homestay" placeholder="Semua homestay" :options="homestayOptions" />
      </div>

      <section class="mt-5" aria-live="polite">
        <div v-if="loading" class="flex items-center justify-center gap-3 py-16 text-muted"><BaseSpinner size="lg" /> <span>Memuat kamar…</span></div>

        <div v-else-if="error" class="space-y-3">
          <AlertMessage type="error" :message="error" />
          <BaseButton variant="outline" size="sm" @click="load">Coba lagi</BaseButton>
        </div>

        <template v-else>
          <TableCard label="Tabel kamar">
            <table class="tbl">
              <thead><tr><th>Kamar</th><th>Homestay</th><th>Tipe</th><th>Kap.</th><th>Harga</th><th>Status</th><th><span class="sr-only">Aksi</span></th></tr></thead>
              <tbody>
                <tr v-if="!items.length"><td colspan="7" class="font-semibold">Belum ada kamar.</td></tr>
                <tr v-for="r in items" :key="r.id">
                  <td class="font-bold">{{ r.name }}</td>
                  <td>{{ r.homestayName }}</td>
                  <td>{{ roomTypeLabel(r.type) }}</td>
                  <td>{{ r.capacity }}</td>
                  <td class="nowrap">{{ formatRupiah(r.pricePerNight) }}</td>
                  <td><StatusBadge :status="r.status" /></td>
                  <td>
                    <div class="flex flex-wrap justify-end gap-2">
                      <BaseButton variant="outline" size="sm" @click="editRoom(r)">Ubah</BaseButton>
                      <BaseButton v-if="r.status === 'aktif'" variant="outline" size="sm" @click="askDeactivate(r)">Nonaktifkan</BaseButton>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </TableCard>
          <Pagination :meta="meta" @change="goPage" />
        </template>
      </section>
    </template>

    <ModalKonfirmasi v-model="confirmOpen" title="Nonaktifkan kamar?" confirm-text="Ya, nonaktifkan" danger :loading="deactivating" @confirm="deactivate">
      <p>Kamar <strong class="text-ink">{{ target?.name }}</strong> tidak akan bisa dipesan lagi. Kamar yang masih memiliki reservasi aktif tidak dapat dinonaktifkan.</p>
      <AlertMessage v-if="deactError" type="error" class="mt-3" :message="deactError" />
    </ModalKonfirmasi>
  </div>
</template>
