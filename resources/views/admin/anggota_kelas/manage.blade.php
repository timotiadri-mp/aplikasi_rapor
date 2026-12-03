@extends('layouts.app')
@section('title', 'Kelola Anggota Kelas: ' . $kelas->nama_kelas)
@section('content')

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
    <div>
        <a href="{{ route('anggota-kelas.index') }}" class="text-decoration-none small text-muted mb-1 d-inline-block">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Kelas
        </a>
        <h4 class="fw-bold text-dark mb-0">
            Anggota Kelas <span class="text-primary">{{ $kelas->nama_kelas }}</span>
        </h4>
        <div class="small text-muted mt-1">TA: {{ $pengaturanAktif->tahun_ajaran }} | {{ $kelas->jurusan->konsentrasi_keahlian ?? '-' }}</div>
    </div>
    <div>
        <button class="btn btn-success px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalTambahSiswa">
            <i class="bi bi-person-plus-fill me-1"></i> Tambah Siswa ke Kelas
        </button>
    </div>
</div>

<!-- Tabel Siswa yang SUDAH Berada di Kelas -->
<div class="card card-modern border-0 shadow-sm">
    <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold">Daftar Siswa Terdaftar</h6>
        <span class="badge bg-primary-subtle text-primary rounded-pill px-3">{{ $anggotaTerdaftar->count() }} Siswa</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small text-secondary">
                    <tr>
                        <th class="ps-4">No</th>
                        <th>NIS/NISN</th>
                        <th>Nama Siswa</th>
                        <th>L/P</th>
                        <th>Status Akhir</th>
                        <th class="text-center pe-4">Keluarkan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($anggotaTerdaftar as $index => $agt)
                    <tr>
                        <td class="ps-4 text-muted">{{ $index + 1 }}</td>
                        <td>
                            <div class="small">{{ $agt->siswa->nis ?? '-' }}</div>
                            <div class="small text-muted">{{ $agt->siswa->nisn ?? '-' }}</div>
                        </td>
                        <td class="fw-bold text-dark">{{ $agt->siswa->nama_lengkap ?? '-' }}</td>
                        <td>{{ $agt->siswa->jenis_kelamin ?? '-' }}</td>
                        <td><span class="badge bg-warning-subtle text-warning-emphasis text-uppercase">{{ $agt->status_akhir }}</span></td>
                        <td class="text-center pe-4">
                            <form id="form-hapus-{{ $agt->id }}" action="{{ route('anggota-kelas.destroy', $agt->id) }}" method="POST">
                                @csrf @method('DELETE')
                                <button type="button" class="btn btn-sm btn-outline-danger" onclick="konfirmasiHapus('form-hapus-{{ $agt->id }}', 'Keluarkan {{ addslashes($agt->siswa->nama_lengkap ?? '') }} dari kelas?')">
                                    <i class="bi bi-person-x"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="bi bi-inbox fs-1 d-block mb-2 opacity-50"></i>
                            Belum ada siswa di kelas ini.<br>Klik tombol <strong>Tambah Siswa ke Kelas</strong>.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL PENCARIAN & CENTANG SISWA MASSAL                                    -->
<!-- ========================================================================= -->
<div class="modal fade" id="modalTambahSiswa" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form action="{{ route('anggota-kelas.store', $kelas->kelas_id) }}" method="POST" class="modal-content border-0 shadow-lg">
            @csrf
            <div class="modal-header bg-success text-white py-3 px-4">
                <h6 class="modal-title fw-bold"><i class="bi bi-person-check-fill me-2"></i>Pilih Siswa untuk Kelas {{ $kelas->nama_kelas }}</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0 bg-light">
                <!-- Kotak Pencarian Live -->
                <div class="p-3 bg-white border-bottom position-sticky top-0 z-1">
                    <input type="text" id="searchInput" class="form-control form-control-lg bg-light" placeholder="Ketik Nama, NIS, atau NISN untuk mencari...">
                    <div class="small text-muted mt-2 d-flex justify-content-between">
                        <span>Tersedia: <strong id="countTersedia">{{ $siswaTersedia->count() }}</strong> Siswa (Belum masuk kelas manapun)</span>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="checkAll">
                            <label class="form-check-label" style="cursor:pointer;" for="checkAll">Pilih Semua Tampil</label>
                        </div>
                    </div>
                </div>

                <!-- Daftar Checkbox Siswa -->
                <div class="list-group list-group-flush" id="siswaList">
                    @forelse($siswaTersedia as $siswa)
                    <label class="list-group-item list-group-item-action d-flex align-items-center py-3 siswa-item" style="cursor: pointer;">
                        <input class="form-check-input fs-5 me-3 siswa-checkbox" type="checkbox" name="siswa_ids[]" value="{{ $siswa->id }}">
                        <div class="flex-grow-1 search-text">
                            <div class="fw-bold text-dark mb-1">{{ $siswa->nama_lengkap }} ({{ $siswa->jenis_kelamin }})</div>
                            <div class="small text-muted">NIS: {{ $siswa->nis ?? '-' }} | NISN: {{ $siswa->nisn ?? '-' }}</div>
                        </div>
                    </label>
                    @empty
                    <div class="p-5 text-center text-muted">
                        Semua siswa aktif sudah masuk ke kelas pada Tahun Ajaran ini.
                    </div>
                    @endforelse
                </div>
            </div>
            <div class="modal-footer bg-white py-3">
                <button type="button" class="btn btn-light px-4" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-success px-4 fw-bold shadow-sm">Simpan Pilihan</button>
            </div>
        </form>
    </div>
</div>
@endsection
@push('scripts')
<script>
    // Live Search Filter (Cari Trus Centang)
    const searchInput = document.getElementById('searchInput');
    const items = document.querySelectorAll('.siswa-item');
    const checkAll = document.getElementById('checkAll');
    const checkboxes = document.querySelectorAll('.siswa-checkbox');

    if (searchInput) {
        searchInput.addEventListener('input', function(e) {
            const term = e.target.value.toLowerCase();
            let tampilCount = 0;

            items.forEach(item => {
                const text = item.querySelector('.search-text').textContent.toLowerCase();
                
                // Jika teks cocok dengan pencarian
                if (text.includes(term)) {
                    // Hapus class d-none (munculkan) dan kembalikan class d-flex
                    item.classList.remove('d-none');
                    item.classList.add('d-flex');
                    tampilCount++;
                } else {
                    // Hapus class d-flex dan tambahkan class d-none (sembunyikan)
                    item.classList.remove('d-flex');
                    item.classList.add('d-none');
                }
            });

            // Update indikator angka siswa yang tersedia/tampil
            const labelTersedia = document.getElementById('countTersedia');
            if(labelTersedia) labelTersedia.innerText = tampilCount;
        });
    }

    if (checkAll) {
        checkAll.addEventListener('change', function(e) {
            const isChecked = e.target.checked;
            // Hanya centang checkbox pada baris yang TIDAK memiliki class d-none (sedang tampil)
            items.forEach(item => {
                if(!item.classList.contains('d-none')) {
                    item.querySelector('.siswa-checkbox').checked = isChecked;
                }
            });
        });
    }

    @if($errors->any())
        Swal.fire('Gagal!', '{{ $errors->first() }}', 'warning');
    @endif
</script>
@endpush