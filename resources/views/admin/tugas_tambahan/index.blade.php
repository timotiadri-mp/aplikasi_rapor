@extends('layouts.app')

@section('title', 'Master Tugas Tambahan Guru')

@section('content')
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">

<div class="container-fluid py-3">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-briefcase-fill text-primary me-2"></i>Master Tugas Tambahan & Hak Akses Modul
            </h4>
            <p class="text-muted small mb-0">
                Kelola jabatan tugas tambahan guru (seperti Wakil Kepala Sekolah) beserta modul yang dapat diakses.
            </p>
        </div>
        <button type="button" class="btn btn-primary fw-semibold px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalTambahTugas">
            <i class="bi bi-plus-circle-fill me-1"></i>Tambah Tugas Tambahan
        </button>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert">
            <ul class="mb-0 small">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card card-modern border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4" width="55">No</th>
                        <th>Nama Tugas Tambahan</th>
                        <th>Guru Pemegang Tugas</th>
                        <th>Modul yang Diizinkan</th>
                        <th class="text-center" width="100">Status</th>
                        <th class="text-center pe-4" width="130">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($daftarTugas as $idx => $tugas)
                        @php
                            $aksesKeys = $tugas->hak_akses_modul ?? [];
                            $guruIds   = $tugas->gurus->pluck('id')->map(fn($id) => (string) $id)->values();
                        @endphp
                        <tr>
                            <td class="ps-4 text-muted">{{ $idx + 1 }}</td>
                            <td>
                                <div class="fw-bold text-dark">{{ $tugas->nama_tugas }}</div>
                                @if($tugas->kode_tugas)
                                    <span class="badge bg-light text-secondary border small">{{ $tugas->kode_tugas }}</span>
                                @endif
                                @if($tugas->keterangan)
                                    <div class="small text-muted mt-1">{{ $tugas->keterangan }}</div>
                                @endif
                            </td>
                            <td>
                                @if($tugas->gurus->isNotEmpty())
                                    <div class="d-flex flex-wrap gap-1">
                                        @foreach($tugas->gurus as $g)
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle fw-normal">
                                                {{ $g->nama_lengkap }}
                                            </span>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-muted small fst-italic">Belum ditetapkan</span>
                                @endif
                            </td>
                            <td>
                                @if(!empty($aksesKeys))
                                    <div class="d-flex flex-wrap gap-1">
                                        @foreach($aksesKeys as $key)
                                            @if(isset($daftarModul[$key]))
                                                <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle fw-normal">
                                                    {{ $daftarModul[$key]['label'] }}
                                                </span>
                                            @endif
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-muted small">Tidak ada modul khusus</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($tugas->is_active)
                                    <span class="badge bg-success-subtle text-success">Aktif</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary">Nonaktif</span>
                                @endif
                            </td>
                            <td class="text-center pe-4">
                                <button type="button"
                                    class="btn btn-sm btn-warning text-dark btn-edit-tugas"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalEditTugas"
                                    data-url="{{ route('tugas-tambahan.update', $tugas->id) }}"
                                    data-nama="{{ $tugas->nama_tugas }}"
                                    data-kode="{{ $tugas->kode_tugas ?? '' }}"
                                    data-keterangan="{{ $tugas->keterangan ?? '' }}"
                                    data-active="{{ $tugas->is_active ? '1' : '0' }}"
                                    data-moduls='@json($aksesKeys)'
                                    data-gurus='@json($guruIds)'>
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                                <form action="{{ route('tugas-tambahan.destroy', $tugas->id) }}" method="POST" class="d-inline"
                                    onsubmit="return confirm('Hapus tugas tambahan {{ addslashes($tugas->nama_tugas) }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="bi bi-trash3"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="bi bi-briefcase fs-2 d-block mb-2 opacity-50"></i>
                                Belum ada data Tugas Tambahan. Klik <strong>Tambah Tugas Tambahan</strong> untuk membuat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL TAMBAH TUGAS TAMBAHAN -->
