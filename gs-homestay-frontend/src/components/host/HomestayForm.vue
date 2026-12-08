<script setup>
import { computed, reactive } from 'vue'
import BaseInput from '@/components/common/BaseInput.vue'
import BaseButton from '@/components/common/BaseButton.vue'
import AlertMessage from '@/components/common/AlertMessage.vue'
import FacilityPicker from '@/components/common/FacilityPicker.vue'
import PhotoUploader from '@/components/common/PhotoUploader.vue'
import { useAsyncAction } from '@/composables/useAsyncAction'
import { useFormErrors } from '@/composables/useApiError'
import { hostHomestayService } from '@/services/hostHomestayService'
import { useUiStore } from '@/stores/ui'

const props = defineProps({ homestay: { type: Object, default: null } }) // null = tambah
const emit = defineEmits(['saved', 'cancel'])

const ui = useUiStore()
const { message, clear, setFromError, first, firstOf } = useFormErrors()
const h = props.homestay
const form = reactive({
  name: h?.name ?? '',
  address: h?.address ?? '',
  description: h?.description ?? '',
  contact_phone: h?.contactPhone ?? '',
  facilities: [...(h?.facilities ?? [])],
  photos: [],
})
const localErrors = reactive({})
const isEdit = computed(() => !!props.homestay)
const err = (f) => localErrors[f] || first(f)
const hasFieldError = computed(() => ['name', 'address', 'description', 'contact_phone'].some((f) => err(f)) || firstOf('facilities') || firstOf('photos'))

const { loading, run: submit } = useAsyncAction(async () => {
  clear()
  for (const k of Object.keys(localErrors)) delete localErrors[k]
  if (!form.name.trim()) localErrors.name = 'Nama homestay wajib diisi.'
  if (!form.address.trim()) localErrors.address = 'Alamat wajib diisi.'
  if (Object.keys(localErrors).length) return
  try {
    const res = isEdit.value ? await hostHomestayService.update(props.homestay.id, form) : await hostHomestayService.create(form)
    ui.notify(res?.message || 'Homestay berhasil disimpan.', 'success')
    emit('saved')
  } catch (e) {
    setFromError(e)
  }
})
</script>

<template>
  <section class="max-w-2xl rounded-2xl border border-line bg-surface p-6 sm:p-8">
    <h1 class="text-3xl font-bold text-ink">{{ isEdit ? 'Ubah Homestay' : 'Tambah Homestay' }}</h1>

    <form class="mt-6 space-y-5" novalidate @submit.prevent="submit">
      <AlertMessage v-if="message && !hasFieldError" type="error" :message="message" />
      <BaseInput v-model="form.name" label="Nama homestay" required :error="err('name')" />
      <BaseInput v-model="form.address" label="Alamat" required :error="err('address')" />
      <BaseInput v-model="form.contact_phone" type="tel" label="Nomor kontak" placeholder="08xxxxxxxxxx" :error="err('contact_phone')" />
      <FacilityPicker v-model="form.facilities" :error="firstOf('facilities')" :disabled="loading" />
      <BaseInput v-model="form.description" type="textarea" :rows="4" label="Deskripsi" :error="err('description')" />
      <PhotoUploader v-model="form.photos" :label="isEdit ? 'Foto baru (opsional — jika diisi, menggantikan foto lama)' : 'Foto homestay'" :existing="homestay?.photos || []" :error="firstOf('photos')" :disabled="loading" />
      <div class="flex flex-wrap gap-3 pt-1">
        <BaseButton type="submit" :loading="loading">Simpan</BaseButton>
        <BaseButton variant="outline" :disabled="loading" @click="emit('cancel')">Batal</BaseButton>
      </div>
    </form>
  </section>
</template>
