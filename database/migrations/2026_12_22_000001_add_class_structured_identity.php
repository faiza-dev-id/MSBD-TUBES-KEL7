<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kelas', function (Blueprint $table): void {
            if (! Schema::hasColumn('kelas', 'nomor_paralel')) {
                $table->unsignedSmallInteger('nomor_paralel')->nullable();
            }

            if (! Schema::hasColumn('kelas', 'nama_cetak')) {
                $table->string('nama_cetak', 80)->nullable();
            }
        });

        $this->backfillIdentity();

        DB::statement(
            'CREATE UNIQUE INDEX IF NOT EXISTS kelas_tahun_tingkat_jurusan_nomor_unique
             ON kelas (id_tahun_ajaran, id_tingkat, id_jurusan, nomor_paralel)'
        );

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE public.kelas ALTER COLUMN nama_cetak SET NOT NULL');
        DB::statement(
            'ALTER TABLE public.kelas
             ADD CONSTRAINT kelas_nomor_paralel_positif
             CHECK (nomor_paralel IS NULL OR nomor_paralel > 0)'
        );

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION public.fn_kelas_sinkron_identitas()
            RETURNS trigger
            LANGUAGE plpgsql
            SET search_path = pg_catalog, public, pg_temp
            AS $function$
            DECLARE
                bagian text[];
                nama_tingkat text;
                kode_jurusan text;
                id_tingkat_benar bigint;
                id_jurusan_benar bigint;
            BEGIN
                bagian := regexp_match(
                    btrim(COALESCE(NEW.nama_kelas, '')),
                    '^(XII|XI|X) (MIA|IIS) ([1-9][0-9]*)$'
                );

                IF NEW.nomor_paralel IS NOT NULL
                   AND NEW.id_tingkat IS NOT NULL
                   AND NEW.id_jurusan IS NOT NULL THEN
                    SELECT t.nama_tingkat, j.kode_jurusan
                    INTO nama_tingkat, kode_jurusan
                    FROM public.tingkat AS t
                    CROSS JOIN public.jurusan AS j
                    WHERE t.id_tingkat = NEW.id_tingkat
                      AND j.id_jurusan = NEW.id_jurusan;

                    IF nama_tingkat IS NULL OR kode_jurusan IS NULL THEN
                        RAISE EXCEPTION 'Tingkat dan jurusan kelas tidak ditemukan.';
                    END IF;

                    IF bagian IS NOT NULL AND (
                        bagian[1] <> upper(nama_tingkat)
                        OR bagian[2] <> upper(kode_jurusan)
                        OR bagian[3]::integer <> NEW.nomor_paralel
                    ) THEN
                        RAISE EXCEPTION 'Nama kelas harus sesuai dengan tingkat, jurusan, dan nomor paralel.';
                    END IF;

                    NEW.nama_kelas := upper(nama_tingkat) || ' '
                        || upper(kode_jurusan) || ' ' || NEW.nomor_paralel::text;
                ELSIF bagian IS NOT NULL THEN
                    SELECT t.id_tingkat, t.nama_tingkat
                    INTO id_tingkat_benar, nama_tingkat
                    FROM public.tingkat AS t
                    WHERE upper(t.nama_tingkat) = bagian[1];

                    SELECT j.id_jurusan, j.kode_jurusan
                    INTO id_jurusan_benar, kode_jurusan
                    FROM public.jurusan AS j
                    WHERE upper(j.kode_jurusan) = bagian[2];

                    IF id_tingkat_benar IS NULL OR id_jurusan_benar IS NULL THEN
                        RAISE EXCEPTION 'Tingkat atau jurusan kelas belum tersedia.';
                    END IF;

                    IF NEW.id_tingkat IS NOT NULL
                       AND NEW.id_tingkat <> id_tingkat_benar THEN
                        RAISE EXCEPTION 'Tingkat kelas tidak sesuai dengan nama kelas.';
                    END IF;

                    IF NEW.id_jurusan IS NOT NULL
                       AND NEW.id_jurusan <> id_jurusan_benar THEN
                        RAISE EXCEPTION 'Jurusan kelas tidak sesuai dengan nama kelas.';
                    END IF;

                    IF bagian[3]::integer > 32767 THEN
                        RAISE EXCEPTION 'Nomor paralel melebihi batas yang diizinkan.';
                    END IF;

                    NEW.id_tingkat := id_tingkat_benar;
                    NEW.id_jurusan := id_jurusan_benar;
                    NEW.nomor_paralel := bagian[3]::smallint;
                    NEW.nama_kelas := upper(nama_tingkat) || ' '
                        || upper(kode_jurusan) || ' ' || NEW.nomor_paralel::text;
                ELSIF NEW.nomor_paralel IS NOT NULL THEN
                    RAISE EXCEPTION 'Tingkat dan jurusan wajib diisi untuk kelas bernomor paralel.';
                END IF;

                IF TG_OP = 'INSERT' THEN
                    NEW.nama_cetak := COALESCE(NULLIF(btrim(NEW.nama_cetak), ''), NEW.nama_kelas);
                ELSE
                    IF NEW.nama_kelas IS DISTINCT FROM OLD.nama_kelas
                       AND OLD.nama_cetak = OLD.nama_kelas
                       AND NEW.nama_cetak IS NOT DISTINCT FROM OLD.nama_cetak THEN
                        NEW.nama_cetak := NEW.nama_kelas;
                    ELSE
                        NEW.nama_cetak := COALESCE(NULLIF(btrim(NEW.nama_cetak), ''), NEW.nama_kelas);
                    END IF;
                END IF;

                RETURN NEW;
            END;
            $function$;

            CREATE TRIGGER trg_kelas_sinkron_identitas
            BEFORE INSERT OR UPDATE OF nama_kelas, id_tingkat, id_jurusan, nomor_paralel, nama_cetak
            ON public.kelas
            FOR EACH ROW
            EXECUTE FUNCTION public.fn_kelas_sinkron_identitas();

            REVOKE INSERT, UPDATE, DELETE ON TABLE public.kelas FROM role_tu;
            REVOKE INSERT (id_tahun_ajaran, id_tingkat, id_jurusan, nama_kelas, kapasitas, is_aktif)
                ON TABLE public.kelas FROM role_tu;
            REVOKE UPDATE (id_tahun_ajaran, id_tingkat, id_jurusan, nama_kelas, kapasitas)
                ON TABLE public.kelas FROM role_tu;
            GRANT UPDATE (nama_cetak) ON TABLE public.kelas TO role_tu;
            SQL);

        $this->ubahFungsi(
            'public.fn_konten_kanonik_rapor(bigint)',
            'COALESCE(r.nama_kelas_snapshot, k.nama_kelas)',
            'COALESCE(r.nama_kelas_snapshot, k.nama_cetak, k.nama_kelas)'
        );
        $this->ubahFungsi(
            'public.sp_finalisasi_rapor(bigint,bigint,bigint)',
            'SELECT nama_kelas INTO v_nama_kelas',
            'SELECT COALESCE(nama_cetak, nama_kelas) INTO v_nama_kelas'
        );
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Migrasi identitas kelas tidak dibalik otomatis karena nama kelas dan snapshot rapor telah dinormalisasi.'
        );
    }

    private function backfillIdentity(): void
    {
        $tingkat = DB::table('tingkat')
            ->get(['id_tingkat', 'nama_tingkat'])
            ->keyBy(fn (object $row): string => strtoupper((string) $row->nama_tingkat));
        $jurusan = DB::table('jurusan')
            ->get(['id_jurusan', 'kode_jurusan'])
            ->keyBy(fn (object $row): string => strtoupper((string) $row->kode_jurusan));

        $kelas = DB::table('kelas')
            ->orderBy('id_kelas')
            ->get(['id_kelas', 'id_tahun_ajaran', 'id_tingkat', 'id_jurusan', 'nomor_paralel', 'nama_kelas', 'nama_cetak']);
        $identitas = [];
        $kunciTerpakai = [];

        foreach ($kelas as $baris) {
            $namaAsal = trim((string) $baris->nama_kelas);
            $namaKelas = $namaAsal;
            $namaCetak = $baris->nama_cetak ?: $namaAsal;
            $namaTingkat = null;
            $kodeJurusan = null;
            $nomorParalel = $baris->nomor_paralel !== null ? (int) $baris->nomor_paralel : null;

            if (in_array($namaAsal, ['XII.3', 'XII.7'], true)) {
                $namaTingkat = 'XII';
                $kodeJurusan = 'MIA';
                $nomorParalel = $namaAsal === 'XII.3' ? 3 : 7;
                $namaCetak = $namaAsal;
                $namaKelas = "XII MIA {$nomorParalel}";
            } elseif (preg_match('/^(XII|XI|X) (MIA|IIS) ([1-9][0-9]*)$/', $namaAsal, $bagian) === 1) {
                $namaTingkat = $bagian[1];
                $kodeJurusan = $bagian[2];
                $nomorParalel = (int) $bagian[3];

                if ($nomorParalel > 32767) {
                    throw new RuntimeException("Nomor paralel kelas {$namaAsal} melampaui batas kolom smallint.");
                }
            }

            $idTingkat = $namaTingkat !== null
                ? (int) ($tingkat[$namaTingkat]->id_tingkat ?? 0)
                : ($baris->id_tingkat !== null ? (int) $baris->id_tingkat : null);
            $idJurusan = $kodeJurusan !== null
                ? (int) ($jurusan[$kodeJurusan]->id_jurusan ?? 0)
                : ($baris->id_jurusan !== null ? (int) $baris->id_jurusan : null);

            if ($namaTingkat !== null && ($idTingkat === 0 || $idJurusan === 0)) {
                throw new RuntimeException("Referensi tingkat atau jurusan untuk kelas {$namaAsal} tidak tersedia.");
            }

            if ($namaTingkat !== null
                && (($baris->id_tingkat !== null && (int) $baris->id_tingkat !== $idTingkat)
                    || ($baris->id_jurusan !== null && (int) $baris->id_jurusan !== $idJurusan))) {
                throw new RuntimeException("Identitas tingkat/jurusan kelas {$namaAsal} tidak sesuai dengan nama kelas.");
            }

            if ($baris->id_tahun_ajaran !== null && $idTingkat !== null && $idJurusan !== null && $nomorParalel !== null) {
                $kunci = implode(':', [
                    $baris->id_tahun_ajaran,
                    $idTingkat,
                    $idJurusan,
                    $nomorParalel,
                ]);

                if (isset($kunciTerpakai[$kunci])) {
                    throw new RuntimeException(
                        "Kelas {$namaAsal} bertabrakan dengan identitas terstruktur kelas {$kunciTerpakai[$kunci]}."
                    );
                }

                $kunciTerpakai[$kunci] = $namaAsal;
            }

            $identitas[] = [
                'id_kelas' => (int) $baris->id_kelas,
                'id_tingkat' => $idTingkat,
                'id_jurusan' => $idJurusan,
                'nomor_paralel' => $nomorParalel,
                'nama_kelas' => $namaKelas,
                'nama_cetak' => $namaCetak,
            ];
        }

        foreach ($identitas as $baris) {
            DB::table('kelas')->where('id_kelas', $baris['id_kelas'])->update([
                'id_tingkat' => $baris['id_tingkat'],
                'id_jurusan' => $baris['id_jurusan'],
                'nomor_paralel' => $baris['nomor_paralel'],
                'nama_kelas' => $baris['nama_kelas'],
                'nama_cetak' => $baris['nama_cetak'],
            ]);
        }
    }

    private function ubahFungsi(string $signature, string $teksLama, string $teksBaru): void
    {
        $definisi = DB::selectOne(
            'SELECT pg_get_functiondef(?::regprocedure) AS definisi',
            [$signature]
        )?->definisi;

        if (! is_string($definisi) || substr_count($definisi, $teksLama) !== 1) {
            throw new RuntimeException("Definisi {$signature} tidak sesuai dengan yang diharapkan.");
        }

        DB::unprepared(str_replace($teksLama, $teksBaru, $definisi));
    }
};
