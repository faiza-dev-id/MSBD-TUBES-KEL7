<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RefreshAbsensiRekap extends Command
{
    protected $signature = 'absensi:refresh-rekap';

    protected $description = 'Refresh the hourly attendance summary materialized view';

    public function handle(): int
    {
        $connection = DB::connection('pgsql_owner');

        if ($connection->getDriverName() !== 'pgsql') {
            $this->error('Koneksi pemilik PostgreSQL tidak tersedia.');

            return self::FAILURE;
        }

        $defaultDatabase = DB::connection()->getDatabaseName();
        if ($connection->getDatabaseName() !== $defaultDatabase) {
            $this->error('Koneksi pemilik harus menunjuk ke database aplikasi yang sama.');

            return self::FAILURE;
        }

        $connection->statement('REFRESH MATERIALIZED VIEW CONCURRENTLY public.mv_rekap_kehadiran_harian');
        $this->info('Rekap kehadiran harian berhasil diperbarui.');

        return self::SUCCESS;
    }
}
