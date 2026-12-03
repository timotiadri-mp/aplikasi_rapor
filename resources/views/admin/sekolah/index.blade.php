@extends('layouts.app')

@section('title', 'Manajemen Identitas Sekolah')

@section('content')
    <!-- Header Halaman -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-building-fill-check text-primary me-2"></i>Data Identitas Sekolah
            </h4>
            <p class="text-muted small mb-0">Kelola profil satuan pendidikan, alamat wilayah, akreditasi,Kepala Sekolah.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <!-- Tombol Tambah Kepala Sekolah Cepat (Penting karena Sekolah butuh Kepala Sekolah) -->
            <button class="btn btn-outline-primary btn-sm px-3 fw-medium shadow-sm" data-bs-toggle="modal"
                data-bs-target="#modalKepsekCepat">
                <i class="bi bi-person-plus-fill me-1"></i> + Kepala Sekolah
            </button>
            <!-- Tombol Tambah Sekolah -->
            <button class="btn btn-primary btn-sm px-3 fw-semibold shadow-sm" onclick="bukaModalTambah()">
                <i class="bi bi-plus-lg me-1"></i> Tambah Sekolah Baru
            </button>
        </div>
    </div>

    <!-- Peringatan jika belum ada data Kepala Sekolah sama sekali -->
    @if ($kepalaSekolahs->isEmpty())
        <div class="alert alert-warning border-0 shadow-sm rounded-3 d-flex align-items-center mb-4" role="alert">
            <i class="bi bi-exclamation-triangle-fill fs-4 me-3 text-warning"></i>
            <div class="small">
                <strong>Perhatian:</strong> Tabel Kepala Sekolah masih kosong. Karena setiap sekolah wajib memiliki 1 Kepala
                Sekolah, silakan klik tombol <strong>"+ Kepala Sekolah"</strong> di kanan atas terlebih dahulu sebelum
                menambahkan sekolah.
            </div>
        </div>
    @endif

    <!-- Daftar / Tabel Data Sekolah -->
    <div class="card card-modern border-0 shadow-sm">
        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
            <h6 class="fw-bold mb-0 text-dark">Daftar Satuan Pendidikan Terdaftar</h6>
            <span class="badge bg-primary-subtle text-primary rounded-pill px-3">{{ $sekolahs->count() }} Sekolah</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-secondary text-uppercase">
                        <tr>
                            <th class="ps-4 py-3">Sekolah & NPSN</th>
                            <th class="py-3">Wilayah & Alamat</th>
                            <th class="py-3">Kurikulum & Akreditasi</th>
                            <th class="py-3">Kepala Sekolah</th>
                            <th class="py-3">Kontak</th>
                            <th class="text-center pe-4 py-3" style="width: 130px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        @forelse($sekolahs as $item)
                            <tr>
                                <td class="ps-4 py-3">
                                    <div class="fw-bold text-dark fs-6">{{ $item->nama_sekolah }}</div>
                                    <span class="badge bg-secondary-subtle text-secondary mt-1">NPSN:
                                        {{ $item->npsn }}</span>
                                </td>
                                <td>
                                    <div class="fw-medium text-dark">{{ $item->alamat }}</div>
                                    <div class="text-muted" style="font-size: 0.78rem;">
                                        Kel. {{ $item->kelurahan }}, Kec. {{ $item->kecamatan }},
                                        {{ $item->kabupaten_kota }} - {{ $item->provinsi }} ({{ $item->kode_pos }})
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $item->kurikulum }}</div>
                                    @php
                                        $badgeWarna = match ($item->akreditasi) {
                                            'A' => 'bg-success',
                                            'B' => 'bg-primary',
                                            'C' => 'bg-warning text-dark',
                                            default => 'bg-secondary',
                                        };
                                    @endphp
                                    <span class="badge {{ $badgeWarna }} mt-1">Akreditasi {{ $item->akreditasi }}</span>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center fw-bold"
                                            style="width: 34px; height: 34px; flex-shrink:0;">
                                            <i class="bi bi-person-check-fill"></i>
                                        </div>
                                        <div>
                                            <div class="fw-semibold text-dark">{{ $item->kepalaSekolah->nama ?? '-' }}
                                            </div>
                                            <div class="text-muted" style="font-size: 0.75rem;">NIP:
                                                {{ $item->kepalaSekolah->nip ?? '-' }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div><i class="bi bi-telephone text-muted me-1"></i> {{ $item->telepon ?: '-' }}</div>
                                    <div><i class="bi bi-envelope text-muted me-1"></i> {{ $item->email ?: '-' }}</div>
                                    @if ($item->website)
                                        <a href="{{ $item->website }}" target="_blank" class="text-decoration-none">
                                            <i class="bi bi-globe me-1"></i>Website
                                        </a>
                                    @endif
                                </td>
                                <td class="text-center pe-4">
                                    <div class="btn-group btn-group-sm shadow-sm">
                                        <button type="button" class="btn btn-light border text-primary"
                                            onclick='bukaModalEdit(@json($item))' title="Edit Sekolah">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>
                                        <form id="form-hapus-{{ $item->sekolah_id }}"
                                            action="{{ route('sekolah.destroy', $item->sekolah_id) }}" method="POST"
                                            class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" class="btn btn-light border text-danger"
                                                onclick="konfirmasiHapus('form-hapus-{{ $item->sekolah_id }}', '{{ addslashes($item->nama_sekolah) }}')"
                                                title="Hapus Sekolah">
                                                <i class="bi bi-trash3"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="bi bi-building-slash fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                    Belum ada data Identitas Sekolah. Silakan klik tombol <strong>Tambah Sekolah
                                        Baru</strong>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL FORM TAMBAH & EDIT SEKOLAH (ELEGAN, RESPONSIF & VALIDASI KETAT)      -->
    <!-- ========================================================================= -->
    <div class="modal fade" id="modalFormSekolah" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <!-- SISIPKAN BAGIAN INI DI DALAM MODAL FORM SEKOLAH (Wajib enctype="multipart/form-data") -->
            <form id="formSekolah" action="{{ route('sekolah.store') }}" method="POST" enctype="multipart/form-data"
                class="modal-content border-0 shadow-lg rounded-4">
                @csrf
                <input type="hidden" name="_method" id="formMethod" value="POST">

                <div class="modal-header bg-primary text-white py-3 px-4">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-building-gear fs-5"></i>
                        <h6 class="modal-title fw-bold mb-0" id="judulModalSekolah">Tambah Identitas Sekolah</h6>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body p-4 bg-light bg-opacity-50">
                    <div class="row g-4">

                        <!-- BAGIAN 1: IDENTITAS UTAMA & AKADEMIK -->
                        <div class="col-12">
                            <div class="card border-0 shadow-sm rounded-3">
                                <div class="card-body p-3 p-md-4">
                                    <h6 class="fw-bold text-primary mb-3 pb-2 border-bottom">
                                        <i class="bi bi-info-circle-fill me-2"></i>1. Identitas Utama & Akademik
                                    </h6>
                                    <div class="row g-3">
                                        <div class="col-12 col-md-6">
                                            <div class="form-floating">
                                                <input type="text" name="nama_sekolah" id="nama_sekolah"
                                                    class="form-control @error('nama_sekolah') is-invalid @enderror"
                                                    value="{{ old('nama_sekolah') }}" placeholder="Nama Sekolah"
                                                    maxlength="100" required>
                                                <label for="nama_sekolah">Nama Sekolah <span
                                                        class="text-danger">*</span></label>
                                            </div>
                                        </div>
                                        <div class="col-12 col-sm-6 col-md-3">
                                            <div class="form-floating">
                                                <!-- Keamanan Input: Hanya izinkan ketik angka maksimal 8 digit -->
                                                <input type="text" name="npsn" id="npsn"
                                                    class="form-control @error('npsn') is-invalid @enderror"
                                                    value="{{ old('npsn') }}" placeholder="NPSN" maxlength="8"
                                                    pattern="\d{8}"
                                                    oninput="this.value = this.value.replace(/[^0-9]/g, '')" required>
                                                <label for="npsn">NPSN (8 Digit Angka) <span
                                                        class="text-danger">*</span></label>
                                            </div>
                                        </div>
                                        <div class="col-12 col-sm-6 col-md-3">
                                            <div class="form-floating">
                                                <select name="akreditasi" id="akreditasi"
                                                    class="form-select @error('akreditasi') is-invalid @enderror" required>
                                                    <option value="A"
                                                        {{ old('akreditasi') == 'A' ? 'selected' : '' }}>A (Unggul)
                                                    </option>
                                                    <option value="B"
                                                        {{ old('akreditasi') == 'B' ? 'selected' : '' }}>B (Baik)</option>
                                                    <option value="C"
                                                        {{ old('akreditasi') == 'C' ? 'selected' : '' }}>C (Cukup)</option>
                                                    <option value="TT"
                                                        {{ old('akreditasi') == 'TT' ? 'selected' : '' }}>TT (Belum
                                                        Terakreditasi)</option>
                                                </select>
                                                <label for="akreditasi">Status Akreditasi <span
                                                        class="text-danger">*</span></label>
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <div class="form-floating">
                                                <select name="kurikulum" id="kurikulum"
                                                    class="form-select @error('kurikulum') is-invalid @enderror" required>
                                                    <option value="Kurikulum Merdeka"
                                                        {{ old('kurikulum') == 'Kurikulum Merdeka' ? 'selected' : '' }}>
                                                        Kurikulum Merdeka</option>
                                                    <option value="Kurikulum 2013 (K-13)"
                                                        {{ old('kurikulum') == 'Kurikulum 2013 (K-13)' ? 'selected' : '' }}>
                                                        Kurikulum 2013 (K-13)</option>
                                                </select>
                                                <label for="kurikulum">Kurikulum yang Digunakan <span
                                                        class="text-danger">*</span></label>
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <div class="form-floating">
                                                <select name="kepalasekolah_id" id="kepalasekolah_id"
                                                    class="form-select @error('kepalasekolah_id') is-invalid @enderror"
                                                    required>
                                                    <option value="">-- Pilih Kepala Sekolah --</option>
                                                    @foreach ($kepalaSekolahs as $kepsek)
                                                        <option value="{{ $kepsek->kepalasekolah_id }}"
                                                            data-terpakai="{{ $kepsek->sekolah ? '1' : '0' }}"
                                                            {{ old('kepalasekolah_id') == $kepsek->kepalasekolah_id ? 'selected' : '' }}>
                                                            {{ $kepsek->nama }} (NIP: {{ $kepsek->nip ?? '-' }})
                                                            {{ $kepsek->sekolah ? '— [Sudah Menjabat di ' . $kepsek->sekolah->nama_sekolah . ']' : '' }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                <label for="kepalasekolah_id">Kepala Sekolah<span
                                                        class="text-danger">*</span></label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- BAGIAN 2: ALAMAT & LOKASI WILAYAH -->
                        <div class="col-12">
                            <div class="card border-0 shadow-sm rounded-3">
                                <div class="card-body p-3 p-md-4">
                                    <h6 class="fw-bold text-primary mb-3 pb-2 border-bottom">
                                        <i class="bi bi-geo-alt-fill me-2"></i>2. Alamat & Wilayah Administratif
                                    </h6>
                                    <div class="row g-3">
                                        <div class="col-12 col-md-9">
                                            <div class="form-floating">
                                                <input type="text" name="alamat" id="alamat"
                                                    class="form-control @error('alamat') is-invalid @enderror"
                                                    value="{{ old('alamat') }}" placeholder="Alamat Lengkap" required>
                                                <label for="alamat">Alamat Jalan / Nomor Gedung <span
                                                        class="text-danger">*</span></label>
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-3">
                                            <div class="form-floating">
                                                <!-- Keamanan Input: Hanya angka 5 digit -->
                                                <input type="text" name="kode_pos" id="kode_pos"
                                                    class="form-control @error('kode_pos') is-invalid @enderror"
                                                    value="{{ old('kode_pos') }}" placeholder="Kode Pos" maxlength="5"
                                                    pattern="\d{5}"
                                                    oninput="this.value = this.value.replace(/[^0-9]/g, '')" required>
                                                <label for="kode_pos">Kode Pos (5 Digit) <span
                                                        class="text-danger">*</span></label>
                                            </div>
                                        </div>
                                        <div class="col-12 col-sm-6 col-md-3">
                                            <div class="form-floating">
                                                <input type="text" name="kelurahan" id="kelurahan"
                                                    class="form-control @error('kelurahan') is-invalid @enderror"
                                                    value="{{ old('kelurahan') }}" placeholder="Kelurahan/Desa" required>
                                                <label for="kelurahan">Kelurahan / Desa <span
                                                        class="text-danger">*</span></label>
                                            </div>
                                        </div>
                                        <div class="col-12 col-sm-6 col-md-3">
                                            <div class="form-floating">
                                                <input type="text" name="kecamatan" id="kecamatan"
                                                    class="form-control @error('kecamatan') is-invalid @enderror"
                                                    value="{{ old('kecamatan') }}" placeholder="Kecamatan" required>
                                                <label for="kecamatan">Kecamatan <span
                                                        class="text-danger">*</span></label>
                                            </div>
                                        </div>
                                        <div class="col-12 col-sm-6 col-md-3">
                                            <div class="form-floating">
                                                <input type="text" name="kabupaten_kota" id="kabupaten_kota"
                                                    class="form-control @error('kabupaten_kota') is-invalid @enderror"
                                                    value="{{ old('kabupaten_kota') }}" placeholder="Kabupaten/Kota"
                                                    required>
                                                <label for="kabupaten_kota">Kabupaten / Kota <span
                                                        class="text-danger">*</span></label>
                                            </div>
                                        </div>
                                        <div class="col-12 col-sm-6 col-md-3">
                                            <div class="form-floating">
                                                <input type="text" name="provinsi" id="provinsi"
                                                    class="form-control @error('provinsi') is-invalid @enderror"
                                                    value="{{ old('provinsi') }}" placeholder="Provinsi" required>
                                                <label for="provinsi">Provinsi <span class="text-danger">*</span></label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- BAGIAN 3: KONTAK & MEDIA DIGITAL -->
                        <div class="col-12">
                            <div class="card border-0 shadow-sm rounded-3">
                                <div class="card-body p-3 p-md-4">
                                    <h6 class="fw-bold text-primary mb-3 pb-2 border-bottom">
                                        <i class="bi bi-telephone-inbound-fill me-2"></i>3. Kontak & Identitas Digital
                                    </h6>
                                    <div class="row g-3">
                                        <div class="col-12 col-md-4">
                                            <div class="form-floating">
                                                <input type="text" name="telepon" id="telepon"
                                                    class="form-control @error('telepon') is-invalid @enderror"
                                                    value="{{ old('telepon') }}" placeholder="Nomor Telepon"
                                                    oninput="this.value = this.value.replace(/[^0-9+\-\s()]/g, '')">
                                                <label for="telepon">Nomor Telepon Sekolah</label>
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-4">
                                            <div class="form-floating">
                                                <input type="email" name="email" id="email"
                                                    class="form-control @error('email') is-invalid @enderror"
                                                    value="{{ old('email') }}" placeholder="Email Resmi">
                                                <label for="email">Email Resmi Sekolah</label>
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-4">
                                            <div class="form-floating">
                                                <input type="url" name="website" id="website"
                                                    class="form-control @error('website') is-invalid @enderror"
                                                    value="{{ old('website') }}" placeholder="https://...">
                                                <label for="website">Website (Awali https://)</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!--BAGIAN 4: Input Logo Sekolah -->
                        <div class="col-12">
                            <div class="card border-0 shadow-sm rounded-3">
                                <div class="card-body p-3 p-md-4">
                                    <h6 class="fw-bold text-primary mb-3 pb-2 border-bottom">
                                        <i class="bi bi-image me-2"></i>4. Logo Sekolah (Opsional)
                                    </h6>
                                    <div class="card-body p-3 d-flex align-items-center gap-4">
                                        <div>
                                            <img id="previewLogo"
                                                src="https://ui-avatars.com/api/?name=Logo+Sekolah&background=e2e8f0&color=475569&size=100"
                                                alt="Logo Sekolah"
                                                class="rounded object-fit-contain border bg-white shadow-sm"
                                                style="width: 75px; height: 75px;">
                                        </div>
                                        <div class="flex-grow-1">
                                            <label class="form-label small fw-bold text-dark mb-1">Logo Resmi Sekolah
                                                (Format: JPG, PNG, WEBP — Maks. 2MB)</label>
                                            <input type="file" name="logo" id="logo"
                                                class="form-control form-control-sm"
                                                accept="image/jpeg,image/png,image/webp" onchange="pratinjauLogo(event)">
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
    <!-- MODAL BANTUAN: TAMBAH KEPALA SEKOLAH CEPAT                                -->
    <!-- ========================================================================= -->
    <div class="modal fade" id="modalKepsekCepat" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('sekolah.kepsek-cepat') }}" method="POST"
                class="modal-content border-0 shadow rounded-4">
                @csrf
                <div class="modal-header bg-dark text-white">
                    <h6 class="modal-title fw-bold"><i class="bi bi-person-badge me-2"></i>Tambah Kepala Sekolah Baru</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Lengkap & Gelar <span
                                class="text-danger">*</span></label>
                        <input type="text" name="nama" class="form-control"
                            placeholder="Contoh: Drs. I Wayan Sudarma, M.Pd." required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">NIP (18 Digit Angka)</label>
                        <input type="text" name="nip" class="form-control" placeholder="Kosongkan jika belum ada"
                            maxlength="18" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nomor Telepon / HP <span
                                class="text-danger">*</span></label>
                        <input type="text" name="no_tlp" class="form-control" placeholder="Contoh: 081234567890"
                            oninput="this.value = this.value.replace(/[^0-9+\-\s()]/g, '')" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Alamat Tempat Tinggal <span
                                class="text-danger">*</span></label>
                        <textarea name="alamat" class="form-control" rows="2" placeholder="Alamat lengkap kepala sekolah" required></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm px-3"><i class="bi bi-save me-1"></i>Simpan
                        Kepala Sekolah</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        const modalElement = document.getElementById('modalFormSekolah');
        const modalSekolah = new bootstrap.Modal(modalElement);
        const formSekolah = document.getElementById('formSekolah');
        const previewLogo = document.getElementById('previewLogo');
        const defaultLogo = "https://ui-avatars.com/api/?name=Logo+Sekolah&background=e2e8f0&color=475569&size=100";

        window.pratinjauLogo = function(event) {
            const file = event.target.files[0];
            if (file) {
                if (file.size > 2 * 1024 * 1024) {
                    Swal.fire('Ukuran Terlalu Besar!', 'Maksimal ukuran file logo adalah 2 MB.', 'error');
                    event.target.value = "";
                    return;
                }
                previewLogo.src = URL.createObjectURL(file);
            }
        };



        // Fungsi Membuka Modal untuk TAMBAH DATA
        window.bukaModalTambah = function() {
            formSekolah.reset();
            formSekolah.action = "{{ route('sekolah.store') }}";
            document.getElementById('formMethod').value = "POST";
            document.getElementById('judulModalSekolah').innerText = "Tambah Identitas Sekolah Baru";
            modalSekolah.show();
        };

        // Fungsi Membuka Modal untuk EDIT DATA (Otomatis Mengisi Semua Field)
        window.bukaModalEdit = function(data) {
            formSekolah.reset();
            formSekolah.action = "{{ url('sekolah') }}/" + data.sekolah_id;
            document.getElementById('formMethod').value = "PUT";
            document.getElementById('judulModalSekolah').innerText = "Edit Identitas: " + data.nama_sekolah;

            // Isi nilai input dari objek JSON
            document.getElementById('nama_sekolah').value = data.nama_sekolah;
            document.getElementById('npsn').value = data.npsn;
            document.getElementById('akreditasi').value = data.akreditasi;
            document.getElementById('kurikulum').value = data.kurikulum;
            document.getElementById('kepalasekolah_id').value = data.kepalasekolah_id;
            document.getElementById('alamat').value = data.alamat;
            document.getElementById('kode_pos').value = data.kode_pos;
            document.getElementById('kelurahan').value = data.kelurahan;
            document.getElementById('kecamatan').value = data.kecamatan;
            document.getElementById('kabupaten_kota').value = data.kabupaten_kota;
            document.getElementById('provinsi').value = data.provinsi;
            document.getElementById('telepon').value = data.telepon || '';
            document.getElementById('email').value = data.email || '';
            document.getElementById('website').value = data.website || '';

            // Pada fungsi bukaModalEdit, tambahkan baris ini untuk meload logo:
            previewLogo.src = data.logo ? "{{ asset('storage') }}/" + data.logo : defaultLogo;

            modalSekolah.show();
        };

        // Jika terjadi error validasi dari server, otomatis buka kembali modal dan tampilkan SweetAlert2
        @if ($errors->any())
            Swal.fire({
                icon: 'warning',
                title: 'Validasi Gagal!',
                html: `<div class="text-start small"><ul class="mb-0">@foreach ($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul></div>`,
                confirmButtonColor: '#2563eb'
            });
        @endif
    </script>
@endpush
