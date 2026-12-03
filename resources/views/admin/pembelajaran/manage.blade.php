@extends('layouts.app')

@section('title', 'Atur Guru Mapel - ' . $kelas->nama_kelas)

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
    <div>
        <a href="{{ route('pembelajaran.index') }}" class="text-decoration-none small text-muted mb-1 d-inline-block">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Kelas
        </a>
        <h4 class="fw-bold text-dark mb-1">
            <i class="bi bi-easel2-fill text-primary me-2"></i>Kelas {{ $kelas->nama_kelas }}
            <span class="badge bg-primary-subtle text-primary fs-6 ms-1">Tingkat {{ $kelas->angkatan }}</span>
        </h4>
        <p class="text-muted small mb-0">
            {{ $kelas->jurusan->konsentrasi_keahlian ?? '-' }} &bull;
            TA {{ $pengaturanAktif->tahun_ajaran }} (Semester {{ $pengaturanAktif->semester }})
        </p>
    </div>
</div>

@if($mapelAngkatan->isEmpty())
    <div class="card card-modern border-0 shadow-sm">
        <div class="card-body text-center py-5 text-muted">
            <i class="bi bi-journal-x fs-1 d-block mb-2 opacity-50"></i>
            Belum ada mata pelajaran yang diatur untuk <strong>Tingkat {{ $kelas->angkatan }}</strong>.<br>
            Silakan atur terlebih dahulu di menu
            <a href="{{ route('mapel-angkatan.index', ['angkatan' => $kelas->angkatan]) }}" class="fw-bold">Mapel per Tingkat</a>.
        </div>
    </div>
@else
    <form action="{{ route('pembelajaran.sync', $kelas->kelas_id) }}" method="POST">
        @csrf
        <div class="card card-modern border-0 shadow-sm">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold text-dark mb-0">
                    <i class="bi bi-list-ul text-primary me-2"></i>Daftar Mata Pelajaran Tingkat {{ $kelas->angkatan }} ({{ $mapelAngkatan->count() }} Mapel)
                </h6>
                <button type="submit" class="btn btn-primary btn-sm px-4 fw-semibold shadow-sm">
                    <i class="bi bi-shield-check me-1"></i> Simpan Plotting
                </button>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-secondary text-uppercase">
                            <tr>
                                <th class="ps-4 py-3" style="width: 55px;">No</th>
                                <th class="py-3" style="width: 130px;">Kode</th>
                                <th class="py-3">Mata Pelajaran</th>
                                <th class="py-3" style="width: 160px;">Kelompok</th>
                                <th class="pe-4 py-3" style="width: 340px;">Guru Pengampu</th>
                            </tr>
                        </thead>
                        <tbody class="small">
                            @foreach($mapelAngkatan as $index => $item)
                                @php
                                    $mapel = $item->mataPelajaran;
                                    $selectedGuru = $existingPlotting[$mapel->id] ?? '';
                                @endphp
                                <tr>
                                    <td class="ps-4 fw-semibold text-muted">{{ $index + 1 }}</td>
                                    <td>
                                        <span class="badge bg-primary-subtle text-primary border font-monospace px-2 py-1">
                                            {{ $mapel->kode_mapel }}
                                        </span>
                                    </td>
                                    <td class="fw-bold text-dark">{{ $mapel->nama_mapel }}</td>
                                    <td>
                                        <span class="badge bg-light text-secondary border px-2 py-1">
                                            {{ $mapel->kelompok }}
                                        </span>
                                    </td>
                                    <td class="pe-4">
                                        <select name="guru_ids[{{ $mapel->id }}]" class="form-select form-select-sm {{ $selectedGuru ? 'border-success bg-success bg-opacity-10 fw-semibold' : '' }}">
                                            <option value="">-- Belum Ditentukan --</option>
                                            @foreach($gurus as $guru)
                                                <option value="{{ $guru->id }}" {{ $selectedGuru == $guru->id ? 'selected' : '' }}>
                                                    {{ $guru->nama_lengkap }} {{ $guru->nip ? '('.$guru->nip.')' : '' }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card-footer bg-white border-top py-3 text-end">
                <a href="{{ route('pembelajaran.index') }}" class="btn btn-light border px-4 me-2">Batal</a>
                <button type="submit" class="btn btn-primary px-5 fw-bold shadow-sm">
                    <i class="bi bi-shield-check me-2"></i> Simpan Plotting Pembelajaran
                </button>
            </div>
        </div>
    </form>
@endif
@endsection