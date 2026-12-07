<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Support\DatabaseSchema;
use RuntimeException;

class DashboardService
{
    public function __construct(private readonly PengumumanService $pengumuman) {}

    /**
     * @return array{
     *     judul:string,
     *     keterangan:string,
     *     statistik:list<array{label:string,nilai:string|int,keterangan:string,ikon:string,warna:string}>,
     *     bagian:list<array{judul:string,baris:list<array{judul:string,keterangan:string,badge?:string}>}>,
     *     tautan:list<array{judul:string,keterangan:string,rute:string}>,
     *     peringatan_semester?:array{pesan:string,id_semester:int|null,label:string|null}|null,
     *     pengumuman:Collection
     * }
     */
    public function untukRole(string $role, int $idPengguna): array
    {
        $pengumuman = DB::getDriverName() === 'pgsql'
            ? $this->pengumuman->aktifUntuk($idPengguna, $role)
            : collect();

        $data = match ($role) {
            'admin' => $this->dashboardAdmin(),
            'pks_kurikulum' => $this->dashboardKurikulum(),
            'pks_kesiswaan' => $this->dashboardKesiswaan(),
            'pks_sarpras' => $this->dashboardSarpras(),
            'wali_kelas' => $this->dashboardWali($idPengguna),
            'guru_mapel' => $this->dashboardGuru($idPengguna),
            default => throw new RuntimeException('Dashboard belum ditentukan untuk role aktif.'),
        };

        return [
            ...$data,
            'pengumuman' => $pengumuman,
        ];
    }

    private function dashboardAdmin(): array
    {
        $akun = DB::table('role as r')
            ->leftJoin('pengguna_role as pr', 'pr.id_role', '=', 'r.id_role')
            ->leftJoin('pengguna as p', 'p.id_pengguna', '=', 'pr.id_pengguna')
            ->groupBy('r.nama_role')
            ->orderBy('r.nama_role')
            ->get([
                'r.nama_role',
                DB::raw('COUNT(DISTINCT CASE WHEN p.is_aktif THEN p.id_pengguna END) AS aktif'),
                DB::raw('COUNT(DISTINCT CASE WHEN p.id_pengguna IS NOT NULL AND NOT p.is_aktif THEN p.id_pengguna END) AS nonaktif'),
            ]);

        $gagalLogin = DB::table('log_login')
            ->where('berhasil', false)
            ->where('waktu', '>=', now()->subDay())
            ->count();

        $latestMigration = DB::table('migrations')
            ->orderByDesc('batch')
            ->orderByDesc('migration')
            ->value('migration');

        $ukuranBasisData = DB::getDriverName() === 'pgsql'
            ? (int) DB::selectOne('SELECT pg_database_size(current_database()) AS ukuran')->ukuran
            : null;

        $metadataCadangan = $this->metadataCadangan();
        $statusCadangan = $metadataCadangan
            ? strtoupper((string) $metadataCadangan['status']).' · '.Carbon::parse($metadataCadangan['completed_at'])->locale('id')->translatedFormat('d M Y H:i').' · '.$this->ukuranBerkas((int) $metadataCadangan['size_bytes'])
            : 'Belum ada metadata cadangan';

        return [
            'judul' => 'Dashboard Admin',
            'keterangan' => 'Ringkasan akun, keamanan, dan kesiapan operasional sistem.',
            'statistik' => [
                $this->stat('Percobaan login gagal (24 jam)', $gagalLogin, 'Berdasarkan log login', 'shield', 'coral'),
                $this->stat('Ukuran basis data', $ukuranBasisData === null ? '—' : $this->ukuranBerkas($ukuranBasisData), 'Database aktif', 'database', 'blue'),
                $this->stat('Versi migration', $latestMigration ?: 'Belum tersedia', 'Migration terakhir tercatat', 'clock', 'grape'),
                $this->stat('Cadangan terakhir', $statusCadangan, 'Metadata dari skrip backup', 'folder', 'leaf'),
            ],
            'bagian' => [
                [
                    'judul' => 'Akun per role',
                    'baris' => $akun->map(fn (object $row): array => [
                        'judul' => $this->labelRole((string) $row->nama_role),
                        'keterangan' => $row->aktif.' aktif · '.$row->nonaktif.' nonaktif',
                    ])->all(),
                ],
                [
                    'judul' => 'Ketersediaan layanan',
                    'baris' => [
                        ['judul' => 'Antrean reset sandi Admin', 'keterangan' => 'Belum tersedia: aplikasi belum memiliki antrean reset sandi Admin yang persisten.'],
                        ['judul' => 'Status penguncian akun', 'keterangan' => 'Belum tersedia: pembatasan login saat ini disimpan pada cache, bukan sebagai status akun yang dapat direkap.'],
                    ],
                ],
            ],
            'tautan' => [
                $this->tautan('Kelola pengguna', 'admin.pengguna', 'Akun, peran, dan status pengguna.'),
                $this->tautan('Log login', 'admin.log', 'Tinjau percobaan masuk.'),
                $this->tautan('Jejak audit', 'admin.audit', 'Perubahan yang tercatat pada sistem.'),
            ],
        ];
    }

