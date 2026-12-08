import { ref } from 'vue'
import { hostBookingService } from '@/services/hostBookingService'
import { verificationService } from '@/services/verificationService'
import { useAuthStore } from '@/stores/auth'
import { ROLES } from '@/utils/constants'

// Badge antrean di sidebar: Host = reservasi pembayaran_terverifikasi, Pengawas = antrean menunggu_verifikasi.
// Dibaca ringan dari meta.total (per_page=1); dibagikan ke seluruh komponen lewat ref modul.
export const pendingCount = ref(0)
let ticket = 0

export async function refreshPendingCount() {
  const auth = useAuthStore()
  const id = ++ticket
  try {
    let total = 0
    if (auth.role === ROLES.HOST) {
      const { meta } = await hostBookingService.list({ status: 'pembayaran_terverifikasi', per_page: 1 })
      total = meta?.total ?? 0
    } else if (auth.role === ROLES.PENGAWAS) {
      const { meta } = await verificationService.list(1, 1)
      total = meta?.total ?? 0
    }
    if (id === ticket) pendingCount.value = total
  } catch {
    /* badge bersifat tambahan: gagal memuat tidak mengganggu halaman */
  }
}
