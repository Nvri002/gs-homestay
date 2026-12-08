# GS Homestay Pekanbaru — Frontend

Antarmuka web untuk *Sistem Informasi Manajemen Homestay dan Reservasi Online Berbasis Web (Studi Kasus: GS Homestay Pekanbaru)*.
Vue 3 (Composition API) · Vite · Vue Router 4 · Pinia · Axios · Tailwind CSS v4.

## Menjalankan

```bash
npm install
cp .env.example .env        # atur VITE_API_BASE_URL bila backend tidak di 127.0.0.1:8000
npm run dev                 # http://localhost:5173
npm run build               # hasil di dist/
```

Backend Laravel (Sanctum) harus berjalan dan mengizinkan CORS dari `http://localhost:5173`.
Pengujian penyambungan: lihat **INTEGRATION_CHECKLIST.md**.

## Struktur

```
src/
├─ services/      Axios (api.js), pemanggilan endpoint per modul, mappers.js (pembacaan field response)
├─ stores/        auth (token & user), ui (toast), bookingDraft (draft pemesanan)
├─ router/        route + guard login/peran
├─ layouts/       PublicLayout (publik & Tamu), DashboardLayout (sidebar penuh untuk Host & Pengawas)
├─ components/    common/ (UI dasar), booking/, host/, pengawas/, layout/
├─ composables/   useApiError (error 422), useAsyncAction (anti double-submit), useBookRoom
├─ utils/         format, constants, statusMap, search, timeline, fileValidation, dll.
└─ views/         auth/, public/, tamu/, host/, pengawas/, shared/
                 (form Tambah/Ubah Homestay, Kamar, dan Akun adalah halaman tersendiri, bukan modal)
```

Halaman tidak berisi data dummy: seluruh data berasal langsung dari REST API Laravel.
Titik penyesuaian bila format response backend berbeda: `services/mappers.js`, `stores/auth.js`, `utils/constants.js`.
