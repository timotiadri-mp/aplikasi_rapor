@extends('layouts.app')

@section('title', 'Pengaturan Mata Pelajaran per Tingkat')

@section('content')
<!-- Header Halaman -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
    <div>
        <h4 class="fw-bold text-dark mb-1">
            <i class="bi bi-diagram-3-fill text-primary me-2"></i>Plotting Mapel per Tingkat
        </h4>
        <p class="text-muted small mb-0">Tentukan mata pelajaran yang diajarkan pada masing-masing tingkat (Kelas X, XI, dan XII).</p>
    </div>
</div>

<!-- Tab Navigasi Tingkat -->
<ul class="nav nav-pills mb-4 gap-2 bg-white p-2 rounded-3 shadow-sm border">
    @foreach(['X', 'XI', 'XII'] as $t)
    <li class="nav-item flex-fill text-center">
        <a href="{{ route('mapel-angkatan.index', ['angkatan' => $t]) }}"
           class="nav-link fw-bold py-2 {{ $angkatan == $t ? 'active shadow-sm' : 'text-secondary bg-light' }}">
            <i class="bi bi-layers-fill me-1"></i> Tingkat / Kelas {{ $t }}
            <span class="badge {{ $angkatan == $t ? 'bg-white text-primary' : 'bg-secondary text-white' }} rounded-pill ms-2">
                {{ $jumlahPerTingkat[$t] }} Mapel
            </span>
        </a>
    </li>
    @endforeach
</ul>

<form action="{{ route('mapel-angkatan.sync') }}" method="POST">
    @csrf
    <input type="hidden" name="angkatan" value="{{ $angkatan }}">

    <!-- Toolbar Pencarian & Pilih Semua -->
    <div class="card card-modern border-0 shadow-sm mb-4">
        <div class="card-body py-3 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="form-check mb-0">
                    <input class="form-check-input border-primary" type="checkbox" id="checkAllGlobal">
                    <label class="form-check-label fw-semibold small" for="checkAllGlobal" style="cursor: pointer;">
                        Pilih Semua Mapel
                    </label>
                </div>
                <span class="badge bg-primary-subtle text-primary border border-primary border-opacity-25 px-3 py-2 rounded-pill">
                    Terpilih: <strong id="counterTerpilih">{{ count($terpilih) }}</strong> Mapel
                </span>
            </div>

            <div class="d-flex gap-2 align-items-center">
                <div class="input-group input-group-sm" style="width: 260px;">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" id="searchMapel" class="form-control border-start-0" placeholder="Cari nama atau kode mapel...">
                </div>
                <button type="submit" class="btn btn-primary btn-sm px-4 py-2 fw-semibold shadow-sm">
                    <i class="bi bi-shield-check me-1"></i> Simpan Kelas {{ $angkatan }}
                </button>
            </div>
        </div>
    </div>

    <!-- Daftar Checklist Mapel Dikelompokkan -->
    @forelse($mapelPerKelompok as $kelompok => $daftarMapel)
    <div class="card card-modern border-0 shadow-sm mb-3 kelompok-card">
        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
            <h6 class="fw-bold text-dark mb-0">
                <i class="bi bi-bookmark-fill text-primary me-2"></i>Kelompok {{ $kelompok }}
            </h6>
            <div class="form-check mb-0">
                <input class="form-check-input check-kelompok" type="checkbox" id="chkKel_{{ Str::slug($kelompok) }}" data-kelompok="{{ Str::slug($kelompok) }}">
                <label class="form-check-label small text-muted" for="chkKel_{{ Str::slug($kelompok) }}" style="cursor: pointer;">
                    Pilih Kelompok Ini
                </label>
            </div>
        </div>
        <div class="card-body p-3">
            <div class="row g-2">
                @foreach($daftarMapel as $mapel)
                @php $isChecked = in_array($mapel->id, $terpilih); @endphp
                <div class="col-12 col-md-6 col-xl-4 mapel-item">
                    <label class="d-flex align-items-center gap-3 p-3 rounded-3 border h-100 mapel-box {{ $isChecked ? 'border-primary bg-primary bg-opacity-10' : 'bg-white' }}" style="cursor: pointer; transition: all 0.15s;">
                        <input class="form-check-input fs-5 m-0 chk-mapel kel-{{ Str::slug($kelompok) }}"
                               type="checkbox"
                               name="mapel_ids[]"
                               value="{{ $mapel->id }}"
                               {{ $isChecked ? 'checked' : '' }}>
                        <div class="mapel-text">
                            <span class="badge bg-primary-subtle text-primary border font-monospace mb-1">{{ $mapel->kode_mapel }}</span>
                            <div class="fw-bold text-dark small">{{ $mapel->nama_mapel }}</div>
                        </div>
                    </label>
                </div>
                @endforeach
            </div>
        </div>
    </div>
    @empty
    <div class="card card-modern border-0 shadow-sm">
        <div class="card-body text-center py-5 text-muted">
            <i class="bi bi-journal-x fs-1 d-block mb-2 opacity-50"></i>
            Master Mata Pelajaran masih kosong. Silakan tambahkan di menu <a href="{{ route('mata-pelajaran.index') }}" class="fw-bold">Mata Pelajaran</a> terlebih dahulu.
        </div>
    </div>
    @endforelse

    @if($mapelPerKelompok->isNotEmpty())
    <div class="text-end mt-4 mb-5">
        <button type="submit" class="btn btn-primary px-5 py-2 fw-bold shadow-sm">
            <i class="bi bi-shield-check me-2"></i> Simpan Pengaturan Mapel Kelas {{ $angkatan }}
        </button>
    </div>
    @endif
