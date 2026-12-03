@extends('layouts.app')

@section('title', 'Data Ekstrakurikuler')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
    <div>
        <h4 class="fw-bold text-dark mb-1">
            <i class="bi bi-trophy-fill text-primary me-2"></i>Data Ekstrakurikuler
        </h4>
        <p class="text-muted small mb-0">Kelola master data kegiatan ekstrakurikuler sekolah.</p>
    </div>

    <button type="button" class="btn btn-primary btn-sm px-3 py-2 fw-semibold shadow-sm" onclick="bukaModalTambah()">
        <i class="bi bi-plus-circle-fill me-1"></i> Tambah Ekstrakurikuler
    </button>
</div>

<div class="card card-modern border-0 shadow-sm">
    <div class="card-header bg-white border-bottom py-3 px-4">
        <form action="{{ route('ekstrakurikuler.index') }}" method="GET" class="row g-2 align-items-center">
            <div class="col-12 col-md-5">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="search" class="form-control border-start-0"
                        value="{{ $search }}" placeholder="Cari kode atau nama ekstrakurikuler...">
                    @if($search)
                        <a href="{{ route('ekstrakurikuler.index') }}" class="btn btn-outline-secondary" title="Reset Pencarian">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    @endif
                    <button type="submit" class="btn btn-primary px-3">Cari</button>
                </div>
            </div>
        </form>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light text-secondary text-uppercase">
                    <tr>
                        <th class="ps-4 py-3" style="width: 60px;">No</th>
                        <th class="py-3" style="width: 180px;">Kode Ekstra</th>
                        <th class="py-3">Nama Ekstrakurikuler</th>
                        <th class="text-center pe-4 py-3" style="width: 130px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($ekstrakurikulers as $idx => $ekstra)
                        <tr>
                            <td class="ps-4 text-muted">{{ $ekstrakurikulers->firstItem() + $idx }}</td>
                            <td>
                                <span class="badge bg-primary-subtle text-primary border border-primary border-opacity-25 font-monospace px-2 py-1">
                                    {{ $ekstra->kode_ekstra }}
                                </span>
                            </td>
                            <td class="fw-semibold text-dark">{{ $ekstra->nama_ekstra }}</td>
                            <td class="text-center pe-4">
                                <div class="d-inline-flex gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-warning text-dark"
                                        onclick='bukaModalEdit(@json($ekstra))' title="Edit">
                                        <i class="bi bi-pencil-square"></i>
                                    </button>
                                    <form id="form-hapus-ekstra-{{ $ekstra->id }}" action="{{ route('ekstrakurikuler.destroy', $ekstra->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button" class="btn btn-sm btn-outline-danger"
                                            onclick="konfirmasiHapus('form-hapus-ekstra-{{ $ekstra->id }}', '{{ addslashes($ekstra->nama_ekstra) }}')" title="Hapus">
                                            <i class="bi bi-trash3"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-5 text-muted">
                                <i class="bi bi-trophy fs-2 d-block mb-2 opacity-50"></i>
                                Belum ada data ekstrakurikuler.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($ekstrakurikulers->hasPages())
        <div class="card-footer bg-white border-top py-3 px-4">
            {{ $ekstrakurikulers->links() }}
        </div>
    @endif
</div>

<!-- MODAL TAMBAH & EDIT EKSTRAKURIKULER -->
<div class="modal fade" id="modalEkstra" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="formEkstra" action="{{ route('ekstrakurikuler.store') }}" method="POST" class="modal-content border-0 shadow-lg rounded-4">
            @csrf
            <input type="hidden" name="_method" id="methodEkstra" value="POST">

            <div class="modal-header bg-primary text-white py-3 px-4">
                <h6 class="modal-title fw-bold mb-0" id="judulModalEkstra">
                    <i class="bi bi-plus-circle-fill me-2"></i>Tambah Ekstrakurikuler
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4 bg-light bg-opacity-50">
                <div class="mb-3">
                    <label for="kode_ekstra" class="form-label small fw-bold">Kode Ekstrakurikuler <span class="text-danger">*</span></label>
                    <input type="text" name="kode_ekstra" id="kode_ekstra" class="form-control text-uppercase"
                        placeholder="mis. EKS-01 atau PRAMUKA" maxlength="30" required>
                </div>
                <div class="mb-0">
                    <label for="nama_ekstra" class="form-label small fw-bold">Nama Ekstrakurikuler <span class="text-danger">*</span></label>
                    <input type="text" name="nama_ekstra" id="nama_ekstra" class="form-control"
                        placeholder="mis. Pramuka, Basket, Futsal, Tari Bali" maxlength="150" required>
                </div>
            </div>
            <div class="modal-footer bg-white border-top py-3 px-4">
                <button type="button" class="btn btn-light border px-4" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary px-4 fw-semibold">
                    <i class="bi bi-floppy-fill me-1"></i> Simpan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const modalEkstra = new bootstrap.Modal(document.getElementById('modalEkstra'));
    const formEkstra  = document.getElementById('formEkstra');

    window.bukaModalTambah = function() {
        formEkstra.reset();
        formEkstra.action = "{{ route('ekstrakurikuler.store') }}";
        document.getElementById('methodEkstra').value = 'POST';
        document.getElementById('judulModalEkstra').innerHTML = '<i class="bi bi-plus-circle-fill me-2"></i>Tambah Ekstrakurikuler';
        modalEkstra.show();
    };

    window.bukaModalEdit = function(data) {
        formEkstra.reset();
        formEkstra.action = "{{ url('ekstrakurikuler') }}/" + data.id;
        document.getElementById('methodEkstra').value = 'PUT';
        document.getElementById('judulModalEkstra').innerHTML = '<i class="bi bi-pencil-square me-2"></i>Edit Ekstrakurikuler';

        document.getElementById('kode_ekstra').value = data.kode_ekstra;
        document.getElementById('nama_ekstra').value = data.nama_ekstra;
        modalEkstra.show();
    };
</script>
@endpush