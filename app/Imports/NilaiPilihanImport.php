<?php

namespace App\Imports;

use App\Models\KelasPilihan;
use App\Models\KonfigurasiNilai;
use App\Models\NilaiPilihan;
use App\Models\NilaiPilihanTp;
use App\Models\Pengaturan;
use App\Models\Siswa;
use App\Models\TujuanPembelajaran;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\Import;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class NilaiPilihanImport implements Import, WithMultipleSheets
{
    protected KelasPilihan $kelasPilihan;
    protected Pengaturan $pengaturan;
    public int $jumlahTpTersimpan = 0;
    public int $jumlahSiswaTersimpan = 0;

    public function __construct(KelasPilihan $kelasPilihan, Pengaturan $pengaturan)
    {
        $this->kelasPilihan = $kelasPilihan;
        $this->pengaturan   = $pengaturan;
    }

    public function sheets(): array
    {
        return [
            // Tabblad 1 (index 0): Tujuan Pembelajaran
            0 => new NilaiPilihanTpSheetImport($this->kelasPilihan, $this->pengaturan, $this),
            // Tabblad 2 (index 1): nilai_siswa
            1 => new NilaiPilihanSiswaSheetImport($this->kelasPilihan, $this->pengaturan, $this),
        ];
    }
}

class NilaiPilihanTpSheetImport implements ToCollection
{
    protected KelasPilihan $kelasPilihan;
    protected Pengaturan $pengaturan;
    protected NilaiPilihanImport $parent;

    public function __construct(KelasPilihan $kelasPilihan, Pengaturan $pengaturan, NilaiPilihanImport $parent)
    {
        $this->kelasPilihan = $kelasPilihan;
        $this->pengaturan   = $pengaturan;
        $this->parent       = $parent;
    }

    public function collection(Collection $rows): void
    {
        $headerIdx = null;
        $colMap    = [];

        foreach ($rows as $idx => $row) {
            $cells = array_map(fn($v) => strtolower(trim((string) $v)), $row->toArray());
            if (in_array('kode tp', $cells, true) || in_array('kode_tp', $cells, true)) {
                $headerIdx = $idx;
                foreach ($cells as $cIdx => $label) {
                    if (in_array($label, ['kode tp', 'kode_tp'], true)) {
                        $colMap['kode_tp'] = $cIdx;
                    } elseif (in_array($label, ['lingkup materi', 'lingkup_materi'], true)) {
                        $colMap['lingkup_materi'] = $cIdx;
                    } elseif (str_contains($label, 'deskripsi') || str_contains($label, 'tujuan')) {
                        $colMap['deskripsi_tp'] = $cIdx;
                    }
                }
                break;
            }
        }

        if ($headerIdx === null || !isset($colMap['kode_tp'], $colMap['deskripsi_tp'])) {
            return;
        }

        $urutan = 1;
        for ($i = $headerIdx + 1; $i < $rows->count(); $i++) {
            $row       = $rows[$i]->toArray();
            $kodeTp    = trim((string) ($row[$colMap['kode_tp']] ?? ''));
            $deskripsi = trim((string) ($row[$colMap['deskripsi_tp']] ?? ''));
            $lingkup   = isset($colMap['lingkup_materi']) ? trim((string) ($row[$colMap['lingkup_materi']] ?? '')) : '';

            if ($kodeTp === '' || $deskripsi === '') {
                continue;
            }

            TujuanPembelajaran::updateOrCreate(
                [
                    'pengaturan_id'     => $this->pengaturan->pengaturan_id,
                    'guru_id'           => $this->kelasPilihan->guru_id,
                    'mata_pelajaran_id' => $this->kelasPilihan->mata_pelajaran_id,
                    'angkatan'          => $this->kelasPilihan->angkatan,
                    'kode_tp'           => strip_tags($kodeTp),
                ],
                [
                    'lingkup_materi' => $lingkup !== '' ? strip_tags($lingkup) : null,
                    'deskripsi_tp'   => strip_tags($deskripsi),
                    'urutan'         => $urutan++,
                ]
            );

            $this->parent->jumlahTpTersimpan++;
        }
    }
}

class NilaiPilihanSiswaSheetImport implements ToCollection
{
    protected KelasPilihan $kelasPilihan;
    protected Pengaturan $pengaturan;
    protected NilaiPilihanImport $parent;

    public function __construct(KelasPilihan $kelasPilihan, Pengaturan $pengaturan, NilaiPilihanImport $parent)
    {
        $this->kelasPilihan = $kelasPilihan;
        $this->pengaturan   = $pengaturan;
        $this->parent       = $parent;
    }