</form>
@endsection

@push('scripts')
<script>
    const checkboxes = document.querySelectorAll('.chk-mapel');
    const checkAllGlobal = document.getElementById('checkAllGlobal');
    const counterTerpilih = document.getElementById('counterTerpilih');
    const searchInput = document.getElementById('searchMapel');

    function updateUI() {
        let count = 0;
        checkboxes.forEach(cb => {
            const box = cb.closest('.mapel-box');
            if (cb.checked) {
                count++;
                box.classList.add('border-primary', 'bg-primary', 'bg-opacity-10');
                box.classList.remove('bg-white');
            } else {
                box.classList.remove('border-primary', 'bg-primary', 'bg-opacity-10');
                box.classList.add('bg-white');
            }
        });
        if (counterTerpilih) counterTerpilih.innerText = count;
    }

    // Event saat checkbox mapel diklik
    checkboxes.forEach(cb => cb.addEventListener('change', updateUI));

    // Pilih Semua Global (hanya yang sedang tampil)
    if (checkAllGlobal) {
        checkAllGlobal.addEventListener('change', function(e) {
            document.querySelectorAll('.mapel-item').forEach(item => {
                if (!item.classList.contains('d-none')) {
                    item.querySelector('.chk-mapel').checked = e.target.checked;
                }
            });
            updateUI();
        });
    }

    // Pilih Semua per Kelompok
    document.querySelectorAll('.check-kelompok').forEach(chkKel => {
        chkKel.addEventListener('change', function(e) {
            const slug = this.dataset.kelompok;
            document.querySelectorAll(`.kel-${slug}`).forEach(cb => {
                if (!cb.closest('.mapel-item').classList.contains('d-none')) {
                    cb.checked = e.target.checked;
                }
            });
            updateUI();
        });
    });

    // Live Search Mapel
    if (searchInput) {
        searchInput.addEventListener('input', function(e) {
            const term = e.target.value.toLowerCase();
            document.querySelectorAll('.mapel-item').forEach(item => {
                const teks = item.querySelector('.mapel-text').textContent.toLowerCase();
                if (teks.includes(term)) {
                    item.classList.remove('d-none');
                } else {
                    item.classList.add('d-none');
                }
            });
        });
    }
</script>
@endpush