<?php

namespace Tests\Feature;

use App\Services\RaporLifecycleService;
use App\Services\TandaTanganService;
use Barryvdh\DomPDF\Facade\Pdf;
use Tests\TestCase;

class RaporTemplateSelectionTest extends TestCase
{
    public function test_sumatif_preview_hides_extracurricular_and_achievement_sections(): void
    {
        $html = view('rapor.partials.isi', [
            'period' => (object) [
                'judul_rapor' => 'Penilaian Sumatif 1',
                'nama_tahun_ajaran' => '2026/2027',
                'nama_semester' => 'Ganjil',
                'templat' => 'ringkas',
            ],
            'content' => $this->sampleContent(),
            'pageBreakAfterAcademic' => false,
        ])->render();

        $this->assertStringNotContainsString('KEGIATAN RINGKAS TEST', $html);
        $this->assertStringNotContainsString('PRESTASI RINGKAS TEST', $html);
    }

    public function test_complete_preview_includes_extracurricular_and_achievement_sections(): void
    {
        $html = view('rapor.partials.isi', [
            'period' => (object) [
                'judul_rapor' => 'UAS (Semester 1)',
                'nama_tahun_ajaran' => '2026/2027',
                'nama_semester' => 'Ganjil',
                'templat' => 'lengkap',
            ],
            'content' => $this->sampleContent(),
            'pageBreakAfterAcademic' => false,
        ])->render();

        $this->assertStringContainsString('KEGIATAN RINGKAS TEST', $html);
        $this->assertStringContainsString('PRESTASI RINGKAS TEST', $html);
        $this->assertStringContainsString('Fase E', $html);
    }

    public function test_complete_pdf_template_renders_exactly_four_pages_without_missing_fields(): void
    {
        $pdf = Pdf::loadView('rapor.pdf-lengkap', $this->pdfViewData())
            ->setPaper('a4', 'portrait');

        $bytes = $pdf->output();

        $this->assertStringStartsWith('%PDF', $bytes);
        $this->assertSame(4, $pdf->getDomPDF()->getCanvas()->get_page_count());
    }

    public function test_complete_pdf_applies_watermark_signature_and_fallback_description_adjustments(): void
    {
        $content = $this->sampleContent();
        foreach ([96, 84, 75, 74] as $index => $score) {
            unset($content['nilai'][$index]['deskripsi']);
            $content['nilai'][$index]['nilai_pengetahuan'] = $score;
        }

        $data = $this->pdfViewData($content);
        $data['logoData'] = 'data:image/png;base64,ZmFrZQ==';
        $html = view('rapor.pdf-lengkap', $data)->render();

        $this->assertSame(4, substr_count($html, '<img class="watermark-logo"'));
        $this->assertStringContainsString('width: 340px;', $html);
        $this->assertStringContainsString('height: 340px;', $html);
        $this->assertStringContainsString('opacity: 0.07;', $html);
        $this->assertStringContainsString('.grade-table td {', $html);
        $this->assertStringContainsString('padding: 3px 5px;', $html);
        $this->assertStringNotContainsString('parent-line', $html);
        $this->assertStringContainsString('Menguasai seluruh kompetensi dengan kualitas melebihi yang diharapkan', $html);
        $this->assertStringContainsString('Menguasai seluruh kompetensi pada tingkat kriteria minimum yang dipersyaratkan', $html);
        $this->assertStringContainsString('Menguasai sebagian kompetensi, ada satu atau dua kompetensi yang belum dikuasai', $html);
        $this->assertStringContainsString('Belum menguasai sebagian besar kompetensi dan perlu bimbingan', $html);
    }

