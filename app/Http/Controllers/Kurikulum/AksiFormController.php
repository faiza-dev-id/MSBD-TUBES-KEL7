<?php

namespace App\Http\Controllers\Kurikulum;

use App\Http\Controllers\Concerns\AksiFormControllerSupport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Kurikulum\SaveScheduleRequest;
use App\Models\Guru;
use App\Support\MapelNonAkademik;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AksiFormController extends Controller
{
    use AksiFormControllerSupport;

    /* ================= JADWAL PELAJARAN ================= */

    public function jadwalSimpan(SaveScheduleRequest $request)
    {
        $data = $request->validated();

        $isMatriks = $request->has('matriks');
        $idKegiatan = MapelNonAkademik::ids();
        $idSemester = (int) $data['id_semester'];

        if ($isMatriks) {
            $slotDefinisi = PageController::daftarSlotJadwal();
            $baris = [];
            foreach ($request->input('matriks', []) as $hari => $slots) {
                if (! is_array($slots) || ! in_array((int) $hari, PageController::daftarNomorHariJadwal(), true)) {
                    continue;
                }
                foreach ($slots as $slotIdx => $cell) {
                    if (! is_array($cell) || ! filled($cell['id_mata_pelajaran'] ?? null)) {
                        continue;
                    }
                    $slotIdx = (int) $slotIdx;
                    if (! isset($slotDefinisi[$slotIdx])) {
                        continue;
                    }

                    $baris[] = [
                        'id_jadwal' => filled($cell['id_jadwal'] ?? null) ? (int) $cell['id_jadwal'] : null,
                        'hari' => (int) $hari,
                        'jam_mulai' => $slotDefinisi[$slotIdx]['mulai'],
                        'jam_selesai' => $slotDefinisi[$slotIdx]['selesai'],
                        'id_mata_pelajaran' => (int) $cell['id_mata_pelajaran'],
                        'nama_guru_mapel' => trim((string) ($cell['nama_guru_mapel'] ?? '')),
                        'id_guru' => filled($cell['id_guru'] ?? null) ? (int) $cell['id_guru'] : null,
                    ];
                }
            }
        } else {
            $baris = collect($request->input('jadwal', []))
                ->filter(fn ($row) => is_array($row)
                    && (filled($row['id_mata_pelajaran'] ?? null)
                        || filled($row['nama_guru_mapel'] ?? null)
                        || filled($row['id_guru'] ?? null)
                        || filled($row['jam_mulai'] ?? null)
                        || filled($row['jam_selesai'] ?? null)
                        || filled($row['ruang'] ?? null)))
                ->values()
                ->all();
        }

        $validator = validator(['jadwal' => $baris], [
            'jadwal' => ['array'],
            'jadwal.*.id_jadwal' => ['nullable', 'integer'],
            'jadwal.*.hari' => ['required', 'integer', Rule::in(PageController::daftarNomorHariJadwal())],
            'jadwal.*.jam_mulai' => ['required', 'date_format:H:i'],
            'jadwal.*.jam_selesai' => ['required', 'date_format:H:i'],
            'jadwal.*.id_mata_pelajaran' => ['required', 'integer', 'exists:mata_pelajaran,id_mata_pelajaran'],
            'jadwal.*.id_guru' => ['nullable', 'integer', 'exists:guru,id_guru'],
            'jadwal.*.nama_guru_mapel' => [$isMatriks ? 'nullable' : 'required', 'string', 'max:150'],
            'jadwal.*.ruang' => ['nullable', 'string', 'max:50'],
        ], [
            'jadwal.*.hari.required' => 'Hari wajib dipilih pada setiap baris jadwal.',
            'jadwal.*.hari.in' => 'Hari yang dipilih tidak valid. Jadwal hanya berlaku Senin sampai Jumat.',
            'jadwal.*.jam_mulai.required' => 'Jam mulai wajib diisi pada setiap baris jadwal.',
            'jadwal.*.jam_mulai.date_format' => 'Format jam mulai harus HH:MM.',
            'jadwal.*.jam_selesai.required' => 'Jam selesai wajib diisi pada setiap baris jadwal.',
            'jadwal.*.jam_selesai.date_format' => 'Format jam selesai harus HH:MM.',
            'jadwal.*.id_mata_pelajaran.required' => 'Mata pelajaran wajib dipilih pada setiap baris jadwal.',
            'jadwal.*.id_mata_pelajaran.exists' => 'Mata pelajaran yang dipilih tidak ditemukan.',
            'jadwal.*.id_guru.exists' => 'Guru mata pelajaran yang dipilih tidak ditemukan.',
            'jadwal.*.id_guru' => 'Guru ini sudah memiliki jadwal pada jam yang sama.',
            'jadwal.*.nama_guru_mapel.required' => 'Nama guru mata pelajaran wajib diisi pada setiap baris jadwal.',
            'jadwal.*.nama_guru_mapel.max' => 'Nama guru mata pelajaran maksimal 150 karakter.',
            'jadwal.*.ruang.max' => 'Nama ruang maksimal 50 karakter.',
        ]);

        $validator->after(function ($validator) use ($baris, $idSemester, $idKegiatan) {
            $terpakai = [];
            $guruTerpakai = [];
            $idJadwalDiedit = collect($baris)
                ->pluck('id_jadwal')
                ->filter(fn ($id) => filled($id))
                ->map(fn ($id) => (int) $id)
                ->all();

            foreach ($baris as $i => $row) {
                $mulai = $row['jam_mulai'] ?? '';
                $selesai = $row['jam_selesai'] ?? '';

                if ($mulai === '' || $selesai === '') {
                    continue;
                }

                if ($selesai <= $mulai) {
                    $validator->errors()->add("jadwal.$i.jam_selesai", 'Jam selesai harus lebih besar dari jam mulai.');

                    continue;
                }

                $hari = (int) ($row['hari'] ?? 0);

                foreach ($terpakai as $lain) {
                    if ((int) $lain['hari'] !== $hari) {
                        continue;
                    }

                    if ($mulai < $lain['jam_selesai'] && $lain['jam_mulai'] < $selesai) {
                        $validator->errors()->add("jadwal.$i.jam_mulai", 'Jam ini bentrok dengan baris lain pada hari yang sama.');
                        break;
                    }
                }

                $terpakai[] = [
                    'hari' => $hari,
                    'jam_mulai' => $mulai,
                    'jam_selesai' => $selesai,
                ];

                // Kegiatan non-akademik tidak punya guru; lewati pemeriksaan bentrok guru.
                $kegiatan = in_array((int) ($row['id_mata_pelajaran'] ?? 0), $idKegiatan, true);
                $idGuru = filled($row['id_guru'] ?? null) ? (int) $row['id_guru'] : null;

                if ($kegiatan || ! $idGuru) {
                    continue;
                }

                foreach ($guruTerpakai as $lain) {
                    if ((int) $lain['id_guru'] !== $idGuru || (int) $lain['hari'] !== $hari) {
                        continue;
                    }

                    if ($mulai < $lain['jam_selesai'] && $lain['jam_mulai'] < $selesai) {
                        $validator->errors()->add("jadwal.$i.id_guru", 'Guru ini sudah memiliki jadwal pada jam yang sama.');
                        break;
                    }
                }

                $bentrokTersimpan = DB::table('jadwal_pelajaran')
                    ->where('id_semester', $idSemester)
                    ->where('id_guru', $idGuru)
                    ->where('hari', $hari)
                    ->when($idJadwalDiedit, fn ($q) => $q->whereNotIn('id_jadwal', $idJadwalDiedit))
                    ->where('jam_mulai', '<', $selesai)
                    ->where('jam_selesai', '>', $mulai)
                    ->exists();

                if ($bentrokTersimpan) {
                    $validator->errors()->add("jadwal.$i.id_guru", 'Guru ini sudah memiliki jadwal pada jam yang sama.');
                }

                $guruTerpakai[] = [
                    'id_guru' => $idGuru,
                    'hari' => $hari,
                    'jam_mulai' => $mulai,
                    'jam_selesai' => $selesai,
                ];
            }
        });

        if ($validator->fails()) {
            return back()->withInput()->withErrors($validator);
        }

        $jadwal = $validator->validated()['jadwal'] ?? [];

        $tersimpan = DB::table('jadwal_pelajaran')
            ->where('id_kelas', $data['id_kelas'])
            ->where('id_semester', $data['id_semester'])
            ->pluck('id_jadwal')
            ->map(fn ($id) => (int) $id)
            ->all();

        $dipakai = collect($jadwal)
            ->pluck('id_jadwal')
            ->filter(fn ($id) => filled($id))
            ->map(fn ($id) => (int) $id)
            ->all();

        $bukanMilik = array_diff($dipakai, $tersimpan);

        if ($bukanMilik) {
            return $this->gagal('Ada jadwal yang bukan milik kelas dan semester ini. Muat ulang halaman lalu coba lagi.');
        }

        $dihapus = array_diff($tersimpan, $dipakai);

        if ($dihapus && DB::table('sesi_absensi')->whereIn('id_jadwal', $dihapus)->exists()) {
            return $this->gagal('Ada jadwal yang sudah dipakai untuk absensi sehingga tidak bisa dihapus. Hapus sesi absensi terkait terlebih dahulu.');
        }

        DB::transaction(function () use ($data, $jadwal, $dihapus, $idKegiatan) {
            $adaMapelAkademik = collect($jadwal)
                ->contains(fn ($row) => ! in_array((int) ($row['id_mata_pelajaran'] ?? 0), $idKegiatan, true));

            $defaultGuruId = null;

            if ($adaMapelAkademik) {
                $waliGuruId = DB::table('penugasan_wali_kelas')
                    ->where('id_kelas', $data['id_kelas'])
                    ->where('id_semester', $data['id_semester'])
                    ->value('id_guru');
                $defaultGuruId = $waliGuruId ?: DB::table('guru')->where('is_aktif', true)->orderBy('id_guru')->value('id_guru');

                if (! $defaultGuruId) {
                    $defaultGuruId = DB::table('guru')->insertGetId([
                        'nama_guru' => 'Guru Pengampu',
                        'is_aktif' => true,
                    ], 'id_guru');
                }
            }

            foreach ($jadwal as $i => $row) {
                // Kebaktian/Upacara tetap tampil di jadwal, tetapi tanpa guru.
                if (in_array((int) ($row['id_mata_pelajaran'] ?? 0), $idKegiatan, true)) {
                    $jadwal[$i]['id_guru'] = null;
                    $jadwal[$i]['nama_guru_mapel'] = '';

                    continue;
                }

                $namaGuru = trim((string) ($row['nama_guru_mapel'] ?? ''));

                if ($namaGuru === '') {
                    if (filled($row['id_guru'] ?? null)) {
                        $jadwal[$i]['id_guru'] = (int) $row['id_guru'];
                    } else {
                        $jadwal[$i]['id_guru'] = (int) $defaultGuruId;
                    }

                    continue;
                }

                $guruId = DB::table('guru')
                    ->whereRaw('LOWER(nama_guru) = LOWER(?)', [$namaGuru])
                    ->orderBy('id_guru')
                    ->value('id_guru');

                if ($guruId) {
                    $jadwal[$i]['id_guru'] = (int) $guruId;

                    continue;
                }

                $jadwal[$i]['id_guru'] = (int) DB::table('guru')->insertGetId([
                    'nama_guru' => $namaGuru,
                    'is_aktif' => true,
                ], 'id_guru');
            }

            if ($dihapus) {
                DB::table('jadwal_pelajaran')->whereIn('id_jadwal', $dihapus)->delete();
            }

            foreach ($jadwal as $row) {
                $payload = [
                    'id_kelas' => $data['id_kelas'],
                    'id_semester' => $data['id_semester'],
                    'id_mata_pelajaran' => $row['id_mata_pelajaran'],
                    'id_guru' => $row['id_guru'],
                    'hari' => $row['hari'],
                    'jam_mulai' => $row['jam_mulai'],
                    'jam_selesai' => $row['jam_selesai'],
                ];

                // Form TU tidak lagi mengirim ruang; jangan hapus ruang yang sudah ada.
                if (array_key_exists('ruang', $row)) {
                    $payload['ruang'] = trim((string) $row['ruang']) ?: null;
                }

                if (filled($row['id_jadwal'] ?? null)) {
                    DB::table('jadwal_pelajaran')
                        ->where('id_jadwal', $row['id_jadwal'])
                        ->update($payload);
                } else {
                    DB::table('jadwal_pelajaran')->insert($payload);
                }
            }
        });

        return redirect()
            ->route('akademik.jadwal', [
                'semester' => $data['id_semester'],
                'kelas' => $data['id_kelas'],
            ])
            ->with('success', 'Jadwal pelajaran berhasil disimpan.');
    }
}
