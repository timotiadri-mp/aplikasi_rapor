@extends('layouts.app')

@section('title', 'Konfigurasi Nilai & Interval KKTP')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
    <div>
        <h4 class="fw-bold text-dark mb-1">
            <i class="bi bi-sliders text-primary me-2"></i>Master Konfigurasi Nilai
        </h4>
        <p class="text-muted small mb-0">
            Atur rasio persentase nilai rapor dan interval KKTP per masing-masing guru mata pelajaran.
            @if($pengaturanAktif)
                <span class="badge bg-primary-subtle text-primary border border-primary border-opacity-25 ms-1">
                    TA {{ $pengaturanAktif->tahun_ajaran }} (Semester {{ $pengaturanAktif->semester }})
                </span>
            @endif
        </p>
    </div>
</div>

@if(!$pengaturanAktif)
    <div class="alert alert-warning border-0 shadow-sm rounded-3">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        Belum ada <strong>Tahun Pelajaran Aktif</strong>. Silakan aktifkan terlebih dahulu di menu <a href="{{ url('/pengaturan') }}" class="fw-bold">Pengaturan Rapor</a>.
    </div>
@else
    <!-- ========================================================================= -->
    <!-- PEMILIH GURU & MATA PELAJARAN                                             -->
    <!-- ========================================================================= -->
    <div class="card card-modern border-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <form action="{{ route('konfigurasi-nilai.index') }}" method="GET" class="row g-2 align-items-end">
                <div class="col-12 col-md-9">
                    <label for="guru_mapel" class="form-label small fw-bold text-dark mb-1">
                        <i class="bi bi-person-workspace text-primary me-1"></i> Pilih Guru & Mata Pelajaran
                    </label>
                    <select name="guru_mapel" id="guru_mapel" class="form-select border-primary" onchange="this.form.submit()">
                        <option value="">-- Pilih Guru & Mata Pelajaran yang Diampu --</option>
                        @foreach($daftarGuruMapel as $gm)
                            @php
                                $val = $gm->guru_id . '_' . $gm->mata_pelajaran_id;
                                $isSelected = ($selectedGuruId == $gm->guru_id && $selectedMapelId == $gm->mata_pelajaran_id);
                            @endphp
                            <option value="{{ $val }}" {{ $isSelected ? 'selected' : '' }}>
                                {{ $gm->guru->nama_lengkap ?? '-' }} &mdash; [{{ $gm->mataPelajaran->kode_mapel ?? '-' }}] {{ $gm->mataPelajaran->nama_mapel ?? '-' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <button type="submit" class="btn btn-primary w-100 fw-semibold">
                        <i class="bi bi-funnel-fill me-1"></i> Tampilkan Konfigurasi
                    </button>
                </div>
            </form>
        </div>
    </div>

    @if(!$konfigurasi)
        <div class="card card-modern border-0 shadow-sm">
            <div class="card-body text-center py-5 text-muted">
                <i class="bi bi-sliders fs-1 d-block mb-2 opacity-50"></i>
                @if($daftarGuruMapel->isEmpty())
                    Belum ada data <strong>Plotting Pembelajaran</strong> pada Tahun Pelajaran aktif.<br>
                    Silakan atur terlebih dahulu di menu <a href="{{ route('pembelajaran.index') }}" class="fw-bold">Pembelajaran (Guru)</a>.
                @else
                    Silakan pilih <strong>Guru & Mata Pelajaran</strong> di atas untuk mengatur Rasio Bobot Nilai dan Interval KKTP.
                @endif
            </div>
        </div>
    @else
        <!-- Info Guru & Mapel Aktif -->
        <div class="alert alert-primary bg-primary bg-opacity-10 border-0 shadow-sm rounded-3 mb-4 d-flex align-items-center gap-3">
            <i class="bi bi-person-badge-fill fs-3 text-primary"></i>
            <div>
                <div class="small text-muted">Konfigurasi Aktif Untuk:</div>
                <div class="fw-bold text-dark">
                    {{ $konfigurasi->guru->nama_lengkap ?? '-' }}
                    <span class="mx-1 text-muted">&bull;</span>
                    <span class="badge bg-primary font-monospace">{{ $konfigurasi->mataPelajaran->kode_mapel ?? '-' }}</span>
                    {{ $konfigurasi->mataPelajaran->nama_mapel ?? '-' }}
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- ========================================================================= -->
            <!-- BAGIAN 1: RASIO PERSENTASE NILAI (SUMATIF vs SAS TEORI/PROJECT)           -->
            <!-- ========================================================================= -->
            <div class="col-12 col-lg-5">
                <div class="card card-modern border-0 shadow-sm border-top border-primary border-4 h-100">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="fw-bold text-dark mb-0">
                            <i class="bi bi-pie-chart-fill text-primary me-2"></i>Rasio Persentase Nilai Akhir
                        </h6>
                    </div>
                    <form action="{{ route('konfigurasi-nilai.bobot', $konfigurasi->id) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="card-body p-4">
                            <p class="text-muted small mb-3">
                                Tentukan bobot perhitungan Nilai Akhir Rapor. Total kedua persentase harus tepat <strong>100%</strong>.
                            </p>

                            <!-- Bobot Rata-rata Sumatif -->
                            <div class="mb-3">
                                <label for="bobot_sumatif" class="form-label small fw-bold text-dark">
                                    Rata-rata Nilai Sumatif (%) <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <input type="number" name="bobot_sumatif" id="bobot_sumatif"
                                        class="form-control fw-bold" min="0" max="100"
                                        value="{{ old('bobot_sumatif', $konfigurasi->bobot_sumatif) }}" required>
                                    <span class="input-group-text fw-bold bg-light">%</span>
                                </div>
                            </div>

                            <!-- Bobot SAS (Teori / Project) -->
                            <div class="mb-3">
                                <label for="bobot_sas" class="form-label small fw-bold text-dark">
                                    Sumatif Akhir Semester / SAS (Teori / Project) (%) <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <input type="number" name="bobot_sas" id="bobot_sas"
                                        class="form-control fw-bold" min="0" max="100"
                                        value="{{ old('bobot_sas', $konfigurasi->bobot_sas) }}" required>
                                    <span class="input-group-text fw-bold bg-light">%</span>
                                </div>
                            </div>

                            <!-- Visualisasi Progress Bar Rasio -->
                            <div class="mb-2">
                                <div class="d-flex justify-content-between small fw-semibold mb-1">
                                    <span class="text-primary">Sumatif: <span id="labelSumatif">{{ $konfigurasi->bobot_sumatif }}</span>%</span>
                                    <span class="text-success">SAS: <span id="labelSas">{{ $konfigurasi->bobot_sas }}</span>%</span>
                                </div>
                                <div class="progress" style="height: 12px;">
                                    <div id="barSumatif" class="progress-bar bg-primary" style="width: {{ $konfigurasi->bobot_sumatif }}%"></div>
                                    <div id="barSas" class="progress-bar bg-success" style="width: {{ $konfigurasi->bobot_sas }}%"></div>
                                </div>
                            </div>

                            <!-- Status Validasi Total 100% -->
                            <div id="statusTotalBobot" class="alert alert-success py-2 px-3 small mb-0 mt-3 d-flex align-items-center gap-2">
                                <i class="bi bi-check-circle-fill"></i>
                                <span>Total Rasio: <strong id="textTotalBobot">{{ $konfigurasi->bobot_sumatif + $konfigurasi->bobot_sas }}%</strong> (Valid)</span>
                            </div>
                        </div>

                        <div class="card-footer bg-white border-top py-3 text-end">
                            <button type="submit" id="btnSimpanBobot" class="btn btn-primary btn-sm px-4 py-2 fw-semibold shadow-sm">
                                <i class="bi bi-shield-check me-1"></i> Simpan Rasio Bobot
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- ========================================================================= -->
            <!-- BAGIAN 2: INTERVAL NILAI KKTP & DESKRIPSI                                 -->
            <!-- ========================================================================= -->
            <div class="col-12 col-lg-7">
                <div class="card card-modern border-0 shadow-sm border-top border-warning border-4 h-100">
                    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold text-dark mb-0">
                            <i class="bi bi-list-ol text-warning me-2"></i>Interval Nilai KKTP & Deskripsi
                        </h6>
                        <button type="button" class="btn btn-primary btn-sm px-3 fw-semibold shadow-sm" onclick="bukaModalTambahInterval()">
                            <i class="bi bi-plus-lg me-1"></i> Tambah Interval
                        </button>
                    </div>

                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0 small">
                                <thead class="table-light text-secondary text-uppercase">
                                    <tr>
                                        <th class="text-center py-3" style="width: 90px;">Predikat</th>
                                        <th class="text-center py-3" style="width: 140px;">Interval Nilai</th>
                                        <th class="py-3">Deskripsi Awalan Rapor</th>
                                        <th class="text-center pe-3 py-3" style="width: 100px;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($konfigurasi->intervals as $item)
                                        <tr>
                                            <td class="text-center">
                                                <span class="badge bg-warning text-dark fw-bold fs-6 px-3 py-2 rounded-3 shadow-sm">
                                                    {{ $item->predikat }}
                                                </span>
                                            </td>
                                            <td class="text-center fw-bold text-dark font-monospace">
                                                {{ $item->nilai_min }} &ndash; {{ $item->nilai_max }}
                                            </td>
                                            <td class="text-dark">
                                                {{ $item->deskripsi }}
                                            </td>
                                            <td class="text-center pe-3">
                                                <div class="btn-group btn-group-sm shadow-sm">
                                                    <button type="button" class="btn btn-light border text-primary"
                                                        onclick='bukaModalEditInterval(@json($item))' title="Edit Interval">
                                                        <i class="bi bi-pencil-square"></i>
                                                    </button>
                                                    <form id="form-hapus-int-{{ $item->id }}" action="{{ route('konfigurasi-nilai.interval.destroy', $item->id) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="button" class="btn btn-light border text-danger"
                                                            onclick="konfirmasiHapus('form-hapus-int-{{ $item->id }}', 'Interval Predikat {{ $item->predikat }}')" title="Hapus">
                                                            <i class="bi bi-trash3"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center py-5 text-muted">
                                                Belum ada data interval KKTP.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="card-footer bg-light border-top py-2 px-3">
                        <div class="small text-muted">
                            <i class="bi bi-info-circle me-1"></i>
                            Deskripsi di atas akan otomatis digabungkan dengan Tujuan Pembelajaran (TP) pada cetak rapor.
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ========================================================================= -->
        <!-- MODAL TAMBAH & EDIT INTERVAL KKTP                                         -->
        <!-- ========================================================================= -->
        <div class="modal fade" id="modalInterval" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form id="formInterval" action="{{ route('konfigurasi-nilai.interval.store') }}" method="POST" class="modal-content border-0 shadow-lg rounded-4">
                    @csrf
                    <input type="hidden" name="_method" id="intervalMethod" value="POST">
                    <input type="hidden" name="konfigurasi_nilai_id" value="{{ $konfigurasi->id }}">

                    <div class="modal-header bg-primary text-white py-3 px-4">
                        <h6 class="modal-title fw-bold mb-0" id="judulModalInterval">Tambah Interval KKTP</h6>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>

                    <div class="modal-body p-4 bg-light bg-opacity-50">
                        <div class="row g-3">
                            <div class="col-12 col-md-4">
                                <div class="form-floating">
                                    <input type="text" name="predikat" id="predikat" class="form-control text-uppercase fw-bold" maxlength="5" placeholder="A" required>
                                    <label for="predikat">Predikat <span class="text-danger">*</span></label>
                                </div>
                            </div>
                            <div class="col-6 col-md-4">
                                <div class="form-floating">
                                    <input type="number" name="nilai_min" id="nilai_min" class="form-control" min="0" max="100" placeholder="0" required>
                                    <label for="nilai_min">Nilai Min <span class="text-danger">*</span></label>
                                </div>
                            </div>
                            <div class="col-6 col-md-4">
                                <div class="form-floating">
                                    <input type="number" name="nilai_max" id="nilai_max" class="form-control" min="0" max="100" placeholder="100" required>
                                    <label for="nilai_max">Nilai Max <span class="text-danger">*</span></label>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="form-floating">
                                    <textarea name="deskripsi" id="deskripsi" class="form-control" style="height: 100px;" placeholder="Deskripsi capaian" required></textarea>
                                    <label for="deskripsi">Deskripsi Capaian Kompetensi <span class="text-danger">*</span></label>
                                </div>
                                <div class="form-text small">Contoh: <em>Mencapai kompetensi Mahir dalam</em></div>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer bg-white border-top py-3 px-4">
                        <button type="button" class="btn btn-light border px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary px-4 fw-semibold shadow-sm">
                            <i class="bi bi-shield-check me-1"></i> Simpan Interval
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endif
@endsection

@push('scripts')
<script>
    // 1. Live Kalkulasi Rasio Bobot (Wajib 100%)
    const inputSumatif   = document.getElementById('bobot_sumatif');
    const inputSas       = document.getElementById('bobot_sas');
    const labelSumatif   = document.getElementById('labelSumatif');
    const labelSas       = document.getElementById('labelSas');
    const barSumatif     = document.getElementById('barSumatif');
    const barSas         = document.getElementById('barSas');
    const statusBox      = document.getElementById('statusTotalBobot');
    const btnSimpanBobot = document.getElementById('btnSimpanBobot');

    function hitungRasio() {
        if (!inputSumatif || !inputSas) return;

        const vSumatif = parseInt(inputSumatif.value) || 0;
        const vSas     = parseInt(inputSas.value) || 0;
        const total    = vSumatif + vSas;

        labelSumatif.innerText = vSumatif;
        labelSas.innerText     = vSas;
        barSumatif.style.width = Math.min(vSumatif, 100) + '%';
        barSas.style.width     = Math.min(vSas, 100) + '%';

        if (total === 100) {
            statusBox.className = 'alert alert-success py-2 px-3 small mb-0 mt-3 d-flex align-items-center gap-2';
            statusBox.innerHTML = `<i class="bi bi-check-circle-fill"></i><span>Total Rasio: <strong>100%</strong> (Valid)</span>`;
            btnSimpanBobot.disabled = false;
        } else {
            statusBox.className = 'alert alert-danger py-2 px-3 small mb-0 mt-3 d-flex align-items-center gap-2';
            statusBox.innerHTML = `<i class="bi bi-exclamation-triangle-fill"></i><span>Total Rasio: <strong>${total}%</strong> (Harus tepat 100%)</span>`;
            btnSimpanBobot.disabled = true;
        }
    }

    if (inputSumatif && inputSas) {
        inputSumatif.addEventListener('input', hitungRasio);
        inputSas.addEventListener('input', hitungRasio);
    }

    // 2. Modal CRUD Interval KKTP
    const modalIntervalEl = document.getElementById('modalInterval');
    const modalInterval   = modalIntervalEl ? new bootstrap.Modal(modalIntervalEl) : null;
    const formInterval    = document.getElementById('formInterval');

    window.bukaModalTambahInterval = function() {
        formInterval.reset();
        formInterval.action = "{{ route('konfigurasi-nilai.interval.store') }}";
        document.getElementById('intervalMethod').value = 'POST';
        document.getElementById('judulModalInterval').innerText = 'Tambah Interval KKTP';
        modalInterval.show();
    };

    window.bukaModalEditInterval = function(data) {
        formInterval.reset();
        formInterval.action = "{{ url('konfigurasi-nilai/interval') }}/" + data.id;
        document.getElementById('intervalMethod').value = 'PUT';
        document.getElementById('judulModalInterval').innerText = 'Edit Interval Predikat ' + data.predikat;

        document.getElementById('predikat').value  = data.predikat;
        document.getElementById('nilai_min').value = data.nilai_min;
        document.getElementById('nilai_max').value = data.nilai_max;
        document.getElementById('deskripsi').value = data.deskripsi;

        modalInterval.show();
    };

    @if($errors->any())
        Swal.fire({
            icon: 'warning',
            title: 'Validasi Gagal!',
            html: `<div class="text-start small"><ul class="mb-0">@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul></div>`,
            confirmButtonColor: '#2563eb'
        });
    @endif
</script>
@endpush