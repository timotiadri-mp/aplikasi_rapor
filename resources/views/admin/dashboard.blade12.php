@extends('layouts.app')

@section('title', 'Dashboard Akademik')

@section('content')
@php
    $identitasSekolah = \App\Models\Sekolah::first();
    $logoApp = ($identitasSekolah && $identitasSekolah->logo) ? asset('storage/' . $identitasSekolah->logo) : null;
    $namaApp = ($identitasSekolah && $identitasSekolah->nama_sekolah) ? $identitasSekolah->nama_sekolah : 'E-RAPOR SMK';

    // Ambil data pengaturan yang is_active = true
    $pengaturanAktif = \App\Models\Pengaturan::where('is_active', true)->first() 
        ?? \App\Models\Pengaturan::first();

    $semesterAktif   = $pengaturanAktif->semester ?? 'Ganjil';
    $tahunAktif      = $pengaturanAktif->tahun_ajaran ?? '2026/2027';
    $jenisRaporAktif = $pengaturanAktif->jenis_rapor ?? 'Kurikulum Merdeka';
@endphp
<!-- Banner Sambutan Dinamis dari Pengaturan Aktif -->
<div class="card card-modern border-0 mb-4 overflow-hidden" style="background: linear-gradient(120deg, #1e3a8a, #2563eb); color: white;">
    <div class="card-body p-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="badge bg-white text-primary fw-semibold px-3 py-1 rounded-pill">
                    <i class="bi bi-calendar3 me-1"></i> TA {{ $pengaturanAktif->tahun_ajaran ?? '2026/2027' }}
                </span>
                <span class="badge bg-warning text-dark fw-semibold px-3 py-1 rounded-pill">
                    Semester {{ $pengaturanAktif->semester ?? 'Ganjil' }}
                </span>
                <span class="badge bg-info text-white fw-semibold px-3 py-1 rounded-pill">
                    {{ $pengaturanAktif->jenis_rapor ?? 'Kurikulum Merdeka' }}
                </span>
            </div>
            <h4 class="fw-bold mb-1">Selamat Datang di Panel E-Rapor!</h4>
            <p class="mb-0 text-white-50 small">
                Sistem penilaian akademik aktif untuk <strong>Tahun Pelajaran {{ $pengaturanAktif->tahun_ajaran ?? '2026/2027' }} Semester {{ $pengaturanAktif->semester ?? 'Ganjil' }}</strong>.
            </p>
        </div>
        <div class="d-flex gap-2 flex-shrink-0">
            <a href="{{ route('pengaturan.index') }}" class="btn btn-light text-primary fw-semibold shadow-sm">
                <i class="bi bi-sliders me-1"></i> Kelola Periode
            </a>
        </div>
    </div>
</div>

<!-- 4 Kartu Statistik Utama -->
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card card-modern h-100 p-3">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                    <i class="bi bi-diagram-3-fill"></i>
                </div>
                <div>
                    <div class="text-muted small fw-medium">Konsentrasi Keahlian</div>
                    <h4 class="fw-bold mb-0 text-dark">{{ $totalJurusan ?? 0 }} <small class="fs-6 fw-normal text-muted">Jurusan</small></h4>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card card-modern h-100 p-3">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon bg-success bg-opacity-10 text-success">
                    <i class="bi bi-door-open-fill"></i>
                </div>
                <div>
                    <div class="text-muted small fw-medium">Rombongan Belajar</div>
                    <h4 class="fw-bold mb-0 text-dark">{{ $totalKelas ?? 0 }} <small class="fs-6 fw-normal text-muted">Kelas</small></h4>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card card-modern h-100 p-3">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                    <i class="bi bi-award-fill"></i>
                </div>
                <div>
                    <div class="text-muted small fw-medium">Akreditasi Sekolah</div>
                    <h4 class="fw-bold mb-0 text-dark">{{ $sekolah->akreditasi ?? 'A' }} <small class="fs-6 fw-normal text-muted">(Unggul)</small></h4>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card card-modern h-100 p-3">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon bg-info bg-opacity-10 text-info">
                    <i class="bi bi-journal-bookmark-fill"></i>
                </div>
                <div>
                    <div class="text-muted small fw-medium">Format Rapor Aktif</div>
                    <h6 class="fw-bold mb-0 text-dark">{{ $pengaturanAktif->jenis_rapor ?? 'Kurikulum Merdeka' }}</h6>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Baris Konten Profil Sekolah & Tabel Daftar Kelas -->