    /**
     * @return array{pesan: string, id_semester: int|null, label: string|null}|null
     */
    private function peringatanSemester(): ?array
    {
        $hariIni = today()->toDateString();
        $aktif = DB::table('semester as s')
            ->join('tahun_ajaran as ta', 'ta.id_tahun_ajaran', '=', 's.id_tahun_ajaran')
            ->where('s.is_aktif', true)
            ->first([
                's.nama_semester',
                's.tanggal_mulai',
                's.tanggal_selesai',
                'ta.nama_tahun_ajaran',
                'ta.is_aktif as tahun_ajaran_aktif',
            ]);

        if ($aktif !== null
            && (bool) $aktif->tahun_ajaran_aktif
            && $aktif->tanggal_mulai <= $hariIni
            && $aktif->tanggal_selesai >= $hariIni) {
            return null;
        }

        $berikutnya = DB::table('semester as s')
            ->join('tahun_ajaran as ta', 'ta.id_tahun_ajaran', '=', 's.id_tahun_ajaran')
            ->where('ta.is_aktif', true)
            ->where('s.is_aktif', false)
            ->whereDate('s.tanggal_mulai', '<=', $hariIni)
            ->whereDate('s.tanggal_selesai', '>=', $hariIni)
            ->orderBy('s.tanggal_mulai')
            ->orderBy('s.id_semester')
            ->first(['s.id_semester', 's.nama_semester', 'ta.nama_tahun_ajaran']);

        $hariTampilan = Carbon::parse($hariIni)->locale('id')->translatedFormat('d M Y');
        $keteranganAktif = $aktif === null
            ? 'Belum ada semester yang ditandai aktif.'
            : "Semester aktif {$aktif->nama_semester} {$aktif->nama_tahun_ajaran} tidak mencakup tanggal hari ini.";

        return [
            'pesan' => $keteranganAktif." Hari ini: {$hariTampilan}.",
            'id_semester' => $berikutnya === null ? null : (int) $berikutnya->id_semester,
            'label' => $berikutnya === null
                ? null
                : $berikutnya->nama_semester.' '.$berikutnya->nama_tahun_ajaran,
        ];
    }

