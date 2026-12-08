<script setup>
// Halaman penuh Tambah / Ubah Kamar (route: host-kamar-tambah, host-kamar-ubah).
import { onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import RoomForm from '@/components/host/RoomForm.vue'
import BaseSpinner from '@/components/common/BaseSpinner.vue'
import BaseButton from '@/components/common/BaseButton.vue'
import AlertMessage from '@/components/common/AlertMessage.vue'
import EmptyState from '@/components/common/EmptyState.vue'
import { parseApiError } from '@/composables/useApiError'
import { getEditItem } from '@/composables/useEditCache'
import { hostHomestayService } from '@/services/hostHomestayService'
import { hostRoomService } from '@/services/hostRoomService'

const route = useRoute()
const router = useRouter()
const isEdit = route.name === 'host-kamar-ubah'

const room = ref(null)
const homestays = ref([])
const loading = ref(true)
const error = ref('')
const notFound = ref(false)

// Kontrak tidak punya GET detail kamar: pakai data dari baris yang diklik, atau cari lewat daftar.
async function findRoom(id) {
  const cached = getEditItem('room', id)
  if (cached) return cached
  for (let page = 1; page <= 20; page += 1) {
    const { items, meta } = await hostRoomService.list({ page })
    const hit = items.find((r) => String(r.id) === String(id))
    if (hit) return hit
    if (page >= (meta?.last_page ?? 1)) break
  }
  return null
}

async function load() {
  loading.value = true
  error.value = ''
  notFound.value = false
  try {
    homestays.value = await hostHomestayService.all()
    if (isEdit) {
      room.value = await findRoom(route.params.id)
      if (!room.value) notFound.value = true
    }
  } catch (e) {
    error.value = parseApiError(e).message
  } finally {
    loading.value = false
  }
}
onMounted(load)

const back = () => router.push({ name: 'host-kamar' })
</script>

<template>
  <div>
    <RouterLink :to="{ name: 'host-kamar' }" class="flex w-full items-center justify-center rounded-xl border border-primary px-4 py-2.5 text-sm font-semibold text-primary hover:bg-primary-soft">← Kamar</RouterLink>

    <div class="mt-5">
      <div v-if="loading" class="flex items-center justify-center gap-3 py-24 text-muted"><BaseSpinner size="lg" /> <span>Memuat data…</span></div>
      <div v-else-if="error" class="space-y-3">
        <AlertMessage type="error" :message="error" />
        <BaseButton variant="outline" size="sm" @click="load">Coba lagi</BaseButton>
      </div>
      <EmptyState v-else-if="notFound" title="Kamar tidak ditemukan" description="Kamar ini tidak ada atau bukan milik Anda." />
      <EmptyState v-else-if="!homestays.length" title="Belum ada homestay" description="Buat homestay terlebih dahulu sebelum menambahkan kamar.">
        <RouterLink :to="{ name: 'host-homestay-tambah' }" class="inline-flex rounded-xl bg-primary px-5 py-3 font-semibold text-on-primary hover:bg-primary-hover">Tambah Homestay</RouterLink>
      </EmptyState>
      <RoomForm v-else :room="room" :homestays="homestays" :default-homestay-id="typeof route.query.homestay_id === 'string' ? route.query.homestay_id : ''" @saved="back" @cancel="back" />
    </div>
  </div>
</template>
