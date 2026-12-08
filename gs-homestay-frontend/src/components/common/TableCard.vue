<script setup>
// Tabel dalam 1 kartu putih; menggulir ke samping di dalam kartunya pada layar sempit.
defineProps({ label: { type: String, default: 'Tabel data' } })
</script>

<template>
  <div>
    <p class="mb-2 text-xs text-muted sm:hidden">Geser tabel ke samping untuk melihat seluruh kolom.</p>
    <div class="rounded-2xl border border-line bg-surface p-2 sm:p-4">
      <div class="max-w-full overflow-x-auto overscroll-x-contain" tabindex="0" role="region" :aria-label="`${label} (dapat digulir ke samping)`">
        <slot />
      </div>
    </div>
  </div>
</template>
