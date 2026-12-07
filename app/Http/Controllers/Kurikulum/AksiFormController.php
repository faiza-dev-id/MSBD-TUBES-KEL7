<?php

namespace App\Http\Controllers\Kurikulum;

use App\Http\Controllers\Concerns\AksiFormControllerSupport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Kurikulum\SaveScheduleRequest;
use App\Models\Semester;
use App\Services\MasterAkademikService;
use App\Services\SalinSemesterService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AksiFormController extends Controller
{
    use AksiFormControllerSupport;

    public function aktifkanSemester(int $id, MasterAkademikService $service)
    {
        $semester = Semester::query()->findOrFail($id);
        $tahunAjaran = $semester->tahunAjaran()->firstOrFail();
        $service->simpanSemester($tahunAjaran, ['is_aktif' => true], $semester);

        return redirect()
            ->route('role.dashboard')
            ->with('success', "Semester {$semester->nama_semester} berhasil diaktifkan.");
    }

    public function salinSemester(Request $request, SalinSemesterService $service)
    {
        $data = $request->validate([
            'semester_asal' => ['required', 'integer', 'exists:semester,id_semester'],
        ]);
        $hasil = $service->salin((int) $data['semester_asal']);

        if ($hasil['status'] === 'tujuan_sudah_terisi') {
            return redirect()
                ->route('akademik.semester.salin', ['semester_asal' => $data['semester_asal']])
                ->withErrors(['semester_tujuan' => 'Semester tujuan sudah memiliki penugasan atau jadwal. Tidak ada data yang diubah.']);
        }

        $jumlah = $hasil['jumlah'];

        return redirect()
            ->route('akademik.semester.salin', ['semester_asal' => $data['semester_asal']])
            ->with('success', "Data disalin: {$jumlah['mengajar']} penugasan mengajar, {$jumlah['wali']} penugasan wali, dan {$jumlah['jadwal']} jadwal.");
    }

    public function jadwalSimpan(SaveScheduleRequest $request)
    {
        $data = $request->validated();
        $slotDefinisi = PageController::daftarSlotJadwal();
        $baris = [];

        foreach ($request->input('matriks', []) as $hari => $slots) {
            if (! is_array($slots) || ! in_array((int) $hari, PageController::daftarNomorHariJadwal(), true)) {
                continue;
            }

            foreach ($slots as $jamKe => $cell) {
                if (! is_array($cell) || ! filled($cell['id_mata_pelajaran'] ?? null)) {
                    continue;
                }

                $jamKe = (int) $jamKe;
                if (! isset($slotDefinisi[$jamKe])) {
                    continue;
                }

                $baris[] = [
                    'id_jadwal' => filled($cell['id_jadwal'] ?? null) ? (int) $cell['id_jadwal'] : null,
                    'hari' => (int) $hari,
                    'jam_ke' => $jamKe,
                    'id_mata_pelajaran' => (int) $cell['id_mata_pelajaran'],
                    'id_penugasan_mengajar' => filled($cell['id_penugasan_mengajar'] ?? null)
                        ? (int) $cell['id_penugasan_mengajar']
                        : null,
                    'id_ruang' => filled($cell['id_ruang'] ?? null) ? (int) $cell['id_ruang'] : null,
                    'jam_mulai' => $slotDefinisi[$jamKe]['mulai'],
                    'jam_selesai' => $slotDefinisi[$jamKe]['selesai'],
                ];
            }
        }

        $idKelas = (int) $data['id_kelas'];
        $idSemester = (int) $data['id_semester'];
        $tersimpan = DB::table('jadwal_pelajaran')
            ->where('id_kelas', $idKelas)
            ->where('id_semester', $idSemester)
            ->pluck('id_jadwal')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $validator = Validator::make(['jadwal' => $baris], [
            'jadwal' => ['array'],
            'jadwal.*.id_jadwal' => ['nullable', 'integer'],
            'jadwal.*.hari' => ['required', 'integer', Rule::in(PageController::daftarNomorHariJadwal())],
            'jadwal.*.jam_ke' => ['required', 'integer', Rule::in(array_keys($slotDefinisi))],
            'jadwal.*.id_mata_pelajaran' => ['required', 'integer', 'exists:mata_pelajaran,id_mata_pelajaran'],
            'jadwal.*.id_penugasan_mengajar' => ['nullable', 'integer', 'exists:penugasan_mengajar,id_penugasan_mengajar'],
            'jadwal.*.id_ruang' => ['nullable', 'integer', 'exists:ruang,id_ruang'],
        ], [
            'jadwal.*.id_mata_pelajaran.required' => 'Mata pelajaran wajib dipilih pada setiap slot.',
            'jadwal.*.id_mata_pelajaran.exists' => 'Mata pelajaran yang dipilih tidak ditemukan.',
            'jadwal.*.id_penugasan_mengajar.exists' => 'Penugasan mengajar yang dipilih tidak ditemukan.',
            'jadwal.*.id_ruang.exists' => 'Ruang yang dipilih tidak ditemukan.',
        ]);

        $validator->after(function ($validator) use ($baris, $idKelas, $idSemester, $tersimpan): void {
            $slotTerpakai = [];
            $guruTerpakai = [];
            $ruangTerpakai = [];
            $idJadwalTerpakai = [];

            foreach ($baris as $index => $row) {
                $slotKey = $row['hari'].':'.$row['jam_ke'];

                if (isset($slotTerpakai[$slotKey])) {
                    $validator->errors()->add("jadwal.{$index}.jam_ke", 'Satu slot kelas hanya boleh berisi satu kegiatan atau mata pelajaran.');
                }
                $slotTerpakai[$slotKey] = true;

                if ($row['id_jadwal'] !== null) {
                    if (! in_array($row['id_jadwal'], $tersimpan, true) || isset($idJadwalTerpakai[$row['id_jadwal']])) {
                        $validator->errors()->add("jadwal.{$index}.id_jadwal", 'Jadwal yang diedit bukan milik kelas dan semester ini.');
                    }
                    $idJadwalTerpakai[$row['id_jadwal']] = true;
                }

                $mapel = DB::table('mata_pelajaran')
                    ->where('id_mata_pelajaran', $row['id_mata_pelajaran'])
                    ->first(['jenis']);

                if ($mapel === null) {
                    continue;
                }

                $assignment = null;
                if ($mapel->jenis === 'kegiatan') {
                    if ($row['id_penugasan_mengajar'] !== null) {
                        $validator->errors()->add("jadwal.{$index}.id_penugasan_mengajar", 'Kegiatan non-akademik tidak menggunakan guru.');
                    }
                } else {
                    if ($row['id_penugasan_mengajar'] === null) {
                        $validator->errors()->add("jadwal.{$index}.id_penugasan_mengajar", 'Mapel akademik wajib memiliki penugasan guru.');

                        continue;
                    }

                    $assignment = DB::table('penugasan_mengajar')
                        ->where('id_penugasan_mengajar', $row['id_penugasan_mengajar'])
                        ->where('id_kelas', $idKelas)
                        ->where('id_semester', $idSemester)
                        ->where('id_mata_pelajaran', $row['id_mata_pelajaran'])
                        ->first(['id_guru']);

                    if ($assignment === null) {
                        $validator->errors()->add("jadwal.{$index}.id_penugasan_mengajar", 'Penugasan harus cocok dengan kelas, semester, dan mata pelajaran.');

                        continue;
                    }

                    $teacherKey = $row['hari'].':'.$row['jam_ke'].':'.$assignment->id_guru;
                    if (isset($guruTerpakai[$teacherKey])) {
                        $validator->errors()->add("jadwal.{$index}.id_penugasan_mengajar", 'Guru yang sama tidak dapat mengajar dua kelas pada slot yang sama.');
                    }
                    $guruTerpakai[$teacherKey] = true;

                    $teacherConflict = DB::table('jadwal_pelajaran as j')
                        ->join('penugasan_mengajar as pm', 'pm.id_penugasan_mengajar', '=', 'j.id_penugasan_mengajar')
                        ->where('j.id_semester', $idSemester)
                        ->where('j.hari', $row['hari'])
                        ->where('j.jam_ke', $row['jam_ke'])
                        ->where('pm.id_guru', $assignment->id_guru)
                        ->when($tersimpan !== [], fn ($query) => $query->whereNotIn('j.id_jadwal', $tersimpan))
                        ->exists();

                    if ($teacherConflict) {
                        $validator->errors()->add("jadwal.{$index}.id_penugasan_mengajar", 'Guru ini sudah dijadwalkan pada slot tersebut.');
                    }
                }

                if ($row['id_ruang'] !== null) {
                    $roomKey = $row['hari'].':'.$row['jam_ke'].':'.$row['id_ruang'];
                    if (isset($ruangTerpakai[$roomKey])) {
                        $validator->errors()->add("jadwal.{$index}.id_ruang", 'Ruang yang sama tidak dapat dipakai dua kelas pada slot yang sama.');
                    }
                    $ruangTerpakai[$roomKey] = true;

                    $roomConflict = DB::table('jadwal_pelajaran')
                        ->where('id_semester', $idSemester)
                        ->where('hari', $row['hari'])
                        ->where('jam_ke', $row['jam_ke'])
                        ->where('id_ruang', $row['id_ruang'])
                        ->when($tersimpan !== [], fn ($query) => $query->whereNotIn('id_jadwal', $tersimpan))
                        ->exists();

                    if ($roomConflict) {
                        $validator->errors()->add("jadwal.{$index}.id_ruang", 'Ruang ini sudah dipakai pada slot tersebut.');
                    }
                }
            }
        });

        if ($validator->fails()) {
            return back()->withInput()->withErrors($validator);
        }

        $dihapus = array_diff($tersimpan, array_filter(array_column($baris, 'id_jadwal')));
        if ($dihapus !== [] && DB::table('sesi_absensi')->whereIn('id_jadwal', $dihapus)->exists()) {
            return $this->gagal('Jadwal yang sudah memiliki sesi absensi tidak dapat dihapus.');
        }

        DB::transaction(function () use ($baris, $data, $dihapus): void {
            if ($dihapus !== []) {
                DB::table('jadwal_pelajaran')->whereIn('id_jadwal', $dihapus)->delete();
            }

            foreach ($baris as $row) {
                $mapel = DB::table('mata_pelajaran')
                    ->where('id_mata_pelajaran', $row['id_mata_pelajaran'])
                    ->first(['jenis']);
                $assignment = $row['id_penugasan_mengajar'] === null
                    ? null
                    : DB::table('penugasan_mengajar')
                        ->where('id_penugasan_mengajar', $row['id_penugasan_mengajar'])
                        ->value('id_guru');
                $namaRuang = $row['id_ruang'] === null
                    ? null
                    : DB::table('ruang')->where('id_ruang', $row['id_ruang'])->value('nama');

                $payload = [
                    'id_kelas' => $data['id_kelas'],
                    'id_semester' => $data['id_semester'],
                    'id_mata_pelajaran' => $row['id_mata_pelajaran'],
                    'id_penugasan_mengajar' => $row['id_penugasan_mengajar'],
                    'id_guru' => $mapel->jenis === 'kegiatan' ? null : $assignment,
                    'id_ruang' => $row['id_ruang'],
                    'ruang' => $namaRuang,
                    'hari' => $row['hari'],
                    'jam_ke' => $row['jam_ke'],
                    'jam_mulai' => $row['jam_mulai'],
                    'jam_selesai' => $row['jam_selesai'],
                ];

                if ($row['id_jadwal'] !== null) {
                    DB::table('jadwal_pelajaran')->where('id_jadwal', $row['id_jadwal'])->update($payload);
                } else {
                    unset($payload['id_jadwal']);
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