    public function test_school_subjects_follow_the_confirmed_group_mapping(): void
    {
        $html = view('rapor.pdf-lengkap', $this->pdfViewData())->render();

        $this->assertSubjectBetweenGroups(
            $html,
            'Kelompok A ( Umum )',
            'Kelompok B ( Umum )',
            'Matematika'
        );
        $this->assertSubjectBetweenGroups(
            $html,
            'Kelompok B ( Umum )',
            'Kelompok C ( Peminatan )',
            'Informatika'
        );
        $this->assertSubjectBetweenGroups(
            $html,
            'Kelompok C ( Peminatan )',
            'Kelompok D ( Lintas Minat )',
            'Matematika Tingkat Lanjut'
        );
        $this->assertSubjectBetweenGroups(
            $html,
            'Kelompok D ( Lintas Minat )',
            '</tbody>',
            'Bahasa Inggris Tingkat Lanjut'
        );
        $this->assertMatchesRegularExpression(
            '/<td>Informatika<\/td>\s*<td class="score">88<\/td>\s*<td class="predicate">C<\/td>/',
            $html
        );
    }

    public function test_complete_pdf_uses_legacy_personality_fallback_without_missing_fields(): void
    {
        $content = $this->sampleContent();
        unset($content['sikap']);

        $html = view('rapor.pdf-lengkap', $this->pdfViewData($content))->render();

        $this->assertStringContainsString('Menunjukkan sikap spiritual dengan sangat baik dan konsisten.', $html);
        $this->assertStringContainsString('Menunjukkan sikap sosial dengan sangat baik dan konsisten.', $html);
    }

    public function test_partial_attitude_snapshot_is_completed_from_legacy_personality(): void
    {
        $content = $this->sampleContent();
        $content['sikap'] = [
            'spiritual' => ['predikat' => 'B', 'deskripsi' => 'Sikap spiritual tersimpan.'],
        ];
        $this->withSession(['role_aktif' => 'siswa']);

        $service = $this->getMockBuilder(RaporLifecycleService::class)
            ->setConstructorArgs([app(TandaTanganService::class)])
            ->onlyMethods(['content'])
            ->getMock();
        $service->method('content')->with(1)->willReturn($content);

        $presentation = $service->presentationContent(1);

        $this->assertSame('B', $presentation['sikap']['spiritual']['predikat']);
        $this->assertSame('Sikap spiritual tersimpan.', $presentation['sikap']['spiritual']['deskripsi']);
        $this->assertSame('A', $presentation['sikap']['sosial']['predikat']);
    }

    private function pdfViewData(?array $content = null): array
    {
        return [
            'content' => $content ?? $this->sampleContent(),
            'period' => (object) [
                'judul_rapor' => 'UAS (Semester 1)',
                'nama_tahun_ajaran' => '2026/2027',
                'nama_semester' => 'Ganjil',
                'tanggal_rapor' => '2026-10-30',
            ],
            'report' => (object) ['nomor_dokumen' => 'DEMO-1'],
            'official' => false,
            'signatures' => [],
            'qrData' => null,
            'stampData' => null,
            'logoData' => null,
            'identitasSekolah' => ['nama' => 'SMA SWASTA METHODIST - 2', 'alamat' => '', 'kota' => 'Medan'],
        ];
    }

    private function assertSubjectBetweenGroups(string $html, string $start, string $end, string $subject): void
    {
        $startPosition = strpos($html, $start);
        $endPosition = strpos($html, $end, $startPosition === false ? 0 : $startPosition + strlen($start));
        $subjectPosition = strpos($html, $subject);

        $this->assertNotFalse($startPosition, "Missing group heading: {$start}");
        $this->assertNotFalse($endPosition, "Missing next group heading: {$end}");
        $this->assertNotFalse($subjectPosition, "Missing subject: {$subject}");
        $this->assertGreaterThan($startPosition, $subjectPosition);
        $this->assertLessThan($endPosition, $subjectPosition);
    }

