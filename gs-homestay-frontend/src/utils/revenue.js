import { formatTanggal } from './format'

const BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember']

// Ringkasan pendapatan per periode, dihitung dari data.items[] (tanpa mengubah response API).
// - periode harian/bulanan: per tanggal check-in
// - rentang tanggal: per bulan jika melintasi beberapa bulan, selain itu per tanggal
// Hasil: [{ key, label, count, revenue, percent }] (percent = bagian terhadap periode tertinggi)
export function groupRevenue(items, period, range = {}) {
  const byMonth = period === 'range' && range.start_date && range.end_date && range.start_date.slice(0, 7) !== range.end_date.slice(0, 7)
  const map = new Map()
  for (const item of items) {
    const key = byMonth ? item.checkIn.slice(0, 7) : item.checkIn
    const row = map.get(key) || { key, count: 0, revenue: 0 }
    row.count += 1
    row.revenue += item.totalPrice
    map.set(key, row)
  }
  const rows = [...map.values()].sort((a, b) => (a.key < b.key ? -1 : 1))
  const max = Math.max(0, ...rows.map((r) => r.revenue))
  return rows.map((r) => ({
    ...r,
    label: byMonth ? `${BULAN[Number(r.key.slice(5, 7)) - 1]} ${r.key.slice(0, 4)}` : formatTanggal(r.key),
    percent: max ? Math.max(4, Math.round((r.revenue / max) * 100)) : 0,
  }))
}
