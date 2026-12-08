<?php

namespace App\Services;

use App\Support\FaseRapor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use JsonException;
use RuntimeException;
use Throwable;

class RaporLifecycleService
{
    public function __construct(private readonly TandaTanganService $tandaTangan) {}

    public function generate(int $idKelas, int $idPeriode, int $idPengguna): void
    {
        DB::transaction(function () use ($idKelas, $idPeriode, $idPengguna): void {
            DB::statement('CALL public.sp_generate_rapor(?, ?)', [$idKelas, $idPeriode]);
            DB::statement(
                'CALL public.sp_tandai_draf_rapor_diperbarui(?, ?, ?)',
                [$idKelas, $idPeriode, $idPengguna]
            );
        });
    }

    public function finalize(int $idKelas, int $idPeriode, int $idPengguna): int
    {
        $paths = [];

        try {
            return DB::transaction(function () use ($idKelas, $idPeriode, $idPengguna, &$paths): int {
                $signature = $this->activeSignature($idPengguna);
                $waliName = DB::table('guru')
                    ->where('id_pengguna', $idPengguna)
                    ->where('is_aktif', true)
                    ->value('nama_guru');

                if (! is_string($waliName) || trim($waliName) === '') {
                    throw new RuntimeException('Nama wali kelas aktif tidak ditemukan.');
                }

                $reportIds = DB::table('rapor as r')
                    ->join('keanggotaan_kelas as kk', 'kk.id_keanggotaan', '=', 'r.id_keanggotaan')
                    ->where('kk.id_kelas', $idKelas)
                    ->where('r.id_periode_penilaian', $idPeriode)
                    ->where('r.status', 'draf')
                    ->orderBy('r.id_rapor')
                    ->pluck('r.id_rapor')
                    ->map(static fn ($id): int => (int) $id)
                    ->all();

                if ($reportIds === []) {
                    throw new RuntimeException('Tidak ada rapor draf yang dapat difinalisasi.');
                }

                foreach ($reportIds as $idRapor) {
                    $paths[] = $this->addDocumentSignature(
                        $idRapor,
                        $idPengguna,
                        'wali_kelas',
                        $waliName,
                        'Wali Kelas',
                        $signature->path_berkas
                    );
                }

                DB::statement(
                    'CALL public.sp_finalisasi_rapor(?, ?, ?)',
                    [$idKelas, $idPeriode, $idPengguna]
                );

                foreach ($reportIds as $idRapor) {
                    $hash = $this->contentHash($idRapor);
                    DB::statement(
                        'CALL public.sp_simpan_hash_rapor(?, ?, ?)',
                        [$idRapor, $hash, $idPengguna]
                    );
                }

                return count($reportIds);
            });
        } catch (Throwable $exception) {
            $this->removeUncommittedCopies($paths);
            throw $exception;
        }
    }

    public function submit(int $idKelas, int $idPeriode, int $idPengguna): void
    {
        DB::transaction(function () use ($idKelas, $idPeriode, $idPengguna): void {
            DB::statement(
                'CALL public.sp_ajukan_rapor(?, ?, ?)',
                [$idKelas, $idPeriode, $idPengguna]
            );
        });
    }

    public function approve(int $idKelas, int $idPeriode, int $idPengguna): int
    {
        $result = $this->approveBatch([$idKelas], $idPeriode, $idPengguna)[0];

        if (! $result['success']) {
            if ($result['exception'] instanceof Throwable) {
                throw $result['exception'];
            }

            throw new RuntimeException('Pengesahan rapor gagal tanpa rincian kesalahan.');
        }

        return $result['count'];
    }

