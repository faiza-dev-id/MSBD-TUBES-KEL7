# AGENTS.md
Proyek: MSBD-TUBES-KEL7 (sistem akademik SMA Swasta Methodist-2 Medan; Laravel, PostgreSQL, Pest).
Branch kerja: rombak-v3. Sumber kebenaran: docs/SPEC_ROMBAK_V3.md. Status kerja: docs/PROGRESS.md.
Baca juga seluruh berkas lain di docs/ sebelum mengubah apa pun.

Aturan keras (rincian di SPEC Bagian 0):
- Bahasa Indonesia untuk tabel/kolom/UI/komentar. Data contoh harus fiktif.
- Perubahan DB hanya lewat migration baru; jangan edit migration lama.
- Jangan menyentuh DB utama untuk perintah destruktif. DROP/recreate hanya untuk DB
  yang namanya diawali "msbd_scratch_".
- TANYA DULU sebelum mengubah/menghapus entri .env yang sudah ada, mengubah password
  role PostgreSQL, menghapus file di luar spec, atau git push --force.
- Jangan mencetak password/APP_KEY. Jangan memakai ekstensi contrib PostgreSQL
  (btree_gist, pg_trgm, pgcrypto) karena DLL-nya diblokir Windows Application Control.
- Jangan melemahkan atau menghapus tes agar lulus. Jelaskan setiap perubahan tes di PROGRESS.md.
- Pertahankan gaya UI yang ada; ubah tampilan hanya sesuai spec.
- Jangan mengklaim berhasil tanpa menjalankan perintahnya dan melihat keluarannya.
  Tes yang di-skip bukan tes yang lulus: laporkan lulus/gagal/skipped.
- Lingkungan: Windows + PowerShell, path berspasi, PostgreSQL 18 lokal.
- Perbarui docs/PROGRESS.md dan commit kecil-kecil setelah tiap langkah bermakna.