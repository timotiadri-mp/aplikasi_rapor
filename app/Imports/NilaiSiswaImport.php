<?php

namespace App\Imports;

use App\Models\KonfigurasiNilai;
use App\Models\NilaiSiswa;
use App\Models\Pembelajaran;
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

class NilaiSiswaImport implements Import, WithMultipleSheets
{
    /** @var array<string, TujuanPembelajaran> */
    public array $tpMap = [];
    public int $jumlahSiswaTersimpan = 0;

    public function __construct(
        protected Pembelajaran $pembelajaran,
        protected Pengaturan $pengaturan
    ) {}

    public function sheets(): array
    {
        return [
            'Lingkup_Materi_TP' => new class($this, $this->pembelajaran) implements ToCollection, WithHeadingRow {
                public function __construct(
                    protected NilaiSiswaImport $parent,
                    protected Pembelajaran $pembelajaran
                ) {}

                public function collection(Collection $rows): void
                {
                    $kolomDeskripsi = Schema::hasColumn('tujuan_pembelajarans', 'deskripsi_tp')
                        ? 'deskripsi_tp'
                        : 'desktripsi_tp';

                    foreach ($rows as $idx => $row) {
                        $kodeTp    = trim((string) ($row['kode_tp'] ?? ('TP ' . ($idx + 1))));
                        $lingkup   = trim((string) ($row['lingkup_materi'] ?? ''));
                        $deskripsi = trim((string) ($row['deskripsi_tujuan_pembelajaran'] ?? ''));

                        if ($lingkup === '' && $deskripsi === '') continue;

                        $tp = TujuanPembelajaran::updateOrCreate(
                            [
                                'guru_id'           => $this->pembelajaran->guru_id,
                                'mata_pelajaran_id' => $this->pembelajaran->mata_pelajaran_id,
                                'angkatan'          => $this->pembelajaran->kelas->angkatan ?? null,
                                'kode_tp'           => $kodeTp,
                            ],
                            [
                                'lingkup_materi' => $lingkup,
                                $kolomDeskripsi  => $deskripsi,
                            ]
                        );

                        // Simpan referensi berdasarkan slug heading Excel (misal: "TP 1" -> "tp_1")
                        $slugHeading = Str::slug($kodeTp, '_');
                        $this->parent->tpMap[$slugHeading] = $tp;
                    }
                }
            },

            'Input_Nilai' => new class($this, $this->pembelajaran, $this->pengaturan) implements ToCollection, WithHeadingRow {
                public function __construct(
                    protected NilaiSiswaImport $parent,
                    protected Pembelajaran $pembelajaran,
                    protected Pengaturan $pengaturan
                ) {}

                public function collection(Collection $rows): void
                {
                    $konfig = KonfigurasiNilai::where('pengaturan_id', $this->pengaturan->pengaturan_id)
                        ->where('guru_id', $this->pembelajaran->guru_id)
                        ->first();

                    $bobotSumatif = $konfig->bobot_sumatif ?? 70;
                    $bobotSas     = $konfig->bobot_sas ?? 30;

                    foreach ($rows as $row) {
                        $nis = ltrim(trim((string) ($row['nis'] ?? '')), "'");
                        if ($nis === '') continue;

                        $siswa = Siswa::where('nis', $nis)->first();
                        if (!$siswa) continue;

                        $nilaiPerTp = [];
                        foreach ($this->parent->tpMap as $slugKey => $tpObj) {
                            if (isset($row[$slugKey]) && is_numeric($row[$slugKey])) {
                                $nilaiPerTp[$tpObj->id] = (float) $row[$slugKey];
                            }
                        }

                        $nilaiSas = is_numeric($row['nilai_sas'] ?? null) ? (float) $row['nilai_sas'] : null;

                        if (empty($nilaiPerTp) && $nilaiSas === null) continue;

                        $rataSumatif = !empty($nilaiPerTp) ? round(array_sum($nilaiPerTp) / count($nilaiPerTp), 2) : 0;
                        $sasAngka    = $nilaiSas ?? 0;
                        $nilaiAkhir  = round(($rataSumatif * $bobotSumatif / 100) + ($sasAngka * $bobotSas / 100), 2);

                        // Susun deskripsi tertinggi & terendah
                        $deskTertinggi = null;
                        $deskTerendah  = null;

                        if (!empty($nilaiPerTp)) {
                            arsort($nilaiPerTp);
                            $tpIdMax = array_key_first($nilaiPerTp);
                            $tpIdMin = array_key_last($nilaiPerTp);

                            $tpMax = collect($this->parent->tpMap)->firstWhere('id', $tpIdMax);
                            $tpMin = collect($this->parent->tpMap)->firstWhere('id', $tpIdMin);

                            $teksMax = $tpMax->deskripsi_tp ?? $tpMax->desktripsi_tp ?? '';
                            $teksMin = $tpMin->deskripsi_tp ?? $tpMin->desktripsi_tp ?? '';

                            if ($teksMax !== '') {
                                $deskTertinggi = 'Menunjukkan penguasaan yang baik dalam ' . $teksMax;
                            }
                            if ($teksMin !== '' && $tpIdMin !== $tpIdMax) {
                                $deskTerendah = 'Perlu bimbingan lebih lanjut dalam ' . $teksMin;
                            }
                        }

                        $nilaiSiswa = NilaiSiswa::updateOrCreate(
                            [
                                'pengaturan_id'   => $this->pengaturan->pengaturan_id,
                                'pembelajaran_id' => $this->pembelajaran->id,
                                'siswa_id'        => $siswa->id,
                            ],
                            [
                                'rata_sumatif'        => $rataSumatif,
                                'nilai_sas'           => $nilaiSas,
                                'nilai_akhir'         => $nilaiAkhir,
                                'deskripsi_tertinggi' => $deskTertinggi,
                                'deskripsi_terendah'  => $deskTerendah,
                            ]
                        );

                        // Simpan detail nilai per TP agar tampil di kotak input tabel
                        foreach ($nilaiPerTp as $tpId => $skor) {
                            $nilaiSiswa->detailTps()->updateOrCreate(
                                ['tujuan_pembelajaran_id' => $tpId],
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
