<?php

namespace App\Http\Controllers\Kurikulum;

use App\Http\Controllers\Concerns\PageControllerSupport;
use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Support\MapelNonAkademik;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PageController extends Controller
{
    use PageControllerSupport;

    public function jadwal(Request $request)
    {
        $semesterAktif = $this->semesterAktif();

        $semesterList = DB::table('semester as s')
            ->join('tahun_ajaran as t', 't.id_tahun_ajaran', '=', 's.id_tahun_ajaran')
            ->orderByDesc('t.tanggal_mulai')
            ->orderByDesc('s.tanggal_mulai')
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
            })
            ->orderByRaw('COALESCE(t.urutan, 99)')
            ->orderBy('k.nama_kelas')
            ->get(['k.id_kelas', 'k.nama_kelas', 't.nama_tingkat', 'g.nama_guru', 't.urutan as urutan_tingkat'])
            ->map(fn ($k) => [
                'id' => (int) $k->id_kelas,
                'nama' => $k->nama_kelas,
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

        $guru = DB::table('guru')
            ->where('is_aktif', true)
            ->orderBy('nama_guru')
            ->get(['id_guru', 'nama_guru'])
            ->map(fn ($g) => ['id' => (int) $g->id_guru, 'nama' => $g->nama_guru])
            ->all();

        $mapel = DB::table('mata_pelajaran')
            ->where('is_aktif', true)
            ->orderBy('nama_mapel')
            ->get(['id_mata_pelajaran', 'nama_mapel'])
            ->map(fn ($m) => [
                'id' => (int) $m->id_mata_pelajaran,
                'nama' => $m->nama_mapel,
                'kegiatan_non_akademik' => MapelNonAkademik::adalah($m->nama_mapel),
            ])
            ->all();

        $jadwalTersimpan = [];

        if ($idKelas && $idSemester) {
            $jadwalTersimpan = DB::table('jadwal_pelajaran as j')
                ->leftJoin('mata_pelajaran as m', 'm.id_mata_pelajaran', '=', 'j.id_mata_pelajaran')
                ->leftJoin('guru as g', 'g.id_guru', '=', 'j.id_guru')
                ->where('j.id_kelas', $idKelas)
                ->where('j.id_semester', $idSemester)
                ->whereIn('j.hari', self::daftarNomorHariJadwal())
                ->orderBy('j.hari')
                ->orderBy('j.jam_mulai')
                ->get([
                    'j.id_jadwal',
                    'j.hari',
                    'j.jam_mulai',
                    'j.jam_selesai',
                    'j.id_mata_pelajaran',
                    'j.id_guru',
                    'j.ruang',
                    'm.nama_mapel',
                    'g.nama_guru',
                ])
                ->map(fn ($j) => [
                    'id_jadwal' => (int) $j->id_jadwal,
                    'hari' => (int) $j->hari,
                    'jam_mulai' => substr((string) $j->jam_mulai, 0, 5),
                    'jam_selesai' => substr((string) $j->jam_selesai, 0, 5),
                    'id_mata_pelajaran' => (int) $j->id_mata_pelajaran,
                    'id_guru' => $j->id_guru !== null ? (int) $j->id_guru : null,
                    'ruang' => $j->ruang ?? '',
                    'nama_mapel' => $j->nama_mapel,
                    'nama_guru' => $j->nama_guru ?? '',
                    'kegiatan_non_akademik' => MapelNonAkademik::adalah($j->nama_mapel),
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

            $slotDitemukan = null;
            foreach ($daftarSlot as $s => $info) {
                if ($info['mulai'] === $j['jam_mulai']) {
                    $slotDitemukan = $s;
                    break;
                }
            }

            if ($slotDitemukan === null) {
                foreach ($daftarSlot as $s => $info) {
                    if ($matriks[$h][$s] === null) {
                        $slotDitemukan = $s;
                        break;
                    }
                }
            }

            if ($slotDitemukan !== null) {
                $matriks[$h][$slotDitemukan] = $j;
            }
        }

        return view('akademik.jadwal', [
            'kelas' => $kelas,
            'mapel' => $mapel,
            'guru' => $guru,
            'semester' => $semesterList,
            'semesterTerpilih' => $semesterTerpilih,
            'kelasTerpilih' => $kelasTerpilih,
            'jadwalTersimpan' => $jadwalTersimpan,
            'daftarHari' => $daftarHari,
            'daftarSlot' => $daftarSlot,
            'matriks' => $matriks,
        ]);
    }
}