    private function dashboardKurikulum(): array
    {
        $periode = DB::table('periode_penilaian')
            ->where('status', 'dibuka')
            ->orderBy('urutan')
            ->first(['id_periode_penilaian', 'label', 'tanggal_akhir_input']);

        $progres = $periode
            ? DB::table('vw_progres_nilai')
                ->where('id_periode_penilaian', $periode->id_periode_penilaian)
                ->orderBy('persen')
                ->orderBy('nama_kelas')
                ->limit(8)
                ->get(['nama_kelas', 'nama_mapel', 'nama_guru', 'terisi', 'jumlah_siswa', 'persen'])
            : collect();

        $statusRapor = DB::table('rapor')
            ->select('status')
            ->selectRaw('COUNT(*) AS jumlah')
            ->groupBy('status')
            ->orderBy('status')
            ->get();

        $sesiBelumDiisi = DB::table('vw_sesi_belum_diabsen')
            ->whereDate('tanggal', today())
            ->count();

        $rataProgres = $progres->isEmpty()
            ? '—'
            : number_format((float) $progres->avg('persen'), 1).'%';

        return [
            'judul' => 'Dashboard PKS Kurikulum',
            'keterangan' => 'Pantau periode penilaian, pengisian nilai, rapor, dan absensi.',
            'statistik' => [
                $this->stat('Periode input aktif', $periode->label ?? 'Tidak ada', $periode?->tanggal_akhir_input ? 'Batas input '.Carbon::parse($periode->tanggal_akhir_input)->locale('id')->translatedFormat('d M Y') : 'Belum ada periode dibuka', 'calendar', 'blue'),
                $this->stat('Rata-rata progres nilai', $rataProgres, 'Untuk periode input aktif', 'trend', 'leaf'),
                $this->stat('Rapor tercatat', $statusRapor->sum('jumlah'), 'Akumulasi seluruh periode', 'book', 'grape'),
                $this->stat('Sesi absensi tertunda hari ini', $sesiBelumDiisi, 'Menurut jadwal dan sesi yang tersedia', 'clock', 'sun'),
            ],
            'bagian' => [
                [
                    'judul' => 'Progres kelas dan mata pelajaran',
                    'baris' => $progres->map(fn (object $row): array => [
                        'judul' => $row->nama_kelas.' · '.$row->nama_mapel,
                        'keterangan' => $row->terisi.'/'.$row->jumlah_siswa.' nilai · Guru: '.$row->nama_guru,
                        'badge' => number_format((float) $row->persen, 1).'%',
                    ])->all(),
                ],
                [
                    'judul' => 'Rapor per status',
                    'baris' => $statusRapor->map(fn (object $row): array => [
                        'judul' => ucfirst((string) $row->status),
                        'keterangan' => $row->jumlah.' rapor',
                    ])->all(),
                ],
            ],
            'peringatan_semester' => $this->peringatanSemester(),
            'tautan' => [
                $this->tautan('Periode & nilai', 'akademik.penilaian.index', 'Atur periode dan pantau pengisian.'),
                $this->tautan('Jadwal pelajaran', 'akademik.jadwal', 'Tinjau jadwal semester.'),
                $this->tautan('Alur rapor', 'akademik.rapor.alur', 'Pantau dan kelola status rapor.'),
                $this->tautan('Legger', 'legger.index', 'Lihat rekap nilai historis.'),
            ],
        ];
    }

