@extends('layouts.app')

@section('title', 'Nilai Ekstrakurikuler Siswa')

@section('content')
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
    <style>
        .item-ekstra {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 0.6rem;
            padding: 0.65rem;
        }
    </style>

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-trophy-fill text-primary me-2"></i>Nilai Ekstrakurikuler Siswa
            </h4>
            <p class="text-muted small mb-0">
                Hubungkan siswa dengan kegiatan ekstrakurikuler (1 siswa dapat mengambil lebih dari 1 ekstrakurikuler).
                @if ($pengaturanAktif)
                    <span class="badge bg-primary-subtle text-primary border border-primary border-opacity-25 ms-1">
                        TA {{ $pengaturanAktif->tahun_ajaran }} (Semester {{ $pengaturanAktif->semester }})
                    </span>
                @endif
            </p>
        </div>
    </div>

    @if (!$pengaturanAktif)
        <div class="alert alert-warning border-0 shadow-sm rounded-3">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            Belum ada <strong>Tahun Pelajaran Aktif</strong>. Silakan aktifkan terlebih dahulu di menu <a
                href="{{ url('/pengaturan') }}" class="fw-bold">Pengaturan Rapor</a>.
        </div>
    @else
        <!-- Pemilih Kelas (Tom Select) -->
        <div class="card card-modern border-0 shadow-sm mb-4">
            <div class="card-body p-3">
                <form action="{{ route('nilai-ekstrakurikuler.index') }}" method="GET" class="row g-2 align-items-end">
                    <div class="col-12 col-md-9">
                        <label for="kelas_id" class="form-label small fw-bold text-dark mb-1">
                            <i class="bi bi-door-open-fill text-primary me-1"></i> Pilih Kelas
                        </label>
                        <select name="kelas_id" id="kelas_id" class="form-select border-primary" required>
                            <option value="">-- Cari & Pilih Kelas --</option>
                            @foreach ($daftarKelas as $kls)
                                <option value="{{ $kls->kelas_id }}"
                                    {{ ($selectedKelas->kelas_id ?? '') == $kls->kelas_id ? 'selected' : '' }}>
                                    [{{ $kls->angkatan }}] {{ $kls->nama_kelas }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-3">
                        <button type="submit" class="btn btn-primary w-100 fw-semibold">
                            <i class="bi bi-table me-1"></i> Tampilkan Siswa
                        </button>
                    </div>
                </form>
            </div>
        </div>

        @if (!$selectedKelas)
            <div class="card card-modern border-0 shadow-sm">
                <div class="card-body text-center py-5 text-muted">
                    <i class="bi bi-trophy fs-1 d-block mb-2 opacity-50"></i>
                    Silakan pilih <strong>Kelas</strong> di atas untuk mengisi data ekstrakurikuler siswa.
                </div>
            </div>
        @else
            <!-- Header Info Kelas -->
            <div class="card card-modern border-0 shadow-sm border-top border-primary border-4 mb-4">
                <div class="card-body p-3">
                    <div class="row g-2 small">
                        <div class="col-12 col-md-4">
                            <span class="text-muted fw-semibold">KELAS:</span>
                            <span class="fw-bold text-dark ms-1">{{ $selectedKelas->nama_kelas }}</span>
                        </div>
                        <div class="col-12 col-md-4">
                            <span class="text-muted fw-semibold">SEMESTER:</span>
                            <span class="fw-bold text-primary ms-1 text-uppercase">{{ $pengaturanAktif->semester }}</span>
                        </div>
                        <div class="col-12 col-md-4">
                            <span class="text-muted fw-semibold">TAHUN PELAJARAN:</span>
                            <span class="fw-bold text-dark ms-1">{{ $pengaturanAktif->tahun_ajaran }}</span>
                        </div>
                    </div>
                </div>
            </div>

            @if ($daftarEkstra->isEmpty())
                <div class="alert alert-warning border-0 shadow-sm rounded-3">
                    <i class="bi bi-exclamation-circle-fill me-2"></i>
                    Master data <strong>Ekstrakurikuler</strong> masih kosong.
                    @if (Auth::user()->isAdmin() || Auth::user()->punyaAksesModul('ekstrakurikuler'))
                        Silakan tambahkan terlebih dahulu di menu
                        <a href="{{ route('ekstrakurikuler.index') }}" class="fw-bold">Master Ekstrakurikuler</a>.
                    @else
                        Silakan hubungi Administrator atau Waka Kesiswaan untuk menambahkan daftar kegiatan ekstrakurikuler.
                    @endif
                </div>
            @elseif($daftarSiswa->isEmpty())
                <div class="alert alert-warning border-0 shadow-sm rounded-3">
                    <i class="bi bi-people-fill me-2"></i>
                    Belum ada siswa yang terdaftar di kelas <strong>{{ $selectedKelas->nama_kelas }}</strong> pada Tahun
                    Pelajaran aktif.
                </div>
            @else
                <form action="{{ route('nilai-ekstrakurikuler.store') }}" method="POST" id="formNilaiEkstra">
                    @csrf
                    <input type="hidden" name="kelas_id" value="{{ $selectedKelas->kelas_id }}">

                    <div class="card card-modern border-0 shadow-sm mb-5">
                        <!-- Header + Pencarian Nama Siswa Real-time -->
                        <div
                            class="card-header bg-white border-bottom py-3 px-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                            <div class="text-muted small">
                                Daftar Peserta Didik ({{ $daftarSiswa->count() }} Murid)
                            </div>
                            <div class="input-group input-group-sm" style="max-width: 300px;">
                                <span class="input-group-text bg-light border-end-0"><i
                                        class="bi bi-search text-muted"></i></span>
                                <input type="text" id="cariNamaSiswa" class="form-control border-start-0"
                                    placeholder="Cari nama atau NIS siswa...">
                            </div>
                        </div>

                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-top mb-0 small">
                                    <thead class="table-light text-secondary text-uppercase">
                                        <tr>
                                            <th class="ps-4 py-3" style="width: 240px;">Murid</th>
                                            <th class="py-3 pe-4">Ekstrakurikuler, Predikat & Keterangan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($daftarSiswa as $idx => $ak)
                                            @php
                                                $siswa = $ak->siswa;
                                                $listEkstra = $ekstraPerSiswa->get($siswa->id, collect());
                                            @endphp
                                            <tr class="baris-siswa-ekstra"
                                                data-search="{{ strtolower($siswa->nama_lengkap . ' ' . ($siswa->nis ?? '')) }}">
                                                <td class="ps-4 py-3">
                                                    <div class="fw-bold text-dark">{{ $idx + 1 }}.
                                                        {{ $siswa->nama_lengkap }}</div>
                                                    <div class="text-muted mb-2" style="font-size: 0.75rem;">NIS:
                                                        {{ $siswa->nis ?? '-' }}</div>
                                                    <button type="button"
                                                        class="btn btn-outline-primary btn-sm px-2 py-1 fw-semibold btn-tambah-ekstra"
                                                        data-siswa-id="{{ $siswa->id }}">
                                                        <i class="bi bi-plus-lg me-1"></i> Tambah Ekstra
                                                    </button>
                                                </td>
                                                <td class="py-3 pe-4">
                                                    <div class="container-ekstra d-flex flex-column gap-2"
                                                        id="container-ekstra-{{ $siswa->id }}">
                                                        @forelse($listEkstra as $eIdx => $item)
                                                            <div class="item-ekstra row g-2 align-items-start m-0">
                                                                <div class="col-12 col-md-4">
                                                                    <select
                                                                        name="ekstra[{{ $siswa->id }}][{{ $eIdx }}][ekstrakurikuler_id]"
                                                                        class="form-select form-select-sm input-track"
                                                                        required>
                                                                        <option value="">-- Pilih Ekstrakurikuler --
                                                                        </option>
                                                                        @foreach ($daftarEkstra as $eks)
                                                                            <option value="{{ $eks->id }}"
                                                                                {{ $item->ekstrakurikuler_id == $eks->id ? 'selected' : '' }}>
                                                                                [{{ $eks->kode_ekstra }}]
                                                                                {{ $eks->nama_ekstra }}
                                                                            </option>
                                                                        @endforeach
                                                                    </select>
                                                                </div>
                                                                <div class="col-12 col-md-3">
                                                                    <select
                                                                        name="ekstra[{{ $siswa->id }}][{{ $eIdx }}][predikat]"
                                                                        class="form-select form-select-sm input-track"
                                                                        required>
                                                                        @foreach (['Sangat Baik', 'Baik', 'Cukup', 'Kurang'] as $pred)
                                                                            <option value="{{ $pred }}"
                                                                                {{ $item->predikat == $pred ? 'selected' : '' }}>
                                                                                {{ $pred }}</option>
                                                                        @endforeach
                                                                    </select>
                                                                </div>
                                                                <div class="col-10 col-md-4">
                                                                    <textarea name="ekstra[{{ $siswa->id }}][{{ $eIdx }}][keterangan]"
                                                                        class="form-control form-control-sm input-track" rows="2"
                                                                        placeholder="Keterangan / deskripsi capaian (opsional)...">{{ $item->keterangan }}</textarea>
                                                                </div>
                                                                <div class="col-2 col-md-1 text-end">
                                                                    <button type="button"
                                                                        class="btn btn-outline-danger btn-sm px-2 py-1 btn-hapus-ekstra"
                                                                        title="Hapus Ekstra">
                                                                        <i class="bi bi-trash3"></i>
                                                                    </button>
                                                                </div>
                                                            </div>
                                                        @empty
                                                            <div class="text-muted fst-italic small empty-hint py-1">
                                                                Belum mengikuti ekstrakurikuler. Klik <strong>+ Tambah
                                                                    Ekstra</strong> untuk menambahkan.
                                                            </div>
                                                        @endforelse
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Sticky Bottom Bar Simpan -->
                    <div class="card border-0 shadow-lg rounded-3 sticky-bottom mb-3"
                        style="background-color: #0f172a; bottom: 15px; z-index: 1020;">
                        <div class="card-body py-3 px-4 d-flex justify-content-between align-items-center">
                            <div class="text-white small fw-semibold" id="statusSimpanEkstra">
                                <i class="bi bi-check-circle text-success me-1"></i> Siap menyimpan data ekstrakurikuler
                            </div>
                            <button type="submit" class="btn btn-primary px-4 fw-bold shadow-sm">
                                <i class="bi bi-floppy-fill me-1"></i> Simpan Ekstrakurikuler
                            </button>
                        </div>
                    </div>
                </form>
            @endif
        @endif
    @endif
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
    <script>
        // 1. Tom Select Pencarian Kelas
        if (document.getElementById('kelas_id')) {
            new TomSelect('#kelas_id', {
                create: false,
                allowEmptyOption: false,
                placeholder: 'Cari & pilih kelas...',
                sortField: {
                    field: 'text',
                    direction: 'asc'
                }
            });
        }

        // 2. Pencarian Nama Siswa Real-time di Tabel
        const inputCariSiswa = document.getElementById('cariNamaSiswa');
        if (inputCariSiswa) {
            inputCariSiswa.addEventListener('input', function() {
                const keyword = this.value.toLowerCase().trim();
                document.querySelectorAll('.baris-siswa-ekstra').forEach(row => {
                    const teks = row.dataset.search || '';
                    row.style.display = teks.includes(keyword) ? '' : 'none';
                });
            });
        }

        // 3. Tambah & Hapus Baris Ekstrakurikuler per Siswa
        const DAFTAR_EKSTRA = @json($daftarEkstra);
        const statusBar = document.getElementById('statusSimpanEkstra');
        let rowCounter = 1000;

        function tandaiPerubahan() {
            if (statusBar) {
                statusBar.innerHTML =
                    `<i class="bi bi-exclamation-circle text-warning me-1"></i> Ada perubahan yang belum disimpan`;
            }
        }

        function buatOpsiEkstra() {
            let html = '<option value="">-- Pilih Ekstrakurikuler --</option>';
            DAFTAR_EKSTRA.forEach(e => {
                html += `<option value="${e.id}">[${e.kode_ekstra}] ${e.nama_ekstra}</option>`;
            });
            return html;
        }

        document.querySelectorAll('.btn-tambah-ekstra').forEach(btn => {
            btn.addEventListener('click', function() {
                const siswaId = this.dataset.siswaId;
                const container = document.getElementById('container-ekstra-' + siswaId);
                if (!container) return;

                // Hapus teks placeholder jika ada
                const hint = container.querySelector('.empty-hint');
                if (hint) hint.remove();

                rowCounter++;
                const item = document.createElement('div');
                item.className = 'item-ekstra row g-2 align-items-start m-0';
                item.innerHTML = `
                <div class="col-12 col-md-4">
                    <select name="ekstra[${siswaId}][${rowCounter}][ekstrakurikuler_id]" class="form-select form-select-sm input-track" required>
                        ${buatOpsiEkstra()}
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <select name="ekstra[${siswaId}][${rowCounter}][predikat]" class="form-select form-select-sm input-track" required>
                        <option value="Sangat Baik">Sangat Baik</option>
                        <option value="Baik" selected>Baik</option>
                        <option value="Cukup">Cukup</option>
                        <option value="Kurang">Kurang</option>
                    </select>
                </div>
               <div class="col-10 col-md-4">
    <textarea name="ekstra[${siswaId}][${rowCounter}][keterangan]"
        class="form-control form-control-sm input-track"
        rows="2"
        placeholder="Keterangan / deskripsi capaian (opsional)..."></textarea>
</div>
                <div class="col-2 col-md-1 text-end">
                    <button type="button" class="btn btn-outline-danger btn-sm px-2 py-1 btn-hapus-ekstra" title="Hapus Ekstra">
                        <i class="bi bi-trash3"></i>
                    </button>
                </div>
            `;
                container.appendChild(item);
                tandaiPerubahan();
            });
        });

        // Event delegation untuk hapus baris & deteksi perubahan
        document.addEventListener('click', function(e) {
            const btnHapus = e.target.closest('.btn-hapus-ekstra');
            if (btnHapus) {
                const container = btnHapus.closest('.container-ekstra');
                btnHapus.closest('.item-ekstra').remove();

                if (container && container.querySelectorAll('.item-ekstra').length === 0) {
                    container.innerHTML =
                        `<div class="text-muted fst-italic small empty-hint py-1">Belum mengikuti ekstrakurikuler. Klik <strong>+ Tambah Ekstra</strong> untuk menambahkan.</div>`;
                }
                tandaiPerubahan();
            }
        });

        document.addEventListener('input', function(e) {
            if (e.target.classList.contains('input-track')) {
                tandaiPerubahan();
            }
        });
    </script>
@endpush
