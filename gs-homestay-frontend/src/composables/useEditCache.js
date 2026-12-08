// Menyimpan data baris yang diklik "Ubah" agar halaman form langsung terisi
// (kontrak tidak punya GET detail untuk kamar dan akun; bila cache kosong, form mencarinya lewat daftar).
const cache = new Map()

export const setEditItem = (kind, item) => cache.set(`${kind}:${item.id}`, item)
export const getEditItem = (kind, id) => cache.get(`${kind}:${id}`) ?? null