    private function dashboardKesiswaan(): array
    {
        $anomali = DB::table('vw_anomali_absensi_harian')
            ->orderByDesc('tanggal')
            ->limit(6)
            ->get(['nama_lengkap', 'tanggal', 'jam_hadir_atau_terlambat', 'status_sebelumnya', 'jam_status_berikutnya', 'status_berikutnya']);

        $totalAnomali = DB::table('vw_anomali_absensi_harian')->count();
        $antreanKartu = DB::table('kartu_pelajar')->where('status', 'antrean')->count();
        $cetakUlang = DB::table('kartu_cetak_ulang')->where('status', 'menunggu')->count();
        $sesiHariIni = DB::table('vw_ringkasan_sesi_absensi')
            ->whereDate('tanggal', today())
            ->count();

        return [
            'judul' => 'Dashboard PKS Kesiswaan',
            'keterangan' => 'Pantau kehadiran, anomali absensi, kartu pelajar, dan proses kesiswaan.',
            'statistik' => [
                $this->stat('Sesi absensi hari ini', $sesiHariIni, 'Sesi yang tercatat', 'clock', 'blue'),
                $this->stat('Anomali absensi', $totalAnomali, 'Berdasarkan view anomali harian', 'shield', 'coral'),
                $this->stat('Kartu dalam antrean', $antreanKartu, 'Menunggu penerbitan TU', 'idcard', 'sun'),
                $this->stat('Cetak ulang menunggu', $cetakUlang, 'Permintaan menunggu keputusan', 'file', 'grape'),
            ],
            'bagian' => [[
                'judul' => 'Anomali absensi terbaru',
                'baris' => $anomali->map(fn (object $row): array => [
                    'judul' => $row->nama_lengkap.' · '.Carbon::parse($row->tanggal)->locale('id')->translatedFormat('d M Y'),
                    'keterangan' => 'Jam '.$row->jam_hadir_atau_terlambat.' ('.$row->status_sebelumnya.') lalu jam '.$row->jam_status_berikutnya.' ('.$row->status_berikutnya.')',
                ])->all(),
            ]],
            'tautan' => [
                $this->tautan('Koreksi absensi', 'absensi.koreksi', 'Tinjau dan koreksi data kehadiran.'),
                $this->tautan('Ekstrakurikuler', 'kesiswaan.ekstrakurikuler', 'Kelola data ekstrakurikuler.'),
                $this->tautan('Prestasi siswa', 'kesiswaan.prestasi', 'Kelola prestasi siswa.'),
                $this->tautan('Rekomendasi mutasi', 'kesiswaan.mutasi', 'Tinjau mutasi yang perlu rekomendasi.'),
                $this->tautan('Kartu pelajar', 'kesiswaan.kartu', 'Kelola persetujuan cetak ulang.'),
            ],
        ];
    }

