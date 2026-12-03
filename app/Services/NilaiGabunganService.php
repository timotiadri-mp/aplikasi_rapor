<?php

namespace App\Services;

use App\Models\KonfigurasiNilai;
use App\Models\NilaiSiswa;
use App\Models\Pembelajaran;
use App\Models\TujuanPembelajaran;
use Illuminate\Support\Collection;

class NilaiGabunganService
{
    /**
     * Menghitung nilai reguler per siswa & per mata pelajaran untuk 1 kelas pada TA aktif.
     * Jika 1 mata pelajaran di kelas tersebut diampu oleh > 1 guru (team teaching),
     * nilai akhir digabung dengan rata-rata sama rata setelah SELURUH guru pengampu memvalidasi.
     */
    public static function getNilaiRegulerKelas(int $pengaturanId, int $kelasId, array $siswaIds = []): array
    {
        // 1. Ambil seluruh penugasan pembelajaran di kelas & TA aktif
        $pembelajarans = Pembelajaran::with('mataPelajaran')
            ->where('pengaturan_id', $pengaturanId)
            ->where('kelas_id', $kelasId)
            ->get();

        if ($pembelajarans->isEmpty()) {
            return [
                'ready_mapel_ids' => [],
                'nilai_by_siswa'  => [],
            ];
        }

        $pbByMapel = $pembelajarans->groupBy('mata_pelajaran_id');
        $allPbIds  = $pembelajarans->pluck('id')->toArray();

        // 2. Cek pembelajaran mana saja yang sudah divalidasi
        $validatedPbIds = NilaiSiswa::where('pengaturan_id', $pengaturanId)
            ->whereIn('pembelajaran_id', $allPbIds)
            ->where('is_validated', true)
            ->distinct()
            ->pluck('pembelajaran_id')
            ->toArray();

        // Hanya mapel yang SELURUH guru pengampunya sudah validasi yang siap masuk Leger & Rapor
        $readyMapelIds = [];
        $readyPbIds    = [];

        foreach ($pbByMapel as $mapelId => $pbGroup) {
            if (!$mapelId) {
                continue;
            }

            $totalGuruMapel     = $pbGroup->count();
            $validatedGuruCount = $pbGroup->filter(fn($pb) => in_array($pb->id, $validatedPbIds))->count();

            if ($totalGuruMapel > 0 && $validatedGuruCount === $totalGuruMapel) {
                $readyMapelIds[] = (int) $mapelId;
                foreach ($pbGroup as $pb) {
                    $readyPbIds[] = $pb->id;
                }
            }
        }

        if (empty($readyPbIds)) {
            return [
                'ready_mapel_ids' => [],
                'nilai_by_siswa'  => [],
            ];
        }

        // 3. Ambil seluruh NilaiSiswa tervalidasi pada pembelajaran yang sudah siap
        $nilaiQuery = NilaiSiswa::with(['pembelajaran', 'detailTps'])
            ->where('pengaturan_id', $pengaturanId)
            ->whereIn('pembelajaran_id', $readyPbIds)
            ->where('is_validated', true);

        if (!empty($siswaIds)) {
            $nilaiQuery->whereIn('siswa_id', $siswaIds);
        }

        $semuaNilai = $nilaiQuery->get();

        if ($semuaNilai->isEmpty()) {
            return [
                'ready_mapel_ids' => $readyMapelIds,
                'nilai_by_siswa'  => [],
            ];
        }

        // 4. Siapkan referensi TP & Konfigurasi KKTP seluruh guru terlibat untuk deskripsi gabungan
        $allTpIds = $semuaNilai->flatMap(fn($n) => $n->detailTps->pluck('tujuan_pembelajaran_id'))
            ->filter()
            ->unique()
            ->values()
            ->toArray();

        $tpMap = !empty($allTpIds)
            ? TujuanPembelajaran::whereIn('id', $allTpIds)->get()->keyBy('id')
            : collect();

        $guruIds         = $pembelajarans->pluck('guru_id')->filter()->unique()->values()->toArray();
        $konfigurasiList = KonfigurasiNilai::with('intervals')
            ->where('pengaturan_id', $pengaturanId)
            ->whereIn('mata_pelajaran_id', $readyMapelIds)
            ->whereIn('guru_id', $guruIds)
            ->get();

        $konfigurasiMap = [];
        foreach ($konfigurasiList as $cfg) {
            $konfigurasiMap[$cfg->guru_id . '_' . $cfg->mata_pelajaran_id] = $cfg;
        }

        // 5. Kelompokkan nilai per siswa -> per mata_pelajaran_id -> gabungkan rata-rata
        $nilaiBySiswa   = [];
        $groupedBySiswa = $semuaNilai->groupBy('siswa_id');

        foreach ($groupedBySiswa as $siswaId => $nilaiSiswaList) {
            $byMapel = $nilaiSiswaList->groupBy(fn($n) => $n->pembelajaran?->mata_pelajaran_id);

            foreach ($byMapel as $mapelId => $records) {
                if (!$mapelId) {
                    continue;
                }

                $validRecords = $records->filter(fn($n) => $n->nilai_akhir !== null)->values();
                if ($validRecords->isEmpty()) {
                    continue;
                }

                // Jika hanya 1 guru pengampu, gunakan langsung nilainya
                if ($validRecords->count() === 1) {
                    $single = $validRecords->first();
                    $nilaiBySiswa[$siswaId][(int) $mapelId] = (object) [
                        'mata_pelajaran_id'   => (int) $mapelId,
                        'nilai_akhir'         => round((float) $single->nilai_akhir, 2),
                        'predikat'            => $single->predikat,
                        'deskripsi_tertinggi' => $single->deskripsi_tertinggi,
                        'deskripsi_terendah'  => $single->deskripsi_terendah,
                        'jumlah_guru'         => 1,
                    ];
                    continue;
                }

                // Skema 1: Rata-rata sama rata dari seluruh guru pengampu mapel tersebut
                $rataNilaiAkhir = round($validRecords->avg(fn($n) => (float) $n->nilai_akhir), 2);

                $firstGuruId      = $validRecords->first()->pembelajaran?->guru_id;
                $cfgUtama         = $konfigurasiMap[$firstGuruId . '_' . $mapelId] ?? null;
                $predikatGabungan = self::tentukanPredikat($cfgUtama?->intervals, $rataNilaiAkhir);

                [$descMax, $descMin] = self::gabungkanDeskripsiTp(
                    $validRecords,
                    (int) $mapelId,
                    $tpMap,
                    $konfigurasiMap
                );

                $nilaiBySiswa[$siswaId][(int) $mapelId] = (object) [
                    'mata_pelajaran_id'   => (int) $mapelId,
                    'nilai_akhir'         => $rataNilaiAkhir,
                    'predikat'            => $predikatGabungan,
                    'deskripsi_tertinggi' => $descMax,
                    'deskripsi_terendah'  => $descMin,
                    'jumlah_guru'         => $validRecords->count(),
                ];
            }
        }

        return [
            'ready_mapel_ids' => $readyMapelIds,
            'nilai_by_siswa'  => $nilaiBySiswa,
        ];
    }

