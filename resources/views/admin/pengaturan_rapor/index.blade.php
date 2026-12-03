@extends('layouts.app')

@section('title', 'Pengaturan Rapor')

@section('content')
    <div class="container-fluid py-3">
        <form action="{{ route('pengaturan-rapor.update') }}" method="POST">
            @csrf

            <!-- Header Halaman -->
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                <div>
                    <h4 class="fw-bold text-dark mb-1">
                        <i class="bi bi-sliders2-vertical text-primary me-2"></i>Pengaturan Rapor
                    </h4>
                    <p class="text-muted small mb-0">
                        Tahun Pelajaran <strong>{{ $pengaturan->tahun_pelajaran ?? '-' }}</strong>
                        &bull; Semester <strong>{{ $pengaturan->semester ?? '-' }}</strong>
                    </p>
                </div>
                <button type="submit" class="btn btn-primary px-4 fw-semibold shadow-sm">
                    <i class="bi bi-floppy-fill me-1"></i> Simpan Semua Pengaturan
                </button>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger border-0 shadow-sm">
                    <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Validasi Gagal!</div>
                    <ul class="mb-0 small">
                        @foreach ($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="row g-4">
                <!-- KOLOM KIRI: Pengaturan Cetak, Tempat/Tanggal & Format Nama -->
                <div class="col-lg-5">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white border-bottom py-3 px-4">
                            <h6 class="fw-bold text-dark mb-0">
                                <i class="bi bi-printer text-primary me-2"></i>Format Cetak & Identitas Rapor
                            </h6>
                        </div>
                        <div class="card-body p-4">

                            <!-- 1. Ukuran Kertas Cetak -->
                            <div class="mb-4">
                                <label class="form-label fw-bold text-dark small text-uppercase">
                                    Ukuran Kertas Cetak Rapor
                                </label>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <input type="radio" class="btn-check" name="ukuran_kertas" id="kertasA4"
                                            value="A4"
                                            {{ old('ukuran_kertas', $pengaturanRapor->ukuran_kertas) === 'A4' ? 'checked' : '' }}>
                                        <label class="btn btn-outline-primary w-100 text-start p-3 h-100" for="kertasA4">
                                            <div class="fw-bold fs-6"><i class="bi bi-file-earmark-text me-1"></i> Kertas A4
                                            </div>
                                            <div class="small opacity-75 mt-1">210 &times; 297 mm</div>
                                        </label>
                                    </div>
                                    <div class="col-6">
                                        <input type="radio" class="btn-check" name="ukuran_kertas" id="kertasF4"
                                            value="F4"
                                            {{ old('ukuran_kertas', $pengaturanRapor->ukuran_kertas) === 'F4' ? 'checked' : '' }}>
                                        <label class="btn btn-outline-primary w-100 text-start p-3 h-100" for="kertasF4">
                                            <div class="fw-bold fs-6"><i class="bi bi-file-earmark-ruled me-1"></i> Kertas
                                                F4</div>
                                            <div class="small opacity-75 mt-1">215 &times; 330 mm (Folio)</div>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <hr class="text-muted opacity-25">

                            <!-- 2. Tempat & Tanggal Pembagian Rapor -->
                            <div class="mb-3">
                                <label for="tempat_rapor" class="form-label fw-bold text-dark small">
                                    Tempat Pembagian Rapor <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i
                                            class="bi bi-geo-alt-fill text-primary"></i></span>
                                    <input type="text" name="tempat_rapor" id="tempat_rapor" class="form-control"
                                        value="{{ old('tempat_rapor', $pengaturanRapor->tempat_rapor) }}"
                                        placeholder="Contoh: Denpasar" required>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label for="tanggal_rapor" class="form-label fw-bold text-dark small">
                                    Tanggal Pembagian Rapor <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i
                                            class="bi bi-calendar-event-fill text-primary"></i></span>
                                    <input type="date" name="tanggal_rapor" id="tanggal_rapor" class="form-control"
                                        value="{{ old('tanggal_rapor', optional($pengaturanRapor->tanggal_rapor)->format('Y-m-d')) }}"
                                        required>
                                </div>
                            </div>

                            <hr class="text-muted opacity-25">

                            <!-- 3. Switch Nama Murid HURUF BESAR -->
                            <div class="p-3 rounded-3 bg-light border">
                                <div
                                    class="form-check form-switch d-flex justify-content-between align-items-center ps-0 mb-2">
                                    <label class="form-check-label fw-bold text-dark" for="switchNamaKapital">
                                        Nama Murid HURUF BESAR
                                        <span class="d-block fw-normal text-muted small">
                                            Berlaku pada Kepala Rapor & Identitas Peserta Didik
                                        </span>
                                    </label>
                                    <input class="form-check-input ms-3" type="checkbox" role="switch"
                                        id="switchNamaKapital" name="nama_kapital" value="1"
                                        style="width: 3rem; height: 1.5rem; cursor: pointer;"
                                        {{ old('nama_kapital', $pengaturanRapor->nama_kapital) ? 'checked' : '' }}>
                                </div>

                                <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-center small">
                                    <span class="text-muted">Pratinjau Tampilan:</span>
                                    <span id="previewNamaSiswa" class="fw-bold text-primary fs-6">
                                        {{ old('nama_kapital', $pengaturanRapor->nama_kapital) ? 'ADINDA PUTRI' : 'Adinda Putri' }}
                                    </span>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>

                <!-- KOLOM KANAN: Pengaturan Nomor Urut & Status Aktif Mapel per Tingkat -->
                <div class="col-lg-7">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white border-bottom py-3 px-4">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                <div>
                                    <h6 class="fw-bold text-dark mb-0">
                                        <i class="bi bi-sort-numeric-down text-primary me-2"></i>Urutan & Status Mata
                                        Pelajaran per Tingkat
                                    </h6>
                                    <small class="text-muted">Atur urutan dan aktif/nonaktif mata pelajaran untuk
                                        masing-masing tingkat kelas.</small>
                                </div>
                            </div>

                            <!-- Tab Kelas X, XI, XII -->
                            <ul class="nav nav-pills nav-fill bg-light p-1 rounded-3 border" id="tabTingkatMapel"
                                role="tablist">
                                @foreach ($tingkatList as $idx => $tingkat)
                                    @php
                                        $jumlahAktif = collect($mapelPerTingkat[$tingkat] ?? [])
                                            ->flatten(1)
                                            ->where('is_active_tingkat', true)
                                            ->count();
                                    @endphp
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link fw-bold py-2 {{ $idx === 0 ? 'active' : '' }}"
                                            id="tab-btn-{{ $tingkat }}" data-bs-toggle="pill"
                                            data-bs-target="#tab-pane-{{ $tingkat }}" type="button"
                                            role="tab">
                                            Kelas {{ $tingkat }}
                                            <span
                                                class="badge bg-white text-primary border ms-1 badge-aktif-{{ $tingkat }}">
                                                {{ $jumlahAktif }} Aktif
                                            </span>
                                        </button>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <div class="card-body p-0">
                            <div class="tab-content" id="tabTingkatMapelContent">
                                @foreach ($tingkatList as $idx => $tingkat)
                                    <div class="tab-pane fade {{ $idx === 0 ? 'show active' : '' }}"
                                        id="tab-pane-{{ $tingkat }}" role="tabpanel">
                                        <div class="table-responsive">
                                            <table class="table table-hover align-middle mb-0">
                                                <thead class="table-light text-secondary small text-uppercase">
                                                    <tr>
                                                        <th class="px-4" style="width: 105px;">No. Urut</th>
                                                        <th style="width: 130px;">Kode</th>
                                                        <th>Nama Mata Pelajaran</th>
                                                        <th class="text-center px-4" style="width: 110px;">Aktif</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @forelse ($mapelPerTingkat[$tingkat] as $kelompok => $listMapel)
                                                        <tr class="table-primary bg-opacity-10">
                                                            <td colspan="4"
                                                                class="px-4 py-2 fw-bold text-primary small text-uppercase">
                                                                <i class="bi bi-folder2-open me-1"></i>
                                                                {{ $kelompok }}
                                                            </td>
                                                        </tr>
                                                        @foreach ($listMapel as $mp)
                                                            @php
                                                                $aktif = old(
                                                                    "pengaturan_mapel.{$tingkat}.{$mp->id}.is_active",
                                                                    $mp->is_active_tingkat,
                                                                );
                                                                $urut = old(
                                                                    "pengaturan_mapel.{$tingkat}.{$mp->id}.no_urut",
                                                                    $mp->no_urut_tingkat,
                                                                );
                                                            @endphp
                                                            <tr
                                                                class="row-mapel {{ $aktif ? '' : 'opacity-50 bg-light' }}">
                                                                <td class="px-4">
                                                                    <input type="number" min="1" max="999"
                                                                        name="pengaturan_mapel[{{ $tingkat }}][{{ $mp->id }}][no_urut]"
                                                                        value="{{ $urut }}"
                                                                        class="form-control form-control-sm text-center fw-bold input-urut-mapel"
                                                                        style="width: 72px;"
                                                                        {{ $aktif ? '' : 'readonly' }}>
                                                                </td>
                                                                <td>
                                                                    <span
                                                                        class="badge bg-light text-dark border fw-semibold">
                                                                        {{ $mp->kode_mapel }}
                                                                    </span>
                                                                </td>
                                                                <td>
                                                                    <span
                                                                        class="fw-medium text-dark">{{ $mp->nama_mapel }}</span>
                                                                    @if (!empty($mp->agama))
                                                                        <span
                                                                            class="badge bg-info-subtle text-info-emphasis border border-info border-opacity-25 ms-1"
                                                                            style="font-size: 0.7rem;">
                                                                            Agama {{ $mp->agama }}
                                                                        </span>
                                                                    @endif
                                                                </td>
                                                                <td class="text-center px-4">
                                                                    <div class="form-check form-switch d-inline-block m-0">
                                                                        <input class="form-check-input toggle-aktif-mapel"
                                                                            type="checkbox" role="switch"
                                                                            data-tingkat="{{ $tingkat }}"
                                                                            name="pengaturan_mapel[{{ $tingkat }}][{{ $mp->id }}][is_active]"
                                                                            value="1"
                                                                            style="width: 2.6rem; height: 1.3rem; cursor: pointer;"
                                                                            {{ $aktif ? 'checked' : '' }}>
                                                                    </div>
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    @empty
                                                        <tr>
                                                            <td colspan="4" class="text-center py-4 text-muted">
                                                                Belum ada data mata pelajaran.
                                                            </td>
                                                        </tr>
                                                    @endforelse
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Floating Sticky Save Bar -->
            <div class="sticky-bottom mt-4" style="bottom: 1.25rem; z-index: 1020;">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-4 py-3 rounded-3 shadow-lg text-white"
                    style="background-color: #0f172a;">
                    <div class="d-flex align-items-center small fw-medium" id="statusSimpanRapor">
                        <i class="bi bi-check-circle text-success fs-6 me-2"></i>
                        <span>Siap menyimpan pengaturan rapor</span>
                    </div>
                    <button type="submit" class="btn btn-primary fw-semibold px-4 shadow-sm">
                        <i class="bi bi-floppy-fill me-2"></i> Simpan Semua Pengaturan
                    </button>
                </div>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Live preview Nama Murid HURUF BESAR
            const switchKapital = document.getElementById('switchNamaKapital');
            const previewNama = document.getElementById('previewNamaSiswa');
            // Deteksi perubahan input pada form Pengaturan Rapor
            const formRapor = document.querySelector('form[action="{{ route('pengaturan-rapor.update') }}"]');
            const statusBar = document.getElementById('statusSimpanRapor');

            if (formRapor && statusBar) {
                formRapor.addEventListener('input', function() {
                    statusBar.innerHTML = `
                <i class="bi bi-exclamation-circle-fill text-warning fs-6 me-2"></i>
                <span class="text-warning-emphasis text-white">Ada perubahan pengaturan yang belum disimpan</span>
            `;
                });
            }

            if (switchKapital && previewNama) {
                switchKapital.addEventListener('change', function() {
                    previewNama.textContent = this.checked ? 'ADINDA PUTRI' : 'Adinda Putri';
                });
            }

            @if (session('success'))
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: @json(session('success')),
                    timer: 2500,
                    showConfirmButton: false
                });
            @endif
        });
        // Toggle ON/OFF Mata Pelajaran per Tingkat
        document.querySelectorAll('.toggle-aktif-mapel').forEach(toggle => {
            toggle.addEventListener('change', function() {
                const row = this.closest('tr.row-mapel');
                const input = row.querySelector('.input-urut-mapel');
                const tingkat = this.dataset.tingkat;

                if (this.checked) {
                    row.classList.remove('opacity-50', 'bg-light');
                    if (input) input.removeAttribute('readonly');
                } else {
                    row.classList.add('opacity-50', 'bg-light');
                    if (input) input.setAttribute('readonly', 'readonly');
                }

                // Update badge jumlah mapel aktif pada tab tingkat terkait
                const totalAktif = document.querySelectorAll(
                    `.toggle-aktif-mapel[data-tingkat="${tingkat}"]:checked`).length;
                const badgeTab = document.querySelector(`.badge-aktif-${tingkat}`);
                if (badgeTab) {
                    badgeTab.textContent = `${totalAktif} Aktif`;
                }
            });
        });
    </script>
@endpush
