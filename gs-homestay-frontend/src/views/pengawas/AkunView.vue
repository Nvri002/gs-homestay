<script setup>
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import ModalKonfirmasi from '@/components/common/ModalKonfirmasi.vue'
import BaseModal from '@/components/common/BaseModal.vue'
import StatusBadge from '@/components/common/StatusBadge.vue'
import TableCard from '@/components/common/TableCard.vue'
import Pagination from '@/components/common/Pagination.vue'
import BaseInput from '@/components/common/BaseInput.vue'
import BaseSelect from '@/components/common/BaseSelect.vue'
import BaseSpinner from '@/components/common/BaseSpinner.vue'
import BaseButton from '@/components/common/BaseButton.vue'
import AlertMessage from '@/components/common/AlertMessage.vue'
import { useAsyncAction } from '@/composables/useAsyncAction'
import { parseApiError } from '@/composables/useApiError'
import { setEditItem } from '@/composables/useEditCache'
import { adminUserService } from '@/services/adminUserService'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'
import { ROLE_LABEL } from '@/utils/constants'
import { copyText } from '@/utils/clipboard'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const ui = useUiStore()

const str = (k) => (typeof route.query[k] === 'string' ? route.query[k] : '')
const role = computed(() => str('role'))
const status = computed(() => str('status'))
const search = computed(() => str('search'))
const page = computed(() => Number(route.query.page) || 1)

const ROLE_CHIPS = [
  { value: '', label: 'Semua' },
  { value: 'host', label: 'Host' },
  { value: 'tamu', label: 'Tamu' },
  { value: 'admin', label: 'Pengawas' },
]
const STATUS_OPTIONS = [
  { value: 'aktif', label: 'Aktif' },
  { value: 'nonaktif', label: 'Nonaktif' },
]

const searchInput = ref(search.value)
watch(search, (v) => (searchInput.value = v))

const items = ref([])
const meta = ref(null)
const loading = ref(true)
const error = ref('')
let reqId = 0

