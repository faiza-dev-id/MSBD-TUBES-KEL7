<?php

namespace App\Http\Controllers\Api\Akademik;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Services\MasterAkademikService;
use App\Support\KelasOperasional;
use App\Support\TahunAjaranStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** DFD 2.1.2 Kelola Kelas */
class KelasController extends Controller
{
    public function __construct(private MasterAkademikService $svc) {}

    public function index(Request $r): JsonResponse
    {
        $filters = $r->validate([
            'id_tahun_ajaran' => ['nullable', 'integer', 'exists:tahun_ajaran,id_tahun_ajaran'],
            'id_tingkat' => ['nullable', 'integer', 'exists:tingkat,id_tingkat'],
            'arsip' => ['sometimes', 'boolean'],
        ]);
        $statusTahun = $r->boolean('arsip')
            ? TahunAjaranStatus::SELESAI
            : TahunAjaranStatus::BERJALAN;
        $tahunAjaran = TahunAjaranStatus::batasiQuery(
            DB::table('tahun_ajaran')->select('id_tahun_ajaran'),
            'tahun_ajaran',
            $statusTahun,
        );

        $q = Kelas::with('tingkat')
            ->whereIn('id_tahun_ajaran', $tahunAjaran)
            ->when(isset($filters['id_tahun_ajaran']), fn ($q) => $q->where('id_tahun_ajaran', (int) $filters['id_tahun_ajaran']))
            ->when(isset($filters['id_tingkat']), fn ($q) => $q->where('id_tingkat', (int) $filters['id_tingkat']))
            ->orderBy('id_tingkat')->orderBy('nama_kelas');
        KelasOperasional::batasi($q, 'kelas');

        return response()->json($q->paginate(20));
    }

    public function store(Request $r): JsonResponse
    {
        return response()->json(Kelas::create($this->aturan($r)), 201);
    }

    public function update(Request $r, Kelas $kelas): JsonResponse
    {
        $kelas->update($this->aturan($r, $kelas));

        return response()->json($kelas->fresh());
    }

    public function destroy(Kelas $kelas): JsonResponse
    {
        if ($alasan = $this->svc->alasanTidakBisaDihapus('kelas', $kelas->id_kelas)) {
            return response()->json(['message' => $alasan], 409);
        }
        $kelas->delete();

        return response()->json(['message' => 'Kelas dihapus']);
    }

    private function aturan(Request $r, ?Kelas $k = null): array
    {
        $data = $r->validate([
            'id_tingkat' => 'required|integer|exists:tingkat,id_tingkat',
            'id_jurusan' => 'required|integer|exists:jurusan,id_jurusan',
            'id_tahun_ajaran' => 'nullable|integer|exists:tahun_ajaran,id_tahun_ajaran',
            'nomor_paralel' => [
                'required', 'integer', 'min:1', 'max:32767',
                Rule::unique('kelas', 'nomor_paralel')
                    ->where('id_tahun_ajaran', $r->input('id_tahun_ajaran'))
                    ->where('id_tingkat', $r->input('id_tingkat'))
                    ->where('id_jurusan', $r->input('id_jurusan'))
                    ->ignore($k?->id_kelas, 'id_kelas'),
            ],
            'nama_cetak' => 'nullable|string|max:80',
            'kapasitas' => 'nullable|integer|min:1|max:100',
            'is_aktif' => 'sometimes|boolean',
        ]);

        $namaTingkat = DB::table('tingkat')
            ->where('id_tingkat', $data['id_tingkat'])
            ->value('nama_tingkat');
        $kodeJurusan = DB::table('jurusan')
            ->where('id_jurusan', $data['id_jurusan'])
            ->value('kode_jurusan');
        $namaKelas = strtoupper((string) $namaTingkat).' '
            .strtoupper((string) $kodeJurusan).' '.(int) $data['nomor_paralel'];

        $data['nama_kelas'] = $namaKelas;
        $data['nama_cetak'] = filled($data['nama_cetak'] ?? null)
            ? trim((string) $data['nama_cetak'])
            : $namaKelas;

        return $data;
    }
}
