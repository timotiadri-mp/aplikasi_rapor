@extends('layouts.app')

@section('title', 'Manajemen Kepala Sekolah')

@section('content')
    <!-- Header Halaman -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-person-vcard-fill text-primary me-2"></i>Data Kepala Sekolah
            </h4>
            <p class="text-muted small mb-0">Kelola biodata lengkap, foto profil, NIP, kontak, dan penugasan satuan
                pendidikan (Relasi 1:1).</p>
        </div>
        <div>
            <button class="btn btn-primary btn-sm px-3 py-2 fw-semibold shadow-sm" onclick="bukaModalTambah()">
                <i class="bi bi-person-plus-fill me-1"></i> Tambah Kepala Sekolah
            </button>
        </div>
    </div>

    {{-- <!-- Ringkasan Statistik -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-4">
            <div class="card card-modern p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                        <i class="bi bi-people-fill"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Total Kepala Sekolah</div>
                        <h5 class="fw-bold mb-0 text-dark">{{ $kepalaSekolahs->count() }} Orang</h5>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-4">
            <div class="card card-modern p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon bg-success bg-opacity-10 text-success">
                        <i class="bi bi-building-check"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Menjabat Aktif (1:1)</div>
                        <h5 class="fw-bold mb-0 text-dark">{{ $kepalaSekolahs->whereNotNull('sekolah')->count() }} Orang
                        </h5>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-4">
            <div class="card card-modern p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon bg-secondary bg-opacity-10 text-secondary">
                        <i class="bi bi-person-dash"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Belum Ditugaskan</div>
                        <h5 class="fw-bold mb-0 text-dark">{{ $kepalaSekolahs->whereNull('sekolah')->count() }} Orang</h5>
                    </div>
                </div>
            </div>
        </div>
    </div> --}}

    <!-- Tabel Daftar Kepala Sekolah -->
    <div class="card card-modern border-0 shadow-sm">
        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
            <h6 class="fw-bold mb-0 text-dark">Daftar Pejabat Kepala Sekolah</h6>
            <span class="badge bg-primary-subtle text-primary rounded-pill px-3">{{ $kepalaSekolahs->count() }} Data</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-secondary text-uppercase">
                        <tr>
                            <th class="ps-4 py-3" style="width: 50px;">No</th>
                            <th class="py-3 text-center">Nama</th>
                            <th class="py-3 text-center">Biodata</th>
                            <th class="py-3 text-center">Kontak & Alamat</th>
                            <th class="py-3 text-center">Status Sekolah</th>
                            <th class="text-center pe-4 py-3" style="width: 120px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        @forelse($kepalaSekolahs as $index => $item)
                            <tr>
                                <td class="ps-4 fw-semibold text-muted">{{ $index + 1 }}</td>
                                <td class="py-3">
                                    <div class="d-flex align-items-center gap-3">
                                        @if($item->foto)
                                            <img src="{{ asset('storage/' . $item->foto) }}" alt="{{ $item->nama }}"
                                                class="rounded-circle object-fit-cover border shadow-sm"
                                                style="width: 46px; height: 46px; flex-shrink: 0;">
                                        @else
                                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold shadow-sm"
                                                style="width: 46px; height: 46px; flex-shrink: 0;">
                                                {{ strtoupper(substr($item->nama, 0, 1)) }}
                                            </div>
                                        @endif
                                        <div>

                                            <!-- Nama dibuat bisa diklik untuk melihat detail -->
                                            <span><a href="javascript:void(0)"
                                                onclick="bukaModalDetail({{ $item->kepalasekolah_id }})"
                                                class="fw-bold text-dark fs-6 text-decoration-none stretched-link-">
                                                {{ $item->nama }} <i class="bi bi-info-circle text-primary ms-1"
                                                    style="font-size: 0.8rem;" title="Klik untuk lihat detail"></i>
                                            </a>
                                            </span> <br>
                                            @if($item->nip)
                                                <span class="badge bg-light text-secondary border mt-1">NIP: {{ $item->nip }}</span>
                                            @else
                                                <span class="badge bg-warning-subtle text-warning-emphasis mt-1">Non-NIP</span>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                {{-- <td class="py-3">
                                    <div class="d-flex align-items-center gap-3">
                                        @if($item->foto)
                                        <img src="{{ asset('storage/' . $item->foto) }}" alt="{{ $item->nama }}"
                                            class="rounded-circle object-fit-cover border shadow-sm"
                                            style="width: 46px; height: 46px; flex-shrink: 0;">
                                        @else
                                        <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold shadow-sm"
                                            style="width: 46px; height: 46px; flex-shrink: 0;">
                                            {{ strtoupper(substr($item->nama, 0, 1)) }}
                                        </div>
                                        @endif
                                        <div>
                                            <!-- Nama dibuat bisa diklik untuk melihat detail -->
                                            <a href="javascript:void(0)"
                                                onclick="bukaModalDetail({{ $item->kepalasekolah_id }})"
                                                class="fw-bold text-dark fs-6 text-decoration-none stretched-link-">
                                                {{ $item->nama }} <i class="bi bi-info-circle text-primary ms-1"
                                                    style="font-size: 0.8rem;" title="Klik untuk lihat detail"></i>
                                            </a>
                                            @if($item->nip)
                                            <div class="badge bg-light text-secondary border mt-1">NIP: {{ $item->nip }}</div>
                                            @else
                                            <div class="badge bg-warning-subtle text-warning-emphasis mt-1">Non-NIP</div>
                                            @endif
                                        </div>
                                    </div>
                                </td> --}}
                                <td>
                                    <div class="mb-1">
                                        <span
                                            class="badge {{ $item->jenis_kelamin == 'L' ? 'bg-info-subtle text-info-emphasis' : 'bg-danger-subtle text-danger-emphasis' }}">
                                            {{ $item->jenis_kelamin == 'L' ? 'Laki-laki' : 'Perempuan' }}
                                        </span>
                                        <span class="badge bg-secondary-subtle text-secondary ms-1">{{ $item->agama }}</span>
                                    </div>
                                    <div class="text-muted">
                                        <i
                                            class="bi bi-calendar-event me-1"></i>{{ \Carbon\Carbon::parse($item->tanggal_lahir)->translatedFormat('d F Y') }}
                                    </div>
                                </td>
                                <td style="max-width: 250px;">
                                    <div><i class="bi bi-envelope text-primary me-1"></i>{{ $item->email }}</div>
                                    <div><i class="bi bi-telephone text-success me-1"></i>{{ $item->no_tlp }}</div>
                                    <div class="text-muted text-truncate mt-1" title="{{ $item->alamat }}">
                                        <i class="bi bi-geo-alt text-danger me-1"></i>{{ $item->alamat }}
                                    </div>
                                </td>
                                <td>
                                    @if($item->sekolah)
                                        <div
                                            class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill bg-success-subtle text-success fw-semibold">
                                            <i class="bi bi-check-circle-fill"></i>
                                            <span>{{ $item->sekolah->nama_sekolah }}</span>
                                        </div>
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary rounded-pill px-3 py-1">
                                            <i class="bi bi-clock-history me-1"></i>Belum Menjabat
                                        </span>
                                    @endif
                                </td>
                                <td class="text-center pe-4">
                                    <div class="btn-group btn-group-sm shadow-sm">
                                        <button type="button" class="btn btn-light border text-primary"
                                            onclick='bukaModalEdit(@json($item), "{{ $item->foto ? asset('storage/' . $item->foto) : '' }}")'
                                            title="Edit Data">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>
                                        <form id="form-hapus-{{ $item->kepalasekolah_id }}"
                                            action="{{ route('kepala-sekolah.destroy', $item->kepalasekolah_id) }}"
                                            method="POST" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" class="btn btn-light border text-danger"
                                                onclick="konfirmasiHapus('form-hapus-{{ $item->kepalasekolah_id }}', '{{ addslashes($item->nama) }}')"
                                                title="Hapus Data">
                                                <i class="bi bi-trash3"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="bi bi-person-x fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                    Belum ada data Kepala Sekolah. Silakan klik tombol <strong>Tambah Kepala Sekolah</strong>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL FORM TAMBAH & EDIT KEPALA SEKOLAH (DENGAN UPLOAD & PREVIEW FOTO)     -->
    <!-- ========================================================================= -->
    <div class="modal fade" id="modalFormKepsek" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <!-- Wajib pakai enctype="multipart/form-data" untuk upload foto -->
            <form id="formKepsek" action="{{ route('kepala-sekolah.store') }}" method="POST" enctype="multipart/form-data"
                class="modal-content border-0 shadow-lg rounded-4">
                @csrf
                <input type="hidden" name="_method" id="formMethod" value="POST">

                <div class="modal-header bg-primary text-white py-3 px-4">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-person-badge-fill fs-5"></i>
                        <h6 class="modal-title fw-bold mb-0" id="judulModalKepsek">Tambah Kepala Sekolah Baru</h6>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body p-4 bg-light bg-opacity-50">
                    <div class="row g-4">

                        <!-- KOLOM KIRI: UPLOAD & PREVIEW FOTO PROFIL -->
                        <div class="col-12 col-lg-4">
                            <div
                                class="card border-0 shadow-sm rounded-3 h-100 text-center p-4 d-flex flex-column justify-content-center align-items-center">
                                <h6 class="fw-bold text-primary mb-3">
                                    <i class="bi bi-camera-fill me-1"></i>Foto Profil Resmi
                                </h6>

                                <!-- Preview Gambar -->
                                <div class="mb-3 position-relative">
                                    <img id="previewFoto"
                                        src="https://ui-avatars.com/api/?name=Kepala+Sekolah&background=e2e8f0&color=475569&size=160"
                                        alt="Preview Foto"
                                        class="rounded-circle object-fit-cover border border-3 border-primary shadow-sm"
                                        style="width: 145px; height: 145px;">
                                </div>

                                <div class="w-100">
                                    <input type="file" name="foto" id="foto"
                                        class="form-control form-control-sm @error('foto') is-invalid @enderror"
                                        accept="image/jpeg,image/png,image/webp" onchange="pratinjauGambar(event)">
                                    <div class="form-text small mt-2 text-muted">
                                        Format: <strong>JPG, PNG, WEBP</strong> (Maks. 2 MB). Kosongkan jika tidak ingin
                                        mengubah foto.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- KOLOM KANAN: BIODATA, KEPEGAWAIAN & KONTAK -->
                        <div class="col-12 col-lg-8">
                            <div class="card border-0 shadow-sm rounded-3 mb-3">
                                <div class="card-body p-3 p-md-4">
                                    <h6 class="fw-bold text-primary mb-3 pb-2 border-bottom">
                                        <i class="bi bi-person-lines-fill me-2"></i>1. Identitas Pribadi & Kepegawaian
                                    </h6>
                                    <div class="row g-3">
                                        <div class="col-12 col-md-7">
                                            <div class="form-floating">
                                                <input type="text" name="nama" id="nama" class="form-control"
                                                    placeholder="Nama Lengkap" maxlength="100" required>
                                                <label for="nama">Nama Lengkap & Gelar <span
                                                        class="text-danger">*</span></label>
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-5">
                                            <div class="form-floating">
                                                <input type="text" name="nip" id="nip" class="form-control"
                                                    placeholder="NIP 18 Digit" maxlength="18" pattern="\d{18}"
                                                    oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                                                <label for="nip">NIP (18 Digit Angka)</label>
                                            </div>
                                        </div>
                                        <div class="col-12 col-sm-6 col-md-4">
                                            <div class="form-floating">
                                                <select name="jenis_kelamin" id="jenis_kelamin" class="form-select"
                                                    required>
                                                    <option value="">-- Pilih --</option>
                                                    <option value="L">Laki-laki (L)</option>
                                                    <option value="P">Perempuan (P)</option>
                                                </select>
                                                <label for="jenis_kelamin">Jenis Kelamin <span
                                                        class="text-danger">*</span></label>
                                            </div>
                                        </div>
                                        <div class="col-12 col-sm-6 col-md-4">
                                            <div class="form-floating">
                                                <select name="agama" id="agama" class="form-select" required>
                                                    <option value="">-- Pilih Agama --</option>
                                                    <option value="Hindu">Hindu</option>
                                                    <option value="Islam">Islam</option>
                                                    <option value="Protestan">Kristen Protestan</option>
                                                    <option value="Katolik">Kristen Katolik</option>
                                                    <option value="Buddha">Buddha</option>
                                                    <option value="Konghucu">Konghucu</option>
                                                </select>
                                                <label for="agama">Agama <span class="text-danger">*</span></label>
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-4">
                                            <div class="form-floating">
                                                <input type="date" name="tanggal_lahir" id="tanggal_lahir"
                                                    class="form-control" required>
                                                <label for="tanggal_lahir">Tanggal Lahir <span
                                                        class="text-danger">*</span></label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="card border-0 shadow-sm rounded-3">
                                <div class="card-body p-3 p-md-4">
                                    <h6 class="fw-bold text-primary mb-3 pb-2 border-bottom">
                                        <i class="bi bi-telephone-inbound-fill me-2"></i>2. Kontak & Alamat Domisili
                                    </h6>
                                    <div class="row g-3">
                                        <div class="col-12 col-md-6">
                                            <div class="form-floating">
                                                <input type="email" name="email" id="email" class="form-control"
                                                    placeholder="Email Aktif" maxlength="100" required>
                                                <label for="email">Email Aktif <span class="text-danger">*</span></label>
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <div class="form-floating">
                                                <input type="text" name="no_tlp" id="no_tlp" class="form-control"
                                                    placeholder="Nomor Telepon" maxlength="20"
                                                    oninput="this.value = this.value.replace(/[^0-9+\-\s()]/g, '')"
                                                    required>
                                                <label for="no_tlp">Nomor Telepon / WhatsApp <span
                                                        class="text-danger">*</span></label>
                                            </div>
                                        </div>
                                        <div class="col-12">
                                            <div class="form-floating">
                                                <textarea name="alamat" id="alamat" class="form-control"
                                                    placeholder="Alamat Lengkap" style="height: 85px" maxlength="500"
                                                    required></textarea>
                                                <label for="alamat">Alamat Lengkap Tempat Tinggal <span
                                                        class="text-danger">*</span></label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

                <div class="modal-footer bg-white border-top py-3 px-4">
                    <button type="button" class="btn btn-light border px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary px-4 fw-semibold shadow-sm">
                        <i class="bi bi-shield-check me-1"></i> Validasi & Simpan Data
                    </button>
                </div>
            </form>
        </div>
    </div>
    <!-- ========================================================================= -->
    <!-- MODAL DETAIL BIODATA KEPALA SEKOLAH                                       -->
    <!-- ========================================================================= -->
    <div class="modal fade" id="modalDetailKepsek" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="modal-header bg-primary text-white py-3 px-4">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-person-lines-fill fs-5"></i>
                        <h6 class="modal-title fw-bold mb-0">Detail Biodata Kepala Sekolah</h6>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body p-4 bg-light">
                    <div class="row g-4 align-items-center">
                        <!-- Kolom Foto -->
                        <div class="col-12 col-md-4 text-center border-end-md">
                            <img id="detailFoto" src="" alt="Foto Kepala Sekolah"
                                class="rounded-circle object-fit-cover border border-3 border-white shadow-sm mb-3"
                                style="width: 150px; height: 150px;">
                            <h5 id="detailNama" class="fw-bold text-dark mb-1"></h5>
                            <span id="detailNipBadge" class="badge bg-primary-subtle text-primary border px-3 py-1"></span>
                        </div>

                        <!-- Kolom Informasi Biodata -->
                        <div class="col-12 col-md-8">
                            <div class="card border-0 shadow-sm rounded-3 p-3">
                                <table class="table table-sm table-borderless mb-0 small">
                                    <tr>
                                        <td class="text-muted py-2" style="width: 140px;">Jenis Kelamin</td>
                                        <td class="fw-semibold text-dark py-2" id="detailKelamin">-</td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted py-2">Agama</td>
                                        <td class="fw-semibold text-dark py-2" id="detailAgama">-</td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted py-2">Tanggal Lahir</td>
                                        <td class="fw-semibold text-dark py-2" id="detailTglLahir">-</td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted py-2">Email
                                        </td>
                                        <td class="fw-semibold text-dark py-2" id="detailEmail">-</td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted py-2">No.Telepon / WA</td>
                                        <td class="fw-semibold text-dark py-2" id="detailTlp">-</td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted py-2">Jabatan Sekolah</td>
                                        <td class="fw-semibold py-2" id="detailSekolah">-</td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted py-2 align-top">Alamat</td>
                                        <td class="fw-semibold text-dark py-2" id="detailAlamat">-</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-white border-top py-3 px-4">
                    <button type="button" class="btn btn-secondary btn-sm px-4" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>

        const modalKepsekEl = document.getElementById('modalFormKepsek');
        const modalKepsek = new bootstrap.Modal(modalKepsekEl);
        const formKepsek = document.getElementById('formKepsek');
        const previewFoto = document.getElementById('previewFoto');
        const defaultAvatar = "https://ui-avatars.com/api/?name=Kepala+Sekolah&background=e2e8f0&color=475569&size=160";


        // Fungsi Buka Modal TAMBAH
        window.bukaModalTambah = function () {
            formKepsek.reset();
            formKepsek.action = "{{ route('kepala-sekolah.store') }}";
            document.getElementById('formMethod').value = "POST";
            document.getElementById('judulModalKepsek').innerText = "Tambah Kepala Sekolah Baru";
            previewFoto.src = defaultAvatar;
            modalKepsek.show();
        };

        // Fungsi Buka Modal EDIT
        window.bukaModalEdit = function (data, fotoUrl) {
            formKepsek.reset();
            formKepsek.action = "{{ url('kepala-sekolah') }}/" + data.kepalasekolah_id;
            document.getElementById('formMethod').value = "PUT";
            document.getElementById('judulModalKepsek').innerText = "Edit Kepala Sekolah: " + data.nama;

            document.getElementById('nama').value = data.nama;
            document.getElementById('nip').value = data.nip || '';
            document.getElementById('jenis_kelamin').value = data.jenis_kelamin;
            document.getElementById('agama').value = data.agama;
            document.getElementById('tanggal_lahir').value = data.tanggal_lahir;
            document.getElementById('email').value = data.email;
            document.getElementById('no_tlp').value = data.no_tlp;
            document.getElementById('alamat').value = data.alamat;

            previewFoto.src = fotoUrl ? fotoUrl : defaultAvatar;

            modalKepsek.show();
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
@push('scripts')
<script>
    const modalDetailEl = document.getElementById('modalDetailKepsek');
    const modalDetail   = new bootstrap.Modal(modalDetailEl);

    // Fungsi untuk mengambil data detail via AJAX saat nama diklik
    window.bukaModalDetail = function(id) {
        // Tampilkan loading / reset field sementara
        document.getElementById('detailNama').innerText = "Memuat data...";
        document.getElementById('detailFoto').src = "https://ui-avatars.com/api/?name=Loading&background=e2e8f0&color=475569&size=160";
        modalDetail.show();

        // Ambil data dari server
        fetch("{{ url('kepala-sekolah') }}/" + id)
            .then(response => response.json())
            .then(res => {
                if(res.success) {
                    let d = res.data;
                    document.getElementById('detailNama').innerText = d.nama;
                    document.getElementById('detailNipBadge').innerText = "NIP: " + d.nip;
                    document.getElementById('detailKelamin').innerText = d.jenis_kelamin;
                    document.getElementById('detailAgama').innerText = d.agama;
                    document.getElementById('detailTglLahir').innerText = d.tanggal_lahir;
                    document.getElementById('detailEmail').innerText = d.email;
                    document.getElementById('detailTlp').innerText = d.no_tlp;
                    document.getElementById('detailAlamat').innerText = d.alamat;
                    
                    // Status Sekolah
                    let badgeSekolah = d.nama_sekolah 
                        ? `<span class="badge bg-success-subtle text-success">Aktif di ${d.nama_sekolah}</span>` 
                        : `<span class="badge bg-secondary-subtle text-secondary">Belum Menjabat</span>`;
                    document.getElementById('detailSekolah').innerHTML = badgeSekolah;

                    // Foto Profil
                    const defaultAvatar = "https://ui-avatars.com/api/?name=" + encodeURIComponent(d.nama) + "&background=2563eb&color=ffffff&size=160";
                    document.getElementById('detailFoto').src = d.foto ? d.foto : defaultAvatar;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Gagal!', 'Tidak dapat memuat data detail kepala sekolah.', 'error');
            });
    };
    
    // ... script edit dan tambah yang sebelumnya ...
</script>
@endpush