    /**
     * @return list<array{class_id: int, success: bool, count: int, exception: Throwable|null}>
     */
    public function approveBatch(array $classIds, int $idPeriode, int $idPengguna): array
    {
        $classIds = array_values(array_unique(array_map(static function ($classId): int {
            $validatedId = filter_var($classId, FILTER_VALIDATE_INT);

            if ($validatedId === false || $validatedId < 1) {
                throw new \InvalidArgumentException('ID kelas untuk pengesahan harus berupa bilangan positif.');
            }

            return $validatedId;
        }, $classIds)));

        if ($classIds === []) {
            throw new RuntimeException('Tidak ada kelas dengan rapor yang dapat disahkan.');
        }

        $connection = DB::connection();

        if ($connection->getDriverName() !== 'pgsql') {
            throw new RuntimeException('Pengesahan batch rapor memerlukan koneksi PostgreSQL.');
        }

        $outerTransactionLevel = $connection->transactionLevel();
        $retryCount = 0;

        while (true) {
            $paths = [];

            try {
                return $connection->transaction(function () use (
                    $connection,
                    $classIds,
                    $idPeriode,
                    $idPengguna,
                    $outerTransactionLevel,
                    &$paths
                ): array {
                    if ($outerTransactionLevel === 0) {
                        $connection->statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
                    } else {
                        $isolation = $connection->selectOne(
                            'SHOW transaction_isolation'
                        )->transaction_isolation;
                        if ($isolation !== 'repeatable read') {
                            throw new RuntimeException(
                                'Transaksi pemanggil harus menggunakan isolasi REPEATABLE READ untuk pengesahan batch.'
                            );
                        }
                    }

                    $context = $connection->selectOne(<<<'SQL'
                        SELECT current_setting('app.user_id', true) AS user_id,
                               current_setting('app.username', true) AS username,
                               current_setting('app.role', true) AS active_role
                        SQL);

                    if (
                        (string) ($context->user_id ?? '') !== (string) $idPengguna
                        || ! is_string($context->username ?? null)
                        || ($context->active_role ?? null) !== 'kepsek'
                    ) {
                        throw new RuntimeException('Konteks pengguna Kepala Sekolah tidak aktif pada koneksi PostgreSQL.');
                    }

                    $connection->selectOne(
                        "SELECT set_config('app.user_id', ?, true),
                                set_config('app.username', ?, true),
                                set_config('app.role', ?, true)",
                        [(string) $context->user_id, $context->username, $context->active_role]
                    );

                    $signature = $this->activeSignature($idPengguna);
                    $principalName = DB::table('staf')
                        ->where('id_pengguna', $idPengguna)
                        ->where('is_aktif', true)
                        ->value('nama_staf');

                    if (! is_string($principalName) || trim($principalName) === '') {
                        throw new RuntimeException('Nama Kepala Sekolah aktif tidak ditemukan.');
                    }

                    $results = [];
                    foreach ($classIds as $idKelas) {
                        $classPaths = [];

                        try {
                            $count = $connection->transaction(function () use (
                                $idKelas,
                                $idPeriode,
                                $idPengguna,
                                $principalName,
                                $signature,
                                &$classPaths
                            ): int {
                                return $this->approveClass(
                                    $idKelas,
                                    $idPeriode,
                                    $idPengguna,
                                    $principalName,
                                    $signature->path_berkas,
                                    $classPaths
                                );
                            });

                            $paths = array_merge($paths, $classPaths);
                            $connection->afterRollBack(
                                fn () => $this->removeUncommittedCopies($classPaths)
                            );
                            $results[] = [
                                'class_id' => $idKelas,
                                'success' => true,
                                'count' => $count,
                                'exception' => null,
                            ];
                        } catch (Throwable $exception) {
                            $this->removeUncommittedCopies($classPaths);

                            if ($this->isRetryableTransactionError($exception)) {
                                throw $exception;
                            }

                            $results[] = [
                                'class_id' => $idKelas,
                                'success' => false,
                                'count' => 0,
                                'exception' => $exception,
                            ];
                        }
                    }

                    return $results;
                }, 1);
            } catch (Throwable $exception) {
                $this->removeUncommittedCopies($paths);

                if (
                    $outerTransactionLevel > 0
                    || ! $this->isRetryableTransactionError($exception)
                    || $retryCount >= 3
                ) {
                    throw $exception;
                }

                $retryCount++;
            }
        }
    }

    public function release(int $idKelas, int $idPeriode, int $idPengguna): void
    {
        DB::transaction(function () use ($idKelas, $idPeriode, $idPengguna): void {
            DB::statement(
                'CALL public.sp_rilis_rapor(?, ?, ?)',
                [$idKelas, $idPeriode, $idPengguna]
            );
        });
    }

