# Backup dan pemulihan

## Backup lokal

Skrip mengambil koneksi `pgsql_maintenance` dari konfigurasi Laravel tanpa menampilkan credential, membuat dump custom `pg_dump -Fc`, memvalidasi daftar arsip dengan `pg_restore --list`, lalu mempertahankan sejumlah file terbaru per database.

```powershell
.\scripts\backup.ps1 -Database msbd_scratch_test -RetainCount 7
```

Tanpa parameter `-Database`, nama database berasal dari koneksi yang dipilih. Output mencantumkan path dan ukuran file, bukan password. Direktori default adalah `backup\` dan sudah dikecualikan dari Git.

## Restore uji

Restore hanya menerima target baru yang namanya diawali `msbd_scratch_`; jika target sudah ada, skrip berhenti tanpa menimpa atau menghapusnya.

```powershell
.\scripts\restore.ps1 `
  -BackupFile .\backup\<nama-backup>.dump `
  -TargetDatabase msbd_scratch_restore_p9
```

Skrip memvalidasi arsip, membuat database baru dengan pemilik `app_owner`, menjalankan `pg_restore --exit-on-error`, lalu menghitung tabel dasar hasil restore. Jika restore gagal, scratch dipertahankan untuk diagnosis dan tidak otomatis dihapus.

## Retensi dan keamanan

- Simpan backup di media terenkripsi dengan akses terbatas; direktori lokal bukan pengganti off-site backup.
- Retensi default skrip backup adalah tujuh file per database. Retensi harus disesuaikan dengan kebijakan sekolah.
- Uji restore dan verifikasi skema/ACL secara berkala. Backup yang belum pernah direstore belum dapat dianggap dapat dipulihkan.
- Jangan mengirim backup atau log yang berisi data pribadi ke pihak ketiga.

## Hasil uji P9

Path, ukuran, exit code, hasil pemeriksaan arsip, database target, dan jumlah tabel hasil restore dicatat di `PROGRESS.md`. Uji P9 dilakukan dari dan ke database scratch; backup database utama tidak diubah oleh uji ini.
