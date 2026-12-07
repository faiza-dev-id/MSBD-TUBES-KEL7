<?php

namespace Tests\Integration;

use App\Services\KenaikanKelasService;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PostgresPromotionClassCreationTest extends TestCase
{
    public function test_pks_kurikulum_creates_missing_promotion_class_and_moves_student(): void
    {
        if (getenv('RUN_LIVE_PGSQL_YEARFLOW_TEST') !== '1') {
            $this->markTestSkipped('Set RUN_LIVE_PGSQL_YEARFLOW_TEST=1 to opt in to the live PostgreSQL year-flow test.');
        }

        $databaseName = getenv('LIVE_PGSQL_DATABASE');
        if (! is_string($databaseName) || ! str_starts_with($databaseName, 'msbd_scratch_')) {
            throw new RuntimeException('LIVE_PGSQL_DATABASE must name an msbd_scratch_ database.');
        }

        $defaultConnection = config('database.default');
        config([
            'database.default' => 'pgsql_login',
            'database.connections.pgsql_login.database' => $databaseName,
            'database.connections.pgsql_owner.database' => $databaseName,
        ]);
        DB::setDefaultConnection('pgsql_login');
        DB::purge('pgsql_login');
        DB::purge('pgsql_owner');
        $owner = DB::connection('pgsql_owner');
        $pksUserId = $owner->table('pengguna')->where('username', 'demo_pks_kurikulum')->value('id_pengguna');
        $this->assertNotNull($pksUserId, 'Scratch must contain the PKS Kurikulum demo account.');

        $connection = DB::connection('pgsql_login');
        $identity = $connection->selectOne('SELECT current_user AS username, current_database() AS database_name');

        $this->assertNotSame('app_owner', $identity->username);
        $this->assertSame($databaseName, $identity->database_name);

        $connection->beginTransaction();

        try {
            $connection->statement('SET LOCAL ROLE role_pks_kurikulum');
            $connection->selectOne(
                "SELECT set_config('app.user_id', ?, true), set_config('app.username', ?, true), set_config('app.role', ?, true)",
                [(string) $pksUserId, 'demo_pks_kurikulum', 'pks_kurikulum']
            );
            $this->assertSame('role_pks_kurikulum', $connection->selectOne('SELECT current_user AS username')->username);

            $sourceYearId = $connection->table('tahun_ajaran')->insertGetId([
                'nama_tahun_ajaran' => '2098/2099 B7',
                'tanggal_mulai' => '2098-07-01',
                'tanggal_selesai' => '2099-06-30',
                'is_aktif' => false,
            ], 'id_tahun_ajaran');
            $targetYearId = $connection->table('tahun_ajaran')->insertGetId([
                'nama_tahun_ajaran' => '2099/2100 B7',
                'tanggal_mulai' => '2099-07-01',
                'tanggal_selesai' => '2100-06-30',
                'is_aktif' => false,
            ], 'id_tahun_ajaran');
            $sourceSemesterId = $connection->table('semester')->insertGetId([
                'id_tahun_ajaran' => $sourceYearId,
                'nama_semester' => 'Ganjil',
                'tanggal_mulai' => '2098-07-01',
                'tanggal_selesai' => '2098-12-31',
                'is_aktif' => false,
            ], 'id_semester');
            $targetSemesterId = $connection->table('semester')->insertGetId([
                'id_tahun_ajaran' => $targetYearId,
                'nama_semester' => 'Ganjil',
                'tanggal_mulai' => '2099-07-01',
                'tanggal_selesai' => '2099-12-31',
                'is_aktif' => false,
            ], 'id_semester');

            $tingkat = $connection->table('tingkat')->where('nama_tingkat', 'X')->first(['id_tingkat']);
            $tingkatXii = $connection->table('tingkat')->where('nama_tingkat', 'XII')->first(['id_tingkat']);
            $jurusan = $connection->table('jurusan')->where('kode_jurusan', 'MIA')->first(['id_jurusan']);
            $this->assertNotNull($tingkat);
            $this->assertNotNull($tingkatXii);
            $this->assertNotNull($jurusan);

            $nomorParalel = 32767;
            $namaKelas = "X MIA {$nomorParalel}";
            $idKelasAsal = $connection->table('kelas')->insertGetId([
                'id_tahun_ajaran' => $sourceYearId,
                'id_tingkat' => $tingkat->id_tingkat,
                'id_jurusan' => $jurusan->id_jurusan,
                'nomor_paralel' => $nomorParalel,
                'nama_kelas' => $namaKelas,
                'nama_cetak' => $namaKelas,
                'kapasitas' => 32,
                'is_aktif' => true,
            ], 'id_kelas');
            $idKelasXii = $connection->table('kelas')->insertGetId([
                'id_tahun_ajaran' => $sourceYearId,
                'id_tingkat' => $tingkatXii->id_tingkat,
                'id_jurusan' => $jurusan->id_jurusan,
                'nomor_paralel' => $nomorParalel,
                'nama_kelas' => "XII MIA {$nomorParalel}",
                'nama_cetak' => "XII MIA {$nomorParalel}",
                'kapasitas' => 32,
                'is_aktif' => true,
            ], 'id_kelas');

            $idSiswa = $connection->table('siswa')->orderBy('id_siswa')->limit(2)->pluck('id_siswa')->all();
            $this->assertCount(2, $idSiswa, 'Scratch must contain at least two students.');
            $connection->table('keanggotaan_kelas')->insert([
                [
                    'id_siswa' => $idSiswa[0],
                    'id_kelas' => $idKelasAsal,
                    'id_semester' => $sourceSemesterId,
                    'tanggal_mulai' => '2098-07-01',
                    'status' => 'aktif',
                ],
                [
                    'id_siswa' => $idSiswa[1],
                    'id_kelas' => $idKelasXii,
                    'id_semester' => $sourceSemesterId,
                    'tanggal_mulai' => '2098-07-01',
                    'status' => 'aktif',
                ],
            ]);

            $service = app(KenaikanKelasService::class);
            $preview = $service->pratinjau((int) $sourceYearId);
            $sourceClassRow = collect($preview['baris'])->firstWhere('kelas_asal.id', (int) $idKelasAsal);
            $this->assertNotNull($sourceClassRow);
            $this->assertFalse($sourceClassRow['kelas_tujuan']['ada']);
            $this->assertSame(0, $connection->table('kelas')
                ->where('id_tahun_ajaran', $targetYearId)
                ->where('id_tingkat', $tingkat->id_tingkat)
                ->where('id_jurusan', $jurusan->id_jurusan)
                ->where('nomor_paralel', $nomorParalel)
                ->count());

            $result = $service->proses(
                (int) $sourceYearId,
                [(int) $idSiswa[0]],
                'X',
                'MIA'
            );

            $targetClass = $connection->table('kelas')
                ->where('id_tahun_ajaran', $targetYearId)
                ->where('id_tingkat', $connection->table('tingkat')->where('nama_tingkat', 'XI')->value('id_tingkat'))
                ->where('id_jurusan', $jurusan->id_jurusan)
                ->where('nomor_paralel', $nomorParalel)
                ->first(['id_kelas', 'nama_kelas']);
            $this->assertNotNull($targetClass);
            $this->assertSame("XI MIA {$nomorParalel}", $targetClass->nama_kelas);
            $this->assertSame(1, $result['kelas_dibuat']);
            $this->assertSame(1, $result['siswa_dipindah']);
            $this->assertTrue($connection->table('keanggotaan_kelas')
                ->where('id_siswa', $idSiswa[0])
                ->where('id_kelas', $targetClass->id_kelas)
                ->where('id_semester', $targetSemesterId)
                ->where('status', 'aktif')
                ->exists());

            $graduation = $service->proses(
                (int) $sourceYearId,
                [(int) $idSiswa[1]],
                'XII',
                'MIA'
            );
            $this->assertSame(1, $graduation['lulus']);
            $this->assertSame('lulus', $connection->table('keanggotaan_kelas')
                ->where('id_siswa', $idSiswa[1])
                ->where('id_semester', $sourceSemesterId)
                ->value('status'));
            $this->assertSame('lulus', $connection->table('siswa as s')
                ->join('status_siswa as st', 'st.id_status_siswa', '=', 's.id_status_siswa')
                ->where('s.id_siswa', $idSiswa[1])
                ->value('st.kode_status'));
        } finally {
            if ($connection->transactionLevel() > 0) {
                $connection->rollBack();
            }

            DB::setDefaultConnection($defaultConnection);
            config(['database.default' => $defaultConnection]);
            DB::purge('pgsql_login');
            DB::purge('pgsql_owner');
        }
    }
}