    public function reopen(int $idKelas, int $idPeriode, string $alasan, int $idPengguna): void
    {
        DB::transaction(function () use ($idKelas, $idPeriode, $alasan, $idPengguna): void {
            DB::statement(
                'CALL public.sp_buka_kembali_rapor(?, ?, ?, ?)',
                [$idKelas, $idPeriode, $alasan, $idPengguna]
            );
        });
    }

    /**
     * Verifikasi publik dokumen (rapor maupun kartu pelajar) berdasarkan kode.
     *
     * @return array{status: string, jenis: string|null, kartu: array{inisial: string, kelas: string, berlaku_sampai: ?string}|null}
     */
    public function verifyDocument(string $kode): array
    {
        if (DB::getDriverName() === 'pgsql') {
            $result = DB::selectOne(
                'SELECT * FROM public.fn_verifikasi_dokumen(?)',
                [$kode]
            );
            $status = $result?->status ?? 'TIDAK DITEMUKAN';
            $jenis = $result?->jenis_dokumen ?? null;
            $kartu = null;

            if ($jenis === 'kartu_pelajar' && $status === 'VALID') {
                $summary = DB::selectOne(
                    'SELECT * FROM public.fn_ringkasan_kartu_verifikasi(?)',
                    [$kode]
                );

                if (! $summary) {
                    throw new RuntimeException('Ringkasan aman kartu pelajar tidak ditemukan.');
                }

                $kartu = [
                    'inisial' => $summary->inisial,
                    'kelas' => $summary->nama_kelas ?: '-',
                    'berlaku_sampai' => $summary->berlaku_sampai,
                ];
            }

            return [
                'status' => $status,
                'jenis' => $jenis,
                'kartu' => $kartu,
            ];
        }

        $result = DB::selectOne('SELECT public.fn_verifikasi_rapor(?) AS status', [$kode]);

        return [
            'status' => $result?->status ?? 'TIDAK DITEMUKAN',
            'jenis' => $result ? 'rapor' : null,
            'kartu' => null,
        ];
    }

