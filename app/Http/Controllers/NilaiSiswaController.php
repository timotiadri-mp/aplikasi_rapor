<?php

namespace App\Http\Controllers;

use App\Services\NotifikasiService;
use App\Exports\NilaiSiswaExport;
use App\Imports\NilaiSiswaImport;
use App\Models\AnggotaKelas;
use App\Models\KonfigurasiNilai;
use App\Models\NilaiSiswa;
use App\Models\NilaiSumatifTp;
use App\Models\Pembelajaran;
use App\Models\Pengaturan;
use App\Models\TujuanPembelajaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class NilaiSiswaController extends Controller
{
    public function index(Request $request)
    {
        $pengaturanAktif = Pengaturan::where('is_active', true)->first();

        if (!$pengaturanAktif) {
            return view('admin.nilai_siswa.index', [
                'pengaturanAktif'    => null,
                'daftarPembelajaran' => collect(),
                'pembelajaran'       => null,
                'konfigurasi'        => null,
                'daftarTp'           => collect(),
                'daftarSiswa'        => collect(),
                'nilaiExisting'      => collect(),
                'isValidated'        => false,
                'validatedInfo'      => null,
                'timPengajar'        => collect(),
            ]);
        }

        $user  = Auth::user();
        $query = Pembelajaran::with(['guru', 'mataPelajaran', 'kelas.jurusan'])
            ->where('pengaturan_id', $pengaturanAktif->pengaturan_id);

        if ($user && $user->isGuru()) {
            $query->where('guru_id', $user->guru_id ?? 0);
        }

        $daftarPembelajaran = $query->get()
            ->sortBy(fn($item) => ($item->guru->nama_lengkap ?? '') . '-' . ($item->kelas->angkatan ?? '') . '-' . ($item->kelas->nama_kelas ?? '') . '-' . ($item->mataPelajaran->nama_mapel ?? ''))
            ->values();

        $pembelajaranId = $request->get('pembelajaran_id');
        $pembelajaran   = null;
        $konfigurasi    = null;
        $daftarTp       = collect();
        $daftarSiswa    = collect();
        $nilaiExisting  = collect();
        $isValidated    = false;
        $validatedInfo  = null;
        $timPengajar    = collect();

        if ($pembelajaranId) {
            $pembelajaran = Pembelajaran::with(['guru', 'mataPelajaran', 'kelas.jurusan'])
                ->where('pengaturan_id', $pengaturanAktif->pengaturan_id)
                ->find($pembelajaranId);

            if ($pembelajaran) {
                $this->authorizePembelajaran($pembelajaran);

                $konfigurasi = $this->getOrCreateKonfigurasi(
                    $pengaturanAktif->pengaturan_id,
                    $pembelajaran->guru_id,
                    $pembelajaran->mata_pelajaran_id
                );

                $daftarTp = TujuanPembelajaran::where('pengaturan_id', $pengaturanAktif->pengaturan_id)
                    ->where('guru_id', $pembelajaran->guru_id)
                    ->where('mata_pelajaran_id', $pembelajaran->mata_pelajaran_id)
                    ->where('angkatan', $pembelajaran->kelas->angkatan)
                    ->orderBy('urutan', 'asc')
                    ->get();

                $nilaiExisting = NilaiSiswa::with(['detailTps', 'validator'])
                    ->where('pembelajaran_id', $pembelajaran->id)
                    ->get()
                    ->keyBy('siswa_id');

                $validatedInfo = $nilaiExisting->first(fn($n) => (bool) $n->is_validated);
                $isValidated   = $validatedInfo !== null;

                // Ambil daftar seluruh tim pengajar pada kelas & mata pelajaran ini
                $timPengajar = Pembelajaran::with('guru')
                    ->where('pengaturan_id', $pengaturanAktif->pengaturan_id)
                    ->where('kelas_id', $pembelajaran->kelas_id)
                    ->where('mata_pelajaran_id', $pembelajaran->mata_pelajaran_id)
                    ->orderBy('id', 'asc')
                    ->get()
                    ->map(function ($pb) {
                        $sudahVal = NilaiSiswa::where('pembelajaran_id', $pb->id)
                            ->where('is_validated', true)
                            ->exists();

                        return (object) [
                            'pembelajaran_id' => $pb->id,
                            'guru_nama'       => $pb->guru->nama_lengkap ?? '-',
                            'is_validated'    => $sudahVal,
                        ];
                    });

                $agamaMapel = $pembelajaran->mataPelajaran->agama;

                $daftarSiswa = AnggotaKelas::with('siswa')
                    ->where('kelas_id', $pembelajaran->kelas_id)
                    ->where('pengaturan_id', $pengaturanAktif->pengaturan_id)
                    ->get()
                    ->filter(function ($ak) use ($agamaMapel) {
                        if ($ak->siswa === null || $this->isSiswaKeluar($ak)) {
                            return false;
                        }
                        return $this->cocokAgama($ak->siswa->agama, $agamaMapel);
                    })
                    ->sortBy(fn($ak) => $ak->siswa->nama_lengkap)
                    ->values();
                // ->where('kelas_id', $pembelajaran->kelas_id)
                // ->where('pengaturan_id', $pengaturanAktif->pengaturan_id)
                // ->get()
                // ->filter(function ($ak) use ($agamaMapel) {
                //     if ($ak->siswa === null) {
                //         return false;
                //     }
                //     if (!empty($agamaMapel)) {
                //         return strcasecmp(trim((string) $ak->siswa->agama), trim((string) $agamaMapel)) === 0;
                //     }
                //     return true;
                // })
                // ->sortBy(fn($ak) => $ak->siswa->nama_lengkap)
                // ->values();
            }
        }

        return view('admin.nilai_siswa.index', compact(
            'pengaturanAktif',
            'daftarPembelajaran',
            'pembelajaran',
            'konfigurasi',
            'daftarTp',
            'daftarSiswa',
            'nilaiExisting',
            'isValidated',
            'validatedInfo',
            'timPengajar'
        ));
    }

    public function store(Request $request)
    {
        $pengaturanAktif = Pengaturan::where('is_active', true)->firstOrFail();

        $request->validate([
            'pembelajaran_id' => ['required', 'exists:pembelajarans,id'],
            'nilai'           => ['nullable', 'array'],
        ]);

        $pembelajaran = Pembelajaran::with('kelas')
            ->where('pengaturan_id', $pengaturanAktif->pengaturan_id)
            ->findOrFail($request->pembelajaran_id);

        $this->authorizePembelajaran($pembelajaran);

        if ($this->isPembelajaranValidated($pembelajaran->id)) {
            $user = Auth::user();
            $pesanTerkunci = ($user && $user->isAdmin())
                ? 'Nilai mata pelajaran ini sudah divalidasi. Lakukan Pembatalan Validasi terlebih dahulu sebelum mengubah nilai.'
                : 'Nilai mata pelajaran ini sudah divalidasi dan dikunci. Hubungi Admin jika diperlukan pembatalan validasi.';

            return redirect($this->redirectUrl($pembelajaran->id))
                ->with('error', $pesanTerkunci);
        }

        DB::beginTransaction();
        try {
            $jumlahTersimpan = $this->simpanDataNilai(
                $pengaturanAktif,
                $pembelajaran,
                $request->input('nilai', [])
            );

            DB::commit();

            return redirect($this->redirectUrl($pembelajaran->id))
                ->with('success', "Nilai sementara untuk {$jumlahTersimpan} siswa berhasil disimpan! Klik tombol Validasi Nilai jika sudah yakin.");
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal menyimpan nilai siswa: ' . $e->getMessage());
        }
    }

    public function validasi(Request $request)
    {
        $pengaturanAktif = Pengaturan::where('is_active', true)->firstOrFail();

        $request->validate([
            'pembelajaran_id' => ['required', 'exists:pembelajarans,id'],
            'nilai'           => ['nullable', 'array'],
        ]);

        $pembelajaran = Pembelajaran::with('kelas')
            ->where('pengaturan_id', $pengaturanAktif->pengaturan_id)
            ->findOrFail($request->pembelajaran_id);

        $this->authorizePembelajaran($pembelajaran);

        if ($this->isPembelajaranValidated($pembelajaran->id)) {
            return redirect($this->redirectUrl($pembelajaran->id))
                ->with('error', 'Nilai mata pelajaran ini sudah divalidasi sebelumnya.');
        }

        DB::beginTransaction();
        try {
            if ($request->has('nilai')) {
                $this->simpanDataNilai(
                    $pengaturanAktif,
                    $pembelajaran,
                    $request->input('nilai', [])
                );
            }

            $adaNilaiAkhir = NilaiSiswa::where('pembelajaran_id', $pembelajaran->id)
                ->whereNotNull('nilai_akhir')
                ->exists();

            if (!$adaNilaiAkhir) {
                DB::rollBack();
                return redirect($this->redirectUrl($pembelajaran->id))
                    ->with('error', 'Belum ada nilai akhir siswa yang terisi untuk divalidasi.');
            }

            NilaiSiswa::where('pembelajaran_id', $pembelajaran->id)->update([
                'is_validated' => true,
                'validated_at' => now(),
                'validated_by' => Auth::id(),
            ]);

            NotifikasiService::kirimValidasiReguler($pengaturanAktif, $pembelajaran);

            DB::commit();
            return redirect($this->redirectUrl($pembelajaran->id))
                ->with('success', 'Nilai berhasil divalidasi sebagai Nilai Akhir!');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal memvalidasi nilai: ' . $e->getMessage());
        }
    }

    public function batalValidasi(Request $request)
    {
        $user = Auth::user();
        if (!$user || !$user->isAdmin()) {
            abort(403, 'Hanya Administrator yang dapat melakukan pembatalan validasi nilai.');
        }

        $request->validate([
            'pembelajaran_id' => ['required', 'exists:pembelajarans,id'],
        ]);

        NilaiSiswa::where('pembelajaran_id', $request->pembelajaran_id)->update([
            'is_validated' => false,
            'validated_at' => null,
            'validated_by' => null,
        ]);

        $pengaturanAktif = Pengaturan::where('is_active', true)->first();
        $pembelajaran    = Pembelajaran::find($request->pembelajaran_id);
        if ($pengaturanAktif && $pembelajaran) {
            NotifikasiService::kirimBatalValidasiReguler($pengaturanAktif, $pembelajaran);
        }

        return redirect($this->redirectUrl((int) $request->pembelajaran_id))
            ->with('success', 'Pembatalan validasi berhasil! Status nilai kembali menjadi Nilai Sementara dan dapat diubah kembali.');
    }

    public function updateBobot(Request $request, $id)
    {
        $konfigurasi = KonfigurasiNilai::with('intervals')->findOrFail($id);
        $this->authorizeKonfigurasi($konfigurasi);

        $validated = $request->validate([
            'pembelajaran_id' => ['required', 'exists:pembelajarans,id'],
            'bobot_sumatif'   => ['required', 'integer', 'min:0', 'max:100'],
            'bobot_sas'       => ['required', 'integer', 'min:0', 'max:100'],
        ]);

        $pembelajaran = Pembelajaran::findOrFail($validated['pembelajaran_id']);
        $this->authorizePembelajaran($pembelajaran);

        if ($this->isPembelajaranValidated($pembelajaran->id)) {
            return redirect()->back()
                ->with('error', 'Rasio persentase tidak dapat diubah karena nilai kelas ini sudah divalidasi.');
        }

        if (($validated['bobot_sumatif'] + $validated['bobot_sas']) !== 100) {
            return redirect()->back()
                ->with('error', 'Total persentase Rata-rata Sumatif dan SAS harus tepat 100%!');
        }

        DB::beginTransaction();
        try {
            $konfigurasi->update([
                'bobot_sumatif' => $validated['bobot_sumatif'],
                'bobot_sas'     => $validated['bobot_sas'],
            ]);

            $nilaiList = NilaiSiswa::where('pembelajaran_id', $validated['pembelajaran_id'])->get();
            foreach ($nilaiList as $ns) {
                if ($ns->rata_sumatif !== null || $ns->nilai_sas !== null) {
                    $akhir = round(
                        (($ns->rata_sumatif ?? 0) * ($validated['bobot_sumatif'] / 100)) +
                            (($ns->nilai_sas ?? 0) * ($validated['bobot_sas'] / 100)),
                        2
                    );
                    $intervalAkhir = $this->cariInterval($konfigurasi->intervals, $akhir);

                    $ns->update([
                        'nilai_akhir' => $akhir,
                        'predikat'    => $intervalAkhir?->predikat,
                    ]);
                }
            }

            DB::commit();
            return redirect($this->redirectUrl($validated['pembelajaran_id']))
                ->with('success', 'Rasio persentase berhasil diperbarui dan Nilai Akhir siswa telah dihitung ulang!');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal memperbarui rasio: ' . $e->getMessage());
        }
    }

    public function exportExcel(Request $request)
    {
        $request->validate(['pembelajaran_id' => ['required', 'exists:pembelajarans,id']]);

        $pengaturan   = Pengaturan::where('is_active', true)->firstOrFail();
        $pembelajaran = Pembelajaran::with(['kelas', 'mataPelajaran'])->findOrFail($request->pembelajaran_id);

        $this->authorizePembelajaran($pembelajaran);

        $daftarTp = TujuanPembelajaran::where('guru_id', $pembelajaran->guru_id)
            ->where('mata_pelajaran_id', $pembelajaran->mata_pelajaran_id)
            ->where('angkatan', $pembelajaran->kelas->angkatan ?? null)
            ->orderBy('kode_tp', 'asc')
            ->get();

        $agamaMapel = $pembelajaran->mataPelajaran->agama ?? null;
        $daftarSiswa = AnggotaKelas::with('siswa')
            ->where('kelas_id', $pembelajaran->kelas_id)
            ->where('pengaturan_id', $pengaturan->pengaturan_id)
            ->get()
            ->filter(function ($ak) use ($agamaMapel) {
                if ($ak->siswa === null || $this->isSiswaKeluar($ak)) {
                    return false;
                }
                return $this->cocokAgama($ak->siswa->agama, $agamaMapel);
            })
            ->sortBy(fn($ak) => $ak->siswa->nama_lengkap)
            ->values();

        // $daftarSiswa = AnggotaKelas::with('siswa')
        //     ->where('kelas_id', $pembelajaran->kelas_id)
        //     ->where('pengaturan_id', $pengaturan->pengaturan_id)
        //     ->get()
        //     ->filter(function ($ak) use ($agamaMapel) {
        //         if (!$ak->siswa) return false;
        //         if (!empty($agamaMapel)) {
        //             return strcasecmp(trim((string) $ak->siswa->agama), trim((string) $agamaMapel)) === 0;
        //         }
        //         return true;
        //     })
        //     ->sortBy(fn($ak) => $ak->siswa->nama_lengkap)
        //     ->values();

        $nilaiMap = NilaiSiswa::with('detailTps')
            ->where('pengaturan_id', $pengaturan->pengaturan_id)
            ->where('pembelajaran_id', $pembelajaran->id)
            ->get()
            ->keyBy('siswa_id');

        $namaFile = 'Nilai_' . Str::slug($pembelajaran->mataPelajaran->kode_mapel ?? 'mapel')
            . '_' . Str::slug($pembelajaran->kelas->nama_kelas ?? 'kelas') . '.xlsx';

        return Excel::download(
            new NilaiSiswaExport($pembelajaran, $pengaturan, $daftarTp, $daftarSiswa, $nilaiMap),
            $namaFile
        );
    }

    public function importExcel(Request $request)
    {
        $request->validate([
            'pembelajaran_id' => ['required', 'exists:pembelajarans,id'],
            'file_excel'      => ['required', 'file', 'mimes:xlsx,xls', 'max:5120'],
        ]);

        $pengaturan   = Pengaturan::where('is_active', true)->firstOrFail();
        $pembelajaran = Pembelajaran::with('kelas')->findOrFail($request->pembelajaran_id);

        $this->authorizePembelajaran($pembelajaran);

        if ($this->isPembelajaranValidated($pembelajaran->id)) {
            return back()->with('error', 'Nilai mata pelajaran ini sudah divalidasi dan dikunci. Lakukan Pembatalan Validasi terlebih dahulu sebelum mengimpor ulang.');
        }

        $import = new NilaiSiswaImport($pembelajaran, $pengaturan);
        Excel::import($import, $request->file('file_excel'));

        return back()->with('success', "Berhasil mengimpor Lingkup Materi/TP dan nilai untuk {$import->jumlahSiswaTersimpan} siswa.");
    }

    private function simpanDataNilai(
        Pengaturan $pengaturanAktif,
        Pembelajaran $pembelajaran,
        array $inputNilai
    ): int {
        $konfigurasi = $this->getOrCreateKonfigurasi(
            $pengaturanAktif->pengaturan_id,
            $pembelajaran->guru_id,
            $pembelajaran->mata_pelajaran_id
        );

        $intervals = $konfigurasi->intervals;

        $tpMap = TujuanPembelajaran::where('pengaturan_id', $pengaturanAktif->pengaturan_id)
            ->where('guru_id', $pembelajaran->guru_id)
            ->where('mata_pelajaran_id', $pembelajaran->mata_pelajaran_id)
            ->where('angkatan', $pembelajaran->kelas->angkatan)
            ->orderBy('urutan', 'asc')
            ->get()
            ->keyBy('id');

        $jumlahTersimpan = 0;

        foreach ($inputNilai as $siswaId => $dataSiswa) {
            $tpScores = [];
            foreach (($dataSiswa['tp'] ?? []) as $tpId => $val) {
                if ($val !== null && $val !== '') {
                    $tpScores[$tpId] = max(0, min(100, (float) $val));
                }
            }

            $nilaiSas = (isset($dataSiswa['sas']) && $dataSiswa['sas'] !== '')
                ? max(0, min(100, (float) $dataSiswa['sas']))
                : null;

            $rataSumatif = count($tpScores) > 0
                ? round(array_sum($tpScores) / count($tpScores), 2)
                : null;

            $nilaiAkhir = null;
            if ($rataSumatif !== null || $nilaiSas !== null) {
                $komponenSumatif = ($rataSumatif ?? 0) * ($konfigurasi->bobot_sumatif / 100);
                $komponenSas     = ($nilaiSas ?? 0) * ($konfigurasi->bobot_sas / 100);
                $nilaiAkhir      = round($komponenSumatif + $komponenSas, 2);
            }

            $predikat = null;
            if ($nilaiAkhir !== null) {
                $intervalAkhir = $this->cariInterval($intervals, $nilaiAkhir);
                $predikat      = $intervalAkhir?->predikat;
            }

            $deskripsiTertinggi = null;
            $deskripsiTerendah  = null;

            if (count($tpScores) > 0) {
                $maxScore = max($tpScores);
                $minScore = min($tpScores);

                $tpMaxIds = array_keys($tpScores, $maxScore, true);
                $tpMinIds = array_keys($tpScores, $minScore, true);

                $teksTpMax = collect($tpMaxIds)
                    ->map(fn($id) => $tpMap->get($id)?->deskripsi_tp)
                    ->filter()
                    ->implode(', ');

                $teksTpMin = collect($tpMinIds)
                    ->map(fn($id) => $tpMap->get($id)?->deskripsi_tp)
                    ->filter()
                    ->implode(', ');

                $intMax = $this->cariInterval($intervals, $maxScore);
                $intMin = $this->cariInterval($intervals, $minScore);

                if ($teksTpMax !== '') {
                    $awalanMax          = $intMax ? $intMax->deskripsi . ' ' : '';
                    $deskripsiTertinggi = trim($awalanMax . $teksTpMax);
                }

                if ($teksTpMin !== '') {
                    $awalanMin         = $intMin ? $intMin->deskripsi . ' ' : '';
                    $deskripsiTerendah = trim($awalanMin . $teksTpMin);
                }
            }

            $nilaiSiswa = NilaiSiswa::updateOrCreate(
                [
                    'pengaturan_id'   => $pengaturanAktif->pengaturan_id,
                    'pembelajaran_id' => $pembelajaran->id,
                    'siswa_id'        => $siswaId,
                ],
                [
                    'rata_sumatif'        => $rataSumatif,
                    'nilai_sas'           => $nilaiSas,
                    'nilai_akhir'         => $nilaiAkhir,
                    'predikat'            => $predikat,
                    'deskripsi_tertinggi' => $deskripsiTertinggi,
                    'deskripsi_terendah'  => $deskripsiTerendah,
                ]
            );

            foreach ($tpMap->keys() as $tpId) {
                if (array_key_exists($tpId, $tpScores)) {
                    NilaiSumatifTp::updateOrCreate(
                        [
                            'nilai_siswa_id'         => $nilaiSiswa->id,
                            'tujuan_pembelajaran_id' => $tpId,
                        ],
                        [
                            'nilai' => $tpScores[$tpId],
                        ]
                    );
                } else {
                    NilaiSumatifTp::where('nilai_siswa_id', $nilaiSiswa->id)
                        ->where('tujuan_pembelajaran_id', $tpId)
                        ->delete();
                }
            }

            $jumlahTersimpan++;
        }

        return $jumlahTersimpan;
    }

    private function isPembelajaranValidated(int $pembelajaranId): bool
    {
        return NilaiSiswa::where('pembelajaran_id', $pembelajaranId)
            ->where('is_validated', true)
            ->exists();
    }

    private function authorizePembelajaran(Pembelajaran $pembelajaran): void
    {
        $user = Auth::user();
        if ($user && $user->isGuru() && (int) $pembelajaran->guru_id !== (int) $user->guru_id) {
            abort(403, 'Anda tidak memiliki hak akses ke mata pelajaran/kelas ini.');
        }
    }

    private function authorizeKonfigurasi(KonfigurasiNilai $konfigurasi): void
    {
        $user = Auth::user();
        if ($user && $user->isGuru() && (int) $konfigurasi->guru_id !== (int) $user->guru_id) {
            abort(403, 'Anda tidak memiliki hak akses ke konfigurasi nilai ini.');
        }
    }

    private function redirectUrl(int $pembelajaranId): string
    {
        $user = Auth::user();
        return ($user && $user->isGuru())
            ? route('guru.nilai.index', ['pembelajaran_id' => $pembelajaranId])
            : route('nilai-siswa.index', ['pembelajaran_id' => $pembelajaranId]);
    }

    private function getOrCreateKonfigurasi(int $pengaturanId, int $guruId, int $mapelId): KonfigurasiNilai
    {
        $konfigurasi = KonfigurasiNilai::firstOrCreate(
            [
                'pengaturan_id'     => $pengaturanId,
                'guru_id'           => $guruId,
                'mata_pelajaran_id' => $mapelId,
            ],
            [
                'bobot_sumatif' => 60,
                'bobot_sas'     => 40,
            ]
        );

        if ($konfigurasi->intervals()->count() === 0) {
            $konfigurasi->intervals()->createMany([
                ['predikat' => 'D', 'nilai_min' => 0,  'nilai_max' => 70,  'deskripsi' => 'Mencapai kompetensi Berkembang dalam'],
                ['predikat' => 'C', 'nilai_min' => 71, 'nilai_max' => 80,  'deskripsi' => 'Mencapai kompetensi Layak dalam'],
                ['predikat' => 'B', 'nilai_min' => 81, 'nilai_max' => 90,  'deskripsi' => 'Mencapai kompetensi Cakap dalam'],
                ['predikat' => 'A', 'nilai_min' => 91, 'nilai_max' => 100, 'deskripsi' => 'Mencapai kompetensi Mahir dalam'],
            ]);
        }

        return $konfigurasi->load('intervals');
    }

    private function cariInterval($intervals, float $nilai)
    {
        $bulat = (int) round($nilai);
        return $intervals->first(fn($i) => $bulat >= $i->nilai_min && $bulat <= $i->nilai_max);
    }

    private function cocokAgama(?string $agamaSiswa, ?string $agamaMapel): bool
    {
        $mapel = trim((string) $agamaMapel);
        if ($mapel === '') {
            return true;
        }

        $siswa = trim((string) $agamaSiswa);
        if ($siswa === '') {
            return false;
        }

        $kelompokKristen = ['kristen', 'protestan'];
        if (in_array(strtolower($mapel), $kelompokKristen, true) && in_array(strtolower($siswa), $kelompokKristen, true)) {
            return true;
        }

        return strcasecmp($siswa, $mapel) === 0;
    }
    private function isSiswaKeluar($ak): bool
    {
        $statusRombel = strtolower(trim((string) ($ak->status_akhir ?? '')));
        $statusSiswa  = strtolower(trim((string) ($ak->siswa->status_siswa ?? '')));

        return $statusRombel === 'keluar' || $statusSiswa === 'keluar';
    }
}
