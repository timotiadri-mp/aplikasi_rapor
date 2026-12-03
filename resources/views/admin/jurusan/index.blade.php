@extends('layouts.app')

@section('title', 'Manajemen Data Jurusan')

@section('content')
<!-- Header Halaman -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
    <div>
        <h4 class="fw-bold text-dark mb-1">
            <i class="bi bi-diagram-3-fill text-primary me-2"></i>Data Spektrum Keahlian (Jurusan)
        </h4>
        <p class="text-muted small mb-0">Kelola Bidang Keahlian, Program Keahlian, dan Konsentrasi Keahlian sesuai Kurikulum Merdeka.</p>
    </div>
    <div>
        <button class="btn btn-primary btn-sm px-3 py-2 fw-semibold shadow-sm" onclick="bukaModalTambah()">
            <i class="bi bi-plus-circle-fill me-1"></i> Tambah Jurusan Baru
        </button>
    </div>
</div>

<!-- Ringkasan Statistik Jurusan -->
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-4">
        <div class="card card-modern p-3">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                    <i class="bi bi-layers-fill"></i>
                </div>
                <div>
                    <div class="text-muted small">Bidang Keahlian</div>
                    <h5 class="fw-bold mb-0 text-dark">{{ $jurusans->pluck('bidang_keahlian')->unique()->count() }} Bidang</h5>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-4">
        <div class="card card-modern p-3">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon bg-info bg-opacity-10 text-info">
                    <i class="bi bi-collection-fill"></i>
                </div>
                <div>
                    <div class="text-muted small">Program Keahlian</div>
                    <h5 class="fw-bold mb-0 text-dark">{{ $jurusans->pluck('program_keahlian')->unique()->count() }} Program</h5>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-4">
        <div class="card card-modern p-3">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon bg-success bg-opacity-10 text-success">
                    <i class="bi bi-diagram-3-fill"></i>
                </div>
                <div>
                    <div class="text-muted small">Total Konsentrasi Keahlian</div>
                    <h5 class="fw-bold mb-0 text-dark">{{ $jurusans->count() }} Jurusan</h5>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Tabel Daftar Jurusan -->
<div class="card card-modern border-0 shadow-sm">
    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0 text-dark">Daftar Spektrum & Konsentrasi Keahlian</h6>
        <span class="badge bg-primary-subtle text-primary rounded-pill px-3">{{ $jurusans->count() }} Data</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small text-secondary text-uppercase">
                    <tr>
                        <th class="ps-4 py-3" style="width: 60px;">No</th>
                        <th class="py-3">Bidang Keahlian</th>
                        <th class="py-3">Program Keahlian</th>
                        <th class="py-3">Konsentrasi Keahlian</th>
                        <th class="text-center py-3">Jumlah Kelas</th>
                        <th class="text-center pe-4 py-3" style="width: 130px;">Aksi</th>
                    </tr>
                </thead>
                <tbody class="small">
                    @forelse($jurusans as $index => $item)
                    <tr>
                        <td class="ps-4 fw-semibold text-muted">{{ $index + 1 }}</td>
                        <td class="py-3">
                            <span class="badge bg-light text-secondary border px-2 py-1">
                                <i class="bi bi-folder2-open text-primary me-1"></i>{{ $item->bidang_keahlian }}
                            </span>
                        </td>
                        <td>
                            <div class="fw-medium text-dark">{{ $item->program_keahlian }}</div>
                        </td>
                        <td>
                            <div class="fw-bold text-primary fs-6">{{ $item->konsentrasi_keahlian }}</div>
                        </td>
                        <td class="text-center">
                            @if($item->kelas_count > 0)
                                <span class="badge bg-success-subtle text-success rounded-pill px-3 py-1">
                                    <i class="bi bi-door-open-fill me-1"></i>{{ $item->kelas_count }} Rombel
                                </span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary rounded-pill px-3 py-1">
                                    0 Rombel
                                </span>
                            @endif
                        </td>
                        <td class="text-center pe-4">
                            <div class="btn-group btn-group-sm shadow-sm">
                                <button type="button" class="btn btn-light border text-primary" 
                                    onclick='bukaModalEdit(@json($item))' title="Edit Jurusan">
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                                <form id="form-hapus-{{ $item->jurusan_id }}" action="{{ route('jurusan.destroy', $item->jurusan_id) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="button" class="btn btn-light border text-danger" 
                                        onclick="konfirmasiHapus('form-hapus-{{ $item->jurusan_id }}', 'Jurusan {{ addslashes($item->konsentrasi_keahlian) }}')" title="Hapus Jurusan">
                                        <i class="bi bi-trash3"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="bi bi-diagram-3 fs-1 d-block mb-2 text-secondary opacity-50"></i>
                            Belum ada data Jurusan. Silakan klik tombol <strong>Tambah Jurusan Baru</strong>.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL FORM TAMBAH & EDIT JURUSAN (ELEGAN, RESPONSIF & VALIDASI KETAT)     -->
