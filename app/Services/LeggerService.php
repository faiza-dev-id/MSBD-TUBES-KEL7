<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class LeggerService
{
    public function data(int $idKelas, int $idPeriode, ?int $idMapel = null): array
    {
        $role = (string) session('role_aktif', session('role', ''));
        if (! in_array($role, ['kepsek', 'pks_kurikulum', 'tu', 'wali_kelas'], true)) {
            abort(403);
        }

        $period = DB::table('periode_penilaian as pp')
            ->join('semester as sm', 'sm.id_semester', '=', 'pp.id_semester')
            ->join('tahun_ajaran as ta', 'ta.id_tahun_ajaran', '=', 'sm.id_tahun_ajaran')
            ->where('pp.id_periode_penilaian', $idPeriode)
            ->first(['pp.id_periode_penilaian', 'pp.judul_rapor', 'sm.id_semester', 'sm.nama_semester', 'ta.nama_tahun_ajaran']);
        $class = DB::table('kelas')->where('id_kelas', $idKelas)->first(['id_kelas', 'nama_kelas']);

        abort_unless($period && $class, 404);
        if ($role === 'wali_kelas') {
            $assigned = DB::table('penugasan_wali_kelas as pw')
                ->join('guru as g', 'g.id_guru', '=', 'pw.id_guru')
                ->where('pw.id_kelas', $idKelas)
                ->where('pw.id_semester', $period->id_semester)
                ->where('g.id_pengguna', (int) session('id_pengguna'))
                ->where('g.is_aktif', true)
                ->value('pw.id_penugasan_wali_kelas') !== null;
            abort_unless($assigned, 404);
        }

        $availableSubjects = DB::table('penugasan_mengajar as pm')
            ->join('mata_pelajaran as m', 'm.id_mata_pelajaran', '=', 'pm.id_mata_pelajaran')
            ->where('pm.id_kelas', $idKelas)
            ->where('pm.id_semester', $period->id_semester)
            ->orderBy('m.nama_mapel')
            ->get(['m.id_mata_pelajaran as id', 'm.nama_mapel as nama'])
            ->map(static fn (object $subject): array => [
                'id' => (int) $subject->id,
                'nama' => (string) $subject->nama,
            ])
            ->all();
        $subjectIdsByName = [];
        foreach ($availableSubjects as $subject) {
            $subjectIdsByName[$subject['nama']] = $subject['id'];
        }

        $selectedSubject = null;
        if ($idMapel !== null) {
            foreach ($availableSubjects as $subject) {
                if ($subject['id'] === $idMapel) {
                    $selectedSubject = $subject['nama'];
                    break;
                }
            }
            abort_unless($selectedSubject !== null, 404);
        }

        $rows = DB::getDriverName() === 'pgsql'
            ? DB::select('SELECT * FROM public.fn_legger_data(?, ?)', [$idKelas, $idPeriode])
            : $this->sqliteRows($idKelas, $idPeriode, (int) $period->id_semester);

        $students = [];
        $subjects = [];
        foreach ($rows as $row) {
            $subjectId = $subjectIdsByName[$row->nama_mapel] ?? null;
            if ($subjectId === null) {
                throw new RuntimeException('Mapel pada data legger tidak memiliki penugasan yang sesuai.');
            }
            if ($idMapel !== null && $subjectId !== $idMapel) {
                continue;
            }

            $subjectKey = (string) $row->nama_mapel;
            $subjects[$subjectKey] = [
                'id' => $subjectKey,
                'mapel_id' => (int) $subjectId,
                'nama' => $row->nama_mapel,
            ];
            $studentId = (int) $row->id_siswa;
            if (! isset($students[$studentId])) {
                $students[$studentId] = [
                    'id' => $studentId,
                    'nama' => $row->nama_siswa,
                    'nis' => $row->nis ?: '-',
                    'nilai' => [],
                ];
            }
            $students[$studentId]['nilai'][$subjectKey] = [
                'pengetahuan' => $row->nilai_pengetahuan,
                'tugas' => $row->nilai_tugas,
                'praktikum' => $row->nilai_praktikum,
            ];
        }

        return [
            'kelas' => $class->nama_kelas,
            'periode' => $period->judul_rapor,
            'semester' => $period->nama_semester,
            'tahun_ajaran' => $period->nama_tahun_ajaran,
            'available_subjects' => $availableSubjects,
            'selected_subject' => $selectedSubject,
            'subjects' => array_values($subjects),
            'students' => array_values($students),
        ];
    }

    public function pdf(int $idKelas, int $idPeriode, Request $request, ?int $idMapel = null): Response
    {
        $data = $this->data($idKelas, $idPeriode, $idMapel);
        $pdf = Pdf::loadView('legger.pdf', $data)
            ->setOptions([
                'isRemoteEnabled' => false,
                'isPhpEnabled' => false,
                'isJavascriptEnabled' => false,
                'defaultFont' => 'DejaVu Sans',
            ])
            ->setPaper('a4', 'landscape');
        $bytes = $pdf->output();
        if (! str_starts_with($bytes, '%PDF')) {
            throw new RuntimeException('Legger gagal dirender sebagai PDF.');
        }

        $this->recordPrint($idKelas, $idPeriode, $request, $data, max(1, (int) $pdf->getDomPDF()->getCanvas()->get_page_count()));

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="legger-'.preg_replace('/[^A-Za-z0-9._-]/', '-', $data['kelas']).'.pdf"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function xlsx(int $idKelas, int $idPeriode, Request $request, ?int $idMapel = null): Response
    {
        $data = $this->data($idKelas, $idPeriode, $idMapel);
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Legger');
        $headers = ['Nama Siswa', 'NIS'];
        foreach ($data['subjects'] as $subject) {
            $headers[] = $subject['nama'].' - Pengetahuan';
            $headers[] = $subject['nama'].' - Tugas';
            $headers[] = $subject['nama'].' - Praktikum';
        }
        foreach ($headers as $index => $header) {
            $column = Coordinate::stringFromColumnIndex($index + 1);
            $sheet->setCellValueExplicit($column.'1', $header, DataType::TYPE_STRING);
        }

        $rowNumber = 2;
        foreach ($data['students'] as $student) {
            $sheet->setCellValueExplicit('A'.$rowNumber, (string) $student['nama'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('B'.$rowNumber, (string) $student['nis'], DataType::TYPE_STRING);
            $columnIndex = 3;
            foreach ($data['subjects'] as $subject) {
                $score = $student['nilai'][$subject['id']] ?? [];
                foreach (['pengetahuan', 'tugas', 'praktikum'] as $component) {
                    $column = Coordinate::stringFromColumnIndex($columnIndex++);
                    $sheet->setCellValue($column.$rowNumber, $score[$component] ?? null);
                }
            }
            $rowNumber++;
        }
        $sheet->freezePane('C2');
        $sheet->getStyle('A1:'.$sheet->getHighestColumn().'1')->getFont()->setBold(true);
        $lastColumn = Coordinate::columnIndexFromString($sheet->getHighestColumn());
        for ($columnIndex = 1; $columnIndex <= $lastColumn; $columnIndex++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($columnIndex))->setAutoSize(true);
        }

        $path = tempnam(sys_get_temp_dir(), 'legger-');
        if ($path === false) {
            throw new RuntimeException('Berkas sementara untuk legger tidak dapat dibuat.');
        }

        try {
            (new Xlsx($spreadsheet))->save($path);
            $bytes = file_get_contents($path);
            if ($bytes === false) {
                throw new RuntimeException('Berkas XLSX legger tidak dapat dibaca.');
            }
        } finally {
            if (is_file($path) && ! unlink($path)) {
                throw new RuntimeException('Berkas sementara XLSX legger tidak dapat dibersihkan.');
            }
        }

        $this->recordPrint($idKelas, $idPeriode, $request, $data, 1);
        $filename = 'legger-'.preg_replace('/[^A-Za-z0-9._-]/', '-', $data['kelas']).'.xlsx';

        return response($bytes, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function sqliteRows(int $idKelas, int $idPeriode, int $idSemester): array
    {
        return DB::table('keanggotaan_kelas as kk')
            ->join('siswa as s', 's.id_siswa', '=', 'kk.id_siswa')
            ->join('penugasan_mengajar as pm', function ($join) use ($idKelas, $idSemester): void {
                $join->on('pm.id_kelas', '=', 'kk.id_kelas')
                    ->where('pm.id_kelas', '=', $idKelas)
                    ->where('pm.id_semester', '=', $idSemester);
            })
            ->join('mata_pelajaran as m', 'm.id_mata_pelajaran', '=', 'pm.id_mata_pelajaran')
            ->leftJoin('penilaian_mapel as nilai', function ($join) use ($idPeriode): void {
                $join->on('nilai.id_keanggotaan', '=', 'kk.id_keanggotaan')
                    ->on('nilai.id_penugasan_mengajar', '=', 'pm.id_penugasan_mengajar')
                    ->where('nilai.id_periode_penilaian', '=', $idPeriode);
            })
            ->where('kk.id_kelas', $idKelas)
            ->where('kk.id_semester', $idSemester)
            ->orderBy('s.nama_lengkap')
            ->orderBy('m.urutan_tampil')
            ->get([
                's.id_siswa',
                's.nis',
                's.nama_lengkap as nama_siswa',
                'm.id_mata_pelajaran',
                'm.nama_mapel',
                'nilai.nilai_pengetahuan',
                'nilai.nilai_tugas',
                'nilai.nilai_praktikum',
            ])
            ->all();
    }

    private function recordPrint(int $idKelas, int $idPeriode, Request $request, array $data, int $pages): void
    {
        DB::table('cetak_dokumen')->insert([
            'jenis_dokumen' => 'legger',
            'id_dokumen' => $idPeriode,
            'id_pencetak' => (int) session('id_pengguna'),
            'role_saat_cetak' => (string) session('role_aktif', session('role', '')),
            'dicetak_pada' => now(),
            'jumlah_lembar' => max(1, $pages),
            'ip' => $request->ip(),
            'hash_dokumen' => hash('sha256', json_encode([
                'kelas' => $idKelas,
                'periode' => $idPeriode,
                'data' => $data,
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)),
        ]);
    }
}
