@extends('layouts.app')

@section('title', 'Tujuan Pembelajaran (TP)')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
    <div>
        <h4 class="fw-bold text-dark mb-1">
            <i class="bi bi-bullseye text-primary me-2"></i>Tujuan Pembelajaran (TP)
        </h4>
        <p class="text-muted small mb-0">
            Kelola lingkup materi dan tujuan pembelajaran per guru mata pelajaran & tingkat.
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
    <!-- Pemilih Guru, Mapel & Tingkat -->
    <div class="card card-modern border-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <form action="{{ route('tujuan-pembelajaran.index') }}" method="GET" class="row g-2 align-items-end">
                <div class="col-12 col-md-9">
                    <label for="pilihan" class="form-label small fw-bold text-dark mb-1">
                        <i class="bi bi-person-workspace text-primary me-1"></i> Pilih Guru, Mata Pelajaran & Tingkat
                    </label>
                    <select name="pilihan" id="pilihan" class="form-select border-primary" onchange="this.form.submit()">
                        <option value="">-- Pilih Guru & Mata Pelajaran --</option>
                        @foreach($daftarPilihan as $p)
                            <option value="{{ $p['key'] }}" {{ ($selected['key'] ?? '') == $p['key'] ? 'selected' : '' }}>
                                {{ $p['nama_guru'] }} &mdash; [{{ $p['kode_mapel'] }}] {{ $p['nama_mapel'] }} (Tingkat {{ $p['angkatan'] }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <button type="submit" class="btn btn-primary w-100 fw-semibold">
                        <i class="bi bi-funnel-fill me-1"></i> Tampilkan TP
                    </button>
                </div>
            </form>
        </div>
    </div>

    @if(!$selected)
        <div class="card card-modern border-0 shadow-sm">
            <div class="card-body text-center py-5 text-muted">
                <i class="bi bi-bullseye fs-1 d-block mb-2 opacity-50"></i>
                Silakan pilih <strong>Guru, Mata Pelajaran & Tingkat</strong> di atas untuk mengisi Tujuan Pembelajaran.
            </div>
        </div>
    @else
        <!-- FORM INPUT TUJUAN PEMBELAJARAN -->
        <form action="{{ route('tujuan-pembelajaran.sync') }}" method="POST" id="formTp">
            @csrf
            <input type="hidden" name="guru_id" value="{{ $selected['guru']->id }}">
            <input type="hidden" name="mata_pelajaran_id" value="{{ $selected['mapel']->id }}">
            <input type="hidden" name="angkatan" value="{{ $selected['angkatan'] }}">

            <div class="card card-modern border-0 shadow-sm mb-5">
                <!-- Header Mapel & Jumlah TP -->
                <div class="card-header bg-white border-bottom py-3 px-4">
                    <h5 class="fw-bold text-dark mb-1">{{ $selected['mapel']->nama_mapel }}</h5>
                    <div class="small text-muted">
                        <span class="fw-semibold text-primary">{{ $selected['guru']->nama_lengkap }}</span>
                        &bull; Tingkat {{ $selected['angkatan'] }}
                        &bull; <strong id="badgeJumlahTp">{{ $daftarTp->count() }} TP</strong>
                    </div>
                </div>

                <!-- Header Kolom -->
                <div class="card-body p-4">
                    <div class="row g-2 text-muted small fw-semibold mb-2 d-none d-md-flex">
                        <div class="col-md-1">Kode</div>
                        <div class="col-md-3">Lingkup materi</div>
                        <div class="col-md-7">Deskripsi Tujuan pembelajaran</div>
                        <div class="col-md-1 text-center">Aksi</div>
                    </div>

                    <!-- Container Baris Dinamis TP -->
                    <div id="tpContainer" class="d-flex flex-column gap-3">
                        @forelse($daftarTp as $idx => $tp)
                            <div class="row g-2 align-items-start tp-row">
                                <input type="hidden" name="tp[{{ $idx }}][id]" value="{{ $tp->id }}">
                                <div class="col-3 col-md-1">
                                    <input type="text" name="tp[{{ $idx }}][kode_tp]" class="form-control text-center fw-semibold tp-kode" value="{{ $tp->kode_tp }}" required>
                                </div>
                                <div class="col-9 col-md-3">
                                    <input type="text" name="tp[{{ $idx }}][lingkup_materi]" class="form-control tp-input" value="{{ $tp->lingkup_materi }}" placeholder="mis. Bilangan Desimal">
                                </div>
                                <div class="col-10 col-md-7">
                                    <textarea name="tp[{{ $idx }}][deskripsi_tp]" class="form-control tp-input" rows="2" placeholder="Awali dengan kata kerja, mis. menjelaskan, memahami, menganalisis, menginstal, mengoperasikan, dll   ..." required>{{ $tp->deskripsi_tp }}</textarea>
                                </div>
                                <div class="col-2 col-md-1 text-center">
                                    <button type="button" class="btn btn-outline-secondary btn-sm px-2 py-2 btn-hapus-baris" title="Hapus Baris">
                                        <i class="bi bi-trash3"></i>
                                    </button>
                                </div>
                            </div>
                        @empty
                            <!-- Default 1 baris kosong jika belum ada data -->
                            <div class="row g-2 align-items-start tp-row">
                                <div class="col-3 col-md-1">
                                    <input type="text" name="tp[0][kode_tp]" class="form-control text-center fw-semibold tp-kode" value="TP 1" required>
                                </div>
                                <div class="col-9 col-md-3">
                                    <input type="text" name="tp[0][lingkup_materi]" class="form-control tp-input" placeholder="mis. Bilangan Desimal">
                                </div>
                                <div class="col-10 col-md-7">
                                    <textarea name="tp[0][deskripsi_tp]" class="form-control tp-input" rows="2" placeholder="Awali dengan kata kerja, mis. menjelaskan, memahami, menganalisis, menginstal, mengoperasikan, dll ..." required></textarea>
                                </div>
                                <div class="col-2 col-md-1 text-center">
                                    <button type="button" class="btn btn-outline-secondary btn-sm px-2 py-2 btn-hapus-baris" title="Hapus Baris">
                                        <i class="bi bi-trash3"></i>
                                    </button>
                                </div>
                            </div>
                        @endforelse
                    </div>

                    <!-- Toolbar Aksi (Tambah, Tempel Excel, Template & Unggah) -->
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mt-4 pt-3 border-top">
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" id="btnTambahTp" class="btn btn-primary bg-primary bg-opacity-10 text-primary border-0 fw-semibold btn-sm px-3 py-2">
                                <i class="bi bi-plus-lg me-1"></i> Tambah TP
                            </button>
                            <button type="button" class="btn btn-light border btn-sm px-3 py-2 fw-semibold text-dark" data-bs-toggle="modal" data-bs-target="#modalTempelExcel">
                                <i class="bi bi-clipboard-data me-1"></i> Tempel dari Excel
                            </button>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="{{ route('tujuan-pembelajaran.template') }}" class="btn btn-light border btn-sm px-3 py-2 fw-semibold text-dark">
                                <i class="bi bi-download me-1"></i> Template TP
                            </a>
                            <button type="button" class="btn btn-light border btn-sm px-3 py-2 fw-semibold text-dark" data-bs-toggle="modal" data-bs-target="#modalUploadTp">
                                <i class="bi bi-upload me-1"></i> Unggah template TP
                            </button>
                        </div>
                    </div>

                    <div class="text-muted small mt-3">
                        Tulis tujuan dengan huruf kecil dan diawali kata kerja (menjelaskan, menyelesaikan, membuat ...). Kalimat ini otomatis dirangkai menjadi deskripsi capaian di rapor.
                    </div>
                </div>
            </div>

            <!-- STICKY BOTTOM BAR SIMPAN -->
            <div class="card border-0 shadow-lg rounded-3 sticky-bottom mb-3" style="background-color: #0f172a; bottom: 15px; z-index: 1020;">
                <div class="card-body py-3 px-4 d-flex justify-content-between align-items-center">
                    <div class="text-white small fw-semibold" id="statusSimpanText">
                        <i class="bi bi-check-circle text-success me-1"></i> Semua perubahan tersimpan
                    </div>
                    <button type="submit" class="btn btn-primary px-4 fw-bold shadow-sm">
                        <i class="bi bi-floppy-fill me-1"></i> Simpan TP
                    </button>
                </div>
            </div>
        </form>

        <!-- MODAL TEMPEL DARI EXCEL -->
        <div class="modal fade" id="modalTempelExcel" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg rounded-4">
                    <div class="modal-header bg-primary text-white py-3 px-4">
                        <h6 class="modal-title fw-bold mb-0"><i class="bi bi-clipboard-data me-2"></i>Tempel dari Excel / Google Sheets</h6>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <p class="small text-muted mb-2">
                            Salin (Copy) 2 kolom dari Excel: <strong>Kolom 1 = Lingkup Materi</strong>, <strong>Kolom 2 = Deskripsi Tujuan Pembelajaran</strong> (atau 1 kolom saja untuk Deskripsi Tujuan Pembelajaran), lalu tempel (Paste) di bawah ini:
                        </p>
                        <textarea id="inputPasteExcel" class="form-control font-monospace small" rows="7" placeholder="Teks Observasi	mengevaluasi informasi dari teks laporan hasil observasi&#10;Teks Anekdot	menginterpretasi gagasan melalui teks anekdot"></textarea>
                    </div>
                    <div class="modal-footer bg-light py-3 px-4">
                        <button type="button" class="btn btn-light border px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="button" id="btnProsesPaste" class="btn btn-primary px-4 fw-semibold">
                            <i class="bi bi-plus-circle me-1"></i> Masukkan ke Form
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL UNGGAH TEMPLATE EXCEL -->
        <div class="modal fade" id="modalUploadTp" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form action="{{ route('tujuan-pembelajaran.import') }}" method="POST" enctype="multipart/form-data" class="modal-content border-0 shadow-lg rounded-4">
                    @csrf
                    <input type="hidden" name="guru_id" value="{{ $selected['guru']->id }}">
                    <input type="hidden" name="mata_pelajaran_id" value="{{ $selected['mapel']->id }}">
                    <input type="hidden" name="angkatan" value="{{ $selected['angkatan'] }}">

                    <div class="modal-header bg-success text-white py-3 px-4">
                        <h6 class="modal-title fw-bold mb-0"><i class="bi bi-file-earmark-excel-fill me-2"></i>Unggah Template TP (Excel)</h6>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4 text-center">
                        <i class="bi bi-cloud-arrow-up-fill text-success d-block mb-3" style="font-size: 3rem;"></i>
                        <input type="file" name="file_excel" class="form-control mb-2" accept=".xlsx,.xls,.csv" required>
                        <div class="small text-muted">Format: .xlsx, .xls, .csv (Maks. 5MB)</div>
                    </div>
                    <div class="modal-footer bg-light py-3 px-4">
                        <button type="button" class="btn btn-light border px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success px-4 fw-semibold">
                            <i class="bi bi-upload me-1"></i> Unggah & Impor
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
    const tpContainer      = document.getElementById('tpContainer');
    const btnTambahTp      = document.getElementById('btnTambahTp');
    const badgeJumlahTp    = document.getElementById('badgeJumlahTp');
    const statusSimpanText = document.getElementById('statusSimpanText');

    function tandaiBelumDisimpan() {
        if (statusSimpanText) {
            statusSimpanText.innerHTML = `<i class="bi bi-exclamation-circle text-warning me-1"></i> Ada perubahan yang belum disimpan`;
        }
    }

    function perbaruiIndexDanJumlah() {
        if (!tpContainer) return;
        const rows = tpContainer.querySelectorAll('.tp-row');
        if (badgeJumlahTp) badgeJumlahTp.innerText = rows.length + ' TP';

        rows.forEach((row, idx) => {
            row.querySelectorAll('input, textarea').forEach(el => {
                if (el.name) {
                    el.name = el.name.replace(/tp\[\d+\]/, `tp[${idx}]`);
                }
            });
        });
    }

    function tambahBarisTp(lingkup = '', deskripsi = '') {
        if (!tpContainer) return;
        const idx = tpContainer.querySelectorAll('.tp-row').length;
        const row = document.createElement('div');
        row.className = 'row g-2 align-items-start tp-row';
        row.innerHTML = `
            <div class="col-3 col-md-1">
                <input type="text" name="tp[${idx}][kode_tp]" class="form-control text-center fw-semibold tp-kode" value="TP ${idx + 1}" required>
            </div>
            <div class="col-9 col-md-3">
                <input type="text" name="tp[${idx}][lingkup_materi]" class="form-control tp-input" value="${lingkup.replace(/"/g, '&quot;')}" placeholder="mis. Bilangan Desimal">
            </div>
            <div class="col-10 col-md-7">
                <textarea name="tp[${idx}][deskripsi_tp]" class="form-control tp-input" rows="2" placeholder="Awali dengan kata kerja, mis. menjelaskan, memahami, menganalisis, menginstal, mengoperasikan, dll ..." required>${deskripsi}</textarea>
            </div>
            <div class="col-2 col-md-1 text-center">
                <button type="button" class="btn btn-outline-secondary btn-sm px-2 py-2 btn-hapus-baris" title="Hapus Baris">
                    <i class="bi bi-trash3"></i>
                </button>
            </div>
        `;
        tpContainer.appendChild(row);
        perbaruiIndexDanJumlah();
        tandaiBelumDisimpan();
    }

    if (btnTambahTp) {
        btnTambahTp.addEventListener('click', () => tambahBarisTp());
    }

    if (tpContainer) {
        // Deteksi perubahan input
        tpContainer.addEventListener('input', tandaiBelumDisimpan);

        // Hapus baris TP
        tpContainer.addEventListener('click', function (e) {
            const btnHapus = e.target.closest('.btn-hapus-baris');
            if (btnHapus) {
                btnHapus.closest('.tp-row').remove();
                perbaruiIndexDanJumlah();
                tandaiBelumDisimpan();
            }
        });
    }

    // Proses Tempel dari Excel (Tab-separated)
    const btnProsesPaste = document.getElementById('btnProsesPaste');
    if (btnProsesPaste) {
        btnProsesPaste.addEventListener('click', function () {
            const raw = document.getElementById('inputPasteExcel').value.trim();
            if (!raw) return;

            const lines = raw.split(/\r?\n/);
            lines.forEach(line => {
                const cols = line.split('\t');
                if (cols.length >= 2) {
                    tambahBarisTp(cols[0].trim(), cols[1].trim());
                } else if (cols[0].trim() !== '') {
                    tambahBarisTp('', cols[0].trim());
                }
            });

            document.getElementById('inputPasteExcel').value = '';
            bootstrap.Modal.getInstance(document.getElementById('modalTempelExcel')).hide();
        });
    }
</script>
@endpush