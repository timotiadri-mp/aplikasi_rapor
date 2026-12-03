@extends('layouts.app')
@section('title', 'Proses Kenaikan Kelas')
@section('content')

<div class="mb-4">
    <h4 class="fw-bold text-dark"><i class="bi bi-arrow-up-right-square-fill text-success me-2"></i>Proses Kenaikan / Kelulusan</h4>
    <p class="text-muted mb-0">Pindahkan siswa secara massal ke Tahun Pelajaran dan Kelas baru sesuai skenario yang Anda inginkan.</p>
</div>

<form action="{{ route('anggota-kelas.proses') }}" method="POST" id="formKenaikan">
    @csrf
    <div class="row g-4">
        <!-- PANEL SUMBER (KIRI) -->
        <div class="col-12 col-lg-6">
            <div class="card card-modern border-0 shadow-sm h-100 border-top border-primary border-4">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold text-primary mb-0"><i class="bi bi-box-arrow-right me-2"></i>PANEL SUMBER (Asal)</h6>
                </div>
                <div class="card-body bg-light bg-opacity-50 p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Tahun Pelajaran Asal</label>
                        <select name="pengaturan_id_asal" id="ta_asal" class="form-select border-primary" required>
                            <option value="">-- Pilih TA Lama --</option>
                            @foreach($pengaturans as $p)
                                <option value="{{ $p->pengaturan_id }}">TA {{ $p->tahun_ajaran }} (Smt {{ $p->semester }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Pilih Kelas Asal</label>
                        <select name="kelas_id_asal" id="kelas_asal" class="form-select border-primary" required disabled>
                            <option value="">-- Pilih Kelas --</option>
                            @foreach($kelas as $k)
                                <option value="{{ $k->kelas_id }}">{{ $k->nama_kelas }} ({{ $k->jurusan->konsentrasi_keahlian ?? '-' }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <!-- PANEL TUJUAN (KANAN) -->
        <div class="col-12 col-lg-6">
            <div class="card card-modern border-0 shadow-sm h-100 border-top border-success border-4">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold text-success mb-0"><i class="bi bi-box-arrow-in-right me-2"></i>PANEL TUJUAN (Baru)</h6>
                </div>
                <div class="card-body bg-light bg-opacity-50 p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Tahun Pelajaran Tujuan</label>
                        <select name="pengaturan_id_tujuan" id="ta_tujuan" class="form-select border-success" required>
                            <option value="">-- Pilih TA Baru --</option>
                            @foreach($pengaturans as $p)
                                <option value="{{ $p->pengaturan_id }}">TA {{ $p->tahun_ajaran }} (Smt {{ $p->semester }}) {{ $p->is_active ? ' - AKTIF' : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Aksi Status</label>
                        <select name="status_aksi" id="status_aksi" class="form-select border-success fw-bold" required>
                            <option value="naik">NAIK KELAS</option>
                            <option value="tinggal">TINGGAL KELAS (Mengulang)</option>
                            <option value="lulus">LULUS (Alumni)</option>
                        </select>
                    </div>
                    <div class="mb-3" id="box_kelas_tujuan">
                        <label class="form-label small fw-semibold">Pilih Kelas Tujuan</label>
                        <select name="kelas_id_tujuan" id="kelas_tujuan" class="form-select border-success">
                            <option value="">-- Pilih Kelas Tujuan --</option>
                            @foreach($kelas as $k)
                                <option value="{{ $k->kelas_id }}">{{ $k->nama_kelas }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- AREA CEKLIS SISWA (BAWAH) -->
    <div class="card card-modern border-0 shadow-sm mt-4">
        <div class="card-header bg-dark text-white py-3 d-flex justify-content-between align-items-center">
            <h6 class="mb-0 fw-bold"><i class="bi bi-list-check me-2"></i>Pilih Siswa yang Diproses</h6>
            <div style="width: 300px;">
                <input type="text" id="cariSiswaKenaikan" class="form-control form-control-sm" placeholder="Ketik nama siswa..." disabled>
            </div>
        </div>
        
        <div class="card-body p-0">
            <div class="p-3 bg-light border-bottom d-flex justify-content-between align-items-center">
                <div class="form-check">
                    <input class="form-check-input border-secondary" type="checkbox" id="checkAllNaik" disabled>
                    <label class="form-check-label fw-bold" for="checkAllNaik">Pilih Semua Tampil</label>
                </div>
                <span class="badge bg-secondary" id="indikatorJumlah">0 Siswa Ditemukan</span>
            </div>

            <!-- List Loader -->
            <div id="loaderSiswa" class="text-center py-5 d-none">
                <div class="spinner-border text-primary" role="status"></div>
                <div class="mt-2 small text-muted">Memuat data siswa...</div>
            </div>

            <!-- Area Render Data -->
            <div class="list-group list-group-flush" id="listSiswaRender">
                <div class="text-center py-5 text-muted small" id="pesanKosong">
                    Silakan pilih <strong>Tahun Pelajaran Asal</strong> dan <strong>Kelas Asal</strong> terlebih dahulu.
                </div>
            </div>
        </div>

        <div class="card-footer bg-white py-3 text-end">
            <button type="submit" id="btnSubmitProses" class="btn btn-primary px-5 fw-bold shadow-sm" disabled>
                <i class="bi bi-rocket-takeoff-fill me-2"></i> PROSES PINDAH / NAIK KELAS
            </button>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
    const taAsal = document.getElementById('ta_asal');
    const kelasAsal = document.getElementById('kelas_asal');
    const statusAksi = document.getElementById('status_aksi');
    const boxKelasTujuan = document.getElementById('box_kelas_tujuan');
    const kelasTujuan = document.getElementById('kelas_tujuan');
    
    const listArea = document.getElementById('listSiswaRender');
    const loader = document.getElementById('loaderSiswa');
    const pesanKosong = document.getElementById('pesanKosong');
    const inputCari = document.getElementById('cariSiswaKenaikan');
    const checkAll = document.getElementById('checkAllNaik');
    const btnSubmit = document.getElementById('btnSubmitProses');
    const indikatorJumlah = document.getElementById('indikatorJumlah');

    // 1. Enable kelas jika TA sudah dipilih
    taAsal.addEventListener('change', function() {
        if(this.value !== "") {
            kelasAsal.disabled = false;
        } else {
            kelasAsal.disabled = true;
            kelasAsal.value = "";
            kosongkanList();
        }
    });

    // 2. Fetch AJAX saat Kelas Asal dipilih
    kelasAsal.addEventListener('change', function() {
        if(this.value !== "" && taAsal.value !== "") {
            fetchSiswa(taAsal.value, this.value);
        } else {
            kosongkanList();
        }
    });

    // 3. Sembunyikan Kelas Tujuan jika aksi = "Lulus"
    statusAksi.addEventListener('change', function() {
        if(this.value === 'lulus') {
            boxKelasTujuan.classList.add('d-none');
            kelasTujuan.required = false;
        } else {
            boxKelasTujuan.classList.remove('d-none');
            kelasTujuan.required = true;
        }
    });

    // 4. AJAX Fetch
    function fetchSiswa(ta_id, kelas_id) {
        pesanKosong?.classList.add('d-none');
        listArea.innerHTML = '';
        loader.classList.remove('d-none');
        inputCari.disabled = true;
        checkAll.disabled = true;
        btnSubmit.disabled = true;

        fetch(`{{ route('anggota-kelas.get-siswa') }}?pengaturan_id=${ta_id}&kelas_id=${kelas_id}`)
            .then(res => res.json())
            .then(data => {
                loader.classList.add('d-none');
                if(data.length > 0) {
                    renderSiswa(data);
                    inputCari.disabled = false;
                    checkAll.disabled = false;
                    btnSubmit.disabled = false;
                    indikatorJumlah.innerText = data.length + " Siswa Ditemukan";
                } else {
                    listArea.innerHTML = `<div class="text-center py-5 text-muted small">Tidak ada siswa berstatus 'Proses' di kelas ini.</div>`;
                    indikatorJumlah.innerText = "0 Siswa Ditemukan";
                }
            })
            .catch(err => {
                loader.classList.add('d-none');
                listArea.innerHTML = `<div class="text-center py-4 text-danger small">Gagal mengambil data server.</div>`;
            });
    }

    function renderSiswa(data) {
        let html = '';
        data.forEach(item => {
            let siswa = item.siswa;
            html += `
            <label class="list-group-item list-group-item-action d-flex align-items-center py-3 siswa-baris" style="cursor: pointer;">
                <input class="form-check-input fs-5 me-3 chk-siswa" type="checkbox" name="siswa_ids[]" value="${siswa.id}">
                <div class="flex-grow-1 box-teks">
                    <div class="fw-bold text-dark mb-1">${siswa.nis ?? '-'} — ${siswa.nama_lengkap}</div>
                    <div class="small text-muted">Status saat ini: <span class="badge bg-secondary">${item.status_akhir}</span> | L/P: ${siswa.jenis_kelamin}</div>
                </div>
            </label>`;
        });
        listArea.innerHTML = html;
        checkAll.checked = false; // reset
    }

    function kosongkanList() {
        listArea.innerHTML = `<div class="text-center py-5 text-muted small" id="pesanKosong">Silakan pilih Tahun Pelajaran Asal dan Kelas Asal.</div>`;
        inputCari.disabled = true;
        checkAll.disabled = true;
        btnSubmit.disabled = true;
        indikatorJumlah.innerText = "0 Siswa Ditemukan";
    }

    // 5. Pencarian Live (Manipulasi Class d-none)
    inputCari.addEventListener('input', function(e) {
        const term = e.target.value.toLowerCase();
        const baris = document.querySelectorAll('.siswa-baris');
        let tampil = 0;

        baris.forEach(item => {
            const teks = item.querySelector('.box-teks').textContent.toLowerCase();
            if(teks.includes(term)) {
                item.classList.remove('d-none');
                item.classList.add('d-flex');
                tampil++;
            } else {
                item.classList.remove('d-flex');
                item.classList.add('d-none');
            }
        });
        indikatorJumlah.innerText = tampil + " Siswa Ditemukan";
    });

    // 6. Centang Semua Tampil
    checkAll.addEventListener('change', function(e) {
        const baris = document.querySelectorAll('.siswa-baris');
        baris.forEach(item => {
            if(!item.classList.contains('d-none')) {
                item.querySelector('.chk-siswa').checked = e.target.checked;
            }
        });
    });

    @if($errors->any())
        Swal.fire('Gagal!', '{{ $errors->first() }}', 'warning');
    @endif
</script>
@endpush