async function load() {
  if (route.name !== 'pengawas-akun') return
  const id = ++reqId
  loading.value = true
  error.value = ''
  try {
    const result = await adminUserService.list({ role: role.value, status: status.value, search: search.value, page: page.value })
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
watch(() => route.fullPath, load, { immediate: true })

function pushQuery(patch) {
  const q = { ...route.query, ...patch }
  for (const k of Object.keys(q)) if (q[k] === '' || q[k] == null) delete q[k]
  router.push({ name: 'pengawas-akun', query: q })
}
const submitSearch = () => pushQuery({ search: searchInput.value.trim(), page: undefined })
const goPage = (p) => pushQuery({ page: p > 1 ? String(p) : undefined })

// ---- Tambah / ubah (halaman form) ----
function openCreate() {
  router.push({ name: 'pengawas-akun-tambah' })
}
function openEdit(u) {
  setEditItem('user', u)
  router.push({ name: 'pengawas-akun-ubah', params: { id: u.id } })
}

// ---- Aktifkan / nonaktifkan ----
const statusOpen = ref(false)
const statusTarget = ref(null)
const nextStatus = ref('')
const statusError = ref('')
function askStatus(u) {
  statusTarget.value = u
  nextStatus.value = u.status === 'aktif' ? 'nonaktif' : 'aktif'
  statusError.value = ''
  statusOpen.value = true
}
const { loading: changing, run: changeStatus } = useAsyncAction(async () => {
  statusError.value = ''
  try {
    const res = await adminUserService.setStatus(statusTarget.value.id, nextStatus.value)
    ui.notify(res?.message || 'Status akun diperbarui.', 'success')
    statusOpen.value = false
    load()
  } catch (e) {
    // 409: tidak boleh menonaktifkan akun sendiri -> pesan dari API tampil di modal.
    statusError.value = parseApiError(e).message
  }
})

// ---- Reset kata sandi ----
const resetOpen = ref(false)
const resetTarget = ref(null)
const resetError = ref('')
const tempOpen = ref(false)
const temp = ref(null)
function askReset(u) {
  resetTarget.value = u
  resetError.value = ''
  resetOpen.value = true
}
const { loading: resetting, run: resetPassword } = useAsyncAction(async () => {
  resetError.value = ''
  try {
    temp.value = await adminUserService.resetPassword(resetTarget.value.id)
    resetOpen.value = false
    tempOpen.value = true
  } catch (e) {
    resetError.value = parseApiError(e).message
  }
})
watch(tempOpen, (open) => {
  if (!open) temp.value = null // kata sandi sementara tidak disimpan setelah modal ditutup
})
async function copyTemp() {
  const ok = await copyText(temp.value.temporaryPassword)
  ui.notify(ok ? 'Kata sandi sementara disalin.' : 'Gagal menyalin. Salin secara manual.', ok ? 'success' : 'error', 2500)
}
</script>

<template>
  <div>
    <div class="flex flex-wrap items-center justify-between gap-3">
      <h1 class="text-3xl font-bold text-ink">Kelola Akun</h1>
      <BaseButton @click="openCreate">+ Tambah Akun Host</BaseButton>
    </div>

    <div class="-mx-4 mt-5 flex gap-2 overflow-x-auto px-4 pb-2 sm:mx-0 sm:px-0" role="group" aria-label="Filter peran">
      <button
        v-for="c in ROLE_CHIPS"
        :key="c.value"
        type="button"
        :aria-pressed="role === c.value"
        :class="['shrink-0 rounded-full border px-4 py-2 text-sm font-medium transition', role === c.value ? 'border-primary bg-primary text-on-primary' : 'border-line bg-surface text-ink hover:bg-field']"
        @click="pushQuery({ role: c.value, page: undefined })"
      >
        {{ c.label }}
      </button>
    </div>

    <div class="mt-3 flex flex-wrap items-end gap-3">
      <form class="flex w-full items-end gap-2 sm:w-auto" @submit.prevent="submitSearch">
        <div class="min-w-0 flex-1 sm:w-72"><BaseInput v-model="searchInput" label="Cari akun" placeholder="Nama atau email" /></div>
        <BaseButton type="submit" variant="outline">Cari</BaseButton>
      </form>
      <div class="w-full sm:w-44"><BaseSelect :model-value="status" label="Status" placeholder="Semua status" :options="STATUS_OPTIONS" @update:model-value="(v) => pushQuery({ status: v, page: undefined })" /></div>
    </div>

    <section class="mt-5" aria-live="polite">
      <div v-if="loading" class="flex items-center justify-center gap-3 py-16 text-muted"><BaseSpinner size="lg" /> <span>Memuat akun…</span></div>

      <div v-else-if="error" class="space-y-3">
        <AlertMessage type="error" :message="error" />
        <BaseButton variant="outline" size="sm" @click="load">Coba lagi</BaseButton>
      </div>

      <template v-else>
        <TableCard label="Tabel akun">
          <table class="tbl">
            <thead><tr><th>Nama</th><th>Email</th><th>Peran</th><th>Status</th><th><span class="sr-only">Aksi</span></th></tr></thead>
            <tbody>
              <tr v-if="!items.length"><td colspan="5" class="font-semibold">Akun tidak ditemukan.</td></tr>
              <tr v-for="u in items" :key="u.id">
                <td class="font-bold">{{ u.name }}<span v-if="u.id === auth.user?.id" class="ml-1 text-xs font-medium text-muted">(Anda)</span></td>
                <td class="break-all">{{ u.email }}</td>
                <td>{{ ROLE_LABEL[u.role] || u.role }}</td>
                <td><StatusBadge :status="u.status" /></td>
                <td>
                  <div class="flex flex-wrap justify-end gap-2">
                    <BaseButton variant="outline" size="sm" @click="openEdit(u)">Ubah</BaseButton>
                    <BaseButton variant="outline" size="sm" @click="askReset(u)">Reset sandi</BaseButton>
                    <BaseButton variant="outline" size="sm" @click="askStatus(u)">{{ u.status === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' }}</BaseButton>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </TableCard>
        <Pagination :meta="meta" @change="goPage" />
      </template>
    </section>

    <ModalKonfirmasi
      v-model="statusOpen"
      :title="nextStatus === 'nonaktif' ? 'Nonaktifkan akun?' : 'Aktifkan akun?'"
      :confirm-text="nextStatus === 'nonaktif' ? 'Ya, nonaktifkan' : 'Ya, aktifkan'"
      :danger="nextStatus === 'nonaktif'"
      :loading="changing"
      @confirm="changeStatus"
    >
      <p v-if="nextStatus === 'nonaktif'">Akun <strong class="text-ink">{{ statusTarget?.name }}</strong> tidak dapat masuk ke sistem sampai diaktifkan kembali.</p>
      <p v-else>Akun <strong class="text-ink">{{ statusTarget?.name }}</strong> akan dapat masuk ke sistem kembali.</p>
      <AlertMessage v-if="statusError" type="error" class="mt-3" :message="statusError" />
    </ModalKonfirmasi>

    <ModalKonfirmasi v-model="resetOpen" title="Reset kata sandi?" confirm-text="Ya, reset" danger :loading="resetting" @confirm="resetPassword">
      <p>Kata sandi akun <strong class="text-ink">{{ resetTarget?.name }}</strong> akan diganti dengan kata sandi sementara. Kata sandi lama tidak berlaku lagi.</p>
      <AlertMessage v-if="resetError" type="error" class="mt-3" :message="resetError" />
    </ModalKonfirmasi>

    <BaseModal v-model="tempOpen" title="Kata sandi sementara" size="sm">
      <template v-if="temp">
        <p class="text-muted">Kata sandi baru untuk <strong class="text-ink">{{ temp.name }}</strong> ({{ temp.email }}):</p>
        <div class="mt-3 flex items-center justify-between gap-3 rounded-xl border border-line bg-field px-4 py-3">
          <code class="break-all text-xl font-bold tracking-wider text-ink select-all">{{ temp.temporaryPassword }}</code>
          <BaseButton variant="outline" size="sm" @click="copyTemp">Salin</BaseButton>
        </div>
        <AlertMessage type="warning" class="mt-4" message="Salin dan sampaikan kepada pengguna. Kata sandi ini tidak akan ditampilkan lagi setelah jendela ini ditutup." />
      </template>
      <template #footer>
        <BaseButton @click="tempOpen = false">Tutup</BaseButton>
      </template>
    </BaseModal>
  </div>
</template>