<div class="row g-4">
    <!-- Kiri: Profil Sekolah -->
    <div class="col-12 col-xl-4">
        <div class="card card-modern h-100">
            <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0 text-dark">
                    <i class="bi bi-building-check text-primary me-2"></i>Profil Satuan Pendidikan
                </h6>
                <span class="badge bg-primary-subtle text-primary">NPSN: {{ $sekolah->npsn ?? '50103921' }}</span>
            </div>
            <div class="card-body">
                <div class="p-3 rounded-3 bg-light mb-3 border">
                    <div class="fw-bold text-dark fs-6">{{ $sekolah->nama_sekolah ?? 'Belum diatur' }}</div>
                    <div class="text-muted small mt-1">
                        <i class="bi bi-geo-alt me-1 text-danger"></i>{{ $sekolah->alamat ?? '-' }}
                    </div>
                </div>

                <div class="small">
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">Kepala Sekolah</span>
                        <span class="fw-semibold text-dark text-end">{{ $sekolah->kepalaSekolah->nama ?? 'Belum diatur' }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">NIP Kepala Sekolah</span>
                        <span class="fw-semibold text-dark">{{ $sekolah->kepalaSekolah->nip ?? '-' }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">Wilayah</span>
                        <span class="fw-semibold text-dark">{{ $sekolah->kabupaten_kota ?? '-' }}, {{ $sekolah->provinsi ?? '-' }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-2">
                        <span class="text-muted">Email Resmi</span>
                        <span class="fw-semibold text-primary">{{ $sekolah->email ?? '-' }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Kanan: Tabel Rombel Singkat -->
    <div class="col-12 col-xl-8">
        <div class="card card-modern h-100">
            <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0 text-dark">
                    <i class="bi bi-table text-primary me-2"></i>Daftar Rombel Terbaru
                </h6>
                <a href="{{ route('kelas.index') }}" class="btn btn-sm btn-outline-primary">
                    Lihat Semua Kelas <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-secondary">
                            <tr>
                                <th class="ps-4 py-3" style="width: 50px;">No</th>
                                <th class="py-3">Nama Kelas</th>
                                <th class="py-3">Konsentrasi Keahlian</th>
                                <th class="py-3">Program Keahlian</th>
                            </tr>
                        </thead>
                        <tbody class="small">
                            @forelse($daftarKelas ?? [] as $idx => $k)
                            <tr>
                                <td class="ps-4 fw-semibold text-muted">{{ $idx + 1 }}</td>
                                <td><span class="badge bg-primary px-2 py-1">{{ $k->nama_kelas }}</span></td>
                                <td class="fw-medium text-dark">{{ $k->jurusan->konsentrasi_keahlian ?? '-' }}</td>
                                <td class="text-muted">{{ $k->jurusan->program_keahlian ?? '-' }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted">Belum ada data kelas.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah Kelas Singkat -->
<div class="modal fade" id="modalTambahKelas" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('kelas.store') }}" method="POST" class="modal-content border-0 shadow">
            @csrf
            <div class="modal-header bg-primary text-white">
                <h6 class="modal-title fw-bold"><i class="bi bi-plus-circle me-2"></i>Tambah Kelas Cepat</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Kelas / Rombel</label>
                    <input type="text" name="nama_kelas" class="form-control text-uppercase" placeholder="Contoh: X PPLG 2" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Pilih Jurusan</label>
                    <select name="jurusan_id" class="form-select" required>
                        <option value="">-- Pilih Jurusan --</option>
                        @foreach(\App\Models\Jurusan::orderBy('konsentrasi_keahlian')->get() as $j)
                            <option value="{{ $j->jurusan_id }}">{{ $j->konsentrasi_keahlian }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm px-3"><i class="bi bi-check2-circle me-1"></i>Simpan</button>
            </div>
        </form>
    </div>
</div>
@endsection