    private function dashboardSarpras(): array
    {
        $kelasMemilikiRuang = DatabaseSchema::hasColumn('kelas', 'id_ruang');
        $ruangMemilikiKeterangan = DatabaseSchema::hasColumn('ruang', 'keterangan_kondisi');
        $kolomKeterangan = $ruangMemilikiKeterangan
            ? 'keterangan_kondisi'
            : DB::raw('NULL AS keterangan_kondisi');
        $kolomKondisi = DB::raw("
            CASE kondisi
                WHEN 'rusak_ringan' THEN 'perlu_perhatian'
                WHEN 'rusak_berat' THEN 'perbaikan'
                ELSE kondisi
            END AS kondisi
        ");
        $ruang = DB::table('ruang')
            ->where('is_aktif', true)
            ->orderBy('nama')
            ->get(['id_ruang', 'nama', 'kode', 'jenis', 'kapasitas', $kolomKondisi]);

        $ruangPerhatian = DB::table('ruang')
            ->whereIn('kondisi', ['perlu_perhatian', 'perbaikan', 'rusak_ringan', 'rusak_berat'])
            ->orderBy('nama')
            ->get(['id_ruang', 'nama', 'kode', 'jenis', $kolomKondisi, $kolomKeterangan, 'is_aktif']);

        $idSemesterAktif = DB::selectOne('SELECT public.fn_semester_aktif() AS id_semester')->id_semester;
        $sekarang = Carbon::now();
        $jadwalHariIni = $idSemesterAktif && $kelasMemilikiRuang
            ? DB::table('jadwal_pelajaran as j')
                ->join('kelas', 'kelas.id_kelas', '=', 'j.id_kelas')
                ->join('ruang', 'ruang.id_ruang', '=', 'kelas.id_ruang')
                ->where('j.id_semester', $idSemesterAktif)
                ->where('j.hari', $sekarang->dayOfWeekIso)
                ->where('kelas.is_aktif', true)
                ->where('ruang.is_aktif', true)
                ->whereTime('j.jam_mulai', '<=', $sekarang->format('H:i:s'))
                ->whereTime('j.jam_selesai', '>', $sekarang->format('H:i:s'))
                ->orderBy('j.jam_ke')
                ->get([
                    'kelas.nama_kelas',
                    'ruang.nama as nama_ruang',
                    'j.jam_mulai as mulai',
                    'j.jam_selesai as selesai',
                    'j.jam_ke',
                ])
            : collect();
        $kelasPerRuang = $kelasMemilikiRuang
            ? DB::table('kelas')
            ->where('is_aktif', true)
            ->whereNotNull('id_ruang')
            ->get(['id_ruang', 'nama_kelas'])
            ->groupBy('id_ruang')
            : collect();
        $ruangUntukPilihan = DB::table('ruang')
            ->where('is_aktif', true)
            ->orderBy('nama')
            ->get(['id_ruang', 'nama', 'kode']);
        $kelasSelect = ['k.id_kelas', 'k.nama_kelas', 'ta.nama_tahun_ajaran'];
        $kelasSelect[] = $kelasMemilikiRuang
            ? 'k.id_ruang'
            : DB::raw('NULL AS id_ruang');
        $daftarKelasAktif = DB::table('kelas as k')
            ->leftJoin('tahun_ajaran as ta', 'ta.id_tahun_ajaran', '=', 'k.id_tahun_ajaran')
            ->where('k.is_aktif', true)
            ->orderBy('ta.nama_tahun_ajaran')
            ->orderBy('k.nama_kelas')
            ->get($kelasSelect);
        $daftarRuang = DB::table('ruang')
            ->orderBy('nama')
            ->get(['id_ruang', 'nama', 'kode', 'jenis', 'kapasitas', $kolomKondisi, $kolomKeterangan, 'is_aktif']);

        return [
            'judul' => 'Dashboard PKS Sarpras dan Humas',
            'keterangan' => 'Penempatan ruang melekat pada kelas. Jadwal menampilkan ruang yang sedang digunakan berdasarkan hari dan waktu saat ini.',
            'statistik' => [
                $this->stat('Ruang aktif', $ruang->count(), 'Status ketersediaan dari master ruang', 'home', 'blue'),
                $this->stat('Jadwal ruang hari ini', $jadwalHariIni->count(), 'Kelas yang sedang memakai ruang', 'calendar', 'grape'),
                $this->stat('Ruang perlu perhatian', $ruangPerhatian->count(), 'Perlu perhatian atau perbaikan', 'edit', 'coral'),
            ],
            'bagian' => [
                [
                    'judul' => 'Kondisi ruang aktif',
                    'baris' => $ruang->map(fn (object $row): array => [
                        'judul' => $row->nama.' ('.$row->kode.')',
                        'keterangan' => ucfirst(str_replace('_', ' ', (string) $row->jenis)).' · kapasitas '.($row->kapasitas ?? 'belum diatur')
                            .' · kelas '.(($kelasPerRuang->get($row->id_ruang)?->pluck('nama_kelas')->join(', ')) ?: 'belum ditempatkan'),
                        'badge' => ucfirst(str_replace('_', ' ', (string) $row->kondisi)),
                    ])->all(),
                ],
                [
                    'judul' => 'Ruang perlu perhatian',
                    'baris' => $ruangPerhatian->map(fn (object $row): array => [
                        'judul' => $row->nama.' ('.$row->kode.')',
                        'keterangan' => ucfirst(str_replace('_', ' ', (string) $row->jenis)).' · '
                            .(($kelasPerRuang->get($row->id_ruang)?->pluck('nama_kelas')->join(', ')) ?: 'belum ditempatkan')
                            .' · '.($row->keterangan_kondisi ?: ($row->is_aktif ? 'aktif' : 'tidak aktif')),
                        'badge' => ucfirst(str_replace('_', ' ', (string) $row->kondisi)),
                    ])->all(),
                ],
                [
                    'judul' => 'Jadwal ruang hari ini',
                    'baris' => $jadwalHariIni->map(fn (object $row): array => [
                        'judul' => $row->nama_kelas.' · '.$row->nama_ruang,
                        'keterangan' => 'Jam '.$row->jam_ke.' · '.($row->mulai ? substr((string) $row->mulai, 0, 5) : 'waktu belum diatur')
                            .($row->selesai ? '–'.substr((string) $row->selesai, 0, 5) : ''),
                    ])->all(),
                ],
            ],
            'tautan' => [
                $this->tautan('Pengumuman', 'pengumuman.index', 'Tampilkan informasi sesuai sasaran dan masa tayang.'),
            ],
            'pengelolaan_sarpras' => [
                'ruang' => $daftarRuang,
                'ruang_pilihan' => $ruangUntukPilihan,
                'kelas' => $daftarKelasAktif,
                'skema_penempatan_ruang_tersedia' => $kelasMemilikiRuang && $ruangMemilikiKeterangan,
            ],
        ];
    }

    private function dashboardWali(int $idPengguna): array
    {
        $periode = $this->periodeInputAktif();
        $progres = $periode
            ? collect(DB::select(
                'SELECT id_kelas, id_mata_pelajaran, nama_kelas, nama_mapel, nama_guru, terisi, jumlah_siswa, persen
                 FROM public.fn_dashboard_progres_wali(?)
                 WHERE id_periode_penilaian = ?
                 ORDER BY persen',
                [$idPengguna, $periode->id_periode_penilaian]
            ))
            : collect();

        $anomali = DB::table('vw_anomali_absensi_harian')->count();
        $belumDiabsen = DB::table('vw_sesi_belum_diabsen')->whereDate('tanggal', today())->count();

        return [
            'judul' => 'Dashboard Wali Kelas',
            'keterangan' => 'Ringkasan pengisian nilai, kehadiran, dan tindak lanjut kelas perwalian.',
            'statistik' => [
                $this->stat('Periode penilaian aktif', $periode->label ?? 'Tidak ada', $periode?->tanggal_akhir_input ? 'Batas input '.Carbon::parse($periode->tanggal_akhir_input)->locale('id')->translatedFormat('d M Y') : 'Belum ada periode dibuka', 'calendar', 'blue'),
                $this->stat('Mata pelajaran dipantau', $progres->count(), 'Untuk kelas perwalian dan periode aktif', 'book', 'grape'),
                $this->stat('Sesi absensi belum diisi', $belumDiabsen, 'Hari ini', 'clock', 'sun'),
                $this->stat('Anomali absensi', $anomali, 'Dalam cakupan kelas perwalian', 'shield', 'coral'),
            ],
            'bagian' => [[
                'judul' => 'Kelengkapan nilai periode aktif',
                'baris' => $progres->map(fn (object $row): array => [
                    'judul' => $row->nama_kelas.' · '.$row->nama_mapel,
                    'keterangan' => $row->terisi.'/'.$row->jumlah_siswa.' nilai · Guru: '.$row->nama_guru,
                    'badge' => number_format((float) $row->persen, 1).'%',
                    'url' => route('legger.index', [
                        'id_kelas' => (int) $row->id_kelas,
                        'id_periode' => (int) $periode->id_periode_penilaian,
                        'id_mapel' => (int) $row->id_mata_pelajaran,
                    ]),
                ])->all(),
            ]],
            'tautan' => [
                $this->tautan('Daftar siswa perwalian', 'guru.kelas', 'Lihat siswa di kelas perwalian.'),
                $this->tautan('Rapor dan finalisasi', 'wali.rapor.alur', 'Lengkapi dan finalisasi rapor.'),
                $this->tautan('Tanda tangan saya', 'wali.tanda-tangan', 'Kelola tanda tangan wali kelas.'),
            ],
        ];
    }

    private function dashboardGuru(int $idPengguna): array
    {
        $periode = $this->periodeInputAktif();
        $progres = $periode
            ? collect(DB::select(
                'SELECT nama_kelas, nama_mapel, terisi, jumlah_siswa, persen
                 FROM public.fn_dashboard_progres_guru(?)
                 WHERE id_periode_penilaian = ?
                 ORDER BY persen
                 LIMIT 8',
                [$idPengguna, $periode->id_periode_penilaian]
            ))
            : collect();

        $sesiHariIni = DB::table('vw_sesi_belum_diabsen')
            ->whereDate('tanggal', today())
            ->orderBy('jam_ke')
            ->limit(8)
            ->get(['nama_kelas', 'nama_mapel', 'jam_ke', 'jam_mulai', 'jam_selesai']);

        return [
            'judul' => 'Dashboard Guru Mata Pelajaran',
            'keterangan' => 'Ringkasan sesi absensi dan progres nilai untuk penugasan Anda.',
            'statistik' => [
                $this->stat('Periode penilaian aktif', $periode->label ?? 'Tidak ada', $periode?->tanggal_akhir_input ? 'Batas input '.Carbon::parse($periode->tanggal_akhir_input)->locale('id')->translatedFormat('d M Y') : 'Belum ada periode dibuka', 'calendar', 'blue'),
                $this->stat('Mata pelajaran/kelas', $progres->count(), 'Penugasan pada periode aktif', 'book', 'grape'),
                $this->stat('Sesi absensi belum diisi', $sesiHariIni->count(), 'Hari ini', 'clock', 'sun'),
            ],
            'bagian' => [
                [
                    'judul' => 'Sesi absensi hari ini',
                    'baris' => $sesiHariIni->map(fn (object $row): array => [
                        'judul' => 'Jam '.$row->jam_ke.' · '.$row->nama_kelas.' · '.$row->nama_mapel,
                        'keterangan' => substr((string) $row->jam_mulai, 0, 5).'–'.substr((string) $row->jam_selesai, 0, 5),
                    ])->all(),
                ],
                [
                    'judul' => 'Progres nilai periode aktif',
                    'baris' => $progres->map(fn (object $row): array => [
                        'judul' => $row->nama_kelas.' · '.$row->nama_mapel,
                        'keterangan' => $row->terisi.'/'.$row->jumlah_siswa.' nilai',
                        'badge' => number_format((float) $row->persen, 1).'%',
                    ])->all(),
                ],
            ],
            'tautan' => [
                $this->tautan('Absensi per jam', 'guru.absensi', 'Isi sesi absensi dari jadwal Anda.'),
                $this->tautan('Input nilai', 'guru.nilai', 'Kelola nilai untuk penugasan Anda.'),
            ],
        ];
    }

    private function periodeInputAktif(): ?object
    {
        return DB::table('periode_penilaian')
            ->where('status', 'dibuka')
            ->orderBy('urutan')
            ->first(['id_periode_penilaian', 'label', 'tanggal_akhir_input']);
    }

    private function metadataCadangan(): ?array
    {
        $disk = Storage::disk('private');
        if (! $disk->exists('backups/latest.json')) {
            return null;
        }

        $metadata = json_decode($disk->get('backups/latest.json'), true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($metadata)
            || ! isset($metadata['status'], $metadata['completed_at'])
            || ! array_key_exists('size_bytes', $metadata)) {
            throw new RuntimeException('Metadata cadangan tidak memiliki format yang diharapkan.');
        }

        return $metadata;
    }

    private function ukuranBerkas(int $bytes): string
    {
        $unit = ['B', 'KB', 'MB', 'GB', 'TB'];
        $index = 0;
        $ukuran = (float) $bytes;

        while ($ukuran >= 1024 && $index < count($unit) - 1) {
            $ukuran /= 1024;
            $index++;
        }

        return number_format($ukuran, $index === 0 ? 0 : 1).' '.$unit[$index];
    }

    private function labelRole(string $role): string
    {
        return match ($role) {
            'admin' => 'Admin',
            'kepsek' => 'Kepala Sekolah',
            'pks_kurikulum' => 'PKS Kurikulum',
            'pks_kesiswaan' => 'PKS Kesiswaan',
            'pks_sarpras' => 'PKS Sarpras dan Humas',
            'tu' => 'Tata Usaha',
            'wali_kelas' => 'Wali Kelas',
            'guru_mapel' => 'Guru Mata Pelajaran',
            'siswa' => 'Siswa',
            default => str_replace('_', ' ', ucfirst($role)),
        };
    }

    private function stat(string $label, string|int $nilai, string $keterangan, string $ikon, string $warna): array
    {
        return compact('label', 'nilai', 'keterangan', 'ikon', 'warna');
    }

    private function tautan(string $judul, string $rute, string $keterangan): array
    {
        return compact('judul', 'rute', 'keterangan');
    }
}
