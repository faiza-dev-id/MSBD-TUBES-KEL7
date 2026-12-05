<?php

namespace App\Http\Controllers;

use App\Rules\SafeUploadFile;
use App\Services\TandaTanganService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class TandaTanganController extends Controller
{
    public function index()
    {
        $idPengguna = $this->idPengguna();
        $aktif = DB::table('tanda_tangan_pengguna')
            ->where('id_pengguna', $idPengguna)
            ->where('is_aktif', true)
            ->first();

        return view('tanda-tangan.saya', compact('aktif'));
    }

    public function store(Request $request, TandaTanganService $service)
    {
        $data = $request->validate([
            'metode' => ['required', 'in:gambar,unggah'],
            'gambar' => ['required_if:metode,gambar', 'nullable', 'string', 'max:4000000'],
            'berkas' => [
                'required_if:metode,unggah',
                'nullable',
                'file',
                'mimes:png,jpg,jpeg',
                'max:2048',
                new SafeUploadFile(['png', 'jpg', 'jpeg']),
            ],
        ]);

        try {
            if ($data['metode'] === 'gambar') {
                $service->simpanGambar($this->idPengguna(), $data['gambar']);
            } else {
                $service->simpanUnggahan($this->idPengguna(), $request->file('berkas'));
            }
        } catch (RuntimeException $exception) {
            throw ValidationException::withMessages([
                $data['metode'] === 'gambar' ? 'gambar' : 'berkas' => $exception->getMessage(),
            ]);
        }

        return back()->with('success', 'Tanda tangan berhasil disimpan secara privat.');
    }

    public function destroy(TandaTanganService $service)
    {
        $service->cabutAktif($this->idPengguna());

        return back()->with('success', 'Tanda tangan aktif berhasil dicabut.');
    }

    public function preview(int $id)
    {
        $signature = DB::table('tanda_tangan_pengguna')
            ->where('id_tanda_tangan', $id)
            ->where('id_pengguna', $this->idPengguna())
            ->first();

        abort_unless($signature && Storage::disk('private')->exists($signature->path_berkas), 404);

        return response()->stream(
            fn () => print Storage::disk('private')->get($signature->path_berkas),
            200,
            [
                'Content-Type' => 'image/png',
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    private function idPengguna(): int
    {
        $id = (int) session('id_pengguna');
        abort_unless($id > 0, 401);

        return $id;
    }
}