<!-- ========================================================================= -->
<div class="modal fade" id="modalFormJurusan" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form id="formJurusan" action="{{ route('jurusan.store') }}" method="POST" class="modal-content border-0 shadow-lg rounded-4">
            @csrf
            <input type="hidden" name="_method" id="formMethod" value="POST">

            <div class="modal-header bg-primary text-white py-3 px-4">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-diagram-3-fill fs-5"></i>
                    <h6 class="modal-title fw-bold mb-0" id="judulModalJurusan">Tambah Spektrum Keahlian (Jurusan)</h6>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body p-4 bg-light bg-opacity-50">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-body p-3 p-md-4">
                        <h6 class="fw-bold text-primary mb-3 pb-2 border-bottom">
                            <i class="bi bi-bookmark-star-fill me-2"></i>Hierarki Spektrum Keahlian SMK
                        </h6>

                        <div class="row g-3">
                            <!-- 1. Bidang Keahlian (Dilengkapi Datalist Saran Otomatis) -->
                            <div class="col-12">
                                <div class="form-floating">
                                    <input type="text" name="bidang_keahlian" id="bidang_keahlian" list="listBidang" class="form-control @error('bidang_keahlian') is-invalid @enderror" value="{{ old('bidang_keahlian') }}" placeholder="Bidang Keahlian" maxlength="100" required>
                                    <label for="bidang_keahlian">1. Bidang Keahlian <span class="text-danger">*</span></label>
                                    <datalist id="listBidang">
                                        <option value="Teknologi Informasi">
                                        <option value="Teknologi Manufaktur dan Rekayasa">
                                        <option value="Energi dan Pertambangan">
                                        <option value="Teknologi Konstruksi dan Bangunan">
                                        <option value="Bisnis dan Manajemen">
                                        <option value="Pariwisata">
                                        <option value="Seni dan Ekonomi Kreatif">
                                        <option value="Kesehatan dan Pekerjaan Sosial">
                                    </datalist>
                                </div>
                                <div class="form-text small">Contoh: <strong>Teknologi Informasi</strong> atau <strong>Pariwisata</strong>.</div>
                            </div>

                            <!-- 2. Program Keahlian -->
                            <div class="col-12">
                                <div class="form-floating">
                                    <input type="text" name="program_keahlian" id="program_keahlian" list="listProgram" class="form-control @error('program_keahlian') is-invalid @enderror" value="{{ old('program_keahlian') }}" placeholder="Program Keahlian" maxlength="100" required>
                                    <label for="program_keahlian">2. Program Keahlian <span class="text-danger">*</span></label>
                                    <datalist id="listProgram">
                                        <option value="Pengembangan Perangkat Lunak dan Gim">
                                        <option value="Teknik Jaringan Komputer dan Telekomunikasi">
                                        <option value="Desain Komunikasi Visual">
                                        <option value="Akuntansi dan Keuangan Lembaga">
                                        <option value="Manajemen Perkantoran dan Layanan Bisnis">
                                        <option value="Perhotelan">
                                        <option value="Kuliner">
                                        <option value="Teknik Otomotif">
                                    </datalist>
                                </div>
                                <div class="form-text small">Contoh: <strong>Pengembangan Perangkat Lunak dan Gim (PPLG)</strong>.</div>
                            </div>

                            <!-- 3. Konsentrasi Keahlian -->
                            <div class="col-12">
                                <div class="form-floating">
                                    <input type="text" name="konsentrasi_keahlian" id="konsentrasi_keahlian" class="form-control @error('konsentrasi_keahlian') is-invalid @enderror" value="{{ old('konsentrasi_keahlian') }}" placeholder="Konsentrasi Keahlian" maxlength="100" required>
                                    <label for="konsentrasi_keahlian">3. Konsentrasi Keahlian (Spesialisasi Jurusan) <span class="text-danger">*</span></label>
                                </div>
                                <div class="form-text small">Contoh: <strong>Rekayasa Perangkat Lunak (RPL)</strong> atau <strong>Teknik Komputer dan Jaringan (TKJ)</strong>.</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer bg-white border-top py-3 px-4">
                <button type="button" class="btn btn-light border px-4" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary px-4 fw-semibold shadow-sm">
                    <i class="bi bi-shield-check me-1"></i> Validasi & Simpan Jurusan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const modalJurusanEl = document.getElementById('modalFormJurusan');
    const modalJurusan   = new bootstrap.Modal(modalJurusanEl);
    const formJurusan    = document.getElementById('formJurusan');

    // Fungsi Buka Modal TAMBAH
    window.bukaModalTambah = function() {
        formJurusan.reset();
        formJurusan.action = "{{ route('jurusan.store') }}";
        document.getElementById('formMethod').value = "POST";
        document.getElementById('judulModalJurusan').innerText = "Tambah Spektrum Keahlian (Jurusan) Baru";
        modalJurusan.show();
    };

    // Fungsi Buka Modal EDIT
    window.bukaModalEdit = function(data) {
        formJurusan.reset();
        formJurusan.action = "{{ url('jurusan') }}/" + data.jurusan_id;
        document.getElementById('formMethod').value = "PUT";
        document.getElementById('judulModalJurusan').innerText = "Edit Jurusan: " + data.konsentrasi_keahlian;

        document.getElementById('bidang_keahlian').value      = data.bidang_keahlian;
        document.getElementById('program_keahlian').value     = data.program_keahlian;
        document.getElementById('konsentrasi_keahlian').value = data.konsentrasi_keahlian;

        modalJurusan.show();
    };

    // Peringatan SweetAlert2 jika ada error validasi form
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