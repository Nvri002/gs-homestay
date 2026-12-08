<script setup>
// Halaman penuh Tambah Akun Host / Ubah Akun (route: pengawas-akun-tambah, pengawas-akun-ubah).
import { onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AkunForm from '@/components/pengawas/AkunForm.vue'
import BaseSpinner from '@/components/common/BaseSpinner.vue'
import BaseButton from '@/components/common/BaseButton.vue'
import AlertMessage from '@/components/common/AlertMessage.vue'
import EmptyState from '@/components/common/EmptyState.vue'
import { parseApiError } from '@/composables/useApiError'
import { getEditItem } from '@/composables/useEditCache'
import { adminUserService } from '@/services/adminUserService'

const route = useRoute()
const router = useRouter()
const isEdit = route.name === 'pengawas-akun-ubah'

const user = ref(null)
const loading = ref(isEdit)
const error = ref('')
const notFound = ref(false)

// Kontrak tidak punya GET detail akun: pakai data dari baris yang diklik, atau cari lewat daftar (per_page=100).
async function findUser(id) {
  const cached = getEditItem('user', id)
  if (cached) return cached
  for (let page = 1; page <= 10; page += 1) {
    const { items, meta } = await adminUserService.list({ page, per_page: 100 })
    const hit = items.find((u) => String(u.id) === String(id))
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
    user.value = await findUser(route.params.id)
    if (!user.value) notFound.value = true
  } catch (e) {
    error.value = parseApiError(e).message
  } finally {
    loading.value = false
  }
}
onMounted(() => {
  if (isEdit) load()
})

const back = () => router.push({ name: 'pengawas-akun' })
</script>

<template>
  <div>
    <RouterLink :to="{ name: 'pengawas-akun' }" class="flex w-full items-center justify-center rounded-xl border border-primary px-4 py-2.5 text-sm font-semibold text-primary hover:bg-primary-soft">← Kelola Akun</RouterLink>

    <div class="mt-5">
      <div v-if="loading" class="flex items-center justify-center gap-3 py-24 text-muted"><BaseSpinner size="lg" /> <span>Memuat akun…</span></div>
      <div v-else-if="error" class="space-y-3">
        <AlertMessage type="error" :message="error" />
        <BaseButton variant="outline" size="sm" @click="load">Coba lagi</BaseButton>
      </div>
      <EmptyState v-else-if="notFound" title="Akun tidak ditemukan" description="Akun ini tidak ada atau sudah dihapus." />
      <AkunForm v-else :user="user" @saved="back" @cancel="back" />
    </div>
  </div>
</template>
