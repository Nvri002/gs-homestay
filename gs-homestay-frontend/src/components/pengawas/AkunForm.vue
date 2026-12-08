<script setup>
import { computed, reactive } from 'vue'
import BaseInput from '@/components/common/BaseInput.vue'
import BaseButton from '@/components/common/BaseButton.vue'
import AlertMessage from '@/components/common/AlertMessage.vue'
import { useAsyncAction } from '@/composables/useAsyncAction'
import { useFormErrors } from '@/composables/useApiError'
import { adminUserService } from '@/services/adminUserService'
import { useUiStore } from '@/stores/ui'

const props = defineProps({ user: { type: Object, default: null } }) // null = tambah akun Host
const emit = defineEmits(['saved', 'cancel'])

const ui = useUiStore()
const { message, clear, setFromError, first } = useFormErrors()
const form = reactive({ name: props.user?.name ?? '', email: props.user?.email ?? '', phone: props.user?.phone ?? '', password: '' })
const localErrors = reactive({})
const isEdit = computed(() => !!props.user)
const err = (f) => localErrors[f] || first(f)
const hasFieldError = computed(() => ['name', 'email', 'phone', 'password'].some((f) => err(f)))

const { loading, run: submit } = useAsyncAction(async () => {
  clear()
  for (const k of Object.keys(localErrors)) delete localErrors[k]
  if (!form.name.trim()) localErrors.name = 'Nama lengkap wajib diisi.'
  if (!form.email.trim()) localErrors.email = 'Email wajib diisi.'
  if (!form.phone.trim()) localErrors.phone = 'Nomor HP wajib diisi.'
  if (!isEdit.value && form.password.length < 8) localErrors.password = 'Kata sandi awal minimal 8 karakter.'
  if (Object.keys(localErrors).length) return

  const payload = { name: form.name.trim(), email: form.email.trim(), phone: form.phone.trim() }
  try {
    const res = isEdit.value ? await adminUserService.update(props.user.id, payload) : await adminUserService.create({ ...payload, password: form.password })
    ui.notify(res?.message || 'Akun berhasil disimpan.', 'success')
    emit('saved')
  } catch (e) {
    setFromError(e)
  }
})
</script>

<template>
  <section class="max-w-xl rounded-2xl border border-line bg-surface p-6 sm:p-8">
    <h1 class="text-3xl font-bold text-ink">{{ isEdit ? 'Ubah Akun' : 'Tambah Akun Host' }}</h1>

    <form class="mt-6 space-y-5" novalidate @submit.prevent="submit">
      <AlertMessage v-if="message && !hasFieldError" type="error" :message="message" />
      <BaseInput v-model="form.name" label="Nama lengkap" required autocomplete="off" :error="err('name')" />
      <BaseInput v-model="form.email" type="email" label="Email" required autocomplete="off" :error="err('email')" />
      <BaseInput v-model="form.phone" type="tel" label="Nomor HP" required placeholder="08xxxxxxxxxx" autocomplete="off" :error="err('phone')" />
      <BaseInput v-if="!isEdit" v-model="form.password" type="password" label="Kata sandi awal" required autocomplete="new-password" hint="Minimal 8 karakter." :error="err('password')" />
      <div class="flex flex-wrap gap-3 pt-1">
        <BaseButton type="submit" :loading="loading">Simpan</BaseButton>
        <BaseButton variant="outline" :disabled="loading" @click="emit('cancel')">Batal</BaseButton>
      </div>
    </form>
  </section>
</template>
