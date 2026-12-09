<?php

namespace App\Services;

use App\Support\TahunAjaranStatus;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Exception as SpreadsheetException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class AssessmentImportService
{
    private const HEADERS = ['NISN', 'NIS', 'Nama', 'Pengetahuan', 'Tugas', 'Praktikum'];

    public function gradeTemplate(int $assignmentId, int $periodId, int $userId): string
    {
        [$assignment, $period] = $this->gradeContext($assignmentId, $periodId, $userId);
        $rows = DB::table('keanggotaan_kelas as kk')
            ->join('siswa as s', 's.id_siswa', '=', 'kk.id_siswa')
            ->where('kk.id_kelas', $assignment->id_kelas)
            ->where('kk.id_semester', $assignment->id_semester)
            ->where('kk.status', 'aktif')
            ->orderBy('s.nama_lengkap')
            ->get(['s.nisn', 's.nis', 's.nama_lengkap']);

        $stream = fopen('php://temp', 'w+b');
        if ($stream === false) {
            throw new \RuntimeException('Tidak dapat menyiapkan templat CSV.');
        }

        fputcsv($stream, self::HEADERS, ',', '"', '');
        foreach ($rows as $row) {
            fputcsv($stream, [
                $this->neutralizeFormula((string) $row->nisn),
                $this->neutralizeFormula((string) $row->nis),
                $this->neutralizeFormula((string) $row->nama_lengkap),
                '',
                '',
                '',
            ], ',', '"', '');
        }

        rewind($stream);
        $contents = stream_get_contents($stream);
        fclose($stream);

        if ($contents === false) {
            throw new \RuntimeException('Tidak dapat membaca templat CSV yang dibuat.');
        }

        return $contents;
    }

    public function previewSubjectGrades(
        UploadedFile $file,
        int $assignmentId,
        int $periodId,
        int $userId,
        string $role,
    ): int {
        if ($role !== 'guru_mapel') {
            abort(404);
        }

        [$assignment, $period] = $this->gradeContext($assignmentId, $periodId, $userId);
        $roster = DB::table('keanggotaan_kelas as kk')
            ->join('siswa as s', 's.id_siswa', '=', 'kk.id_siswa')
            ->where('kk.id_kelas', $assignment->id_kelas)
            ->where('kk.id_semester', $assignment->id_semester)
            ->where('kk.status', 'aktif')
            ->get([
                'kk.id_keanggotaan',
                's.nisn',
                's.nis',
                's.nama_lengkap',
            ]);

        $byNisn = [];
        $byNis = [];
        foreach ($roster as $student) {
            if ($student->nisn !== null && $student->nisn !== '') {
                $byNisn[$this->normalizeNisn((string) $student->nisn)] = $student;
            }
            if ($student->nis !== null && $student->nis !== '') {
                $byNis[(string) $student->nis] = $student;
            }
        }

        try {
            $reader = IOFactory::createReaderForFile($file->getRealPath());
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($file->getRealPath());
        } catch (SpreadsheetException) {
            throw ValidationException::withMessages([
                'file' => 'File spreadsheet tidak dapat dibaca. Pastikan formatnya CSV atau XLSX yang valid.',
            ]);
        }
        $sheet = $spreadsheet->getSheet(0);
        $lastRow = $sheet->getHighestDataRow();

        if ($lastRow < 2) {
            throw ValidationException::withMessages([
                'file' => 'File harus berisi header dan setidaknya satu baris nilai.',
            ]);
        }
        if ($lastRow - 1 > 5000) {
            throw ValidationException::withMessages([
                'file' => 'File impor tidak boleh melebihi 5.000 baris data.',
            ]);
        }

        $headers = [];
        foreach (range('A', 'F') as $column) {
            $cell = $sheet->getCell($column.'1');
            if ($cell->getDataType() === DataType::TYPE_FORMULA) {
                throw ValidationException::withMessages(['file' => 'Header tidak boleh berisi formula.']);
            }
            $headers[] = mb_strtolower(trim((string) $cell->getValue()));
        }

        if ($headers !== array_map(mb_strtolower(...), self::HEADERS)) {
            throw ValidationException::withMessages([
                'file' => 'Kolom templat harus berurutan: NISN, NIS, Nama, Pengetahuan, Tugas, Praktikum.',
            ]);
        }

        $seenMemberships = [];
        $rows = [];
        $validCount = 0;
        $failedCount = 0;
        for ($rowNumber = 2; $rowNumber <= $lastRow; $rowNumber++) {
            $raw = [];
            $formulaFound = false;
            foreach (range('A', 'F') as $column) {
                $cell = $sheet->getCell($column.$rowNumber);
                $formulaFound = $formulaFound || $cell->getDataType() === DataType::TYPE_FORMULA;
                $raw[] = trim((string) ($cell->getValue() ?? ''));
            }

            if (count(array_filter($raw, static fn (string $value): bool => $value !== '')) === 0) {
                continue;
            }

            $errors = [];
            if ($formulaFound || $this->containsFormulaText($raw)) {
                $errors[] = 'Baris mengandung formula dan tidak dapat diimpor.';
            }

            [$nisn, $nis, $nama, $pengetahuan, $tugas, $praktikum] = $raw;
            $student = $nisn !== ''
                ? ($byNisn[$this->normalizeNisn($nisn)] ?? null)
                : null;
            if (! $student && $nis !== '') {
                $student = $byNis[$nis] ?? null;
            }

            if (! $student) {
                $errors[] = 'NISN/NIS tidak dikenal atau siswa bukan anggota kelas ajar.';
            }

            $membershipId = $student ? (int) $student->id_keanggotaan : null;
            if ($membershipId !== null && isset($seenMemberships[$membershipId])) {
                $errors[] = 'Siswa muncul lebih dari satu kali dalam file.';
            }
            if ($membershipId !== null) {
                $seenMemberships[$membershipId] = true;
            }

            $scores = [
                'nilai_pengetahuan' => $this->parseScore($pengetahuan, 'Pengetahuan', $errors),
                'nilai_tugas' => $this->parseScore($tugas, 'Tugas', $errors),
                'nilai_praktikum' => $this->parseScore($praktikum, 'Praktikum', $errors),
            ];
            if (! $assignment->punya_praktikum && $scores['nilai_praktikum'] !== null) {
                $errors[] = 'Mata pelajaran ini tidak menggunakan nilai praktikum.';
            }
            if ($scores['nilai_pengetahuan'] === null && $scores['nilai_tugas'] === null && $scores['nilai_praktikum'] === null) {
                $errors[] = 'Minimal satu kolom nilai harus diisi.';
            }

            $status = $errors === [] ? 'valid' : 'gagal';
            $rows[] = [
                'nomor_baris' => $rowNumber,
                'data' => json_encode([
                    'nisn' => $nisn,
                    'nis' => $nis,
                    'nama' => $nama,
                    'id_keanggotaan' => $membershipId,
                    ...$scores,
                ], JSON_THROW_ON_ERROR),
                'status' => $status,
                'pesan' => $errors === [] ? null : implode(' ', array_unique($errors)),
            ];
            $validCount += $status === 'valid' ? 1 : 0;
            $failedCount += $status === 'gagal' ? 1 : 0;
        }

        if ($rows === []) {
            throw ValidationException::withMessages([
                'file' => 'File tidak berisi baris nilai untuk diproses.',
            ]);
        }

        return DB::transaction(function () use (
            $rows,
            $validCount,
            $failedCount,
            $file,
            $assignment,
            $period,
            $userId,
            $role,
        ): int {
            $sha256 = hash_file('sha256', $file->getRealPath());
            if ($sha256 === false) {
                throw new \RuntimeException('Tidak dapat menghitung SHA-256 file impor.');
            }

            $batchId = (int) DB::table('impor_batch')->insertGetId([
                'jenis' => 'nilai_mapel',
                'id_pengunggah' => $userId,
                'role_saat_unggah' => $role,
                'nama_file' => mb_substr(basename($file->getClientOriginalName()), 0, 255),
                'sha256' => $sha256,
                'total_baris' => count($rows),
                'baris_valid' => $validCount,
                'baris_gagal' => $failedCount,
                'status' => 'pratinjau',
                'konteks' => json_encode([
                    'id_penugasan_mengajar' => (int) $assignment->id_penugasan_mengajar,
                    'id_periode_penilaian' => (int) $period->id_periode_penilaian,
                ], JSON_THROW_ON_ERROR),
            ], 'id_impor_batch');

            foreach (array_chunk($rows, 250) as $chunk) {
                foreach ($chunk as $row) {
                    $row['id_impor_batch'] = $batchId;
                    DB::table('impor_baris')->insert($row);
                }
            }

            return $batchId;
        });
    }

    public function personalityTemplate(int $classId, int $periodId, int $userId): string
    {
        $class = $this->assignedClass($userId, $classId);
        abort_unless($class, 404);
        $this->openPeriod($class->id_semester, $periodId);
        $students = $this->classRoster($class->id_kelas, $class->id_semester);

        return $this->csv([
            ['NISN', 'NIS', 'Nama', 'Perilaku', 'Kerajinan', 'Kerapian', 'Kebersihan'],
            ...$students->map(fn (object $student): array => [
                $this->neutralizeFormula((string) $student->nisn),
                $this->neutralizeFormula((string) $student->nis),
                $this->neutralizeFormula((string) $student->nama_lengkap),
                '',
                '',
                '',
                '',
            ])->all(),
        ]);
    }

    public function previewPersonality(
        UploadedFile $file,
        int $classId,
        int $periodId,
        int $userId,
        string $role,
    ): int {
        if ($role !== 'wali_kelas') {
            abort(404);
        }

        $class = $this->assignedClass($userId, $classId);
        abort_unless($class, 404);
        $period = $this->openPeriod($class->id_semester, $periodId);
        $roster = $this->classRoster($class->id_kelas, $class->id_semester);
        $students = $this->studentIdentityMaps($roster);
        $seen = [];
        $staged = [];

        foreach ($this->readSpreadsheetRows($file, [
            'NISN', 'NIS', 'Nama', 'Perilaku', 'Kerajinan', 'Kerapian', 'Kebersihan',
        ]) as $row) {
            [$nisn, $nis, $nama, $perilaku, $kerajinan, $kerapian, $kebersihan] = $row['values'];
            $errors = $row['errors'];
            $student = $this->matchStudent($students, $nisn, $nis);

            if (! $student) {
                $errors[] = 'NISN/NIS tidak dikenal atau siswa bukan anggota kelas perwalian.';
            } elseif (isset($seen[$student->id_keanggotaan])) {
                $errors[] = 'Siswa muncul lebih dari satu kali dalam file.';
            } else {
                $seen[$student->id_keanggotaan] = true;
            }

            $scores = [];
            foreach ([
                'Perilaku' => $perilaku,
                'Kerajinan' => $kerajinan,
                'Kerapian' => $kerapian,
                'Kebersihan' => $kebersihan,
            ] as $label => $score) {
                $normalized = mb_strtoupper($score);
                if (! in_array($normalized, ['A', 'B', 'C', 'D'], true)) {
                    $errors[] = "{$label} harus diisi dengan A, B, C, atau D.";
                }
                $scores[mb_strtolower($label)] = $normalized;
            }

            $data = [
                'nisn' => $nisn,
                'nis' => $nis,
                'nama' => $nama,
                'id_keanggotaan' => $student?->id_keanggotaan,
                ...$scores,
            ];
            $staged[] = $this->stagedRow(
                $row['number'],
                $data,
                $errors,
            );
        }

        return $this->stageBatch(
            'kepribadian',
            $staged,
            $file,
            [
                'id_kelas' => (int) $class->id_kelas,
                'id_periode_penilaian' => (int) $period->id_periode_penilaian,
            ],
            $userId,
            $role,
        );
    }

    public function extracurricularTemplate(
        int $semesterId,
        ?int $classId,
        int $userId,
        string $role,
    ): string {
        $class = $this->extracurricularClass($semesterId, $classId, $userId, $role);
        $roster = DB::table('keanggotaan_kelas as kk')
            ->join('siswa as s', 's.id_siswa', '=', 'kk.id_siswa')
            ->when($class, fn ($query) => $query->where('kk.id_kelas', $class->id_kelas))
            ->where('kk.id_semester', $semesterId)
            ->where('kk.status', 'aktif')
            ->orderBy('s.nama_lengkap')
            ->get(['s.nisn', 's.nis', 's.nama_lengkap']);

        return $this->csv([
            ['NISN', 'NIS', 'Nama', 'Ekstrakurikuler', 'Nilai', 'Keterangan'],
            ...$roster->map(fn (object $student): array => [
                $this->neutralizeFormula((string) $student->nisn),
                $this->neutralizeFormula((string) $student->nis),
                $this->neutralizeFormula((string) $student->nama_lengkap),
                '',
                '',
                '',
            ])->all(),
        ]);
    }

    public function previewExtracurricular(
        UploadedFile $file,
        int $semesterId,
        ?int $classId,
        int $userId,
        string $role,
    ): int {
        if (! in_array($role, ['wali_kelas', 'pks_kesiswaan'], true)) {
            abort(404);
        }

        $class = $this->extracurricularClass($semesterId, $classId, $userId, $role);
        abort_unless(TahunAjaranStatus::semesterAktifId() === $semesterId, 404);
        $allStudents = $this->semesterMemberships($semesterId);
        $classStudents = $class
            ? $this->studentIdentityMaps($allStudents->where('id_kelas', $class->id_kelas))
            : $this->studentIdentityMaps($allStudents);
        $schoolStudents = $this->studentIdentityMaps($allStudents);
        $activities = DB::table('ekstrakurikuler')
            ->where('is_aktif', true)
            ->get(['id_ekskul', 'nama'])
            ->keyBy(fn (object $activity): string => mb_strtolower(trim($activity->nama)));
        $seen = [];
        $staged = [];

        foreach ($this->readSpreadsheetRows($file, [
            'NISN', 'NIS', 'Nama', 'Ekstrakurikuler', 'Nilai', 'Keterangan',
        ]) as $row) {
            [$nisn, $nis, $nama, $activityName, $grade, $note] = $row['values'];
            $errors = $row['errors'];
            $student = $this->matchStudent($classStudents, $nisn, $nis);
            $schoolStudent = $this->matchStudent($schoolStudents, $nisn, $nis);
            $activity = $activities->get(mb_strtolower(trim($activityName)));

            if (! $student && $class && $schoolStudent) {
                $status = 'dilewati';
                $errors[] = 'Siswa berada di luar kelas perwalian dan baris dilewati.';
            } else {
                $status = 'valid';
                if (! $student) {
                    $errors[] = 'NISN/NIS tidak dikenal atau siswa bukan anggota semester aktif.';
                }
                if (! $activity) {
                    $errors[] = 'Ekstrakurikuler tidak terdaftar atau tidak aktif.';
                }
                $grade = mb_strtoupper($grade);
                if (! in_array($grade, ['A', 'B', 'C', 'D'], true)) {
                    $errors[] = 'Nilai ekstrakurikuler harus A, B, C, atau D.';
                }
                if ($student && $activity) {
                    $key = $student->id_siswa.':'.$activity->id_ekskul;
                    if (isset($seen[$key])) {
                        $errors[] = 'Siswa dan ekstrakurikuler muncul lebih dari satu kali dalam file.';
                    }
                    $seen[$key] = true;
                }
            }

            $staged[] = $this->stagedRow(
                $row['number'],
                [
                    'nisn' => $nisn,
                    'nis' => $nis,
                    'nama' => $nama,
                    'id_siswa' => $student?->id_siswa,
                    'id_ekskul' => $activity?->id_ekskul,
                    'nilai' => $grade,
                    'keterangan' => $note,
                ],
                $errors,
                $status,
            );
        }

        return $this->stageBatch(
            'nilai_ekskul',
            $staged,
            $file,
            [
                'id_semester' => $semesterId,
                'id_kelas' => $class?->id_kelas,
            ],
            $userId,
            $role,
        );
    }

    public function masterTemplate(string $kind): string
    {
        return match ($kind) {
            'data_guru' => $this->csv([[
                'NIP', 'Nama', 'Email', 'Telepon', 'Rumpun',
            ]]),
            'data_siswa' => $this->csv([[
                'NIS', 'NISN', 'NIK', 'Nama', 'Jenis Kelamin', 'Tempat Lahir',
                'Tanggal Lahir', 'Email', 'Telepon', 'Tanggal Masuk', 'Agama', 'Status',
            ]]),
            default => throw ValidationException::withMessages([
                'jenis' => 'Jenis data master tidak dikenal.',
            ]),
        };
    }

    public function previewMasterData(
        UploadedFile $file,
        string $kind,
        int $userId,
        string $role,
    ): int {
        if ($role !== 'admin' || ! in_array($kind, ['data_guru', 'data_siswa'], true)) {
            abort(404);
        }

        $headers = $kind === 'data_guru'
            ? ['NIP', 'Nama', 'Email', 'Telepon', 'Rumpun']
            : [
                'NIS', 'NISN', 'NIK', 'Nama', 'Jenis Kelamin', 'Tempat Lahir',
                'Tanggal Lahir', 'Email', 'Telepon', 'Tanggal Masuk', 'Agama', 'Status',
            ];
        $seen = [];
        $staged = [];

        foreach ($this->readSpreadsheetRows($file, $headers) as $row) {
            $values = $row['values'];
            $errors = $row['errors'];

            if ($kind === 'data_guru') {
                [$nip, $name, $email, $phone, $groupName] = $values;
                $nip = trim($nip);
                $group = DB::table('rumpun_mapel')
                    ->whereRaw('LOWER(TRIM(nama)) = ?', [mb_strtolower(trim($groupName))])
                    ->first(['id_rumpun']);
                $existing = $nip === ''
                    ? null
                    : DB::table('guru')->where('nip', $nip)->first(['id_guru']);

                if ($nip === '' || mb_strlen($nip) > 40) {
                    $errors[] = 'NIP wajib diisi dan maksimal 40 karakter.';
                }
                if (trim($name) === '' || mb_strlen($name) > 150) {
                    $errors[] = 'Nama guru wajib diisi dan maksimal 150 karakter.';
                }
                if ($groupName === '' || ! $group) {
                    $errors[] = 'Rumpun harus cocok dengan data rumpun yang sudah tersedia.';
                }
                if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                    $errors[] = 'Email guru tidak valid.';
                }
                if (isset($seen['nip:'.$nip])) {
                    $errors[] = 'NIP muncul lebih dari satu kali dalam file.';
                }
                $seen['nip:'.$nip] = true;

                $data = [
                    'id_guru' => $existing?->id_guru,
                    'nip' => $nip,
                    'nama_guru' => trim($name),
                    'email' => $email === '' ? null : trim($email),
                    'no_telepon' => $phone === '' ? null : trim($phone),
                    'id_rumpun' => $group?->id_rumpun,
                ];
            } else {
                [
                    $nis,
                    $nisn,
                    $nik,
                    $name,
                    $gender,
                    $birthPlace,
                    $birthDate,
                    $email,
                    $phone,
                    $entryDate,
                    $religionName,
                    $statusName,
                ] = $values;
                $birthDate = $this->normalizeSpreadsheetDate($birthDate);
                $entryDate = $this->normalizeSpreadsheetDate($entryDate);
                $nis = trim($nis);
                $nisn = trim($nisn);
                $nik = trim($nik);
                $nisn = $nisn === '' ? '' : $this->normalizeNisn($nisn);

                if ($nis === '' && $nisn === '') {
                    $errors[] = 'NIS atau NISN wajib diisi untuk mencocokkan siswa.';
                }
                if ($nisn !== '' && ctype_digit($nisn) === false) {
                    $errors[] = 'NISN hanya boleh berisi angka.';
                }
                if ($nis !== '' && mb_strlen($nis) > 30) {
                    $errors[] = 'NIS tidak boleh melebihi 30 karakter.';
                }
                if (mb_strlen($nisn) > 20) {
                    $errors[] = 'NISN tidak boleh melebihi 20 karakter.';
                }
                if ($nik !== '' && mb_strlen($nik) > 30) {
                    $errors[] = 'NIK tidak boleh melebihi 30 karakter.';
                }
                if (trim($name) === '' || mb_strlen($name) > 150) {
                    $errors[] = 'Nama siswa wajib diisi dan maksimal 150 karakter.';
                }

                $gender = mb_strtoupper(trim($gender));
                if ($gender !== '' && ! in_array($gender, ['L', 'P'], true)) {
                    $errors[] = 'Jenis kelamin hanya boleh L atau P.';
                }
                if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                    $errors[] = 'Email siswa tidak valid.';
                }
                if (mb_strlen($email) > 255) {
                    $errors[] = 'Email siswa tidak boleh melebihi 255 karakter.';
                }
                if (mb_strlen($phone) > 30) {
                    $errors[] = 'Telepon siswa tidak boleh melebihi 30 karakter.';
                }
                if (mb_strlen($birthPlace) > 100) {
                    $errors[] = 'Tempat lahir tidak boleh melebihi 100 karakter.';
                }
                foreach (['Tanggal Lahir' => $birthDate, 'Tanggal Masuk' => $entryDate] as $label => $date) {
                    if ($date !== '' && ! $this->isValidDate($date)) {
                        $errors[] = "{$label} harus memakai format YYYY-MM-DD.";
                    }
                }

                $agama = $religionName === ''
                    ? null
                    : DB::table('agama')
                        ->where('is_aktif', true)
                        ->whereRaw('LOWER(TRIM(nama_agama)) = ?', [mb_strtolower(trim($religionName))])
                        ->value('id_agama');
                if ($religionName !== '' && $agama === null) {
                    $errors[] = 'Agama harus cocok dengan data agama aktif yang tersedia.';
                }
                $status = $statusName === ''
                    ? null
                    : DB::table('status_siswa')
                        ->where(function ($query) use ($statusName): void {
                            $query->whereRaw('LOWER(TRIM(kode_status)) = ?', [mb_strtolower(trim($statusName))])
                                ->orWhereRaw('LOWER(TRIM(nama_status)) = ?', [mb_strtolower(trim($statusName))]);
                        })
                        ->value('id_status_siswa');
                if ($statusName !== '' && $status === null) {
                    $errors[] = 'Status siswa harus cocok dengan kode atau nama status yang tersedia.';
                }

                $byNisn = $nisn === '' ? null : DB::table('siswa')->where('nisn', $nisn)->first(['id_siswa']);
                $byNis = $nis === '' ? null : DB::table('siswa')->where('nis', $nis)->first(['id_siswa']);
                $byNik = $nik === '' ? null : DB::table('siswa')->where('nik', $nik)->first(['id_siswa']);
                if ($byNisn && $byNis && (int) $byNisn->id_siswa !== (int) $byNis->id_siswa) {
                    $errors[] = 'NISN dan NIS mengarah ke dua data siswa yang berbeda.';
                }
                $existingId = $byNisn?->id_siswa ?? $byNis?->id_siswa;
                if ($byNik && $existingId !== null && (int) $byNik->id_siswa !== (int) $existingId) {
                    $errors[] = 'NIK sudah terhubung ke data siswa yang berbeda.';
                } elseif ($byNik && $existingId === null) {
                    $errors[] = 'NIK sudah digunakan; pencocokan tetap harus melalui NISN atau NIS.';
                }
                foreach (['nis' => $nis, 'nisn' => $nisn, 'nik' => $nik] as $field => $identity) {
                    if ($identity === '') {
                        continue;
                    }
                    $key = $field.':'.$identity;
                    if (isset($seen[$key])) {
                        $errors[] = strtoupper($field).' muncul lebih dari satu kali dalam file.';
                    }
                    $seen[$key] = true;
                }

                $data = [
                    'id_siswa' => $existingId,
                    'nis' => $nis === '' ? null : $nis,
                    'nisn' => $nisn === '' ? null : $nisn,
                    'nik' => $nik === '' ? null : $nik,
                    'nama_lengkap' => trim($name),
                    'jenis_kelamin' => $gender === '' ? null : $gender,
                    'tempat_lahir' => $birthPlace === '' ? null : trim($birthPlace),
                    'tanggal_lahir' => $birthDate === '' ? null : $birthDate,
                    'email' => $email === '' ? null : trim($email),
                    'no_telepon' => $phone === '' ? null : trim($phone),
                    'tanggal_masuk' => $entryDate === '' ? null : $entryDate,
                    'id_agama' => $agama,
                    'id_status_siswa' => $status,
                ];
            }

            $staged[] = $this->stagedRow($row['number'], $data, $errors);
        }

        return $this->stageBatch($kind, $staged, $file, [], $userId, $role);
    }

    private function readSpreadsheetRows(UploadedFile $file, array $expectedHeaders): array
    {
        try {
            $reader = IOFactory::createReaderForFile($file->getRealPath());
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($file->getRealPath());
        } catch (SpreadsheetException) {
            throw ValidationException::withMessages([
                'file' => 'File spreadsheet tidak dapat dibaca. Pastikan formatnya CSV atau XLSX yang valid.',
            ]);
        }

        $sheet = $spreadsheet->getSheet(0);
        $lastRow = $sheet->getHighestDataRow();
        if ($lastRow < 2) {
            throw ValidationException::withMessages([
                'file' => 'File harus berisi header dan setidaknya satu baris data.',
            ]);
        }
        if ($lastRow - 1 > 5000) {
            throw ValidationException::withMessages([
                'file' => 'File impor tidak boleh melebihi 5.000 baris data.',
            ]);
        }

        $columnNames = range('A', chr(ord('A') + count($expectedHeaders) - 1));
        $headers = [];
        foreach ($columnNames as $column) {
            $cell = $sheet->getCell($column.'1');
            if ($cell->getDataType() === DataType::TYPE_FORMULA) {
                throw ValidationException::withMessages(['file' => 'Header tidak boleh berisi formula.']);
            }
            $headers[] = mb_strtolower(trim((string) $cell->getValue()));
        }

        if ($headers !== array_map(static fn (string $header): string => mb_strtolower($header), $expectedHeaders)) {
            throw ValidationException::withMessages([
                'file' => 'Susunan kolom tidak sesuai dengan templat impor yang dipilih.',
            ]);
        }

        $rows = [];
        foreach (range(2, $lastRow) as $rowNumber) {
            $values = [];
            $formulaFound = false;
            foreach ($columnNames as $column) {
                $cell = $sheet->getCell($column.$rowNumber);
                $formulaFound = $formulaFound || $cell->getDataType() === DataType::TYPE_FORMULA;
                $values[] = trim((string) ($cell->getValue() ?? ''));
            }

            if (count(array_filter($values, static fn (string $value): bool => $value !== '')) === 0) {
                continue;
            }

            $errors = [];
            if ($formulaFound || $this->containsFormulaText($values)) {
                $errors[] = 'Baris mengandung formula dan tidak dapat diimpor.';
            }

            $rows[] = [
                'number' => $rowNumber,
                'values' => $values,
                'errors' => $errors,
            ];
        }

        if ($rows === []) {
            throw ValidationException::withMessages([
                'file' => 'File tidak berisi baris data untuk diproses.',
            ]);
        }

        return $rows;
    }

    private function stagedRow(int $number, array $data, array $errors, string $status = 'valid'): array
    {
        if ($status !== 'dilewati' && $errors !== []) {
            $status = 'gagal';
        }

        return [
            'nomor_baris' => $number,
            'data' => json_encode($data, JSON_THROW_ON_ERROR),
            'status' => $status,
            'pesan' => $errors === [] ? null : implode(' ', array_unique($errors)),
        ];
    }

    private function stageBatch(
        string $kind,
        array $rows,
        UploadedFile $file,
        array $context,
        int $userId,
        string $role,
    ): int {
        return DB::transaction(function () use ($kind, $rows, $file, $context, $userId, $role): int {
            $sha256 = hash_file('sha256', $file->getRealPath());
            if ($sha256 === false) {
                throw new \RuntimeException('Tidak dapat menghitung SHA-256 file impor.');
            }

            $validCount = count(array_filter($rows, static fn (array $row): bool => $row['status'] === 'valid'));
            $failedCount = count(array_filter($rows, static fn (array $row): bool => $row['status'] === 'gagal'));
            $batchId = (int) DB::table('impor_batch')->insertGetId([
                'jenis' => $kind,
                'id_pengunggah' => $userId,
                'role_saat_unggah' => $role,
                'nama_file' => mb_substr(basename($file->getClientOriginalName()), 0, 255),
                'sha256' => $sha256,
                'total_baris' => count($rows),
                'baris_valid' => $validCount,
                'baris_gagal' => $failedCount,
                'status' => 'pratinjau',
                'konteks' => json_encode((object) $context, JSON_THROW_ON_ERROR),
            ], 'id_impor_batch');

            foreach (array_chunk($rows, 250) as $chunk) {
                foreach ($chunk as $row) {
                    $row['id_impor_batch'] = $batchId;
                    DB::table('impor_baris')->insert($row);
                }
            }

            return $batchId;
        });
    }

    private function csv(array $rows): string
    {
        $stream = fopen('php://temp', 'w+b');
        if ($stream === false) {
            throw new \RuntimeException('Tidak dapat menyiapkan templat CSV.');
        }

        foreach ($rows as $row) {
            fputcsv($stream, $row, ',', '"', '');
        }

        rewind($stream);
        $contents = stream_get_contents($stream);
        fclose($stream);

        if ($contents === false) {
            throw new \RuntimeException('Tidak dapat membaca templat CSV yang dibuat.');
        }

        return $contents;
    }

    private function assignedClass(int $userId, int $classId): ?object
    {
        return DB::table('guru as g')
            ->join('penugasan_wali_kelas as pw', 'pw.id_guru', '=', 'g.id_guru')
            ->join('semester as sm', 'sm.id_semester', '=', 'pw.id_semester')
            ->where('g.id_pengguna', $userId)
            ->where('g.is_aktif', true)
            ->where('pw.id_kelas', $classId)
            ->where('sm.id_semester', TahunAjaranStatus::semesterAktifId())
            ->first(['pw.id_kelas', 'pw.id_semester']);
    }

    private function openPeriod(int $semesterId, int $periodId): object
    {
        $period = DB::table('periode_penilaian')
            ->where('id_periode_penilaian', $periodId)
            ->where('id_semester', $semesterId)
            ->whereIn('jenis', ['sumatif_1', 'sumatif_2', 'uas'])
            ->first();
        abort_unless($period, 404);

        $today = today()->toDateString();
        if (
            $period->status !== 'dibuka'
            || ($period->tanggal_mulai_input && $period->tanggal_mulai_input > $today)
            || ($period->tanggal_akhir_input && $period->tanggal_akhir_input < $today)
        ) {
            throw ValidationException::withMessages([
                'id_periode_penilaian' => 'Periode penilaian tidak sedang terbuka untuk impor.',
            ]);
        }

        return $period;
    }

    private function classRoster(int $classId, int $semesterId)
    {
        return DB::table('keanggotaan_kelas as kk')
            ->join('siswa as s', 's.id_siswa', '=', 'kk.id_siswa')
            ->where('kk.id_kelas', $classId)
            ->where('kk.id_semester', $semesterId)
            ->where('kk.status', 'aktif')
            ->orderBy('s.nama_lengkap')
            ->get([
                'kk.id_keanggotaan',
                'kk.id_siswa',
                's.nisn',
                's.nis',
                's.nama_lengkap',
            ]);
    }

    private function semesterMemberships(int $semesterId)
    {
        return DB::table('keanggotaan_kelas as kk')
            ->join('siswa as s', 's.id_siswa', '=', 'kk.id_siswa')
            ->where('kk.id_semester', $semesterId)
            ->where('kk.status', 'aktif')
            ->orderBy('s.nama_lengkap')
            ->get([
                'kk.id_keanggotaan',
                'kk.id_siswa',
                'kk.id_kelas',
                's.nisn',
                's.nis',
                's.nama_lengkap',
            ]);
    }

    private function studentIdentityMaps($students): array
    {
        $byNisn = [];
        $byNis = [];
        foreach ($students as $student) {
            if ($student->nisn !== null && $student->nisn !== '') {
                $byNisn[$this->normalizeNisn((string) $student->nisn)] = $student;
            }
            if ($student->nis !== null && $student->nis !== '') {
                $byNis[(string) $student->nis] = $student;
            }
        }

        return [$byNisn, $byNis];
    }

    private function matchStudent(array $maps, string $nisn, string $nis): ?object
    {
        [$byNisn, $byNis] = $maps;
        $student = $nisn !== '' ? ($byNisn[$this->normalizeNisn($nisn)] ?? null) : null;

        if (! $student && $nis !== '') {
            $student = $byNis[$nis] ?? null;
        }

        return $student;
    }

    private function extracurricularClass(
        int $semesterId,
        ?int $classId,
        int $userId,
        string $role,
    ): ?object {
        if ($role === 'wali_kelas') {
            abort_unless($classId, 404);
            $class = $this->assignedClass($userId, $classId);
            abort_unless($class && (int) $class->id_semester === $semesterId, 404);

            return $class;
        }

        if ($role !== 'pks_kesiswaan' || $classId !== null) {
            abort(404);
        }

        return null;
    }

    private function gradeContext(int $assignmentId, int $periodId, int $userId): array
    {
        $guruId = DB::table('guru')
            ->where('id_pengguna', $userId)
            ->where('is_aktif', true)
            ->value('id_guru');
        abort_unless($guruId, 404);

        $assignment = DB::table('penugasan_mengajar as pm')
            ->join('mata_pelajaran as m', 'm.id_mata_pelajaran', '=', 'pm.id_mata_pelajaran')
            ->where('pm.id_penugasan_mengajar', $assignmentId)
            ->where('pm.id_guru', $guruId)
            ->first([
                'pm.id_penugasan_mengajar',
                'pm.id_kelas',
                'pm.id_semester',
                'm.punya_praktikum',
            ]);
        abort_unless($assignment, 404);

        $period = DB::table('periode_penilaian')
            ->where('id_periode_penilaian', $periodId)
            ->where('id_semester', $assignment->id_semester)
            ->whereIn('jenis', ['sumatif_1', 'sumatif_2', 'uas'])
            ->first();
        abort_unless($period, 404);

        $today = today()->toDateString();
        if (
            $period->status !== 'dibuka'
            || ($period->tanggal_mulai_input && $period->tanggal_mulai_input > $today)
            || ($period->tanggal_akhir_input && $period->tanggal_akhir_input < $today)
        ) {
            throw ValidationException::withMessages([
                'id_periode_penilaian' => 'Periode penilaian tidak sedang terbuka untuk impor.',
            ]);
        }

        return [$assignment, $period];
    }

    private function parseScore(string $value, string $label, array &$errors): ?float
    {
        if ($value === '') {
            return null;
        }
        if (! is_numeric($value) || (float) $value < 0 || (float) $value > 100) {
            $errors[] = "{$label} harus berupa angka 0–100.";

            return null;
        }

        return round((float) $value, 2);
    }

    private function normalizeNisn(string $nisn): string
    {
        if (preg_match('/^\d+\.0+$/', $nisn) === 1) {
            $nisn = strstr($nisn, '.', true) ?: $nisn;
        }

        return ctype_digit($nisn) && strlen($nisn) < 10
            ? str_pad($nisn, 10, '0', STR_PAD_LEFT)
            : $nisn;
    }

    private function containsFormulaText(array $values): bool
    {
        foreach ($values as $value) {
            if (str_starts_with($value, '=') || str_starts_with($value, '+') || str_starts_with($value, '@')) {
                return true;
            }
            if (str_starts_with($value, '-') && ! is_numeric($value)) {
                return true;
            }
        }

        return false;
    }

    private function isValidDate(string $value): bool
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = \DateTimeImmutable::getLastErrors();

        return $date !== false
            && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
            && $date->format('Y-m-d') === $value;
    }

    private function normalizeSpreadsheetDate(string $value): string
    {
        if (is_numeric($value) && (float) $value >= 10000 && (float) $value <= 100000) {
            return ExcelDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
        }

        return $value;
    }

    private function neutralizeFormula(string $value): string
    {
        return preg_match('/^[=+\-@]/', $value) === 1 ? "'".$value : $value;
    }
}
