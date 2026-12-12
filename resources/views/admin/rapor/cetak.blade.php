<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Rapor - {{ $kelas->nama_kelas }}</title>
    <style>
        @php
            $isF4 = ($pengaturanRapor->ukuran_kertas === 'F4');
            $pageSizeCss = $isF4 ? '215mm 330mm' : 'A4 portrait';
            $sheetWidth  = $isF4 ? '215mm' : '210mm';
        @endphp

        @page {
            size: {{ $pageSizeCss }};
            margin: 12mm 14mm 18mm 14mm;

            /* Hilangkan header & footer bawaan browser (tanggal, jam, judul halaman, URL) */
            @top-left { content: ""; }
            @top-center { content: ""; }
            @top-right { content: ""; }
            @bottom-left { content: ""; }
            @bottom-center { content: ""; }
            @bottom-right { content: ""; }
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9.5pt;
            color: #000;
            margin: 0;
            padding: 0;
            background: #e2e8f0;
        }

        /* Toolbar Kontrol Layar (Hilang saat dicetak) */
        .print-toolbar {
            position: sticky;
            top: 0;
            z-index: 999;
            background: #0f172a;
            color: #fff;
            padding: 10px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }

        .print-toolbar .btn {
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: bold;
            cursor: pointer;
            font-size: 13px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-print { background: #2563eb; color: #fff; }
        .btn-print:hover { background: #1d4ed8; }
        .btn-close-win { background: #334155; color: #fff; }

        /* Pembungkus Dokumen Rapor per Siswa */
        .rapor-siswa-wrapper {
            width: {{ $sheetWidth }};
            margin: 18px auto;
            background: #fff;
            padding: 12mm 14mm;
            box-shadow: 0 4px 18px rgba(0,0,0,0.12);
            position: relative;
        }

        .rapor-siswa-wrapper + .rapor-siswa-wrapper {
            page-break-before: always;
            break-before: page;
        }

        /* Watermark Logo Sekolah */
        .watermark-bg {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 340px;
            opacity: 0.07;
            z-index: 0;
            pointer-events: none;
        }

        .rapor-content {
            position: relative;
            z-index: 1;
        }

        /* Kop / Header Laporan Hasil Belajar */
        .tabel-kop {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #000;
            margin-bottom: 12px;
        }

        .tabel-kop td {
            vertical-align: middle;
            padding-bottom: 8px;
        }

        .kop-logo {
            width: 18%;
            text-align: left;
            padding-left: 6px;
        }

        .kop-logo img {
            max-height: 68px;
            width: auto;
            display: block;
        }

        .kop-judul {
            width: 64%;
            text-align: center;
        }

        .kop-judul h2 {
            margin: 0;
            font-size: 13pt;
            font-weight: bold;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .kop-judul h3 {
            margin: 4px 0 0 0;
            font-size: 11.5pt;
            font-weight: bold;
            text-transform: uppercase;
        }

        .kop-spacer {
            width: 18%;
        }

        /* Tabel Identitas 2 Kolom */
        .tabel-identitas {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            font-size: 9.5pt;
        }

        .tabel-identitas td {
            padding: 2.5px 4px;
            vertical-align: top;
        }

        .id-label { width: 19%; }
        .id-sep   { width: 2%; text-align: center; }
        .id-val   { width: 35%; }
        .id-label-r { width: 16%; }
        .id-val-r   { width: 26%; }

        /* Tabel Nilai Akademik & Non-Akademik */
        .tabel-rapor {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            font-size: 9pt;
        }

        .tabel-rapor th,
        .tabel-rapor td {
            border: 1px solid #000;
            padding: 5px 6px;
            vertical-align: middle;
        }

        .tabel-rapor thead {
            display: table-header-group;
        }

        .tabel-rapor tr {
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .tabel-rapor th {
            background-color: #f1f5f9;
            font-weight: bold;
            text-align: center;
        }

        .row-kelompok td {
            background-color: #f8fafc;
            font-weight: bold;
            padding: 5px 8px;
        }

        .cell-capaian {
            padding: 0 !important;
            vertical-align: top !important;
        }

        .capaian-atas {
            padding: 5px 7px;
            border-bottom: 1px solid #cbd5e1;
            line-height: 1.35;
        }

        .capaian-bawah {
            padding: 5px 7px;
            line-height: 1.35;
        }

        .section-title {
            font-weight: bold;
            font-size: 9.5pt;
            margin: 10px 0 4px 0;
        }

        .box-kotak {
            border: 1px solid #000;
            padding: 7px 9px;
            min-height: 46px;
            line-height: 1.4;
            margin-bottom: 10px;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        /* Blok Tanda Tangan */
        .blok-ttd {
            margin-top: 16px;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .tabel-ttd {
            width: 100%;
            border-collapse: collapse;
            font-size: 9.5pt;
        }

        .tabel-ttd td {
            vertical-align: top;
            padding: 2px 8px;
        }

        .nama-terang {
            font-weight: bold;
            text-decoration: underline;
        }

        /* Footer Pratinjau Layar (3 Kolom: Identitas | Halaman | Sekolah) */
        .footer-siswa {
            margin-top: 16px;
            padding-top: 4px;
            border-top: 1px solid #94a3b8;
            font-size: 8pt;
            color: #334155;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .footer-siswa .footer-center {
            font-weight: bold;
        }

        @media print {
            body {
                background: #fff;
            }
            .print-toolbar {
                display: none !important;
            }
            .rapor-siswa-wrapper {
                width: 100%;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }
            @if (empty($isPdf))
            <style>
                @page rapor_page_{{ $idxRapor }} {
                    @top-left { content: ""; }
                    @top-center { content: ""; }
                    @top-right { content: ""; }
                    @bottom-left {
                        content: "{{ $cssFooterKiri }}";
                        font-family: Arial, Helvetica, sans-serif;
                        font-size: 8pt;
                        color: #334155;
                        border-top: 1px solid #94a3b8;
                        padding-top: 4px;
                        vertical-align: top;
                        text-align: left;
                        white-space: nowrap;
                    }
                    @bottom-center {
                        content: "Halaman " counter(page) " dari " counter(pages);
                        font-family: Arial, Helvetica, sans-serif;
                        font-size: 8pt;
                        font-weight: bold;
                        color: #334155;
                        border-top: 1px solid #94a3b8;
                        padding-top: 4px;
                        vertical-align: top;
                        text-align: center;
                        white-space: nowrap;
                    }
                    @bottom-right {
                        content: "{{ $cssFooterKanan }}";
                        font-family: Arial, Helvetica, sans-serif;
                        font-size: 8pt;
                        color: #334155;
                        border-top: 1px solid #94a3b8;
                        padding-top: 4px;
                        vertical-align: top;
                        text-align: right;
                        white-space: nowrap;
                    }
                }
            </style>
        @endif
        }
    </style>
</head>
<body>

    <!-- Toolbar Layar -->
    <div class="print-toolbar">
        <div>
            <strong>Pratinjau Cetak Rapor</strong> &mdash; {{ $kelas->nama_kelas }}
            ({{ count($dataRaporList) }} Murid &bull; Kertas {{ $pengaturanRapor->ukuran_kertas }})
        </div>
        <div style="display: flex; gap: 10px;">
            <button type="button" class="btn btn-print" onclick="window.print()">
                &#128424; Cetak / Simpan PDF
            </button>
            <button type="button" class="btn btn-close-win" onclick="window.close()">
                Tutup
            </button>
        </div>
    </div>

    {{-- Watermark opsional jika file logo tersedia di public/images/logo-sekolah.png --}}
    @if (file_exists(public_path('images/logo-sekolah.png')))
        <img src="{{ asset('images/logo-sekolah.png') }}" alt="Watermark" class="watermark-bg">
    @endif

    @foreach ($dataRaporList as $idxRapor => $rapor)
        @php
            $siswa = $rapor['siswa'];
            $kehadiran = $rapor['kehadiran'];
            $bidangKeahlian      = $kelas->jurusan->bidang_keahlian ?? $kelas->bidang_keahlian ?? 'Pariwisata';
            $programKeahlian     = $kelas->jurusan->program_keahlian ?? $kelas->jurusan->nama_jurusan ?? $kelas->program_keahlian ?? '-';
            $konsentrasiKeahlian = $kelas->konsentrasi_keahlian
                ?? $kelas->jurusan->konsentrasi_keahlian
                ?? $kelas->jurusan->nama_konsentrasi
                ?? ($rapor['fase'] === 'E' ? '-' : ($kelas->jurusan->nama_jurusan ?? '-'));

            // Teks catatan kaki per halaman
            $namaSekolahFooter = $pengaturan->nama_sekolah ?? 'SMKS Wira Harapan';
            $teksFooterKiri    = $kelas->nama_kelas . ' | ' . $rapor['nama_tampil'] . ' | ' . ($siswa->nis ?? '-');
            $cssFooterKiri     = str_replace(['\\', '"', "\n", "\r"], ['\\\\', '\\"', ' ', ' '], $teksFooterKiri);
            $cssFooterKanan    = str_replace(['\\', '"', "\n", "\r"], ['\\\\', '\\"', ' ', ' '], $namaSekolahFooter);

            // 1. Cari nilai kolom logo dari $pengaturan atau tabel identitas sekolah
            $logoFile = $pengaturan->logo
                ?? $pengaturan->logo_sekolah
                ?? $pengaturan->sekolah_logo
                ?? $pengaturan->foto
                ?? null;

            if (!$logoFile && method_exists($pengaturan, 'getAttributes')) {
                foreach ($pengaturan->getAttributes() as $col => $val) {
                    if ((str_contains(strtolower($col), 'logo') || str_contains(strtolower($col), 'foto')) && !empty($val)) {
                        $logoFile = $val;
                        break;
                    }
                }
            }

            if (!$logoFile) {
                foreach (['sekolahs', 'sekolah', 'identitas_sekolahs', 'identitas_sekolah', 'profil_sekolahs', 'profil_sekolah'] as $tbl) {
                    if (\Illuminate\Support\Facades\Schema::hasTable($tbl)) {
                        $rowSekolah = \Illuminate\Support\Facades\DB::table($tbl)->first();
                        if ($rowSekolah) {
                            foreach ((array) $rowSekolah as $col => $val) {
                                if ((str_contains(strtolower($col), 'logo') || str_contains(strtolower($col), 'foto')) && !empty($val)) {
                                    $logoFile = $val;
                                    break 2;
                                }
                            }
                        }
                    }
                }
            }

            // 2. Susun kandidat path di folder storage/sekolah_logo
            $kandidatPaths = [];
            if ($logoFile) {
                $rawPath        = parse_url($logoFile, PHP_URL_PATH) ?: $logoFile;
                $cleanPath      = ltrim($rawPath, '/');
                $withoutStorage = preg_replace('#^(storage|public)/#', '', $cleanPath);
                $namaFile       = basename($cleanPath);

                $kandidatPaths = [
                    public_path('storage/sekolah_logo/' . $namaFile),
                    storage_path('app/public/sekolah_logo/' . $namaFile),
                    public_path('storage/' . $withoutStorage),
                    storage_path('app/public/' . $withoutStorage),
                    public_path($cleanPath),
                ];
            }

            // Fallback langsung ke folder public/storage/sekolah_logo & storage/app/public/sekolah_logo
            foreach ([public_path('storage/sekolah_logo'), storage_path('app/public/sekolah_logo')] as $folderLogo) {
                if (is_dir($folderLogo)) {
                    $files = glob($folderLogo . '/*.{png,jpg,jpeg,webp,PNG,JPG,JPEG}', GLOB_BRACE);
                    if (!empty($files)) {
                        usort($files, fn($a, $b) => filemtime($b) <=> filemtime($a));
                        $kandidatPaths[] = $files[0];
                    }
                }
            }

            // 3. Konversi ke Base64 agar tampil di Pratinjau Cetak & Download PDF (DomPDF)
            $logoSrc = null;
            foreach ($kandidatPaths as $path) {
                if ($path && file_exists($path) && is_file($path)) {
                    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
                    $mimeMap = [
                        'png'  => 'image/png',
                        'jpg'  => 'image/jpeg',
                        'jpeg' => 'image/jpeg',
                        'webp' => 'image/webp',
                    ];
                    $mime    = $mimeMap[$ext] ?? 'image/png';
                    $logoSrc = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($path));
                    break;
                }
            }
        @endphp

        @if (empty($isPdf))
            <style>
                @page rapor_page_{{ $idxRapor }} {
                    @top-left { content: none; }
                    @top-center { content: none; }
                    @top-right { content: none; }
                    @bottom-left {
                        content: "{{ $cssFooterKiri }}";
                        font-family: Arial, Helvetica, sans-serif;
                        font-size: 8pt;
                        color: #334155;
                        border-top: 1px solid #94a3b8;
                        padding-top: 4px;
                        vertical-align: top;
                        text-align: left;
                        white-space: nowrap;
                    }
                    @bottom-center {
                        content: "Halaman " counter(page) " dari " counter(pages);
                        font-family: Arial, Helvetica, sans-serif;
                        font-size: 8pt;
                        font-weight: bold;
                        color: #334155;
                        border-top: 1px solid #94a3b8;
                        padding-top: 4px;
                        vertical-align: top;
                        text-align: center;
                        white-space: nowrap;
                    }
                    @bottom-right {
                        content: "{{ $cssFooterKanan }}";
                        font-family: Arial, Helvetica, sans-serif;
                        font-size: 8pt;
                        color: #334155;
                        border-top: 1px solid #94a3b8;
                        padding-top: 4px;
                        vertical-align: top;
                        text-align: right;
                        white-space: nowrap;
                    }
                }
            </style>
        @endif

        <div class="rapor-siswa-wrapper" @if (empty($isPdf)) style="page: rapor_page_{{ $idxRapor }};" @endif>
            <div class="rapor-content">
                <!-- KOP / JUDUL RAPOR -->
                <table class="tabel-kop">
                    <tr>
                        <td class="kop-logo">
                            @if ($logoSrc)
                                <img src="{{ $logoSrc }}" alt="Logo Sekolah">
                            @endif
                        </td>
                        <td class="kop-judul">
                            <h2>LAPORAN HASIL BELAJAR</h2>
                            <h3>TAHUN AJARAN {{ $pengaturan->tahun_ajaran ?? '-' }}</h3>
                        </td>
                        <td class="kop-spacer"></td>
                    </tr>
                </table>

                <!-- IDENTITAS PESERTA DIDIK -->
                <table class="tabel-identitas">
                    <tr>
                        <td class="id-label">Nama Peserta Didik</td>
                        <td class="id-sep">:</td>
                        <td class="id-val"><strong>{{ $rapor['nama_tampil'] }}</strong></td>

                        <td class="id-label-r">Kelas</td>
                        <td class="id-sep">:</td>
                        <td class="id-val-r">{{ $kelas->nama_kelas }}</td>
                    </tr>
                    <tr>
                        <td class="id-label">Nomor Induk</td>
                        <td class="id-sep">:</td>
                        <td class="id-val">{{ $siswa->nis ?? '-' }}</td>

                        <td class="id-label-r">Fase</td>
                        <td class="id-sep">:</td>
                        <td class="id-val-r">{{ $rapor['fase'] }}</td>
                    </tr>
                    <tr>
                        <td class="id-label">Sekolah</td>
                        <td class="id-sep">:</td>
                        <td class="id-val">{{ $namaSekolahFooter }}</td>

                        <td class="id-label-r">Semester</td>
                        <td class="id-sep">:</td>
                        <td class="id-val-r">{{ strtoupper($pengaturan->semester ?? 'GANJIL') }}</td>
                    </tr>
                    <tr>
                        <td class="id-label">Bidang Keahlian</td>
                        <td class="id-sep">:</td>
                        <td class="id-val">{{ $bidangKeahlian }}</td>

                        <td class="id-label-r">Tahun Pelajaran</td>
                        <td class="id-sep">:</td>
                        <td class="id-val-r">{{ $pengaturan->tahun_ajaran ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="id-label">Program Keahlian</td>
                        <td class="id-sep">:</td>
                        <td class="id-val" colspan="4">{{ $programKeahlian }}</td>
                    </tr>
                    <tr>
                        <td class="id-label">Konsentrasi Keahlian</td>
                        <td class="id-sep">:</td>
                        <td class="id-val" colspan="4">{{ $konsentrasiKeahlian }}</td>
                    </tr>
                </table>

                <!-- TABEL NILAI AKADEMIK -->
                <table class="tabel-rapor">
                    <thead>
                        <tr>
                            <th style="width: 34px;">NO</th>
                            <th style="width: 34%;">Mata Pelajaran</th>
                            <th style="width: 68px;">Nilai Akhir</th>
                            <th>Capaian Kompetensi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rapor['nilai_per_kelompok'] as $namaKelompok => $listMapel)
                            <tr class="row-kelompok">
                                <td colspan="4">{{ $namaKelompok }}</td>
                            </tr>
                            @foreach ($listMapel as $idx => $item)
                                <tr>
                                    <td style="text-align: center;">{{ $idx + 1 }}</td>
                                    <td>
                                        {{ $item->mapel->nama_mapel }}
                                        @if (!empty($item->nama_mapel_pilihan) && strcasecmp(trim($item->nama_mapel_pilihan), trim($item->mapel->nama_mapel)) !== 0)
                                            <div style="font-size: 8.5pt; margin-top: 2px;">
                                                {{ $item->nama_mapel_pilihan }}
                                            </div>
                                        @endif
                                    </td>
                                    <td style="text-align: center; font-weight: bold;">
                                        {{ $item->nilai_akhir !== null ? round((float) $item->nilai_akhir) : '-' }}
                                    </td>
                                    <td class="cell-capaian">
                                        <div class="capaian-atas">
                                            {{ $item->deskripsi_tertinggi ?: '-' }}
                                        </div>
                                        <div class="capaian-bawah">
                                            {{ $item->deskripsi_terendah ?: '-' }}
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        @empty
                            <tr>
                                <td colspan="4" style="text-align: center; padding: 14px;">
                                    Belum ada data nilai mata pelajaran pada semester ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <!-- KOKURIKULER -->
                <div class="section-title">Kokurikuler</div>
                <div class="box-kotak">
                    @if ($rapor['kokurikuler']->isNotEmpty())
                        @foreach ($rapor['kokurikuler'] as $koku)
                            <div style="margin-bottom: 4px;">
                                @if (!empty($koku->kokurikuler?->tema))
                                    <strong>{{ $koku->kokurikuler->tema }}:</strong>
                                @endif
                                {{ $koku->deskripsi ?? $koku->capaian ?? '-' }}
                            </div>
                        @endforeach
                    @else
                        -
                    @endif
                </div>

                <!-- EKSTRAKURIKULER -->
                <div class="section-title">Ekstrakurikuler</div>
                <table class="tabel-rapor">
                    <thead>
                        <tr>
                            <th style="width: 38px;">No.</th>
                            <th style="width: 34%;">Kegiatan Ekstrakurikuler</th>
                            <th style="width: 18%;">Predikat</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rapor['ekstrakurikuler'] as $idx => $eks)
                            <tr>
                                <td style="text-align: center;">{{ $idx + 1 }}</td>
                                <td>{{ $eks->ekstrakurikuler->nama_ekstra ?? $eks->ekstrakurikuler->nama_ekstrakurikuler ?? '-' }}</td>
                                <td style="text-align: center;">{{ $eks->predikat ?? '-' }}</td>
                                <td>{{ $eks->keterangan ?? $eks->deskripsi ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td style="text-align: center;">1</td>
                                <td>-</td>
                                <td style="text-align: center;">-</td>
                                <td>-</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <!-- PRESTASI -->
                <div class="section-title">Prestasi</div>
                <table class="tabel-rapor">
                    <thead>
                        <tr>
                            <th style="width: 38px;">No.</th>
                            <th style="width: 28%;">Jenis Lomba</th>
                            <th style="width: 26%;">Penyelenggara</th>
                            <th style="width: 20%;">Hasil</th>
                            <th>Tingkat</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rapor['prestasi'] as $idx => $pres)
                            <tr>
                                <td style="text-align: center;">{{ $idx + 1 }}</td>
                                <td>{{ $pres->jenis_lomba ?? '-' }}</td>
                                <td>{{ $pres->penyelenggara ?? '-' }}</td>
                                <td style="text-align: center;">{{ $pres->hasil ?? '-' }}</td>
                                <td style="text-align: center;">{{ $pres->tingkat ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td style="text-align: center;">1</td>
                                <td>-</td>
                                <td>-</td>
                                <td style="text-align: center;">-</td>
                                <td style="text-align: center;">-</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <!-- KETIDAKHADIRAN -->
                <table class="tabel-rapor" style="width: 48%; margin-top: 10px;">
                    <thead>
                        <tr>
                            <th colspan="2">Ketidakhadiran</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td style="width: 58%;">Sakit</td>
                            <td>: {{ $kehadiran->sakit ?? 0 }} Hari</td>
                        </tr>
                        <tr>
                            <td>Izin</td>
                            <td>: {{ $kehadiran->izin ?? 0 }} Hari</td>
                        </tr>
                        <tr>
                            <td>Tanpa Keterangan</td>
                            <td>: {{ $kehadiran->alpa ?? $kehadiran->tanpa_keterangan ?? 0 }} Hari</td>
                        </tr>
                    </tbody>
                </table>

                <!-- CATATAN WALI KELAS -->
                <div class="section-title">Catatan Wali Kelas</div>
                <div class="box-kotak">
                    {{ $kehadiran->catatan_wali_kelas ?? $kehadiran->catatan ?? '-' }}
                </div>

                <!-- TANGGAPAN ORANG TUA / WALI MURID -->
                <div class="section-title">Tanggapan Orang Tua / Wali Murid</div>
                <div class="box-kotak" style="min-height: 55px;"></div>

                <!-- BLOK PENGESAHAN / TANDA TANGAN -->
                <div class="blok-ttd">
                    <table class="tabel-ttd">
                        <tr>
                            <td style="width: 52%; padding-left: 24px;">
                                Orang Tua / Wali,<br><br><br><br><br>
                                ....................................................
                            </td>
                            <td style="width: 48%; padding-left: 24px; text-align: center;">
                                {{ $pengaturanRapor->tempat_tanggal }}<br>
                                Wali Kelas,<br><br><br><br>
                                <span class="nama-terang">{{ $rapor['nama_wali_kelas'] }}</span><br>
                                NIP. {{ $rapor['nip_wali_kelas'] }}
                            </td>
                        </tr>
                        <tr>
                            <td colspan="2" style="text-align: center; padding-top: 14px;">
                                Mengetahui,<br>
                                Kepala Sekolah<br><br><br><br>
                                <span class="nama-terang">{{ $pengaturan->kepala_sekolah ?? 'Rai Jaya Kristiana, SE, MM' }}</span><br>
                                NIP. {{ $pengaturan->nip_kepala_sekolah ?? '-' }}
                            </td>
                        </tr>
                    </table>
                </div>

                <!-- FOOTER PRATINJAU LAYAR -->
                <div class="footer-siswa">
                    <span>{{ $teksFooterKiri }}</span>
                    <span class="footer-center">Halaman 1</span>
                    <span>{{ $namaSekolahFooter }}</span>
                </div>
            </div>
        </div>
    @endforeach

    <script>
        const judulAsli = document.title;
        window.addEventListener('beforeprint', function () {
            document.title = '\u00A0';
        });
        window.addEventListener('afterprint', function () {
            document.title = judulAsli;
        });
    </script>
</body>
</html>