    private function sampleContent(): array
    {
        return [
            'identitas' => [
                'nama_siswa' => 'Siswa Contoh',
                'nama_kelas' => 'XII MIA 3',
                'nomor_urut' => 1,
                'nis' => 'DEMO-001',
                'nisn' => 'DEMO-0001',
                'nama_wali' => 'Guru Contoh',
                'fase' => 'E',
            ],
            'nilai' => [
                [
                    'jenis_baris' => 'mapel',
                    'kelompok' => 'wajib',
                    'urutan' => 1,
                    'nama_mapel' => 'Pendidikan Pancasila',
                    'kktp' => 75,
                    'nilai_pengetahuan' => 96,
                    'nilai_tugas' => 90,
                    'deskripsi' => 'Baik dan sudah melebihi capaian tujuan pembelajaran',
                ],
                [
                    'jenis_baris' => 'mapel',
                    'kelompok' => 'pilihan',
                    'urutan' => 2,
                    'nama_mapel' => 'Informatika',
                    'kktp' => 80,
                    'nilai_pengetahuan' => 88,
                    'nilai_tugas' => 90,
                    'deskripsi' => 'Baik dan sudah melebihi capaian tujuan pembelajaran',
                ],
                [
                    'jenis_baris' => 'mapel',
                    'kelompok' => 'wajib',
                    'urutan' => 3,
                    'nama_mapel' => 'Matematika',
                    'kktp' => 75,
                    'nilai_pengetahuan' => 90,
                    'nilai_tugas' => 90,
                ],
                [
                    'jenis_baris' => 'mapel',
                    'kelompok' => 'pilihan',
                    'urutan' => 4,
                    'nama_mapel' => 'Matematika Tingkat Lanjut',
                    'kktp' => 75,
                    'nilai_pengetahuan' => 86,
                    'nilai_tugas' => 90,
                ],
                [
                    'jenis_baris' => 'mapel',
                    'kelompok' => 'wajib',
                    'urutan' => 5,
                    'nama_mapel' => 'Bahasa Inggris',
                    'kktp' => 75,
                    'nilai_pengetahuan' => 90,
                    'nilai_tugas' => 90,
                ],
                [
                    'jenis_baris' => 'mapel',
                    'kelompok' => 'pilihan',
                    'urutan' => 6,
                    'nama_mapel' => 'Bahasa Inggris Tingkat Lanjut',
                    'kktp' => 75,
                    'nilai_pengetahuan' => 92,
                    'nilai_tugas' => 92,
                ],
                [
                    'jenis_baris' => 'mapel',
                    'kelompok' => 'pilihan',
                    'urutan' => 7,
                    'nama_mapel' => 'Biologi',
                    'kktp' => 75,
                    'nilai_pengetahuan' => 90,
                    'nilai_tugas' => 90,
                ],
                [
                    'jenis_baris' => 'mapel',
                    'kelompok' => 'muatan_lokal',
                    'urutan' => 8,
                    'nama_mapel' => 'Bahasa Mandarin',
                    'kktp' => 75,
                    'nilai_pengetahuan' => 90,
                    'nilai_tugas' => 90,
                ],
                [
                    'jenis_baris' => 'praktikum',
                    'kelompok' => 'praktikum',
                    'urutan' => 1,
                    'nama_mapel' => 'Pendidikan Pancasila',
                    'nilai_pengetahuan' => 100,
                ],
            ],
            'kepribadian' => ['perilaku' => 'A', 'kerajinan' => 'A', 'kerapian' => 'A', 'kebersihan' => 'A'],
            'sikap' => [
                'spiritual' => ['predikat' => 'A', 'deskripsi' => 'Sikap spiritual sangat baik.'],
                'sosial' => ['predikat' => 'A', 'deskripsi' => 'Sikap sosial sangat baik.'],
            ],
            'kehadiran' => ['sakit' => 0, 'izin' => 1, 'alpa' => 0, 'terlambat' => 0],
            'ekstrakurikuler' => [['nama' => 'KEGIATAN RINGKAS TEST', 'nilai' => 'A', 'keterangan' => 'Aktif']],
            'prestasi' => [['jenis' => 'PRESTASI RINGKAS TEST', 'keterangan' => 'Juara']],
            'catatan_wali' => '',
        ];
    }
}
