<?php

namespace App\Http\Controllers\Publik;

use App\Http\Controllers\Concerns\AksiFormControllerSupport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Publik\ReuploadPpdbDocumentRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AksiFormController extends Controller
{
    use AksiFormControllerSupport;

    public function notifikasiBaca(Request $request, $id)
    {
        $idPengguna = session('id_pengguna');

        if (! $idPengguna) {
            abort(404);
        }

        DB::table('notifikasi')
            ->where('id_notifikasi', $id)
            ->where('id_pengguna', $idPengguna)
            ->update(['dibaca' => true]);

        return back()->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    public function notifikasiBacaSemua()
    {
        $idPengguna = session('id_pengguna');

        if (! $idPengguna) {
            abort(404);
        }

        $jumlah = DB::table('notifikasi')
            ->where('id_pengguna', $idPengguna)
            ->where('dibaca', false)
            ->update(['dibaca' => true]);

        return back()->with(
            'success',
            $jumlah > 0 ? $jumlah.' notifikasi ditandai sudah dibaca.' : 'Semua notifikasi sudah dibaca.'
        );
    }

    /* ================= PPDB PUBLIK ================= */

    public function berkasUlang(ReuploadPpdbDocumentRequest $request)
    {
        $data = $request->validated();

        $pendaftaran = DB::table('pendaftaran_ppdb')
            ->where('nomor_pendaftaran', $data['kode_pendaftaran'])
            ->where('nisn', $data['nisn'])
            ->first();

        if (! $pendaftaran) {
            return $this->gagal('Pendaftaran tidak dapat diproses. Periksa kembali NISN dan kode pendaftaran.', 'kode_pendaftaran');
        }

        if (! in_array($pendaftaran->status_pendaftaran, ['perlu_perbaikan', 'ditolak'], true)) {
            return $this->gagal('Berkas ulang hanya dapat diunggah jika Tata Usaha meminta perbaikan.', 'kode_pendaftaran');
        }

        if (empty($pendaftaran->token_draf)) {
            return $this->gagal('Formulir perbaikan tidak tersedia. Hubungi Tata Usaha.', 'kode_pendaftaran');
        }

        return redirect()
            ->route('ppdb', ['draf' => $pendaftaran->token_draf])
            ->with('success', 'Silakan perbaiki data atau berkas melalui formulir pendaftaran.');
    }
}
