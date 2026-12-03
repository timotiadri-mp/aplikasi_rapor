@extends('layouts.app')

@section('title', 'Kehadiran Siswa & Catatan Wali Kelas')

@section('content')
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
    <style>
        .input-absen {
            width: 68px;
            text-align: center;
            font-weight: 600;
            border-radius: 0.5rem;
        }

        .btn-sparkle {
            border: 1px solid #e2e8f0;
            background-color: #fff;
            color: #334155;
            transition: all 0.15s ease;
        }

        .btn-sparkle:hover {
            background-color: #eff6ff;
            border-color: #3b82f6;
            color: #2563eb;
        }
    </style>

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-calendar-check-fill text-primary me-2"></i>Kehadiran Siswa & Catatan Wali Kelas
            </h4>
            <p class="text-muted small mb-0">
                Isi jumlah hari tidak hadir (Sakit, Izin, Tanpa Keterangan) dan catatan wali kelas untuk rapor.
                @if ($pengaturanAktif)
                    <span class="badge bg-primary-subtle text-primary border border-primary border-opacity-25 ms-1">
                        TA {{ $pengaturanAktif->tahun_ajaran }} (Semester {{ $pengaturanAktif->semester }})
                    </span>
                @endif
            </p>
        </div>
    </div>

    @if (!$pengaturanAktif)
        <div class="alert alert-warning border-0 shadow-sm rounded-3">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            Belum ada <strong>Tahun Pelajaran Aktif</strong>. Silakan aktifkan terlebih dahulu di menu <a
                href="{{ url('/pengaturan') }}" class="fw-bold">Pengaturan Rapor</a>.
        </div>
    @else
        <!-- Pemilih Kelas (Dengan Pencarian Tom Select) -->
        <div class="card card-modern border-0 shadow-sm mb-4">
            <div class="card-body p-3">
                <form action="{{ route('kehadiran-catatan.index') }}" method="GET" class="row g-2 align-items-end">
                    <div class="col-12 col-md-9">
                        <label for="kelas_id" class="form-label small fw-bold text-dark mb-1">
                            <i class="bi bi-door-open-fill text-primary me-1"></i> Pilih Kelas
                        </label>
                        <select name="kelas_id" id="kelas_id" class="form-select border-primary" required>
                            <option value="">-- Cari & Pilih Kelas --</option>
                            @foreach ($daftarKelas as $kls)
                                <option value="{{ $kls->kelas_id }}"
                                    {{ ($selectedKelas->kelas_id ?? '') == $kls->kelas_id ? 'selected' : '' }}>
                                    [{{ $kls->angkatan }}] {{ $kls->nama_kelas }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-3">
                        <button type="submit" class="btn btn-primary w-100 fw-semibold">
                            <i class="bi bi-table me-1"></i> Tampilkan Siswa
                        </button>
                    </div>
                </form>
            </div>
        </div>

        @if (!$selectedKelas)
            <div class="card card-modern border-0 shadow-sm">
                <div class="card-body text-center py-5 text-muted">
                    <i class="bi bi-calendar-check fs-1 d-block mb-2 opacity-50"></i>
                    Silakan pilih <strong>Kelas</strong> di atas untuk mengisi kehadiran dan catatan wali kelas.
                </div>
            </div>
        @else
            <!-- Header Info Kelas, Semester, Tahun Pelajaran -->
            <div class="card card-modern border-0 shadow-sm border-top border-primary border-4 mb-4">
                <div class="card-body p-3">
                    <div class="row g-2 small">
                        <div class="col-12 col-md-4">
                            <span class="text-muted fw-semibold">KELAS:</span>
                            <span class="fw-bold text-dark ms-1">{{ $selectedKelas->nama_kelas }}</span>
                        </div>
                        <div class="col-12 col-md-4">
                            <span class="text-muted fw-semibold">SEMESTER:</span>
                            <span class="fw-bold text-primary ms-1 text-uppercase">{{ $pengaturanAktif->semester }}</span>
                        </div>
                        <div class="col-12 col-md-4">
                            <span class="text-muted fw-semibold">TAHUN PELAJARAN:</span>
                            <span class="fw-bold text-dark ms-1">{{ $pengaturanAktif->tahun_ajaran }}</span>
                        </div>
                    </div>
                </div>
            </div>

            @if ($daftarSiswa->isEmpty())
                <div class="alert alert-warning border-0 shadow-sm rounded-3">
                    <i class="bi bi-people-fill me-2"></i>
                    Belum ada siswa yang terdaftar di kelas <strong>{{ $selectedKelas->nama_kelas }}</strong> pada Tahun
                    Pelajaran aktif.
                </div>

            @else
                <form action="{{ route('kehadiran-catatan.store') }}" method="POST" id="formKehadiranCatatan">
                    @csrf
                    <input type="hidden" name="kelas_id" value="{{ $selectedKelas->kelas_id }}">

                    <div class="card card-modern border-0 shadow-sm mb-5">
                        <div
                            class="card-header bg-white border-bottom py-3 px-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                            <div class="text-muted small">
                                Isi jumlah hari tidak hadir dan catatan wali kelas. ({{ $daftarSiswa->count() }} Murid)
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                {{-- <button type="button" id="btnIsiOtomatisKosong"
                                    class="btn btn-sparkle btn-sm px-3 py-2 fw-semibold shadow-sm rounded-3">
                                    <i class="bi bi-stars text-primary me-1"></i> Isi catatan otomatis (yang kosong)
                                </button> --}}
                                <a href="{{ route('kehadiran-catatan.template', ['kelas_id' => $selectedKelas->kelas_id]) }}"
                                    class="btn btn-light border btn-sm px-3 py-2 fw-semibold text-dark rounded-3">
                                    <i class="bi bi-download me-1"></i> Export / Template Excel
                                </a>
                                <button type="button"
                                    class="btn btn-success btn-sm px-3 py-2 fw-semibold shadow-sm rounded-3"
                                    data-bs-toggle="modal" data-bs-target="#modalUploadKehadiran">
                                    <i class="bi bi-upload me-1"></i> Unggah Excel
                                </button>
                            </div>
                        </div>

                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0 small">
                                    <thead class="table-light text-secondary text-uppercase">
                                        <tr>
                                            <th class="ps-4 py-3" style="min-width: 220px;">Murid</th>
                                            <th class="text-center py-3" style="width: 95px;">Sakit</th>
                                            <th class="text-center py-3" style="width: 95px;">Izin</th>
                                            <th class="text-center py-3" style="width: 110px;">Tanpa Ket.</th>
                                            <th class="py-3 pe-4" style="min-width: 340px;">Catatan Wali Kelas</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($daftarSiswa as $idx => $ak)
                                            @php
                                                $siswa = $ak->siswa;
                                                $existing = $dataExisting->get($siswa->id);
                                            @endphp
                                            <tr class="baris-kehadiran" data-nama="{{ $siswa->nama_lengkap }}">
                                                <td class="ps-4">
                                                    <div class="fw-bold text-dark">{{ $idx + 1 }}.
                                                        {{ $siswa->nama_lengkap }}</div>
                                                    <div class="text-muted" style="font-size: 0.75rem;">NIS:
                                                        {{ $siswa->nis ?? '-' }}</div>
                                                </td>
                                                <td class="text-center">
                                                    <input type="number" min="0" max="365"
                                                        name="data[{{ $siswa->id }}][sakit]"
                                                        class="form-control form-control-sm mx-auto input-absen input-sakit input-track"
                                                        value="{{ $existing ? $existing->sakit : '' }}" placeholder="0">
                                                </td>
                                                <td class="text-center">
                                                    <input type="number" min="0" max="365"
                                                        name="data[{{ $siswa->id }}][izin]"
                                                        class="form-control form-control-sm mx-auto input-absen input-izin input-track"
                                                        value="{{ $existing ? $existing->izin : '' }}" placeholder="0">
                                                </td>
                                                <td class="text-center">
                                                    <input type="number" min="0" max="365"
                                                        name="data[{{ $siswa->id }}][tanpa_keterangan]"
                                                        class="form-control form-control-sm mx-auto input-absen input-alpha input-track"
                                                        value="{{ $existing ? $existing->tanpa_keterangan : '' }}"
                                                        placeholder="0">
                                                </td>
                                                <td class="pe-4">
                                                    <div class="d-flex align-items-start gap-2">
                                                        <textarea name="data[{{ $siswa->id }}][catatan_wali_kelas]"
                                                            class="form-control form-control-sm input-catatan input-track" rows="3"
                                                            placeholder="Tulis catatan perkembangan peserta didik...">{{ $existing->catatan_wali_kelas ?? '' }}</textarea>
                                                        <button type="button"
                                                            class="btn btn-sparkle btn-sm px-2 py-2 rounded-3 btn-generate-satu"
                                                            title="Buat catatan otomatis">
                                                            <i class="bi bi-stars text-primary"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Sticky Bottom Bar Simpan -->
                    <div class="card border-0 shadow-lg rounded-3 sticky-bottom mb-3"
                        style="background-color: #0f172a; bottom: 15px; z-index: 1020;">
                        <div class="card-body py-3 px-4 d-flex justify-content-between align-items-center">
                            <div class="text-white small fw-semibold" id="statusSimpanKehadiran">
                                <i class="bi bi-check-circle text-success me-1"></i> Siap menyimpan kehadiran & catatan
                            </div>
                            <button type="submit" class="btn btn-primary px-4 fw-bold shadow-sm">
                                <i class="bi bi-floppy-fill me-1"></i> Simpan kehadiran & catatan
                            </button>
                        </div>
                    </div>
                </form>
                                <!-- MODAL UNGGAH EXCEL KEHADIRAN & CATATAN -->
                <div class="modal fade" id="modalUploadKehadiran" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <form action="{{ route('kehadiran-catatan.import') }}" method="POST" enctype="multipart/form-data"
                            class="modal-content border-0 shadow-lg rounded-4">
                            @csrf
                            <input type="hidden" name="kelas_id" value="{{ $selectedKelas->kelas_id }}">

                            <div class="modal-header bg-success text-white py-3 px-4">
                                <h6 class="modal-title fw-bold mb-0"><i
                                        class="bi bi-file-earmark-excel-fill me-2"></i>Unggah Excel Kehadiran & Catatan</h6>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body p-4 text-center">
                                <i class="bi bi-cloud-arrow-up-fill text-success d-block mb-3" style="font-size: 3rem;"></i>
                                <input type="file" name="file_excel" class="form-control mb-2" accept=".xlsx,.xls,.csv"
                                    required>
                                <div class="small text-muted">
                                    Gunakan file dari tombol <strong>Export / Template Excel</strong> agar NIS & Nama
                                    Peserta Didik cocok otomatis.
                                </div>
                            </div>
                            <div class="modal-footer bg-light py-3 px-4">
                                <button type="button" class="btn btn-light border px-4"
                                    data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-success px-4 fw-semibold">
                                    <i class="bi bi-upload me-1"></i> Unggah & Impor
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif
        @endif
    @endif
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
    <script>
        // 1. Tom Select Pencarian Kelas
        if (document.getElementById('kelas_id')) {
            new TomSelect('#kelas_id', {
                create: false,
                allowEmptyOption: false,
                placeholder: 'Cari & pilih kelas...',
                sortField: {
                    field: 'text',
                    direction: 'asc'
                }
            });
        }

        // 2. Generator Catatan Wali Kelas Otomatis
        const statusBar = document.getElementById('statusSimpanKehadiran');

        function tandaiPerubahan() {
            if (statusBar) {
                statusBar.innerHTML =
                    `<i class="bi bi-exclamation-circle text-warning me-1"></i> Ada perubahan yang belum disimpan`;
            }
        }

        function buatCatatanOtomatis(namaLengkap, alphaCount) {
            // Ambil nama depan (kata pertama)
            const namaDepan = (namaLengkap || '').trim().split(/\s+/)[0] || 'Siswa';

            if (alphaCount >= 4) {
                return `Ananda ${namaDepan} memiliki potensi yang baik dalam belajar. Mohon tingkatkan kedisiplinan kehadiran di sekolah agar proses belajar dan capaian akademikmu semakin optimal.`;
            }

            const templateBaik = [
                `Ananda ${namaDepan} sudah belajar dengan baik. Terus tingkatkan rasa ingin tahu dan kebiasaan membaca agar capaianmu semakin optimal.`,
                `Ananda ${namaDepan} menunjukkan sikap belajar yang positif dan semangat yang baik. Pertahankan kedisiplinan dan terus kembangkan potensimu di semester berikutnya.`,
                `Ananda ${namaDepan} mampu mengikuti kegiatan pembelajaran dengan baik. Tetap konsisten dalam berlatih dan aktif berdiskusi agar prestasimu semakin meningkat.`
            ];

            const randomIdx = Math.floor(Math.random() * templateBaik.length);
            return templateBaik[randomIdx];
        }

        // Klik tombol sparkle per baris siswa
        document.querySelectorAll('.btn-generate-satu').forEach(btn => {
            btn.addEventListener('click', function() {
                const row = this.closest('.baris-kehadiran');
                const nama = row.dataset.nama;
                const alpha = parseInt(row.querySelector('.input-alpha').value) || 0;
                const textarea = row.querySelector('.input-catatan');

                textarea.value = buatCatatanOtomatis(nama, alpha);
                tandaiPerubahan();
            });
        });

        // Klik tombol "Isi catatan otomatis (yang kosong)"
        const btnIsiKosong = document.getElementById('btnIsiOtomatisKosong');
        if (btnIsiKosong) {
            btnIsiKosong.addEventListener('click', function() {
                let terisi = 0;
                document.querySelectorAll('.baris-kehadiran').forEach(row => {
                    const textarea = row.querySelector('.input-catatan');
                    if (textarea.value.trim() === '') {
                        const nama = row.dataset.nama;
                        const alpha = parseInt(row.querySelector('.input-alpha').value) || 0;
                        textarea.value = buatCatatanOtomatis(nama, alpha);
                        terisi++;
                    }
                });

                if (terisi > 0) {
                    tandaiPerubahan();
                    Swal.fire({
                        icon: 'success',
                        title: 'Catatan Terisi!',
                        text: `${terisi} catatan wali kelas yang kosong berhasil diisi otomatis.`,
                        timer: 1800,
                        showConfirmButton: false
                    });
                } else {
                    Swal.fire({
                        icon: 'info',
                        title: 'Sudah Terisi Semua',
                        text: 'Tidak ada kolom catatan wali kelas yang kosong.',
                        timer: 1800,
                        showConfirmButton: false
                    });
                }
            });
        }

        // Deteksi perubahan input
        document.querySelectorAll('.input-track').forEach(el => {
            el.addEventListener('input', tandaiPerubahan);
        });
    </script>
@endpush
