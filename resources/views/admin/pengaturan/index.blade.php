@extends('layouts.app')

@section('title', 'Konfigurasi Tahun Pelajaran & Rapor')

@section('content')
<!-- Header Halaman -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
    <div>
        <h4 class="fw-bold text-dark mb-1">
            <i class="bi bi-sliders text-primary me-2"></i>Konfigurasi Periode & Jenis Rapor
        </h4>
        <p class="text-muted small mb-0">Kelola riwayat Tahun Pelajaran, pembagian Semester, dan format Rapor yang aktif di aplikasi.</p>
    </div>
    <div>
        <button class="btn btn-primary btn-sm px-3 py-2 fw-semibold shadow-sm" onclick="bukaModalTambah()">
            <i class="bi bi-plus-circle-fill me-1"></i> Tambah Periode Akademik
        </button>
    </div>
</div>

<!-- Banner Info Periode Aktif Saat Ini -->
@php
    $aktif = $pengaturans->firstWhere('is_active', true);
@endphp
@if($aktif)
<div class="card card-modern border-0 mb-4 text-white overflow-hidden" style="background: linear-gradient(135deg, #045d99, #1ba0b8);">
    <div class="card-body p-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div class="d-flex align-items-center gap-3">
            <div class="bg-white text-dark rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 52px; height: 52px; font-size: 1.6rem;">
                <i class="bi bi-calendar-check-fill"></i>
            </div>
            <div>
                <span class="badge bg-white text-dark fw-bold px-3 py-1 rounded-pill mb-1">Periode Aktif Berjalan</span>
                <h4 class="fw-bold mb-0">Tahun Ajaran {{ $aktif->tahun_ajaran }} &mdash; Semester {{ $aktif->semester }}</h4>
                <small class="text-white-50">Format Nilai: {{ $aktif->jenis_rapor }}</small>
            </div>
        </div>
        <div class="badge bg-white bg-opacity-25 fs-6 px-3 py-2 border border-white border-opacity-50">
            <i class="bi bi-shield-check me-1"></i> Status: Digunakan Sistem
        </div>
    </div>
</div>
@endif

<!-- Tabel Daftar Pengaturan -->
<div class="card card-modern border-0 shadow-sm">
    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0 text-dark">Daftar Periode Akademik & Format Rapor</h6>
        <span class="badge bg-primary-subtle text-primary rounded-pill px-3">{{ $pengaturans->count() }} Periode</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small text-secondary text-uppercase">
                    <tr>
                        <th class="ps-4 py-3" style="width: 60px;">No</th>
                        <th class="py-3">Tahun Pelajaran</th>
                        <th class="py-3">Semester</th>
                        <th class="py-3">Format / Jenis Rapor</th>
                        <th class="text-center py-3">Status Aktif</th>
                        <th class="text-center pe-4 py-3" style="width: 140px;">Aksi</th>
                    </tr>
                </thead>
                <tbody class="small">
                    @forelse($pengaturans as $index => $item)
                    <tr class="{{ $item->is_active ? 'table-success bg-opacity-10' : '' }}">
                        <td class="ps-4 fw-semibold text-muted">{{ $index + 1 }}</td>
                        <td class="py-3">
                            <span class="fw-bold text-dark fs-6">{{ $item->tahun_ajaran }}</span>
                        </td>
                        <td>
                            <span class="badge {{ $item->semester == 'Ganjil' ? 'bg-primary-subtle text-primary' : 'bg-info-subtle text-info-emphasis' }} px-3 py-1">
                                Semester {{ $item->semester }}
                            </span>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border px-2 py-1">
                                <i class="bi bi-file-earmark-text text-primary me-1"></i>{{ $item->jenis_rapor }}
                            </span>
                        </td>
                        <td class="text-center">
                            @if($item->is_active)
                                <span class="badge bg-success px-3 py-1 shadow-sm">
                                    <i class="bi bi-check-circle-fill me-1"></i> AKTIF
                                </span>
                            @else
                                <form action="{{ route('pengaturan.set-aktif', $item->pengaturan_id) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-secondary btn-sm py-0 px-2" title="Jadikan Periode Aktif">
                                        <i class="bi bi-toggle-off me-1"></i> Set Aktif
                                    </button>
                                </form>
                            @endif
                        </td>
                        <td class="text-center pe-4">
                            <div class="btn-group btn-group-sm shadow-sm">
                                <button type="button" class="btn btn-light border text-primary" 
                                    onclick='bukaModalEdit(@json($item))' title="Edit Periode">
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                                @if(!$item->is_active)
                                    <form id="form-hapus-{{ $item->pengaturan_id }}" action="{{ route('pengaturan.destroy', $item->pengaturan_id) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button" class="btn btn-light border text-danger" 
                                            onclick="konfirmasiHapus('form-hapus-{{ $item->pengaturan_id }}', 'Periode TA {{ $item->tahun_ajaran }} {{ $item->semester }}')" title="Hapus Periode">
                                            <i class="bi bi-trash3"></i>
                                        </button>
                                    </form>
                                @else
                                    <button type="button" class="btn btn-light border text-muted" disabled title="Periode aktif tidak bisa dihapus">
                                        <i class="bi bi-trash3"></i>
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="bi bi-calendar-x fs-1 d-block mb-2 text-secondary opacity-50"></i>
                            Belum ada pengaturan Tahun Pelajaran. Klik tombol <strong>Tambah Periode Akademik</strong>.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL FORM TAMBAH & EDIT PENGATURAN                                       -->
