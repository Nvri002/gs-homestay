<script setup>
// Dipakai Host dan Pengawas Sistem. Desktop: sidebar kiri penuh tanpa topbar.
// Ponsel: bilah atas ringkas dengan tombol menu (drawer).
import { ref } from 'vue'
import { useAuthStore } from '@/stores/auth'
import SidebarMenu from '@/components/layout/SidebarMenu.vue'

const auth = useAuthStore()
const drawer = ref(false)
</script>

<template>
  <div class="min-h-screen bg-bg lg:flex">
    <aside class="hidden w-72 shrink-0 border-r border-line bg-surface lg:block">
      <div class="sticky top-0 h-screen overflow-y-auto"><SidebarMenu /></div>
    </aside>

    <div class="min-w-0 flex-1">
      <header class="sticky top-0 z-30 flex h-14 items-center gap-3 border-b border-line bg-surface px-4 lg:hidden">
        <button type="button" class="rounded-lg p-2 text-ink hover:bg-field" aria-label="Buka menu" @click="drawer = true">
          <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16" /></svg>
        </button>
        <RouterLink :to="auth.homeRoute" class="text-xl font-bold tracking-tight text-primary">GS Homestay</RouterLink>
      </header>

      <main class="mx-auto w-full max-w-[80rem] px-4 py-6 sm:px-8 lg:py-8">
        <!-- key: halaman tambah/ubah memakai komponen yang sama; ganti route atau id harus memuat ulang dari awal (perubahan query/filter tidak). -->
        <RouterView v-slot="{ Component, route: current }">
          <component :is="Component" :key="`${String(current.name)}:${current.params.id ?? ''}`" />
        </RouterView>
      </main>
    </div>

    <div v-if="drawer" class="fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true" aria-label="Menu">
      <div class="absolute inset-0 bg-black/50" @click="drawer = false" />
      <aside class="absolute inset-y-0 left-0 w-72 max-w-[85vw] overflow-y-auto bg-surface shadow-xl"><SidebarMenu @navigate="drawer = false" /></aside>
    </div>
  </div>
</template>
