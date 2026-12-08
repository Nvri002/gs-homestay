// Status pemesanan resmi dari API Contract (urutan = urutan chip filter).
export const BOOKING_STATUS = {
  menunggu_pembayaran: { label: 'Menunggu Pembayaran', tone: 'warn', description: 'Segera unggah bukti pembayaran sebelum batas waktu.' },
  menunggu_verifikasi: { label: 'Menunggu Verifikasi', tone: 'info', description: 'Pembayaran Anda sedang diperiksa oleh Pengawas Sistem.' },
  pembayaran_terverifikasi: { label: 'Pembayaran Terverifikasi', tone: 'teal', description: 'Pembayaran terverifikasi. Menunggu konfirmasi dari Host.' },
  pembayaran_ditolak: { label: 'Pembayaran Ditolak', tone: 'bad', description: 'Bukti pembayaran ditolak. Silakan unggah ulang bukti yang benar.' },
  terkonfirmasi: { label: 'Terkonfirmasi', tone: 'ok', description: 'Pemesanan Anda telah dikonfirmasi. Selamat menginap!' },
  ditolak: { label: 'Ditolak', tone: 'bad', description: 'Pemesanan ditolak oleh Host.' },
}

export const STATUS_FILTERS = [
  { value: '', label: 'Semua' },
  ...Object.entries(BOOKING_STATUS).map(([value, s]) => ({ value, label: s.label })),
]

// Tombol Unggah Bukti hanya muncul pada dua status ini.
export const CAN_UPLOAD_PROOF = ['menunggu_pembayaran', 'pembayaran_ditolak']

// Status akun/homestay/kamar.
export const ENTITY_STATUS = {
  aktif: { label: 'Aktif', tone: 'ok' },
  nonaktif: { label: 'Nonaktif', tone: 'neutral' },
}

// Status tanggal pada kalender ketersediaan. `mark` = penanda teks agar tidak hanya bergantung warna.
export const CALENDAR_STATUS = {
  tersedia: { label: 'Tersedia', cell: 'bg-ok-bg text-ok-fg', mark: '' },
  ditahan: { label: 'Ditahan', cell: 'bg-amber-bg text-amber-fg', mark: 'D' },
  terpesan: { label: 'Terpesan', cell: 'bg-info-bg text-info-fg', mark: 'P' },
  nonaktif: { label: 'Nonaktif', cell: 'bg-neutral-bg text-neutral-fg', mark: '–' },
}

// Label & warna khusus layar Host/Pengawas (sesuai desain). Nilai status tetap yang resmi dari API.
export const STAFF_STATUS = {
  menunggu_pembayaran: { label: 'Menunggu Pembayaran', tone: 'amber' },
  menunggu_verifikasi: { label: 'Menunggu Verifikasi', tone: 'info' },
  pembayaran_terverifikasi: { label: 'Menunggu Konfirmasi Host', tone: 'violet' },
  pembayaran_ditolak: { label: 'Bukti Ditolak', tone: 'bad' },
  terkonfirmasi: { label: 'Terkonfirmasi', tone: 'ok' },
  ditolak: { label: 'Ditolak Host', tone: 'bad' },
}

// Chip filter di halaman Reservasi Host: seluruh 6 status resmi + Semua.
export const HOST_STATUS_FILTERS = [
  { value: '', label: 'Semua' },
  { value: 'pembayaran_terverifikasi', label: 'Perlu Konfirmasi' },
  { value: 'terkonfirmasi', label: 'Terkonfirmasi' },
  { value: 'menunggu_verifikasi', label: 'Menunggu Verifikasi' },
  { value: 'menunggu_pembayaran', label: 'Menunggu Bayar' },
  { value: 'pembayaran_ditolak', label: 'Bukti Ditolak' },
  { value: 'ditolak', label: 'Ditolak' },
]
