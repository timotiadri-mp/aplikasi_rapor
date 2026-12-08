@extends('layouts.app')

@section('title', 'Data Siswa Kelas ' . ($kelas->nama_kelas ?? ''))

@section('content')
    <div class="container-fluid py-3">
        <!-- Header Halaman -->
        <div class="card card-modern p-4 mb-4 border-0 bg-primary text-white">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div>
                    <span class="badge bg-white text-primary fw-semibold mb-2">
                        <i class="bi bi-person-badge me-1"></i>Wali Kelas • TA {{ $pengaturanAktif->tahun_ajaran }}
                        ({{ $pengaturanAktif->semester }})
                    </span>
                    <h4 class="fw-bold mb-1">Data Siswa Kelas {{ $kelas->nama_kelas }}</h4>
                    <p class="mb-0 opacity-75 small">
                        {{ $kelas->jurusan->konsentrasi_keahlian ?? 'Kompetensi Keahlian' }} — Kelola dan perbarui biodata
                        peserta didik perwalian Anda.
                    </p>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <div class="bg-white bg-opacity-10 rounded-3 px-3 py-2 text-center">
                        <div class="small opacity-75">Total Siswa</div>
                        <div class="fw-bold fs-5">{{ $totalSiswa }}</div>
                    </div>
                    <div class="bg-white bg-opacity-10 rounded-3 px-3 py-2 text-center">
                        <div class="small opacity-75">Laki-laki</div>
                        <div class="fw-bold fs-5">{{ $totalLaki }}</div>
                    </div>
                    <div class="bg-white bg-opacity-10 rounded-3 px-3 py-2 text-center">
                        <div class="small opacity-75">Perempuan</div>
                        <div class="fw-bold fs-5">{{ $totalPerempuan }}</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Notifikasi Sukses / Error Validasi -->
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert">
                <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle-fill me-2"></i>Gagal memperbarui data
                    siswa:</div>
                <ul class="mb-0 small">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <!-- Tabel Data Siswa -->
        <div class="card card-modern border-0">
            <div class="card-header bg-white py-3 border-bottom">
                <form method="GET" action="{{ route('guru.wali-kelas.siswa.index') }}" class="row g-2 align-items-center">
                    <div class="col-12 col-md-5">
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0"><i
                                    class="bi bi-search text-muted"></i></span>
                            <input type="text" name="search" value="{{ request('search') }}"
                                class="form-control border-start-0" placeholder="Cari nama siswa, NIS, atau NISN...">
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <select name="jenis_kelamin" class="form-select" onchange="this.form.submit()">
                            <option value="">Semua Jenis Kelamin</option>
                            <option value="L" {{ request('jenis_kelamin') === 'L' ? 'selected' : '' }}>Laki-laki (L)
                            </option>
                            <option value="P" {{ request('jenis_kelamin') === 'P' ? 'selected' : '' }}>Perempuan (P)
                            </option>
                        </select>
                    </div>

                    <div class="col-6 col-md-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-funnel me-1"></i>Filter
                        </button>
                        @if (request()->filled('search') || request()->filled('jenis_kelamin'))
                            <a href="{{ route('guru.wali-kelas.siswa.index') }}"
                                class="btn btn-outline-secondary">Reset</a>
                        @endif
                        <a href="{{ route('guru.wali-kelas.siswa.export') }}" class="btn btn-success ms-md-auto"><i
                                class="bi bi-file-earmark-excel-fill me-1"></i>Export Excel</a </div>

                </form>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4" width="50">No</th>
                            <th>NIS / NISN</th>
                            <th>Nama Lengkap</th>
                            <th class="text-center">L/P</th>
                            <th>Agama</th>
                            <th>Tempat, Tgl Lahir</th>
                            <th class="text-center pe-4" width="110">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($siswas as $index => $siswa)
                            <tr>
                                <td class="ps-4 text-muted">{{ $index + 1 }}</td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $siswa->nis ?? '-' }}</div>
                                    <div class="small text-muted">NISN: {{ $siswa->nisn ?? '-' }}</div>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $siswa->nama_lengkap }}</div>
                                    @if (!empty($siswa->alamat))
                                        <div class="small text-muted text-truncate" style="max-width: 260px;">
                                            {{ $siswa->alamat }}</div>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if ($siswa->jenis_kelamin === 'L')
                                        <span
                                            class="badge bg-primary-subtle text-primary border border-primary-subtle">L</span>
                                    @else
                                        <span
                                            class="badge bg-danger-subtle text-danger border border-danger-subtle">P</span>
                                    @endif
                                </td>
                                <td>{{ $siswa->agama ?? '-' }}</td>
                                <td class="small">
                                    @if (!empty($siswa->tempat_lahir) || !empty($siswa->tanggal_lahir))
                                        {{ $siswa->tempat_lahir ?? '-' }}{{ !empty($siswa->tanggal_lahir) ? ', ' . \Carbon\Carbon::parse($siswa->tanggal_lahir)->translatedFormat('d M Y') : '' }}
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td class="text-center pe-4">
                                    <button type="button"
                                        class="btn btn-sm btn-warning text-dark fw-semibold btn-edit-siswa"
                                        data-bs-toggle="modal" data-bs-target="#modalEditSiswa"
                                        data-url="{{ route('guru.wali-kelas.siswa.update', $siswa->id) }}"
                                        data-nis="{{ $siswa->nis }}" data-nisn="{{ $siswa->nisn }}"
                                        data-nama="{{ $siswa->nama_lengkap }}" data-jk="{{ $siswa->jenis_kelamin }}"
                                        data-agama="{{ $siswa->agama }}" data-tempat="{{ $siswa->tempat_lahir ?? '' }}"
                                        data-tanggal="{{ !empty($siswa->tanggal_lahir) ? \Carbon\Carbon::parse($siswa->tanggal_lahir)->format('Y-m-d') : '' }}"
                                        data-alamat="{{ $siswa->alamat ?? '' }}" data-hp="{{ $siswa->no_hp ?? '' }}"
                                        data-ayah="{{ $siswa->nama_ayah ?? '' }}" data-ibu="{{ $siswa->nama_ibu ?? '' }}">
                                        <i class="bi bi-pencil-square me-1"></i>Edit
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="bi bi-people fs-2 d-block mb-2"></i>
                                    Data siswa tidak ditemukan di kelas ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="card-footer bg-white py-3 d-flex justify-content-between align-items-center small text-muted">
                <span>Menampilkan <strong>{{ $siswas->count() }}</strong> siswa di kelas
                    <strong>{{ $kelas->nama_kelas }}</strong></span>
                <span><i class="bi bi-shield-lock me-1"></i>Penghapusan data siswa hanya dapat dilakukan oleh
                    Administrator</span>
            </div>
        </div>
    </div>

    <!-- Modal Edit Biodata Siswa -->
    <div class="modal fade" id="modalEditSiswa" tabindex="-1" aria-labelledby="modalEditSiswaLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <form id="formEditSiswa" method="POST" action="">
                    @csrf
                    @method('PUT')
                    <div class="modal-header bg-light">
                        <h5 class="modal-title fw-bold" id="modalEditSiswaLabel">
                            <i class="bi bi-pencil-square text-primary me-2"></i>Edit Data Siswa
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">NIS <span class="text-danger">*</span></label>
                                <input type="text" name="nis" id="edit_nis" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">NISN</label>
                                <input type="text" name="nisn" id="edit_nisn" class="form-control">
                            </div>
                            <div class="col-md-8">
                                <label class="form-label fw-semibold">Nama Lengkap <span
                                        class="text-danger">*</span></label>
                                <input type="text" name="nama_lengkap" id="edit_nama" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Jenis Kelamin <span
                                        class="text-danger">*</span></label>
                                <select name="jenis_kelamin" id="edit_jk" class="form-select" required>
                                    <option value="L">Laki-laki (L)</option>
                                    <option value="P">Perempuan (P)</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Agama</label>
                                <select name="agama" id="edit_agama" class="form-select">
                                    <option value="">-- Pilih Agama --</option>
                                    <option value="Islam">Islam</option>
                                    <option value="Protestan">Protestan</option>
                                    <option value="Katolik">Katolik</option>
                                    <option value="Hindu">Hindu</option>
                                    <option value="Buddha">Buddha</option>
                                    <option value="Konghucu">Konghucu</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Tempat Lahir</label>
                                <input type="text" name="tempat_lahir" id="edit_tempat" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Tanggal Lahir</label>
                                <input type="date" name="tanggal_lahir" id="edit_tanggal" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">No. HP / WhatsApp</label>
                                <input type="text" name="no_hp" id="edit_hp" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Nama Ayah</label>
                                <input type="text" name="nama_ayah" id="edit_ayah" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Nama Ibu</label>
                                <input type="text" name="nama_ibu" id="edit_ibu" class="form-control">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold">Alamat Lengkap</label>
                                <textarea name="alamat" id="edit_alamat" rows="2" class="form-control"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary fw-semibold">
                            <i class="bi bi-save me-1"></i>Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const formEdit = document.getElementById('formEditSiswa');
            document.querySelectorAll('.btn-edit-siswa').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    formEdit.action = this.dataset.url;
                    document.getElementById('edit_nis').value = this.dataset.nis || '';
                    document.getElementById('edit_nisn').value = this.dataset.nisn || '';
                    document.getElementById('edit_nama').value = this.dataset.nama || '';
                    document.getElementById('edit_jk').value = this.dataset.jk || 'L';
                    document.getElementById('edit_agama').value = this.dataset.agama || '';
                    document.getElementById('edit_tempat').value = this.dataset.tempat || '';
                    document.getElementById('edit_tanggal').value = this.dataset.tanggal || '';
                    document.getElementById('edit_hp').value = this.dataset.hp || '';
                    document.getElementById('edit_ayah').value = this.dataset.ayah || '';
                    document.getElementById('edit_ibu').value = this.dataset.ibu || '';
                    document.getElementById('edit_alamat').value = this.dataset.alamat || '';
                });
            });
        });
    </script>
@endpush
