<?php

namespace App\Http\Controllers\Kurikulum;

use App\Http\Controllers\Concerns\PageControllerSupport;
use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Services\SalinSemesterService;
use App\Support\KelasOperasional;
use App\Support\DatabaseSchema;
use App\Support\TahunAjaranStatus;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PageController extends Controller
{
    use PageControllerSupport;

    public function salinSemester(Request $request, SalinSemesterService $service)
    {
        $data = $request->validate([
            'semester_asal' => ['nullable', 'integer', 'exists:semester,id_semester'],
        ]);
        $semesterList = $service->daftarSemester();
        $semesterAktifId = TahunAjaranStatus::semesterAktifId();
        $semesterAsalId = (int) ($data['semester_asal'] ?? $semesterAktifId ?? 0);

        return view('akademik.salin-semester', [
            'semesterList' => $semesterList,
            'semesterAsalId' => $semesterAsalId,
            'pratinjau' => $semesterAsalId > 0 ? $service->pratinjau($semesterAsalId) : null,
        ]);
    }

    public function jadwal(Request $request)
    {
        $kelasMemilikiRuang = DatabaseSchema::hasColumn('kelas', 'id_ruang');
        $semesterAktif = $this->semesterAktif();
        $arsip = $request->boolean('arsip');

        $semesterQuery = DB::table('semester as s')
            ->join('tahun_ajaran as t', 't.id_tahun_ajaran', '=', 's.id_tahun_ajaran')
            ->orderByDesc('t.tanggal_mulai')
            ->orderByDesc('s.tanggal_mulai');
        TahunAjaranStatus::batasiQuery(
            $semesterQuery,
            't',
            $arsip ? TahunAjaranStatus::SELESAI : TahunAjaranStatus::BERJALAN,
        );

        $semesterList = $semesterQuery
            ->get(['s.id_semester', 's.nama_semester', 's.id_tahun_ajaran', 't.nama_tahun_ajaran'])
            ->map(fn ($s) => [
                'id' => (int) $s->id_semester,
                'nama' => $s->nama_semester,
                'tahun' => $s->nama_tahun_ajaran,
                'id_tahun_ajaran' => $s->id_tahun_ajaran !== null ? (int) $s->id_tahun_ajaran : null,
            ])
            ->all();

        $idSemester = (int) $request->query('semester', $semesterAktif->id_semester ?? ($semesterList[0]['id'] ?? 0));
        $semesterTerpilih = collect($semesterList)->firstWhere('id', $idSemester) ?? ($semesterList[0] ?? null);

        if ($semesterTerpilih) {
            $idSemester = (int) $semesterTerpilih['id'];
        }

        $idTahunAjaran = $semesterTerpilih['id_tahun_ajaran'] ?? null;

        $kelas = DB::table('kelas as k')
            ->leftJoin('tingkat as t', 't.id_tingkat', '=', 'k.id_tingkat')
            ->leftJoin('penugasan_wali_kelas as pw', function ($join) use ($idSemester) {
                $join->on('pw.id_kelas', '=', 'k.id_kelas')
                    ->where('pw.id_semester', '=', $idSemester);
            })
            ->leftJoin('guru as g', 'g.id_guru', '=', 'pw.id_guru')
            ->where('k.is_aktif', true)
            ->when($idTahunAjaran, function ($query) use ($idTahunAjaran) {
                $query->where(function ($q) use ($idTahunAjaran) {
                    $q->where('k.id_tahun_ajaran', $idTahunAjaran)
                        ->orWhereNull('k.id_tahun_ajaran');
                });
            });
        KelasOperasional::batasi($kelas, 'k');
        $kelasSelect = [
            'k.id_kelas',
            'k.nama_kelas',
            't.nama_tingkat',
            'g.nama_guru',
            't.urutan as urutan_tingkat',
        ];
        if ($kelasMemilikiRuang) {
            $kelas->leftJoin('ruang as r', 'r.id_ruang', '=', 'k.id_ruang');
            $kelasSelect[] = 'r.nama as nama_ruang';
        } else {
            $kelasSelect[] = DB::raw('NULL AS nama_ruang');
        }
        $kelas = $kelas->orderByRaw('COALESCE(t.urutan, 99)')
            ->orderBy('k.nama_kelas')
            ->get($kelasSelect)
            ->map(fn ($k) => [
                'id' => (int) $k->id_kelas,
                'nama' => $k->nama_kelas,
                'ruang' => $k->nama_ruang,
                'tingkat' => $k->nama_tingkat ?? '-',
                'wali' => $k->nama_guru ?? '(belum ditetapkan)',
                'urutan_tingkat' => $k->urutan_tingkat !== null ? (int) $k->urutan_tingkat : 99,
                'jumlah' => 0,
            ])
            ->all();

        // Urutkan kelas sesuai urutan natural (1-20, dsb.)
        usort($kelas, function ($a, $b) {
            $urutanA = $a['urutan_tingkat'] ?? 99;
            $urutanB = $b['urutan_tingkat'] ?? 99;

            if ($urutanA !== $urutanB) {
                return $urutanA <=> $urutanB;
            }

            $cmp = strnatcasecmp($a['nama'] ?? '', $b['nama'] ?? '');

            return $cmp !== 0 ? $cmp : (($a['id'] ?? 0) <=> ($b['id'] ?? 0));
        });

        $idKelas = (int) $request->query('kelas', $kelas[0]['id'] ?? 0);
        $kelasTerpilih = collect($kelas)->firstWhere('id', $idKelas) ?? ($kelas[0] ?? null);

        if ($kelasTerpilih) {
            $idKelas = (int) $kelasTerpilih['id'];
        }

        $mapel = DB::table('mata_pelajaran')
            ->where('is_aktif', true)
            ->orderBy('urutan_tampil')
            ->get(['id_mata_pelajaran', 'nama_mapel', 'jenis'])
            ->map(fn ($m) => [
                'id' => (int) $m->id_mata_pelajaran,
                'nama' => $m->nama_mapel,
                'jenis' => $m->jenis,
                'kegiatan_non_akademik' => $m->jenis === 'kegiatan',
            ])
            ->all();

        $penugasan = $idKelas && $idSemester
            ? DB::table('penugasan_mengajar as pm')
                ->join('mata_pelajaran as m', 'm.id_mata_pelajaran', '=', 'pm.id_mata_pelajaran')
                ->join('guru as g', 'g.id_guru', '=', 'pm.id_guru')
                ->where('pm.id_kelas', $idKelas)
                ->where('pm.id_semester', $idSemester)
                ->orderBy('m.urutan_tampil')
                ->get([
                    'pm.id_penugasan_mengajar',
                    'pm.id_mata_pelajaran',
                    'pm.id_guru',
                    'm.nama_mapel',
                    'g.nama_guru',
                ])
                ->map(fn ($assignment) => [
                    'id' => (int) $assignment->id_penugasan_mengajar,
                    'id_mata_pelajaran' => (int) $assignment->id_mata_pelajaran,
                    'id_guru' => (int) $assignment->id_guru,
                    'label' => $assignment->nama_mapel.' — '.$assignment->nama_guru,
                ])
                ->all()
            : [];
        $jadwalTersimpan = [];

        if ($idKelas && $idSemester) {
            $jadwalQuery = DB::table('jadwal_pelajaran as j')
                ->join('kelas as k', 'k.id_kelas', '=', 'j.id_kelas')
                ->leftJoin('mata_pelajaran as m', 'm.id_mata_pelajaran', '=', 'j.id_mata_pelajaran')
                ->leftJoin('guru as g', 'g.id_guru', '=', 'j.id_guru')
                ->where('j.id_kelas', $idKelas)
                ->where('j.id_semester', $idSemester)
                ->whereIn('j.hari', self::daftarNomorHariJadwal())
                ->orderBy('j.hari')
                ->orderBy('j.jam_ke');
            $jadwalSelect = [
                'j.id_jadwal',
                'j.hari',
                'j.jam_ke',
                'j.jam_mulai',
                'j.jam_selesai',
                'j.id_mata_pelajaran',
                'j.id_guru',
                'j.id_penugasan_mengajar',
                'm.nama_mapel',
                'm.jenis',
                'g.nama_guru',
            ];
            if ($kelasMemilikiRuang) {
                $jadwalQuery->leftJoin('ruang as r', 'r.id_ruang', '=', 'k.id_ruang');
                $jadwalSelect[] = 'r.nama as nama_ruang';
            } else {
                $jadwalSelect[] = DB::raw('NULL AS nama_ruang');
            }
            $jadwalTersimpan = $jadwalQuery->get($jadwalSelect)
                ->map(fn ($j) => [
                    'id_jadwal' => (int) $j->id_jadwal,
                    'hari' => (int) $j->hari,
                    'jam_ke' => (int) $j->jam_ke,
                    'jam_mulai' => substr((string) $j->jam_mulai, 0, 5),
                    'jam_selesai' => substr((string) $j->jam_selesai, 0, 5),
                    'id_mata_pelajaran' => (int) $j->id_mata_pelajaran,
                    'id_guru' => $j->id_guru !== null ? (int) $j->id_guru : null,
                    'id_penugasan_mengajar' => $j->id_penugasan_mengajar !== null ? (int) $j->id_penugasan_mengajar : null,
                    'ruang' => $j->nama_ruang ?? '',
                    'nama_mapel' => $j->nama_mapel,
                    'nama_guru' => $j->nama_guru ?? '',
                    'jenis' => $j->jenis,
                    'kegiatan_non_akademik' => $j->jenis === 'kegiatan',
                ])
                ->all();
        }

        $daftarHari = self::daftarHariJadwal();
        $daftarSlot = self::daftarSlotJadwal();

        $matriks = [];
        foreach (array_keys($daftarHari) as $h) {
            foreach (array_keys($daftarSlot) as $s) {
                $matriks[$h][$s] = null;
            }
        }

        foreach ($jadwalTersimpan as $j) {
            $h = (int) $j['hari'];
            if (! isset($daftarHari[$h])) {
                continue;
            }

            if (array_key_exists($j['jam_ke'], $matriks[$h])) {
                $matriks[$h][$j['jam_ke']] = $j;
            }
        }

        return view('akademik.jadwal', [
            'kelas' => $kelas,
            'mapel' => $mapel,
            'penugasan' => $penugasan,
            'semester' => $semesterList,
            'semesterTerpilih' => $semesterTerpilih,
            'arsip' => $arsip,
            'kelasTerpilih' => $kelasTerpilih,
            'jadwalTersimpan' => $jadwalTersimpan,
            'daftarHari' => $daftarHari,
            'daftarSlot' => $daftarSlot,
            'matriks' => $matriks,
        ]);
    }

    public function jadwalPdf(Request $request)
    {
        $data = $request->validate([
            'semester' => ['required', 'integer', 'exists:semester,id_semester'],
            'kelas' => ['required', 'integer', 'exists:kelas,id_kelas'],
        ]);

        $semester = DB::table('semester as s')
            ->join('tahun_ajaran as t', 't.id_tahun_ajaran', '=', 's.id_tahun_ajaran')
            ->where('s.id_semester', $data['semester'])
            ->first(['s.nama_semester', 't.nama_tahun_ajaran']);
        $kelasQuery = DB::table('kelas as k')
            ->leftJoin('penugasan_wali_kelas as pw', function ($join) use ($data): void {
                $join->on('pw.id_kelas', '=', 'k.id_kelas')
                    ->where('pw.id_semester', '=', $data['semester']);
            })
            ->leftJoin('guru as g', 'g.id_guru', '=', 'pw.id_guru')
            ->where('k.id_kelas', $data['kelas']);
        KelasOperasional::batasi($kelasQuery, 'k');
        $kelas = $kelasQuery->first(['k.nama_kelas', 'g.nama_guru']);

        if ($semester === null || $kelas === null) {
            abort(404);
        }

        $days = self::daftarHariJadwal();
        $slots = self::daftarSlotJadwal();
        $matrix = [];
        $kelasMemilikiRuang = DatabaseSchema::hasColumn('kelas', 'id_ruang');

        foreach (array_keys($days) as $day) {
            foreach (array_keys($slots) as $slot) {
                $matrix[$day][$slot] = null;
            }
        }

        $rowsQuery = DB::table('jadwal_pelajaran as j')
            ->join('mata_pelajaran as m', 'm.id_mata_pelajaran', '=', 'j.id_mata_pelajaran')
            ->leftJoin('guru as g', 'g.id_guru', '=', 'j.id_guru')
            ->where('j.id_kelas', $data['kelas'])
            ->where('j.id_semester', $data['semester'])
            ->orderBy('j.hari')
            ->orderBy('j.jam_ke');
        $rowsSelect = ['j.hari', 'j.jam_ke', 'm.nama_mapel', 'm.jenis', 'g.nama_guru'];
        if ($kelasMemilikiRuang) {
            $rowsQuery
                ->join('kelas as kelas_ruang', 'kelas_ruang.id_kelas', '=', 'j.id_kelas')
                ->leftJoin('ruang as r', 'r.id_ruang', '=', 'kelas_ruang.id_ruang');
            $rowsSelect[] = 'r.nama as nama_ruang';
        } else {
            $rowsSelect[] = DB::raw('NULL AS nama_ruang');
        }
        $rows = $rowsQuery->get($rowsSelect);

        foreach ($rows as $row) {
            if (isset($matrix[$row->hari])
                && array_key_exists($row->jam_ke, $matrix[$row->hari])) {
                $matrix[$row->hari][$row->jam_ke] = [
                    'mapel' => $row->nama_mapel,
                    'guru' => $row->jenis === 'kegiatan' ? null : $row->nama_guru,
                    'ruang' => $row->nama_ruang,
                ];
            }
        }

        return Pdf::loadView('akademik.pdf.jadwal-kelas', [
            'kelas' => $kelas->nama_kelas,
            'wali' => $kelas->nama_guru,
            'semester' => $semester->nama_semester,
            'tahunAjaran' => $semester->nama_tahun_ajaran,
            'logo' => $this->logoSekolahDataUri(),
            'hari' => $days,
            'slot' => $slots,
            'matriks' => $matrix,
            'draft' => true,
        ])
            ->setPaper('a4', 'landscape')
            ->download('jadwal-'.Str::slug($kelas->nama_kelas).'.pdf');
    }

    private function logoSekolahDataUri(): ?string
    {
        $path = public_path((string) config('sekolah.logo', 'images/logo.png'));
        if (! is_file($path)) {
            return null;
        }

        $mime = mime_content_type($path) ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($path));
    }
}
