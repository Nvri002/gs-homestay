<script setup>
// Halaman penuh Tambah / Ubah Homestay (route: host-homestay-tambah, host-homestay-ubah).
import { onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import HomestayForm from '@/components/host/HomestayForm.vue'
import BaseSpinner from '@/components/common/BaseSpinner.vue'
import BaseButton from '@/components/common/BaseButton.vue'
import AlertMessage from '@/components/common/AlertMessage.vue'
import EmptyState from '@/components/common/EmptyState.vue'
import { parseApiError } from '@/composables/useApiError'
import { hostHomestayService } from '@/services/hostHomestayService'

const route = useRoute()
const router = useRouter()
const isEdit = route.name === 'host-homestay-ubah'

const homestay = ref(null)
const loading = ref(isEdit)
const error = ref('')
const notFound = ref(false)

async function load() {
  loading.value = true
  error.value = ''
  try {
    homestay.value = await hostHomestayService.detail(route.params.id)
  } catch (e) {
    const parsed = parseApiError(e)
    if (parsed.status === 404) notFound.value = true
    else error.value = parsed.message
  } finally {
    loading.value = false
  }
}
onMounted(() => {
  if (isEdit) load()
})

const back = () => router.push({ name: 'host-homestay' })
</script>

<template>
  <div>
    <RouterLink :to="{ name: 'host-homestay' }" class="flex w-full items-center justify-center rounded-xl border border-primary px-4 py-2.5 text-sm font-semibold text-primary hover:bg-primary-soft">← Homestay</RouterLink>

    <div class="mt-5">
      <div v-if="loading" class="flex items-center justify-center gap-3 py-24 text-muted"><BaseSpinner size="lg" /> <span>Memuat homestay…</span></div>
      <div v-else-if="error" class="space-y-3">
        <AlertMessage type="error" :message="error" />
        <BaseButton variant="outline" size="sm" @click="load">Coba lagi</BaseButton>
      </div>
      <EmptyState v-else-if="notFound" title="Homestay tidak ditemukan" description="Homestay ini tidak ada atau bukan milik Anda." />
      <HomestayForm v-else :homestay="homestay" @saved="back" @cancel="back" />
    </div>
  </div>
</template>
