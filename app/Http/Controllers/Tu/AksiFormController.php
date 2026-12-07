<?php

namespace App\Http\Controllers\Tu;

use App\Http\Controllers\Concerns\AksiFormControllerSupport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tu\OpenUpdatePeriodRequest;
use App\Http\Requests\Tu\ProcessPromotionRequest;
use App\Models\Siswa;
use App\Rules\SafeUploadFile;
use App\Services\KenaikanKelasService;
use App\Services\PengaturanService;
use App\Services\PpdbService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AksiFormController extends Controller
{
    use AksiFormControllerSupport;

    public function pengingat(Request $request)
    {
        $periode = $this->periodeAktif();

        if (! $periode) {
            return $this->gagal('Tidak ada periode update data yang sedang berlaku. Pengingat tidak dapat dikirim.');
        }

        $judul = 'Pengingat konfirmasi data';
        $pesan = 'Periode update data "'.$periode->nama_periode.'" masih terbuka. Konfirmasi datamu sebelum '
            .Carbon::parse($periode->tanggal_selesai)->locale('id')->translatedFormat('d M Y').'.';

        // Hanya siswa berstatus aktif dengan akun pengguna aktif, dan jangan kirim
        // ulang pengingat identik untuk penerima/periode yang sama meskipun sudah dibaca.
        $belum = DB::table('siswa as s')
            ->join('pengguna as p', 'p.id_pengguna', '=', 's.id_pengguna')
            ->join('status_siswa as st', 'st.id_status_siswa', '=', 's.id_status_siswa')
            ->leftJoin('konfirmasi_data as kd', function ($join) use ($periode) {
                $join->on('kd.id_siswa', '=', 's.id_siswa')
                    ->where('kd.id_periode_update', '=', $periode->id_periode_update);
            })
            ->whereNull('kd.id_konfirmasi')
            ->where('st.kode_status', 'aktif')
            ->where('p.is_aktif', true)
            ->whereNotExists(function ($q) use ($judul, $pesan) {
                $q->select(DB::raw(1))
                    ->from('notifikasi as n')
                    ->whereColumn('n.id_pengguna', 'p.id_pengguna')
                    ->where('n.judul', $judul)
                    ->where('n.pesan', $pesan);
            })
            ->select('s.id_siswa', 'p.id_pengguna')
            ->get();

        if ($belum->isEmpty()) {
            return back()->with('success', 'Tidak ada siswa aktif yang perlu diingatkan. Semua sudah merespons atau sudah pernah diingatkan.');
        }

        foreach ($belum as $s) {
            DB::table('notifikasi')->insert([
                'id_pengguna' => $s->id_pengguna,
                'judul' => $judul,
                'pesan' => $pesan,
                'dibaca' => false,
                'dibuat_pada' => now('Asia/Jakarta'),
            ]);
        }

        return back()->with('success', 'Pengingat dikirim ke '.$belum->count().' siswa yang belum merespons.');
    }

    public function periodeSimpan(OpenUpdatePeriodRequest $request)
    {
        $data = $request->validated();

        $tahun = DB::table('tahun_ajaran')
            ->where('id_tahun_ajaran', $data['id_tahun_ajaran'])
            ->first();

        if (! $tahun) {
            return $this->gagal('Tahun ajaran tidak ditemukan.', 'id_tahun_ajaran');
        }

        DB::transaction(function () use ($data, $tahun) {
            DB::table('periode_update')
                ->where('status', 'aktif')
                ->update(['status' => 'ditutup']);

            DB::table('periode_update')->insert([
                'id_tahun_ajaran' => $tahun->id_tahun_ajaran,
                'nama_periode' => 'Update Data '.$tahun->nama_tahun_ajaran,
                'tanggal_mulai' => $data['tgl_buka'],
                'tanggal_selesai' => $data['tgl_tutup'],
                'status' => 'aktif',
                'dibuat_oleh' => session('id_pengguna'),
            ]);
        });

        return redirect()
            ->route('tu.periode')
            ->with('success', 'Periode update berhasil dibuka.');
    }

    public function periodeTutup(int $id)
    {
        $periode = DB::table('periode_update')->where('id_periode_update', $id)->first();

        if (! $periode) {
            return $this->gagal('Periode update tidak ditemukan.');
        }

        DB::table('periode_update')
            ->where('id_periode_update', $id)
            ->update(['status' => 'ditutup']);

        return redirect()
            ->route('tu.periode')
            ->with('success', 'Periode update berhasil ditutup.');
    }

    public function kenaikanSimpan(ProcessPromotionRequest $request, KenaikanKelasService $kenaikan)
    {
        $data = $request->validated();

        $hasil = $kenaikan->proses(
            (int) $data['id_tahun_ajaran'],
            $data['id_siswa'] ?? [],
            $data['tingkat'] ?? null,
            $data['program'] ?? null,
            $data['pemetaan_kelas'] ?? []
        );

        $total = $hasil['naik'] + $hasil['tidak_naik'] + $hasil['lulus'];

        if ($total === 0) {
            return back()->withInput()->withErrors(['umum' => 'Tidak ada siswa aktif yang dapat diproses pada tahun ajaran ini.']);
        }

        $pesan = "Kenaikan kelas diproses: {$hasil['naik']} naik kelas, {$hasil['tidak_naik']} tidak naik, {$hasil['lulus']} lulus.";
        if ($hasil['kelas_dibuat'] > 0) {
            $pesan .= " {$hasil['kelas_dibuat']} kelas tujuan dibuat otomatis.";
        }
        if ($hasil['tanpa_tujuan'] > 0) {
            $pesan .= " {$hasil['tanpa_tujuan']} siswa dilewati karena kelas tujuan belum tersedia.";
        }

        return redirect()
            ->route('akademik.kenaikan', [
                'tahun_ajaran' => $data['id_tahun_ajaran'],
                'tingkat' => $data['tingkat'] ?? null,
                'program' => $data['program'] ?? null,
            ])
            ->with('success', $pesan);
    }

    public function dokumenSimpan(Request $request, int $id, PengaturanService $pengaturan)
    {
        if (! Schema::hasColumn('dokumen_siswa', 'is_aktif')) {
            return $this->gagal('Pengelolaan dokumen belum dapat digunakan karena migrasi status aktif dokumen belum diterapkan.');
        }

        $maksMb = max(1, (int) ($pengaturan->nilai('ukuran_berkas_mb') ?: 2));
        $maksKb = $maksMb * 1024;

        $data = $request->validate([
            'id_siswa' => ['required', 'integer', 'exists:siswa,id_siswa'],
            'id_jenis_dokumen' => [
                'required',
                'string',
                'max:80',
                'exists:jenis_dokumen,nama_dokumen',
                Rule::notIn(PpdbService::CHECKLIST_TIDAK_DIPERIKSA),
            ],
            'nomor_dokumen' => ['nullable', 'string', 'max:100'],
            'berkas' => ['required', 'file', new SafeUploadFile($pengaturan->formatBerkasDiizinkan()), 'max:'.$maksKb],
            'ada_fisik' => ['nullable', 'boolean'],
        ], [
            'id_jenis_dokumen.required' => 'Pilih jenis dokumen.',
            'id_jenis_dokumen.exists' => 'Jenis dokumen tidak terdaftar.',
            'id_jenis_dokumen.not_in' => 'Jenis dokumen tersebut tidak lagi digunakan.',
            'berkas.required' => 'Pilih berkas yang akan diunggah.',
            'berkas.mimes' => 'Berkas harus berupa PDF, JPG, atau PNG.',
            'berkas.max' => 'Ukuran berkas maksimal '.$maksMb.' MB.',
        ]);

        if ((int) $data['id_siswa'] !== $id) {
            return $this->gagal('Data siswa tidak sesuai.', 'id_siswa');
        }

        $file = $request->file('berkas');
        $path = $file->store('dokumen-siswa', 'private');

        $catatan = trim(($data['nomor_dokumen'] ?? '').($request->boolean('ada_fisik') ? ' · fisik sudah diterima' : ''));

        try {
            DB::transaction(function () use ($id, $data, $file, $path, $catatan) {
                DB::table('dokumen_siswa')
                    ->where('id_siswa', $id)
                    ->where('jenis_dokumen', $data['id_jenis_dokumen'])
                    ->where('is_aktif', true)
                    ->update(['is_aktif' => false]);

                DB::table('dokumen_siswa')->insert([
                    'id_siswa' => $id,
                    'jenis_dokumen' => $data['id_jenis_dokumen'],
                    'nama_file_asli' => $file->getClientOriginalName(),
                    'path_file' => $path,
                    'status_verifikasi' => 'menunggu',
                    'catatan' => $catatan !== '' ? $catatan : null,
                    'is_aktif' => true,
                    'diunggah_pada' => now(),
                ]);
            });
        } catch (\Throwable $exception) {
            try {
                Storage::disk('private')->delete($path);
            } catch (\Throwable $cleanupException) {
                report($cleanupException);
            }

            throw $exception;
        }

        return redirect()
            ->route('tu.siswa.dokumen', $id)
            ->with('success', 'Dokumen berhasil disimpan. Versi sebelumnya tetap tersimpan sebagai nonaktif.');
    }

    public function dokumenNonaktif(int $id, int $idDokumen)
    {
        if (! Schema::hasColumn('dokumen_siswa', 'is_aktif')) {
            return $this->gagal('Pengelolaan dokumen belum dapat digunakan karena migrasi status aktif dokumen belum diterapkan.');
        }

        $dokumen = DB::table('dokumen_siswa')
            ->where('id_dokumen', $idDokumen)
            ->where('id_siswa', $id)
            ->first();

        if (! $dokumen) {
            return $this->gagal('Dokumen tidak ditemukan. Dokumen contoh pada tampilan tidak dapat dinonaktifkan.');
        }

        if (! $dokumen->is_aktif) {
            return redirect()
                ->route('tu.siswa.dokumen', $id)
                ->with('success', 'Dokumen sudah nonaktif.');
        }

        DB::transaction(function () use ($id, $dokumen, $idDokumen) {
            DB::table('dokumen_siswa')
                ->where('id_dokumen', $idDokumen)
                ->update([
                    'is_aktif' => false,
                ]);

            $idPengguna = DB::table('siswa')->where('id_siswa', $id)->value('id_pengguna');
            if ($idPengguna) {
                $judul = 'Dokumen dinonaktifkan';
                $pesan = 'Dokumen "'.($dokumen->jenis_dokumen ?? 'Berkas').'" dinonaktifkan oleh Tata Usaha.';
                $sudahAda = DB::table('notifikasi')
                    ->where('id_pengguna', $idPengguna)
                    ->where('judul', $judul)
                    ->where('pesan', $pesan)
                    ->exists();
                if (! $sudahAda) {
                    DB::table('notifikasi')->insert([
                        'id_pengguna' => $idPengguna,
                        'judul' => $judul,
                        'pesan' => $pesan,
                        'dibaca' => false,
                        'dibuat_pada' => now('Asia/Jakarta'),
                    ]);
                }
            }
        });

        return redirect()
            ->route('tu.siswa.dokumen', $id)
            ->with('success', 'Dokumen berhasil dinonaktifkan dan tetap tersimpan.');
    }
}