<!-- ========================================================================= -->
<div class="modal fade" id="modalFormPengaturan" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="formPengaturan" action="{{ route('pengaturan.store') }}" method="POST" class="modal-content border-0 shadow-lg rounded-4">
            @csrf
            <input type="hidden" name="_method" id="formMethod" value="POST">

            <div class="modal-header bg-primary text-white py-3 px-4">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-sliders fs-5"></i>
                    <h6 class="modal-title fw-bold mb-0" id="judulModalPengaturan">Tambah Periode Akademik</h6>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body p-4 bg-light bg-opacity-50">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-body p-3 p-md-4">
                        <div class="row g-3">
                            <!-- Tahun Pelajaran -->
                            <div class="col-12">
                                <div class="form-floating">
                                    <input type="text" name="tahun_ajaran" id="tahun_ajaran" class="form-control @error('tahun_ajaran') is-invalid @enderror" placeholder="2026/2027" maxlength="9" pattern="\d{4}/\d{4}" required>
                                    <label for="tahun_ajaran">Tahun Pelajaran (Format: YYYY/YYYY) <span class="text-danger">*</span></label>
                                </div>
                                <div class="form-text small">Contoh penulisan: <strong>2026/2027</strong>.</div>
                            </div>

                            <!-- Semester (Toggle Button) -->
                            <div class="col-12">
                                <label class="form-label small fw-semibold text-muted mb-2">Semester <span class="text-danger">*</span></label>
                                <div class="btn-group w-100" role="group">
                                    <input type="radio" class="btn-check" name="semester" id="optGanjil" value="Ganjil" checked>
                                    <label class="btn btn-outline-primary" for="optGanjil"><i class="bi bi-1-circle me-1"></i> Semester Ganjil</label>

                                    <input type="radio" class="btn-check" name="semester" id="optGenap" value="Genap">
                                    <label class="btn btn-outline-primary" for="optGenap"><i class="bi bi-2-circle me-1"></i> Semester Genap</label>
                                </div>
                            </div>

                            <!-- Jenis Rapor (Toggle Button) -->
                            <div class="col-12">
                                <label class="form-label small fw-semibold text-muted mb-2">Jenis Format Rapor <span class="text-danger">*</span></label>
                                <div class="btn-group w-100" role="group">
                                    <input type="radio" class="btn-check" name="jenis_rapor" id="optMerdeka" value="Kurikulum Merdeka" checked>
                                    <label class="btn btn-outline-success" for="optMerdeka">Kurikulum Merdeka</label>

                                    <input type="radio" class="btn-check" name="jenis_rapor" id="optK13" value="Kurikulum 2013">
                                    <label class="btn btn-outline-success" for="optK13">Kurikulum 2013</label>
                                </div>
                            </div>

                            <!-- Switch Jadikan Aktif -->
                            <div class="col-12 pt-2">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" role="switch" name="is_active" id="is_active" value="1">
                                    <label class="form-check-label fw-semibold small text-dark" for="is_active">
                                        Langsung jadikan periode ini sebagai status AKTIF
                                    </label>
                                </div>
                                <div class="form-text small text-muted">Jika dicentang, periode aktif sebelumnya akan otomatis dinonaktifkan.</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer bg-white border-top py-3 px-4">
                <button type="button" class="btn btn-light border px-4" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary px-4 fw-semibold shadow-sm">
                    <i class="bi bi-shield-check me-1"></i> Simpan Pengaturan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const modalPengaturanEl = document.getElementById('modalFormPengaturan');
    const modalPengaturan   = new bootstrap.Modal(modalPengaturanEl);
    const formPengaturan    = document.getElementById('formPengaturan');

    window.bukaModalTambah = function() {
        formPengaturan.reset();
        formPengaturan.action = "{{ route('pengaturan.store') }}";
        document.getElementById('formMethod').value = "POST";
        document.getElementById('judulModalPengaturan').innerText = "Tambah Periode Akademik Baru";
        document.getElementById('optGanjil').checked = true;
        document.getElementById('optMerdeka').checked = true;
        document.getElementById('is_active').checked = false;
        modalPengaturan.show();
    };

    window.bukaModalEdit = function(data) {
        formPengaturan.reset();
        formPengaturan.action = "{{ url('pengaturan') }}/" + data.pengaturan_id;
        document.getElementById('formMethod').value = "PUT";
        document.getElementById('judulModalPengaturan').innerText = "Edit Periode: " + data.tahun_ajaran;

        document.getElementById('tahun_ajaran').value = data.tahun_ajaran;

        if (data.semester === 'Ganjil') {
            document.getElementById('optGanjil').checked = true;
        } else {
            document.getElementById('optGenap').checked = true;
        }

        if (data.jenis_rapor === 'Kurikulum Merdeka') {
            document.getElementById('optMerdeka').checked = true;
        } else {
            document.getElementById('optK13').checked = true;
        }

        document.getElementById('is_active').checked = data.is_active ? true : false;

        modalPengaturan.show();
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