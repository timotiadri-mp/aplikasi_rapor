@extends('layouts.app')
@section('title', 'Pilih Kelas - Anggota Rombel')
@section('content')
<div class="mb-4">
    <h4 class="fw-bold text-dark"><i class="bi bi-person-lines-fill text-primary me-2"></i>Plotting Anggota Rombel</h4>
    <p class="text-muted">Pilih kelas di bawah ini untuk mengelola anggota (siswa) pada <strong>TA {{ $pengaturanAktif->tahun_ajaran }} ({{ $pengaturanAktif->semester }})</strong>.</p>
</div>

<div class="row g-3">
    @foreach($kelas as $k)
    <div class="col-12 col-md-6 col-xl-4">
        <div class="card card-modern border-0 shadow-sm h-100">
            <div class="card-body p-4 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <span class="badge bg-primary fs-6 px-3 py-2">{{ $k->nama_kelas }}</span>
                        <span class="badge {{ $k->anggota_count > 0 ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }} rounded-pill px-2 py-1">
                            <i class="bi bi-people-fill me-1"></i> {{ $k->anggota_count }} Siswa
                        </span>
                    </div>
                    <div class="fw-bold text-dark mt-3">{{ $k->jurusan->konsentrasi_keahlian ?? '-' }}</div>
                    <div class="small text-muted">{{ $k->jurusan->program_keahlian ?? '-' }}</div>
                </div>
                <div class="mt-4 pt-3 border-top text-end">
                    <a href="{{ route('anggota-kelas.manage', $k->kelas_id) }}" class="btn btn-primary btn-sm px-4 rounded-pill">
                        Kelola Anggota <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
    @endforeach
</div>
@endsection