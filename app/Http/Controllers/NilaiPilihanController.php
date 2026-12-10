<?php

namespace App\Http\Controllers;

use App\Services\NotifikasiService;

// use App\Exports\NotifikasiService;
use App\Exports\NilaiPilihanExport;
use App\Imports\NilaiPilihanImport;
use App\Models\AnggotaKelasPilihan;
use App\Models\KelasPilihan;
use App\Models\KonfigurasiNilai;
use App\Models\NilaiPilihan;
use App\Models\NilaiPilihanTp;
use App\Models\Pengaturan;
use App\Models\TujuanPembelajaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class NilaiPilihanController extends Controller
{
    public function index(Request $request)
    {
        $pengaturanAktif = Pengaturan::where('is_active', true)->first();

        if (!$pengaturanAktif) {
            return view('admin.nilai_pilihan.index', [
                'pengaturanAktif'    => null,
                'daftarKelasPilihan' => collect(),
                'kelasPilihan'       => null,
                'konfigurasi'        => null,
                'daftarTp'           => collect(),
                'daftarSiswa'        => collect(),
                'nilaiExisting'      => collect(),
                'isValidated'        => false,
                'validatedInfo'      => null,
            ]);
        }

        $user  = Auth::user();
        $query = KelasPilihan::with(['mataPelajaran', 'guru'])
            ->where('pengaturan_id', $pengaturanAktif->pengaturan_id);

        if ($user && $user->isGuru()) {
            $query->where('guru_id', $user->guru_id ?? 0);
        }

        $daftarKelasPilihan = $query
            ->orderBy('angkatan', 'asc')
            ->orderBy('nama_kelas_pilihan', 'asc')
            ->get();

        $kelasPilihanId = $request->get('kelas_pilihan_id');
        $kelasPilihan   = null;
        $konfigurasi    = null;
        $daftarTp       = collect();
        $daftarSiswa    = collect();
        $nilaiExisting  = collect();
        $isValidated    = false;
        $validatedInfo  = null;

        if ($kelasPilihanId) {
            $kelasPilihan = KelasPilihan::with(['mataPelajaran', 'guru'])
                ->where('pengaturan_id', $pengaturanAktif->pengaturan_id)
                ->find($kelasPilihanId);

            if ($kelasPilihan) {
                $this->authorizeKelasPilihan($kelasPilihan);

                $konfigurasi = $this->getOrCreateKonfigurasi(
                    $pengaturanAktif->pengaturan_id,
                    $kelasPilihan->guru_id,
                    $kelasPilihan->mata_pelajaran_id
                );

                $daftarTp = TujuanPembelajaran::where('pengaturan_id', $pengaturanAktif->pengaturan_id)
                    ->where('guru_id', $kelasPilihan->guru_id)
                    ->where('mata_pelajaran_id', $kelasPilihan->mata_pelajaran_id)
                    ->where('angkatan', $kelasPilihan->angkatan)
                    ->orderBy('urutan', 'asc')
                    ->get();

                $daftarSiswa = AnggotaKelasPilihan::with(['siswa', 'kelasAsal'])
                    ->where('kelas_pilihan_id', $kelasPilihan->id)
                    ->get()
                    ->filter(fn($a) => $a->siswa !== null)
                    ->sortBy(fn($a) => ($a->kelasAsal->nama_kelas ?? '') . '-' . $a->siswa->nama_lengkap)
                    ->values();

                $nilaiExisting = NilaiPilihan::with(['detailTps', 'validator'])
                    ->where('kelas_pilihan_id', $kelasPilihan->id)
                    ->get()
                    ->keyBy('siswa_id');

                $validatedInfo = $nilaiExisting->first(fn($n) => (bool) $n->is_validated);
                $isValidated   = $validatedInfo !== null;
            }
        }

        return view('admin.nilai_pilihan.index', compact(
            'pengaturanAktif',
            'daftarKelasPilihan',
            'kelasPilihan',
            'konfigurasi',
            'daftarTp',
            'daftarSiswa',
            'nilaiExisting',
            'isValidated',
            'validatedInfo'
        ));
    }

    public function store(Request $request)
    {
        $pengaturanAktif = Pengaturan::where('is_active', true)->firstOrFail();

        $request->validate([
            'kelas_pilihan_id' => ['required', 'exists:kelas_pilihans,id'],
            'nilai'            => ['nullable', 'array'],
        ]);

        $kelasPilihan = KelasPilihan::where('pengaturan_id', $pengaturanAktif->pengaturan_id)
            ->findOrFail($request->kelas_pilihan_id);

        $this->authorizeKelasPilihan($kelasPilihan);

        if ($this->isKelasPilihanValidated($kelasPilihan->id)) {
            $user = Auth::user();
            $pesanTerkunci = ($user && $user->isAdmin())
                ? 'Nilai mata pelajaran pilihan ini sudah divalidasi. Lakukan Pembatalan Validasi terlebih dahulu sebelum mengubah nilai.'
                : 'Nilai mata pelajaran pilihan ini sudah divalidasi dan dikunci. Hubungi Admin jika diperlukan pembatalan validasi.';

            return redirect($this->redirectUrl($kelasPilihan->id))
                ->with('error', $pesanTerkunci);
        }

        DB::beginTransaction();
        try {
            $jumlahTersimpan = $this->simpanDataNilai(
                $pengaturanAktif,
                $kelasPilihan,
                $request->input('nilai', [])
            );

            DB::commit();
            return redirect($this->redirectUrl($kelasPilihan->id))
                ->with('success', "Nilai sementara Mapel Pilihan untuk {$jumlahTersimpan} siswa berhasil disimpan! Klik tombol Validasi Nilai jika sudah yakin.");
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal menyimpan nilai: ' . $e->getMessage());
        }
    }

    public function validasi(Request $request)
    {
        $pengaturanAktif = Pengaturan::where('is_active', true)->firstOrFail();

        $request->validate([
            'kelas_pilihan_id' => ['required', 'exists:kelas_pilihans,id'],
            'nilai'            => ['nullable', 'array'],
        ]);

        $kelasPilihan = KelasPilihan::where('pengaturan_id', $pengaturanAktif->pengaturan_id)
            ->findOrFail($request->kelas_pilihan_id);

        $this->authorizeKelasPilihan($kelasPilihan);

        if ($this->isKelasPilihanValidated($kelasPilihan->id)) {
            return redirect($this->redirectUrl($kelasPilihan->id))
                ->with('error', 'Nilai mata pelajaran pilihan ini sudah divalidasi sebelumnya.');
        }

        DB::beginTransaction();
        try {
            if ($request->has('nilai')) {
                $this->simpanDataNilai(
                    $pengaturanAktif,
                    $kelasPilihan,
                    $request->input('nilai', [])
                );
            }

            $adaNilaiAkhir = NilaiPilihan::where('kelas_pilihan_id', $kelasPilihan->id)
                ->whereNotNull('nilai_akhir')
                ->exists();

            if (!$adaNilaiAkhir) {
                DB::rollBack();
                return redirect($this->redirectUrl($kelasPilihan->id))
                    ->with('error', 'Belum ada nilai akhir siswa yang terisi untuk divalidasi.');
            }

            NilaiPilihan::where('kelas_pilihan_id', $kelasPilihan->id)->update([
                'is_validated' => true,
                'validated_at' => now(),
                'validated_by' => Auth::id(),
            ]);
            try {
                if (class_exists(\App\Services\NotifikasiService::class)) {
                    NotifikasiService::kirimValidasiPilihan($pengaturanAktif, $kelasPilihan);
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Gagal membuat notifikasi validasi mapel pilihan: ' . $e->getMessage());
            }
            DB::commit();
            return redirect($this->redirectUrl($kelasPilihan->id))
                ->with('success', 'Nilai Mapel Pilihan berhasil divalidasi dan terkirim ke Wali Kelas sebagai Nilai Akhir!');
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
            'kelas_pilihan_id' => ['required', 'exists:kelas_pilihans,id'],
        ]);

        NilaiPilihan::where('kelas_pilihan_id', $request->kelas_pilihan_id)->update([
            'is_validated' => false,
            'validated_at' => null,
            'validated_by' => null,
        ]);

        $pengaturanAktif = Pengaturan::where('is_active', true)->first();
        $kelasPilihan    = KelasPilihan::find($request->kelas_pilihan_id);
        if ($pengaturanAktif && $kelasPilihan) {
            NotifikasiService::kirimBatalValidasiPilihan($pengaturanAktif, $kelasPilihan);
        }
        return redirect($this->redirectUrl((int) $request->kelas_pilihan_id))
            ->with('success', 'Pembatalan validasi berhasil! Status nilai kembali menjadi Nilai Sementara dan dapat diubah kembali.');
    }

    public function updateBobot(Request $request, $id)
    {
        $konfigurasi = KonfigurasiNilai::with('intervals')->findOrFail($id);
        $this->authorizeKonfigurasi($konfigurasi);

        $validated = $request->validate([
            'kelas_pilihan_id' => ['required', 'exists:kelas_pilihans,id'],
            'bobot_sumatif'    => ['required', 'integer', 'min:0', 'max:100'],
            'bobot_sas'        => ['required', 'integer', 'min:0', 'max:100'],
        ]);

        $kelasPilihan = KelasPilihan::findOrFail($validated['kelas_pilihan_id']);
        $this->authorizeKelasPilihan($kelasPilihan);

        if ($this->isKelasPilihanValidated($kelasPilihan->id)) {
            return redirect()->back()
                ->with('error', 'Rasio persentase tidak dapat diubah karena nilai kelas pilihan ini sudah divalidasi.');
        }

        if (($validated['bobot_sumatif'] + $validated['bobot_sas']) !== 100) {
            return redirect()->back()->with('error', 'Total persentase harus tepat 100%!');
        }

        DB::beginTransaction();
        try {
            $konfigurasi->update([
                'bobot_sumatif' => $validated['bobot_sumatif'],
                'bobot_sas'     => $validated['bobot_sas'],
            ]);

            $nilaiList = NilaiPilihan::where('kelas_pilihan_id', $validated['kelas_pilihan_id'])->get();
            foreach ($nilaiList as $np) {
                if ($np->rata_sumatif !== null || $np->nilai_sas !== null) {
                    $akhir = round(
                        (($np->rata_sumatif ?? 0) * ($validated['bobot_sumatif'] / 100)) +
                            (($np->nilai_sas ?? 0) * ($validated['bobot_sas'] / 100)),
                        2
                    );
                    $np->update([
                        'nilai_akhir' => $akhir,
                        'predikat'    => $this->cariInterval($konfigurasi->intervals, $akhir)?->predikat,
                    ]);
                }
            }

            DB::commit();
            return redirect($this->redirectUrl($validated['kelas_pilihan_id']))
                ->with('success', 'Rasio persentase diperbarui dan Nilai Akhir dihitung ulang!');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal memperbarui rasio: ' . $e->getMessage());
        }
    }

    public function exportExcel(Request $request)
    {
        $request->validate([
            'kelas_pilihan_id' => ['required', 'exists:kelas_pilihans,id'],
        ]);

        $pengaturan   = Pengaturan::where('is_active', true)->firstOrFail();
        $kelasPilihan = KelasPilihan::with(['mataPelajaran', 'guru'])
            ->where('pengaturan_id', $pengaturan->pengaturan_id)
            ->findOrFail($request->kelas_pilihan_id);

        $this->authorizeKelasPilihan($kelasPilihan);

        $daftarTp = TujuanPembelajaran::where('pengaturan_id', $pengaturan->pengaturan_id)
            ->where('guru_id', $kelasPilihan->guru_id)
            ->where('mata_pelajaran_id', $kelasPilihan->mata_pelajaran_id)
            ->where('angkatan', $kelasPilihan->angkatan)
            ->orderBy('urutan', 'asc')
            ->get();

        $daftarSiswa = AnggotaKelasPilihan::with(['siswa', 'kelasAsal'])
            ->where('kelas_pilihan_id', $kelasPilihan->id)
            ->get()
            ->filter(fn($a) => $a->siswa !== null)
            ->sortBy(fn($a) => ($a->kelasAsal->nama_kelas ?? '') . '-' . $a->siswa->nama_lengkap)
            ->values();

        $nilaiMap = NilaiPilihan::with('detailTps')
            ->where('kelas_pilihan_id', $kelasPilihan->id)
            ->get()
            ->keyBy('siswa_id');

        $namaMapelSlug = Str::slug($kelasPilihan->nama_mapel_pilihan ?: ($kelasPilihan->mataPelajaran->kode_mapel ?? 'mapel-pilihan'));
        $namaFile      = 'Nilai_Pilihan_' . $namaMapelSlug . '_' . Str::slug($kelasPilihan->nama_kelas_pilihan) . '.xlsx';

        return Excel::download(
            new NilaiPilihanExport($kelasPilihan, $pengaturan, $daftarTp, $daftarSiswa, $nilaiMap),
            $namaFile
        );
    }

    public function importExcel(Request $request)
    {
        $request->validate([
            'kelas_pilihan_id' => ['required', 'exists:kelas_pilihans,id'],
            'file_excel'       => ['required', 'file', 'mimes:xlsx,xls', 'max:5120'],
        ], [
            'file_excel.required' => 'Pilih file Excel terlebih dahulu.',
            'file_excel.mimes'    => 'Format file harus .xlsx atau .xls.',
        ]);

        $pengaturan   = Pengaturan::where('is_active', true)->firstOrFail();
        $kelasPilihan = KelasPilihan::where('pengaturan_id', $pengaturan->pengaturan_id)
            ->findOrFail($request->kelas_pilihan_id);

        $this->authorizeKelasPilihan($kelasPilihan);

        if ($this->isKelasPilihanValidated($kelasPilihan->id)) {
            return back()->with('error', 'Nilai mata pelajaran pilihan ini sudah divalidasi dan dikunci. Lakukan Pembatalan Validasi terlebih dahulu sebelum mengimpor ulang.');
        }

        try {
            $import = new NilaiPilihanImport($kelasPilihan, $pengaturan);
            Excel::import($import, $request->file('file_excel'));

            return back()->with(
                'success',
                "Berhasil mengimpor {$import->jumlahTpTersimpan} TP dan nilai untuk {$import->jumlahSiswaTersimpan} siswa!"
            );
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal mengimpor file Excel: ' . $e->getMessage());
        }
    }

    private function simpanDataNilai(
        Pengaturan $pengaturanAktif,
        KelasPilihan $kelasPilihan,
        array $inputNilai
    ): int {
        $konfigurasi = $this->getOrCreateKonfigurasi(
            $pengaturanAktif->pengaturan_id,
            $kelasPilihan->guru_id,
            $kelasPilihan->mata_pelajaran_id
        );
        $intervals = $konfigurasi->intervals;

        $tpMap = TujuanPembelajaran::where('pengaturan_id', $pengaturanAktif->pengaturan_id)
            ->where('guru_id', $kelasPilihan->guru_id)
            ->where('mata_pelajaran_id', $kelasPilihan->mata_pelajaran_id)
            ->where('angkatan', $kelasPilihan->angkatan)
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
                $nilaiAkhir = round(
                    (($rataSumatif ?? 0) * ($konfigurasi->bobot_sumatif / 100)) +
                        (($nilaiSas ?? 0) * ($konfigurasi->bobot_sas / 100)),
                    2
                );
            }

            $predikat = $nilaiAkhir !== null ? $this->cariInterval($intervals, $nilaiAkhir)?->predikat : null;

            $deskripsiTertinggi = null;
            $deskripsiTerendah  = null;

            if (count($tpScores) > 0) {
                $maxScore = max($tpScores);
                $minScore = min($tpScores);

                $teksTpMax = collect(array_keys($tpScores, $maxScore, true))
                    ->map(fn($id) => $tpMap->get($id)?->deskripsi_tp)
                    ->filter()->implode(', ');

                $teksTpMin = collect(array_keys($tpScores, $minScore, true))
                    ->map(fn($id) => $tpMap->get($id)?->deskripsi_tp)
                    ->filter()->implode(', ');

                $intMax = $this->cariInterval($intervals, $maxScore);
                $intMin = $this->cariInterval($intervals, $minScore);

                if ($teksTpMax !== '') {
                    $deskripsiTertinggi = trim(($intMax ? $intMax->deskripsi . ' ' : '') . $teksTpMax);
                }
                if ($teksTpMin !== '') {
                    $deskripsiTerendah = trim(($intMin ? $intMin->deskripsi . ' ' : '') . $teksTpMin);
                }
            }

            $nilaiPilihan = NilaiPilihan::updateOrCreate(
                [
                    'kelas_pilihan_id' => $kelasPilihan->id,
                    'siswa_id'         => $siswaId,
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
                    NilaiPilihanTp::updateOrCreate(
                        [
                            'nilai_pilihan_id'       => $nilaiPilihan->id,
                            'tujuan_pembelajaran_id' => $tpId,
                        ],
                        ['nilai' => $tpScores[$tpId]]
                    );
                } else {
                    NilaiPilihanTp::where('nilai_pilihan_id', $nilaiPilihan->id)
                        ->where('tujuan_pembelajaran_id', $tpId)
                        ->delete();
                }
            }

            $jumlahTersimpan++;
        }

        return $jumlahTersimpan;
    }

    private function isKelasPilihanValidated(int $kelasPilihanId): bool
    {
        return NilaiPilihan::where('kelas_pilihan_id', $kelasPilihanId)
            ->where('is_validated', true)
            ->exists();
    }

    private function authorizeKelasPilihan(KelasPilihan $kelasPilihan): void
    {
        $user = Auth::user();
        if ($user && $user->isGuru() && (int) $kelasPilihan->guru_id !== (int) $user->guru_id) {
            abort(403, 'Anda tidak memiliki hak akses ke kelas mapel pilihan ini.');
        }
    }

    private function authorizeKonfigurasi(KonfigurasiNilai $konfigurasi): void
    {
        $user = Auth::user();
        if ($user && $user->isGuru() && (int) $konfigurasi->guru_id !== (int) $user->guru_id) {
            abort(403, 'Anda tidak memiliki hak akses ke konfigurasi nilai ini.');
        }
    }

    private function redirectUrl(int $kelasPilihanId): string
    {
        $user = Auth::user();
        return ($user && $user->isGuru())
            ? route('guru.nilai-pilihan.index', ['kelas_pilihan_id' => $kelasPilihanId])
            : route('nilai-pilihan.index', ['kelas_pilihan_id' => $kelasPilihanId]);
    }

    private function getOrCreateKonfigurasi(int $pengaturanId, int $guruId, int $mapelId): KonfigurasiNilai
    {
        $konfigurasi = KonfigurasiNilai::firstOrCreate(
            [
                'pengaturan_id'     => $pengaturanId,
                'guru_id'           => $guruId,
                'mata_pelajaran_id' => $mapelId,
            ],
            ['bobot_sumatif' => 60, 'bobot_sas' => 40]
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
}