    public function collection(Collection $rows): void
    {
        $headerIdx = null;
        $nisCol    = null;
        $sasCol    = null;
        $tpCols    = [];

        foreach ($rows as $idx => $row) {
            $rawCells = $row->toArray();
            $cells    = array_map(fn($v) => strtolower(trim((string) $v)), $rawCells);

            if (in_array('nis', $cells, true)) {
                $headerIdx = $idx;
                foreach ($cells as $cIdx => $label) {
                    if ($label === 'nis') {
                        $nisCol = $cIdx;
                    } elseif ($label === 'sas') {
                        $sasCol = $cIdx;
                    } elseif (preg_match('/^tp\s*\d+/i', $label)) {
                        $tpCols[$cIdx] = trim((string) $rawCells[$cIdx]);
                    }
                }
                break;
            }
        }

        if ($headerIdx === null || $nisCol === null) {
            return;
        }

        $tpMapByKode = TujuanPembelajaran::where('pengaturan_id', $this->pengaturan->pengaturan_id)
            ->where('guru_id', $this->kelasPilihan->guru_id)
            ->where('mata_pelajaran_id', $this->kelasPilihan->mata_pelajaran_id)
            ->where('angkatan', $this->kelasPilihan->angkatan)
            ->get()
            ->keyBy(fn($tp) => strtolower(trim((string) $tp->kode_tp)));

        $tpMapById = $tpMapByKode->keyBy('id');

        $konfigurasi = KonfigurasiNilai::firstOrCreate(
            [
                'pengaturan_id'     => $this->pengaturan->pengaturan_id,
                'guru_id'           => $this->kelasPilihan->guru_id,
                'mata_pelajaran_id' => $this->kelasPilihan->mata_pelajaran_id,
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
        $intervals = $konfigurasi->intervals()->get();

        $siswaByNis = Siswa::whereIn(
            'id',
            $this->kelasPilihan->anggotas()->pluck('siswa_id')
        )->get()->keyBy(fn($s) => trim((string) $s->nis));

        DB::beginTransaction();
        try {
            for ($i = $headerIdx + 1; $i < $rows->count(); $i++) {
                $row = $rows[$i]->toArray();
                $nis = trim((string) ($row[$nisCol] ?? ''));
                if ($nis === '' || !$siswaByNis->has($nis)) {
                    continue;
                }

                $siswa    = $siswaByNis->get($nis);
                $tpScores = [];

                foreach ($tpCols as $cIdx => $kodeTp) {
                    $val = $row[$cIdx] ?? null;
                    $tp  = $tpMapByKode->get(strtolower(trim($kodeTp)));
                    if ($tp && $val !== null && $val !== '' && is_numeric($val)) {
                        $tpScores[$tp->id] = max(0, min(100, (float) $val));
                    }
                }

                $rawSas   = $sasCol !== null ? ($row[$sasCol] ?? null) : null;
                $nilaiSas = ($rawSas !== null && $rawSas !== '' && is_numeric($rawSas))
                    ? max(0, min(100, (float) $rawSas))
                    : null;

                if (empty($tpScores) && $nilaiSas === null) {
                    continue;
                }

                $rataSumatif = count($tpScores) > 0
                    ? round(array_sum($tpScores) / count($tpScores), 2)
                    : null;

                $nilaiAkhir = round(
                    (($rataSumatif ?? 0) * ($konfigurasi->bobot_sumatif / 100)) +
                    (($nilaiSas ?? 0) * ($konfigurasi->bobot_sas / 100)),
                    2
                );

                $bulat         = (int) round($nilaiAkhir);
                $intervalAkhir = $intervals->first(fn($intv) => $bulat >= $intv->nilai_min && $bulat <= $intv->nilai_max);
                $predikat      = $intervalAkhir?->predikat;

                $deskripsiTertinggi = null;
                $deskripsiTerendah  = null;

                if (count($tpScores) > 0) {
                    $maxScore = max($tpScores);
                    $minScore = min($tpScores);

                    $teksMax = collect(array_keys($tpScores, $maxScore, true))
                        ->map(fn($id) => $tpMapById->get($id)?->deskripsi_tp)
                        ->filter()
                        ->implode(', ');

                    $teksMin = collect(array_keys($tpScores, $minScore, true))
                        ->map(fn($id) => $tpMapById->get($id)?->deskripsi_tp)
                        ->filter()
                        ->implode(', ');

                    $intMax = $intervals->first(fn($intv) => (int) round($maxScore) >= $intv->nilai_min && (int) round($maxScore) <= $intv->nilai_max);
                    $intMin = $intervals->first(fn($intv) => (int) round($minScore) >= $intv->nilai_min && (int) round($minScore) <= $intv->nilai_max);

                    if ($teksMax !== '') {
                        $deskripsiTertinggi = trim(($intMax ? $intMax->deskripsi . ' ' : '') . $teksMax);
                    }
                    if ($teksMin !== '') {
                        $deskripsiTerendah = trim(($intMin ? $intMin->deskripsi . ' ' : '') . $teksMin);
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
                        'deskripsi_tertinggi' => $deskripsiTertinggi,
                        'deskripsi_terendah'  => $deskripsiTerendah,
                    ]
                );

                foreach ($tpMapById->keys() as $tpId) {
                    if (array_key_exists($tpId, $tpScores)) {
                        NilaiPilihanTp::updateOrCreate(
                            [
                                'nilai_pilihan_id'       => $nilaiPilihan->id,
                                'tujuan_pembelajaran_id' => $tpId,
                            ],
                            [
                                'nilai' => $tpScores[$tpId],
                            ]
                        );
                    } else {
                        NilaiPilihanTp::where('nilai_pilihan_id', $nilaiPilihan->id)
                            ->where('tujuan_pembelajaran_id', $tpId)
                            ->delete();
                    }
                }

                $this->parent->jumlahSiswaTersimpan++;
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }
}