<div class="modal fade" id="modalTambahTugas" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form action="{{ route('tugas-tambahan.store') }}" method="POST" class="modal-content border-0 shadow">
            @csrf
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-plus-circle me-2"></i>Tambah Tugas Tambahan Baru</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3 mb-3">
                    <div class="col-md-8">
                        <label class="form-label fw-semibold">Nama Tugas Tambahan <span class="text-danger">*</span></label>
                        <input type="text" name="nama_tugas" class="form-control" placeholder="Contoh: Wakil Kepala Sekolah Bidang Kurikulum" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Kode Jabatan</label>
                        <input type="text" name="kode_tugas" class="form-control" placeholder="mis. WAKA_KURIKULUM">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Pilih Guru Pemegang Tugas (Bisa Lebih dari 1)</label>
                        <select name="guru_ids[]" id="tambah_guru_ids" class="form-select" multiple>
                            @foreach($daftarGuru as $g)
                                <option value="{{ $g->id }}">{{ $g->nama_lengkap }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Keterangan</label>
                        <input type="text" name="keterangan" class="form-control" placeholder="Opsional: uraian singkat tugas">
                    </div>
                </div>

                <label class="form-label fw-bold text-primary mb-2">
                    <i class="bi bi-shield-check me-1"></i>Pilih Modul yang Dapat Diakses:
                </label>
                <div class="row g-2 border rounded-3 p-3 bg-light">
                    @foreach($daftarModul as $key => $mod)
                        <div class="col-md-6">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="hak_akses_modul[]" value="{{ $key }}" id="add_mod_{{ $key }}">
                                <label class="form-check-label small" for="add_mod_{{ $key }}">
                                    <i class="bi {{ $mod['icon'] }} text-primary me-1"></i>
                                    <strong>{{ $mod['label'] }}</strong>
                                    <span class="text-muted">({{ $mod['kategori'] }})</span>
                                </label>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary fw-semibold">Simpan Tugas Tambahan</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL EDIT TUGAS TAMBAHAN -->
<div class="modal fade" id="modalEditTugas" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form id="formEditTugas" method="POST" action="" class="modal-content border-0 shadow">
            @csrf
            @method('PUT')
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square text-primary me-2"></i>Edit Tugas Tambahan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3 mb-3">
                    <div class="col-md-8">
                        <label class="form-label fw-semibold">Nama Tugas Tambahan <span class="text-danger">*</span></label>
                        <input type="text" name="nama_tugas" id="edit_nama_tugas" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Kode Jabatan</label>
                        <input type="text" name="kode_tugas" id="edit_kode_tugas" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Guru Pemegang Tugas</label>
                        <select name="guru_ids[]" id="edit_guru_ids" class="form-select" multiple>
                            @foreach($daftarGuru as $g)
                                <option value="{{ $g->id }}">{{ $g->nama_lengkap }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label fw-semibold">Keterangan</label>
                        <input type="text" name="keterangan" id="edit_keterangan" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Status</label>
                        <select name="is_active" id="edit_is_active" class="form-select">
                            <option value="1">Aktif</option>
                            <option value="0">Nonaktif</option>
                        </select>
                    </div>
                </div>

                <label class="form-label fw-bold text-primary mb-2">
                    <i class="bi bi-shield-check me-1"></i>Modul yang Dapat Diakses:
                </label>
                <div class="row g-2 border rounded-3 p-3 bg-light">
                    @foreach($daftarModul as $key => $mod)
                        <div class="col-md-6">
                            <div class="form-check">
                                <input class="form-check-input edit-modul-checkbox" type="checkbox" name="hak_akses_modul[]" value="{{ $key }}" id="edit_mod_{{ $key }}">
                                <label class="form-check-label small" for="edit_mod_{{ $key }}">
                                    <i class="bi {{ $mod['icon'] }} text-primary me-1"></i>
                                    <strong>{{ $mod['label'] }}</strong>
                                    <span class="text-muted">({{ $mod['kategori'] }})</span>
                                </label>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary fw-semibold">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    new TomSelect('#tambah_guru_ids', { plugins: ['remove_button'], placeholder: 'Pilih guru...' });
    const tsEditGuru = new TomSelect('#edit_guru_ids', { plugins: ['remove_button'], placeholder: 'Pilih guru...' });

    const formEdit = document.getElementById('formEditTugas');
    document.querySelectorAll('.btn-edit-tugas').forEach(btn => {
        btn.addEventListener('click', function () {
            formEdit.action = this.dataset.url;
            document.getElementById('edit_nama_tugas').value = this.dataset.nama || '';
            document.getElementById('edit_kode_tugas').value = this.dataset.kode || '';
            document.getElementById('edit_keterangan').value = this.dataset.keterangan || '';
            document.getElementById('edit_is_active').value  = this.dataset.active || '1';

            const moduls = JSON.parse(this.dataset.moduls || '[]');
            document.querySelectorAll('.edit-modul-checkbox').forEach(cb => {
                cb.checked = moduls.includes(cb.value);
            });

            const gurus = JSON.parse(this.dataset.gurus || '[]');
            tsEditGuru.clear(true);
            tsEditGuru.setValue(gurus, true);
        });
    });
});
</script>
@endsection