    public function content(int $idRapor): array
    {
        $result = DB::selectOne(
            'SELECT public.fn_konten_kanonik_rapor(?) AS konten',
            [$idRapor]
        );

        if (! $result || $result->konten === null) {
            throw new RuntimeException('Rapor tidak ditemukan atau tidak dapat dilihat oleh pengguna ini.');
        }

        try {
            $content = is_array($result->konten)
                ? $result->konten
                : json_decode($result->konten, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('Konten rapor tidak dapat dibaca.', previous: $exception);
        }

        if (! is_array($content)) {
            throw new RuntimeException('Konten rapor tidak valid.');
        }

        $draft = DB::table('rapor as r')
            ->join('keanggotaan_kelas as kk', 'kk.id_keanggotaan', '=', 'r.id_keanggotaan')
            ->join('kelas as k', 'k.id_kelas', '=', 'kk.id_kelas')
            ->join('periode_penilaian as pp', 'pp.id_periode_penilaian', '=', 'r.id_periode_penilaian')
            ->join('semester as sm', 'sm.id_semester', '=', 'r.id_semester')
            ->where('r.id_rapor', $idRapor)
            ->where('r.status', 'draf')
            ->first([
                'kk.id_keanggotaan',
                'kk.id_siswa',
                'r.id_periode_penilaian',
                'k.nama_kelas',
                'sm.nama_semester',
                'sm.tanggal_mulai',
                'pp.tanggal_cutoff',
            ]);

        if ($draft) {
            $fase = FaseRapor::kode($draft->nama_kelas, $draft->nama_semester);
            if ($fase !== null && isset($content['identitas']) && is_array($content['identitas'])) {
                $content['identitas']['fase'] = $fase;
            }

            $personality = DB::table('penilaian_kepribadian')
                ->where('id_keanggotaan', $draft->id_keanggotaan)
                ->where('id_periode_penilaian', $draft->id_periode_penilaian)
                ->first(['perilaku', 'kerajinan', 'kerapian', 'kebersihan']);

            $content['kepribadian'] = [
                'perilaku' => $personality?->perilaku,
                'kerajinan' => $personality?->kerajinan,
                'kerapian' => $personality?->kerapian,
                'kebersihan' => $personality?->kebersihan,
            ];

            if ($draft->tanggal_cutoff !== null) {
                $attendance = DB::selectOne(
                    'SELECT * FROM public.fn_rekap_kehadiran(?, ?::date, ?::date)',
                    [$draft->id_siswa, $draft->tanggal_mulai, $draft->tanggal_cutoff]
                );

                $content['kehadiran'] = [
                    'sakit' => (int) ($attendance->sakit ?? 0),
                    'izin' => (int) ($attendance->izin ?? 0),
                    'alpa' => (int) ($attendance->alpa ?? 0),
                    'terlambat' => (int) ($attendance->terlambat ?? 0),
                ];
            }
        }

        return $content;
    }

    public function presentationContent(int $idRapor): array
    {
        $content = $this->content($idRapor);
        $existingAttitudes = $content['sikap'] ?? [];
        $spiritual = $existingAttitudes['spiritual'] ?? [];
        $social = $existingAttitudes['sosial'] ?? [];
        $spiritualPredicate = $spiritual['predikat'] ?? null;
        $spiritualDescription = $spiritual['deskripsi'] ?? null;
        $socialPredicate = $social['predikat'] ?? null;
        $socialDescription = $social['deskripsi'] ?? null;

        if ($spiritualPredicate !== null && $spiritualDescription !== null
            && $socialPredicate !== null && $socialDescription !== null) {
            return $content;
        }

        if (session('role_aktif', session('role')) !== 'siswa') {
            $report = DB::table('rapor')
                ->where('id_rapor', $idRapor)
                ->first([
                    'id_keanggotaan',
                    'id_periode_penilaian',
                    'status',
                    'predikat_sikap_spiritual_snapshot',
                    'deskripsi_sikap_spiritual_snapshot',
                    'predikat_sikap_sosial_snapshot',
                    'deskripsi_sikap_sosial_snapshot',
                ]);

            if (! $report) {
                throw new RuntimeException('Rapor tidak ditemukan.');
            }

            $spiritualPredicate ??= $report->predikat_sikap_spiritual_snapshot;
            $spiritualDescription ??= $report->deskripsi_sikap_spiritual_snapshot;
            $socialPredicate ??= $report->predikat_sikap_sosial_snapshot;
            $socialDescription ??= $report->deskripsi_sikap_sosial_snapshot;

            if ($report->status === 'draf') {
                $assessment = DB::table('penilaian_kepribadian')
                    ->where('id_keanggotaan', $report->id_keanggotaan)
                    ->where('id_periode_penilaian', $report->id_periode_penilaian)
                    ->first([
                        'predikat_sikap_spiritual',
                        'deskripsi_sikap_spiritual',
                        'predikat_sikap_sosial',
                        'deskripsi_sikap_sosial',
                    ]);
                $spiritualPredicate ??= $assessment?->predikat_sikap_spiritual;
                $spiritualDescription ??= $assessment?->deskripsi_sikap_spiritual;
                $socialPredicate ??= $assessment?->predikat_sikap_sosial;
                $socialDescription ??= $assessment?->deskripsi_sikap_sosial;
            }
        }

        $legacyPersonality = $content['kepribadian'] ?? [];
        $content['sikap'] = [
            'spiritual' => [
                'predikat' => $spiritualPredicate ?? ($legacyPersonality['perilaku'] ?? null),
                'deskripsi' => $spiritualDescription,
            ],
            'sosial' => [
                'predikat' => $socialPredicate ?? ($legacyPersonality['kerajinan'] ?? null),
                'deskripsi' => $socialDescription,
            ],
        ];

        return $content;
    }

    public function contentHash(int $idRapor): string
    {
        $content = $this->content($idRapor);

        return hash('sha256', $this->canonicalJson($content));
    }

    private function activeSignature(int $idPengguna): object
    {
        $signature = DB::table('tanda_tangan_pengguna')
            ->where('id_pengguna', $idPengguna)
            ->where('is_aktif', true)
            ->first();

        if (! $signature) {
            throw new RuntimeException('Tanda tangan aktif belum tersedia.');
        }

        if (! Storage::disk('private')->exists($signature->path_berkas)) {
            throw new RuntimeException('Berkas tanda tangan aktif tidak ditemukan pada penyimpanan privat.');
        }

        return $signature;
    }

    private function addDocumentSignature(
        int $idRapor,
        int $idPengguna,
        string $role,
        string $name,
        string $title,
        string $sourcePath
    ): string {
        $copyPath = $this->tandaTangan->buatSalinanDokumen($sourcePath);

        try {
            DB::table('tanda_tangan_dokumen')->insert([
                'jenis_dokumen' => 'rapor',
                'id_dokumen' => $idRapor,
                'peran' => $role,
                'id_pengguna' => $idPengguna,
                'nama_snapshot' => $name,
                'jabatan_snapshot' => $title,
                'path_berkas_salinan' => $copyPath,
                'ditandatangani_pada' => now(),
                'status' => 'berlaku',
            ]);
        } catch (Throwable $exception) {
            Storage::disk('private')->delete($copyPath);
            throw $exception;
        }

        return $copyPath;
    }

    private function approveClass(
        int $idKelas,
        int $idPeriode,
        int $idPengguna,
        string $principalName,
        string $signaturePath,
        array &$paths
    ): int {
        $reportIds = DB::table('rapor as r')
            ->join('keanggotaan_kelas as kk', 'kk.id_keanggotaan', '=', 'r.id_keanggotaan')
            ->where('kk.id_kelas', $idKelas)
            ->where('r.id_periode_penilaian', $idPeriode)
            ->where('r.status', 'diajukan')
            ->orderBy('r.id_rapor')
            ->pluck('r.id_rapor')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        if ($reportIds === []) {
            throw new RuntimeException('Tidak ada rapor yang diajukan untuk disahkan.');
        }

        foreach ($reportIds as $idRapor) {
            $paths[] = $this->addDocumentSignature(
                $idRapor,
                $idPengguna,
                'kepsek',
                $principalName,
                'Kepala Sekolah',
                $signaturePath
            );
            $hash = $this->contentHash($idRapor);
            DB::statement(
                'CALL public.sp_simpan_hash_rapor(?, ?, ?)',
                [$idRapor, $hash, $idPengguna]
            );
            DB::select(
                'SELECT set_config(?, ?, true)',
                ['app.rapor_hash_'.$idRapor, $hash]
            );
        }

        DB::statement(
            'CALL public.sp_sahkan_rapor(?, ?, ?)',
            [$idKelas, $idPeriode, $idPengguna]
        );

        return count($reportIds);
    }

    private function canonicalJson(array $value): string
    {
        $canonical = $this->canonicalize($value);
        $json = json_encode(
            $canonical,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR
        );

        return $json;
    }

    private function canonicalize(array $value): array
    {
        if (array_is_list($value)) {
            return array_map(
                fn ($item) => is_array($item) ? $this->canonicalize($item) : $item,
                $value
            );
        }

        ksort($value);

        foreach ($value as $key => $item) {
            if (is_array($item)) {
                $value[$key] = $this->canonicalize($item);
            }
        }

        return $value;
    }

    private function removeUncommittedCopies(array $paths): void
    {
        foreach (array_unique($paths) as $path) {
            if (
                Storage::disk('private')->exists($path)
                && ! Storage::disk('private')->delete($path)
            ) {
                report(new RuntimeException("Gagal membersihkan salinan tanda tangan {$path}."));
            }
        }
    }

    private function isRetryableTransactionError(Throwable $exception): bool
    {
        for ($cause = $exception; $cause !== null; $cause = $cause->getPrevious()) {
            if (! $cause instanceof \PDOException) {
                continue;
            }

            $sqlState = $cause->errorInfo[0] ?? $cause->getCode();
            if (in_array((string) $sqlState, ['40001', '40P01'], true)) {
                return true;
            }
        }

        return false;
    }
}
