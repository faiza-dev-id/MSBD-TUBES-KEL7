<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Concerns\AksiFormControllerSupport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Siswa\ConfirmDataRequest;
use App\Http\Requests\Siswa\SubmitDataChangeRequest;
use App\Models\Siswa;
use App\Services\PengajuanPerubahanService;
use Illuminate\Support\Facades\DB;

class AksiFormController extends Controller
{
    use AksiFormControllerSupport;

    /* ================= SISWA ================= */

    public function konfirmasiSiswa(ConfirmDataRequest $request)
    {
        $data = $request->validated();

        $siswa = $this->siswaSesi();

        if (! $siswa) {
            return $this->gagal('Akunmu belum terhubung ke data siswa. Hubungi Tata Usaha.');
        }

        $periode = DB::table('periode_update')
            ->where('id_periode_update', $data['id_periode'])
            ->first();

        if (! $periode || $periode->status !== 'aktif') {
            return $this->gagal('Periode update sedang ditutup.');
        }

        DB::table('konfirmasi_data')->updateOrInsert(
            [
                'id_periode_update' => $periode->id_periode_update,
                'id_siswa' => $siswa->id_siswa,
            ],
            [
                'status' => 'dikonfirmasi',
                'dikonfirmasi_pada' => now(),
                'catatan' => null,
            ]
        );

        return redirect()
            ->route('siswa.konfirmasi')
            ->with('success', 'Konfirmasi data berhasil disimpan.');
    }

    public function pengajuanSiswa(SubmitDataChangeRequest $request, PengajuanPerubahanService $pengajuanService)
    {
        $data = $request->validated();

        $siswa = $this->siswaSesi();

        if (! $siswa) {
            return $this->gagal('Akunmu belum terhubung ke data siswa. Hubungi Tata Usaha.');
        }

        $periode = $this->periodeAktif();

        if (! $periode) {
            return $this->gagal('Periode update data belum dibuka. Hubungi Tata Usaha.');
        }

        $field = DB::table('ref_field_data')
            ->where('id_field', $data['id_field'])
            ->first(['id_field', 'nama_tabel', 'nama_kolom', 'label_field', 'boleh_diubah_siswa', 'perlu_bukti']);

        if (! $field || ! $field->boleh_diubah_siswa) {
            return $this->gagal('Data yang dipilih tidak dapat diajukan untuk diubah.', 'id_field');
        }

        if ($field->nama_tabel === 'siswa' && $field->nama_kolom === 'jenis_kelamin') {
            return $this->gagal('Jenis kelamin tidak dapat diajukan untuk diubah.', 'id_field');
        }

        if (! in_array((string) $field->nama_tabel, ['siswa', 'alamat_siswa', 'orang_tua_wali'], true)) {
            return $this->gagal('Data yang dipilih tidak dapat diajukan untuk diubah.', 'id_field');
        }

        if ($field->perlu_bukti && ! $request->hasFile('bukti')) {
            return $this->gagal('Bukti pendukung wajib dilampirkan untuk perubahan data ini.', 'bukti');
        }

        $nilaiLama = $this->nilaiLamaPengajuan((int) $siswa->id_siswa, (string) $field->nama_tabel, (string) $field->nama_kolom);

        $path = $request->hasFile('bukti')
            ? $request->file('bukti')->store('bukti-pengajuan', 'private')
            : null;

        $pengajuanService->ajukan(
            (int) $siswa->id_siswa,
            (int) $periode->id_periode_update,
            'Perubahan '.$field->label_field,
            [[
                'nama_field' => (string) $field->nama_kolom,
                'nilai_lama' => $nilaiLama,
                'nilai_baru' => $data['nilai_baru'],
                'bukti_path' => $path,
            ]]
        );

        return redirect()
            ->route('siswa.pengajuan')
            ->with('success', 'Pengajuan perubahan berhasil dikirim dan menunggu validasi wali kelas.');
    }
}
