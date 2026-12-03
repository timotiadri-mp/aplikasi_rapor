<?php

namespace App\Imports;

use App\Models\AnggotaKelasPilihan;
use App\Models\KelasPilihan;
use App\Models\KonfigurasiNilai;
use App\Models\NilaiPilihan;
use App\Models\NilaiPilihanTp;
use App\Models\Pengaturan;
use App\Models\Siswa;
use App\Models\TujuanPembelajaran;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\Import;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class NilaiPilihanImport implements Import, WithMultipleSheets
{
    /** @var array<string, TujuanPembelajaran> */
    public array $tpMap = [];
    public int $jumlahSiswaTersimpan = 0;
    public int $jumlahTpTersimpan    = 0;

    public function __construct(
        protected KelasPilihan $kelasPilihan,
        protected Pengaturan $pengaturan
    ) {}

    public function sheets(): array
    {
        return [
            'Lingkup_Materi_TP' => new class($this, $this->kelasPilihan, $this->pengaturan) implements ToCollection, WithHeadingRow {
                public function __construct(
                    protected NilaiPilihanImport $parent,
                    protected KelasPilihan $kelasPilihan,
                    protected Pengaturan $pengaturan
                ) {}

                public function collection(Collection $rows): void
                {
                    $kolomDeskripsi = Schema::hasColumn('tujuan_pembelajarans', 'deskripsi_tp')
                        ? 'deskripsi_tp'
                        : 'desktripsi_tp';

                    $urutan = 1;
                    foreach ($rows as $idx => $row) {
                        $kodeTp    = trim((string) ($row['kode_tp'] ?? ('TP ' . ($idx + 1))));
                        $lingkup   = trim((string) ($row['lingkup_materi'] ?? ''));
                        $deskripsi = trim((string) ($row['deskripsi_tujuan_pembelajaran'] ?? ''));

                        if ($lingkup === '' && $deskripsi === '') {
                            continue;
                        }

                        $tp = TujuanPembelajaran::updateOrCreate(
                            [
                                'pengaturan_id'     => $this->pengaturan->pengaturan_id,
                                'guru_id'           => $this->kelasPilihan->guru_id,
                                'mata_pelajaran_id' => $this->kelasPilihan->mata_pelajaran_id,
                                'angkatan'          => $this->kelasPilihan->angkatan,
                                'kode_tp'           => $kodeTp,
                            ],
                            [
                                'lingkup_materi' => $lingkup !== '' ? $lingkup : null,
                                $kolomDeskripsi  => $deskripsi,
                                'urutan'         => $urutan++,
                            ]
                        );

                        $slugHeading = Str::slug($kodeTp, '_');
                        $this->parent->tpMap[$slugHeading] = $tp;
                        $this->parent->jumlahTpTersimpan++;
                    }
                }
            },

            'Input_Nilai' => new class($this, $this->kelasPilihan, $this->pengaturan) implements ToCollection, WithHeadingRow {
                public function __construct(
                    protected NilaiPilihanImport $parent,
                    protected KelasPilihan $kelasPilihan,
                    protected Pengaturan $pengaturan
                ) {}

                public function collection(Collection $rows): void
                {
                    // Jika sheet TP kosong, muat TP eksisting dari database sebagai fallback
                    if (empty($this->parent->tpMap)) {
                        $existingTps = TujuanPembelajaran::where('pengaturan_id', $this->pengaturan->pengaturan_id)
                            ->where('guru_id', $this->kelasPilihan->guru_id)
                            ->where('mata_pelajaran_id', $this->kelasPilihan->mata_pelajaran_id)
                            ->where('angkatan', $this->kelasPilihan->angkatan)
                            ->orderBy('urutan', 'asc')
                            ->get();

                        foreach ($existingTps as $tp) {
                            $this->parent->tpMap[Str::slug($tp->kode_tp, '_')] = $tp;
                        }
                    }

                    $konfig = KonfigurasiNilai::with('intervals')
                        ->where('pengaturan_id', $this->pengaturan->pengaturan_id)
                        ->where('guru_id', $this->kelasPilihan->guru_id)
                        ->where('mata_pelajaran_id', $this->kelasPilihan->mata_pelajaran_id)
                        ->first();

                    $bobotSumatif = $konfig->bobot_sumatif ?? 60;
                    $bobotSas     = $konfig->bobot_sas ?? 40;
                    $intervals    = $konfig ? $konfig->intervals : collect();

                    // Daftar siswa_id yang terdaftar pada kelas pilihan ini
                    $anggotaSiswaIds = AnggotaKelasPilihan::where('kelas_pilihan_id', $this->kelasPilihan->id)
                        ->pluck('siswa_id')
                        ->toArray();

                    foreach ($rows as $row) {
                        $nis = ltrim(trim((string) ($row['nis'] ?? '')), "'");
                        if ($nis === '') {
                            continue;
                        }

                        $siswa = Siswa::where('nis', $nis)->first();
                        if (!$siswa || !in_array($siswa->id, $anggotaSiswaIds, true)) {
                            continue;
                        }

                        $nilaiPerTp = [];
                        foreach ($this->parent->tpMap as $slugKey => $tpObj) {
                            if (isset($row[$slugKey]) && $row[$slugKey] !== '' && is_numeric($row[$slugKey])) {
                                $nilaiPerTp[$tpObj->id] = max(0, min(100, (float) $row[$slugKey]));
                            }
                        }

                        $nilaiSas = (isset($row['nilai_sas']) && $row['nilai_sas'] !== '' && is_numeric($row['nilai_sas']))
                            ? max(0, min(100, (float) $row['nilai_sas']))
                            : null;

                        if (empty($nilaiPerTp) && $nilaiSas === null) {
                            continue;
                        }

                        $rataSumatif = !empty($nilaiPerTp) ? round(array_sum($nilaiPerTp) / count($nilaiPerTp), 2) : null;
                        $nilaiAkhir  = round(
                            (($rataSumatif ?? 0) * ($bobotSumatif / 100)) +
                            (($nilaiSas ?? 0) * ($bobotSas / 100)),
                            2
                        );

                        $bulat    = (int) round($nilaiAkhir);
                        $predikat = $intervals->first(fn($i) => $bulat >= $i->nilai_min && $bulat <= $i->nilai_max)?->predikat;

                        $deskTertinggi = null;
                        $deskTerendah  = null;

                        if (!empty($nilaiPerTp)) {
                            $maxScore = max($nilaiPerTp);
                            $minScore = min($nilaiPerTp);

                            $tpMaxIds = array_keys($nilaiPerTp, $maxScore, true);
                            $tpMinIds = array_keys($nilaiPerTp, $minScore, true);

                            $teksMax = collect($tpMaxIds)
                                ->map(function ($id) {
                                    $tp = collect($this->parent->tpMap)->firstWhere('id', $id);
                                    return $tp->deskripsi_tp ?? $tp->desktripsi_tp ?? null;
                                })
                                ->filter()
                                ->implode(', ');

                            $teksMin = collect($tpMinIds)
                                ->map(function ($id) {
                                    $tp = collect($this->parent->tpMap)->firstWhere('id', $id);
                                    return $tp->deskripsi_tp ?? $tp->desktripsi_tp ?? null;
                                })
                                ->filter()
                                ->implode(', ');

                            $bMax   = (int) round($maxScore);
                            $bMin   = (int) round($minScore);
                            $intMax = $intervals->first(fn($i) => $bMax >= $i->nilai_min && $bMax <= $i->nilai_max);
                            $intMin = $intervals->first(fn($i) => $bMin >= $i->nilai_min && $bMin <= $i->nilai_max);

                            if ($teksMax !== '') {
                                $awalanMax     = $intMax ? $intMax->deskripsi . ' ' : 'Menunjukkan penguasaan yang baik dalam ';
                                $deskTertinggi = trim($awalanMax . $teksMax);
                            }
                            if ($teksMin !== '') {
                                $awalanMin    = $intMin ? $intMin->deskripsi . ' ' : 'Perlu bimbingan lebih lanjut dalam ';
                                $deskTerendah = trim($awalanMin . $teksMin);
                            }
                        }

                        $nilaiPilihan = NilaiPilihan::updateOrCreate(
                            [
                                'kelas_pilihan_id' => $this->kelasPilihan->id,
                                'siswa_id'         => $siswa->id,
                            ],
                            [
                                'rata_sumatif'        => $rataSumatif,
                                'nilai_sas'           => $nilaiSas,
                                'nilai_akhir'         => $nilaiAkhir,
                                'predikat'            => $predikat,
                                'deskripsi_tertinggi' => $deskTertinggi,
                                'deskripsi_terendah'  => $deskTerendah,
                            ]
                        );

                        foreach ($nilaiPerTp as $tpId => $skor) {
                            NilaiPilihanTp::updateOrCreate(
                                [
                                    'nilai_pilihan_id'       => $nilaiPilihan->id,
                                    'tujuan_pembelajaran_id' => $tpId,
                                ],
                                ['nilai' => $skor]
                            );
                        }

                        $this->parent->jumlahSiswaTersimpan++;
                    }
                }
            },
        ];
    }
}