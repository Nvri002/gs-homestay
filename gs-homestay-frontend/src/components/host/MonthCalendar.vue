<script setup>
// Kalender bulanan 7 kolom (Min–Sab) untuk SATU kamar.
// room: { room, dates: { 'YYYY-MM-DD': { status, bookingId, guestName } } }
import { computed } from 'vue'
import { daysInMonth, todayISO } from '@/utils/format'

const props = defineProps({ room: { type: Object, required: true }, month: { type: String, required: true } })
const emit = defineEmits(['select']) // booking id

const HEADERS = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab']
const STATE = {
  tersedia: { label: 'Kosong', cls: 'border-line bg-surface text-muted' },
  terpesan: { label: 'Terisi', cls: 'border-transparent bg-info-bg text-info-fg' },
  ditahan: { label: 'Ditahan', cls: 'border-transparent bg-amber-bg text-amber-fg' },
  nonaktif: { label: 'Nonaktif', cls: 'border-transparent bg-neutral-bg text-neutral-fg' },
}
const EMPTY = { label: '', cls: 'border-dashed border-line text-muted' }

const today = todayISO()
const lead = computed(() => {
  const [y, m] = props.month.split('-').map(Number)
  return new Date(y, m - 1, 1).getDay() // 0 = Minggu
})
const days = computed(() => Array.from({ length: daysInMonth(props.month) }, (_, i) => i + 1))

const iso = (d) => `${props.month}-${String(d).padStart(2, '0')}`
const cellOf = (d) => props.room.dates[iso(d)] || null
const stateOf = (d) => STATE[cellOf(d)?.status] || EMPTY
const describe = (d) => {
  const c = cellOf(d)
  const s = stateOf(d)
  return `${props.room.room}, tanggal ${d}: ${s.label || 'tidak ada data'}${c?.guestName ? `, tamu ${c.guestName}` : ''}`
}
const base = 'flex min-h-[4.25rem] w-full flex-col items-start rounded-lg border p-1.5 text-left sm:min-h-[4.75rem] sm:p-2'
const ring = (d) => (iso(d) === today ? 'ring-2 ring-primary' : '')
</script>

<template>
  <div>
    <div class="grid grid-cols-7 gap-1.5 text-center text-xs font-semibold text-muted sm:gap-2" aria-hidden="true">
      <div v-for="h in HEADERS" :key="h" class="py-2">{{ h }}</div>
    </div>
    <div class="grid grid-cols-7 gap-1.5 sm:gap-2" role="grid" :aria-label="`Kalender ${room.room}`">
      <div v-for="n in lead" :key="`pad-${n}`" aria-hidden="true" />
      <template v-for="d in days" :key="d">
        <button
          v-if="cellOf(d)?.bookingId"
          type="button"
          role="gridcell"
          :class="[base, stateOf(d).cls, ring(d), 'cursor-pointer transition hover:opacity-80']"
          :title="describe(d)"
          :aria-label="describe(d)"
          @click="emit('select', cellOf(d).bookingId)"
        >
          <span class="text-sm font-semibold text-ink">{{ d }}</span>
          <span class="mt-auto w-full truncate text-[11px] font-medium">{{ stateOf(d).label }}</span>
        </button>
        <div v-else role="gridcell" :class="[base, stateOf(d).cls, ring(d)]" :title="describe(d)" :aria-label="describe(d)">
          <span class="text-sm font-semibold text-ink">{{ d }}</span>
          <span class="mt-auto w-full truncate text-[11px]">{{ stateOf(d).label }}</span>
        </div>
      </template>
    </div>
  </div>
</template>