    private static function gabungkanDeskripsiTp(
        Collection $records,
        int $mapelId,
        Collection $tpMap,
        array $konfigurasiMap
    ): array {
        $allTpEntries = [];

        foreach ($records as $ns) {
            $guruId = $ns->pembelajaran?->guru_id;
            foreach ($ns->detailTps as $dt) {
                if ($dt->nilai !== null) {
                    $allTpEntries[] = [
                        'tp_id'   => $dt->tujuan_pembelajaran_id,
                        'nilai'   => (float) $dt->nilai,
                        'guru_id' => $guruId,
                    ];
                }
            }
        }

        if (!empty($allTpEntries)) {
            $scores   = array_column($allTpEntries, 'nilai');
            $maxScore = max($scores);
            $minScore = min($scores);

            $maxEntries = array_values(array_filter($allTpEntries, fn($e) => $e['nilai'] === $maxScore));
            $minEntries = array_values(array_filter($allTpEntries, fn($e) => $e['nilai'] === $minScore));

            $teksMax = collect($maxEntries)
                ->map(fn($e) => $tpMap->get($e['tp_id'])?->deskripsi_tp)
                ->filter()
                ->unique()
                ->implode(', ');

            $teksMin = collect($minEntries)
                ->map(fn($e) => $tpMap->get($e['tp_id'])?->deskripsi_tp)
                ->filter()
                ->unique()
                ->implode(', ');

            $guruMax = $maxEntries[0]['guru_id'] ?? null;
            $guruMin = $minEntries[0]['guru_id'] ?? null;

            $awalanMax = self::cariDeskripsiInterval(
                ($konfigurasiMap[$guruMax . '_' . $mapelId] ?? null)?->intervals,
                $maxScore
            );
            $awalanMin = self::cariDeskripsiInterval(
                ($konfigurasiMap[$guruMin . '_' . $mapelId] ?? null)?->intervals,
                $minScore
            );

            $descMax = $teksMax !== '' ? trim(($awalanMax ? $awalanMax . ' ' : '') . $teksMax) : null;
            $descMin = $teksMin !== '' ? trim(($awalanMin ? $awalanMin . ' ' : '') . $teksMin) : null;

            return [$descMax, $descMin];
        }

        $descMax = $records->pluck('deskripsi_tertinggi')
            ->filter(fn($v) => trim((string) $v) !== '')
            ->unique()
            ->first();

        $descMin = $records->pluck('deskripsi_terendah')
            ->filter(fn($v) => trim((string) $v) !== '')
            ->unique()
            ->last();

        return [$descMax, $descMin];
    }

    private static function tentukanPredikat(?Collection $intervals, float $nilai): ?string
    {
        $bulat = (int) round($nilai);

        if ($intervals && $intervals->isNotEmpty()) {
            $match = $intervals->first(fn($i) => $bulat >= $i->nilai_min && $bulat <= $i->nilai_max);
            if ($match) {
                return $match->predikat;
            }
        }

        if ($bulat >= 91) return 'A';
        if ($bulat >= 81) return 'B';
        if ($bulat >= 71) return 'C';
        return 'D';
    }

    private static function cariDeskripsiInterval(?Collection $intervals, float $nilai): string
    {
        $bulat = (int) round($nilai);

        if ($intervals && $intervals->isNotEmpty()) {
            $match = $intervals->first(fn($i) => $bulat >= $i->nilai_min && $bulat <= $i->nilai_max);
            if ($match && !empty($match->deskripsi)) {
                return $match->deskripsi;
            }
        }

        if ($bulat >= 91) return 'Mencapai kompetensi Mahir dalam';
        if ($bulat >= 81) return 'Mencapai kompetensi Cakap dalam';
        if ($bulat >= 71) return 'Mencapai kompetensi Layak dalam';
        return 'Mencapai kompetensi Berkembang dalam';
    }
}