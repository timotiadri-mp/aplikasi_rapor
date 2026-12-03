@extends('layouts.app')

@section('title', 'Data Wali Kelas')

@section('content')
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
    <style>
        .ts-dropdown {
            z-index: 1065 !important;
        }
    </style>

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-person-badge-fill text-primary me-2"></i>Data Wali Kelas
            </h4>
            <p class="text-muted small mb-0">
                Tetapkan 1 guru sebagai wali kelas untuk setiap kelas. Guru yang sudah terpilih tidak dapat dipilih di kelas
                lain.
                @if ($pengaturanAktif)
                    <span class="badge bg-primary-subtle text-primary border border-primary border-opacity-25 ms-1">
                        TA {{ $pengaturanAktif->tahun_ajaran }} (Semester {{ $pengaturanAktif->semester }})
                    </span>
                @endif
            </p>
        </div>

        @if ($pengaturanAktif && $daftarPengaturan->isNotEmpty())
            <button type="button" class="btn btn-outline-primary btn-sm px-3 py-2 fw-semibold shadow-sm"
                data-bs-toggle="modal" data-bs-target="#modalSalinNaik">
                <i class="bi bi-arrow-up-right-circle-fill me-1"></i> Ikutkan / Salin Wali Kelas
            </button>
        @endif
    </div>

    @if (!$pengaturanAktif)
        <div class="alert alert-warning border-0 shadow-sm rounded-3">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            Belum ada <strong>Tahun Pelajaran Aktif</strong>. Silakan aktifkan terlebih dahulu di menu <a
                href="{{ url('/pengaturan') }}" class="fw-bold">Pengaturan Rapor</a>.
        </div>
    @else
        <div class="card card-modern border-0 shadow-sm">
            <div
                class="card-header bg-white border-bottom py-3 px-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                <div class="small text-muted">
                    Terisi: <strong class="text-primary">{{ $waliPerKelas->count() }}</strong> dari
                    <strong>{{ $daftarKelas->count() }}</strong> kelas
                    &bull; Sisa guru tersedia: <strong class="text-success">{{ $guruTersedia->count() }}</strong>
                </div>
                <div class="input-group input-group-sm" style="max-width: 280px;">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" id="cariKelasWali" class="form-control border-start-0"
                        placeholder="Cari kelas atau nama wali...">
                </div>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light text-secondary text-uppercase">
                            <tr>
                                <th class="ps-4 py-3" style="width: 55px;">No</th>
                                <th class="py-3" style="width: 90px;">Tingkat</th>
                                <th class="py-3">Nama Kelas</th>
                                <th class="py-3">Wali Kelas</th>
                                <th class="text-center pe-4 py-3" style="width: 170px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($daftarKelas as $idx => $kls)
                                @php
                                    $wali = $waliPerKelas->get($kls->kelas_id);
                                    $namaWali = $wali?->guru?->nama_lengkap ?? '';
                                    $waliData = [
                                        'kelas_id' => $kls->kelas_id,
                                        'nama_kelas' => $kls->nama_kelas,
                                        'guru_id' => $wali->guru_id ?? null,
                                        'nama_guru' => $wali?->guru?->nama_lengkap ?? null,
                                        'nip_guru' => $wali?->guru?->nip ?? null,
                                    ];
                                @endphp
                                <tr class="baris-wali"
                                    data-search="{{ strtolower($kls->angkatan . ' ' . $kls->nama_kelas . ' ' . $namaWali) }}">
                                    <td class="ps-4 text-muted">{{ $idx + 1 }}</td>
                                    <td>
                                        <span
                                            class="badge bg-primary-subtle text-primary border border-primary border-opacity-25">
                                            Tingkat {{ $kls->angkatan }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark">{{ $kls->nama_kelas }}</div>
                                        <div class="text-muted" style="font-size: 0.74rem;">
                                            {{ $kls->jurusan->nama_jurusan ?? '-' }}</div>
                                    </td>
                                    <td>
                                        @if ($wali && $wali->guru)
                                            <div class="fw-semibold text-dark">
                                                <i
                                                    class="bi bi-person-check-fill text-success me-1"></i>{{ $wali->guru->nama_lengkap }}
                                            </div>
                                            @if ($wali->guru->nip)
                                                <div class="text-muted" style="font-size: 0.74rem;">NIP:
                                                    {{ $wali->guru->nip }}</div>
                                            @endif
                                        @else
                                            <span
                                                class="badge bg-warning-subtle text-warning-emphasis border border-warning border-opacity-25">
                                                Belum Diatur
                                            </span>
                                        @endif
                                    </td>
                                    <td class="text-center pe-4">
                                        <div class="d-inline-flex gap-1">
                                            <button type="button"
                                                class="btn btn-sm {{ $wali ? 'btn-outline-warning text-dark' : 'btn-primary' }} fw-semibold"
                                                onclick='bukaModalWali(@json($waliData))'>
                                                <i
                                                    class="bi {{ $wali ? 'bi-pencil-square' : 'bi-person-plus-fill' }} me-1"></i>
                                                {{ $wali ? 'Ganti' : 'Pilih Wali' }}
                                            </button>

                                            @if ($wali)
                                                <form id="form-hapus-wali-{{ $wali->id }}"
                                                    action="{{ route('wali-kelas.destroy', $wali->id) }}" method="POST"
                                                    class="d-inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="button" class="btn btn-sm btn-outline-danger"
                                                        onclick="konfirmasiHapus('form-hapus-wali-{{ $wali->id }}', 'Wali Kelas {{ addslashes($kls->nama_kelas) }}')"
                                                        title="Lepas Wali Kelas">
                                                        <i class="bi bi-trash3"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-5 text-muted">Belum ada data kelas.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- MODAL PILIH / GANTI WALI KELAS -->
        <div class="modal fade" id="modalPilihWali" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form action="{{ route('wali-kelas.store') }}" method="POST"
                    class="modal-content border-0 shadow-lg rounded-4">
                    @csrf
                    <input type="hidden" name="kelas_id" id="inputKelasIdWali">

                    <div class="modal-header bg-primary text-white py-3 px-4">
                        <h6 class="modal-title fw-bold mb-0" id="judulModalWali">
                            <i class="bi bi-person-badge-fill me-2"></i>Pilih Wali Kelas
                        </h6>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4 bg-light bg-opacity-50">
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-muted mb-1">Kelas</label>
                            <input type="text" id="tampilNamaKelas" class="form-control bg-white fw-bold" readonly>
                        </div>
                        <div class="mb-0">
                            <label for="selectGuruWali" class="form-label small fw-bold">Pilih Guru (Hanya Guru yang Belum
                                Menjadi Wali) <span class="text-danger">*</span></label>
                            <select name="guru_id" id="selectGuruWali" class="form-select" required>
                                <option value="">-- Cari & Pilih Guru --</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer bg-white border-top py-3 px-4">
                        <button type="button" class="btn btn-light border px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary px-4 fw-semibold">
                            <i class="bi bi-floppy-fill me-1"></i> Simpan Wali Kelas
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL IKUTKAN / SALIN WALI KELAS (NAIK KELAS ATAU GANTI SEMESTER) -->
        @if ($daftarPengaturan->isNotEmpty())
            <div class="modal fade" id="modalSalinNaik" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <form action="{{ route('wali-kelas.salin-naik-kelas') }}" method="POST"
                        class="modal-content border-0 shadow-lg rounded-4">
                        @csrf
                        <div class="modal-header bg-primary text-white py-3 px-4">
                            <h6 class="modal-title fw-bold mb-0">
                                <i class="bi bi-arrow-up-right-circle-fill me-2"></i>Ikutkan / Salin Wali Kelas
                            </h6>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body p-4 bg-light bg-opacity-50">
                            <div class="mb-3">
                                <label class="form-label small fw-bold">Ambil Data Wali Kelas Dari:</label>
                                <select name="sumber_pengaturan_id" class="form-select" required>
                                    <option value="">-- Pilih Tahun Pelajaran / Semester Sumber --</option>
                                    @foreach ($daftarPengaturan as $pg)
                                        <option value="{{ $pg->pengaturan_id }}">
                                            TA {{ $pg->tahun_ajaran }} &mdash; Semester {{ $pg->semester }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-0">
                                <label class="form-label small fw-bold">Mode Pemindahan:</label>
                                <div class="form-check p-3 bg-white border rounded-3 mb-2">
                                    <input class="form-check-input ms-0 me-2" type="radio" name="mode"
                                        id="modeNaik" value="naik_tingkat" checked>
                                    <label class="form-check-label small" for="modeNaik">
                                        <strong class="d-block text-primary">Naik Kelas (Ikuti Rombongan Belajar)</strong>
                                        <span class="text-muted">Wali kelas X otomatis pindah ke kelas XI yang sama, dan XI
                                            pindah ke XII (kelas XII dilewati).</span>
                                    </label>
                                </div>
                                <div class="form-check p-3 bg-white border rounded-3">
                                    <input class="form-check-input ms-0 me-2" type="radio" name="mode"
                                        id="modeSama" value="salin_sama">
                                    <label class="form-check-label small" for="modeSama">
                                        <strong class="d-block text-dark">Salin Kelas Sama (Ganti Semester)</strong>
                                        <span class="text-muted">Cocok untuk perpindahan Semester Ganjil ke Genap pada
                                            Tahun Pelajaran yang sama.</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer bg-white border-top py-3 px-4">
                            <button type="button" class="btn btn-light border px-4"
                                data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary px-4 fw-semibold">
                                <i class="bi bi-check2-circle me-1"></i> Terapkan Sekarang
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    @endif
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
    <script>
        const GURU_TERSEDIA = @json($guruTersedia);
        const modalWaliEl = document.getElementById('modalPilihWali');
        const modalWali = modalWaliEl ? new bootstrap.Modal(modalWaliEl) : null;
        let tsGuruWali = null;

        if (document.getElementById('selectGuruWali')) {
            tsGuruWali = new TomSelect('#selectGuruWali', {
                create: false,
                allowEmptyOption: false,
                placeholder: 'Ketik nama atau NIP guru...',
                sortField: {
                    field: 'text',
                    direction: 'asc'
                },
                render: {
                    no_results: function(data, escape) {
                        return '<div class="no-results p-2 text-muted small">Guru "' + escape(data.input) +
                            '" tidak ditemukan.</div>';
                    }
                }
            });
        }

        window.bukaModalWali = function(data) {
            document.getElementById('inputKelasIdWali').value = data.kelas_id;
            document.getElementById('tampilNamaKelas').value = data.nama_kelas;
            document.getElementById('judulModalWali').innerHTML = data.guru_id ?
                '<i class="bi bi-pencil-square me-2"></i>Ganti Wali Kelas' :
                '<i class="bi bi-person-plus-fill me-2"></i>Pilih Wali Kelas';

            if (tsGuruWali) {
                tsGuruWali.clear(true);
                tsGuruWali.clearOptions();

                // Jika sedang mengganti wali kelas, masukkan guru saat ini ke opsi agar tetap terpilih
                if (data.guru_id && data.nama_guru) {
                    const labelSaatIni = data.nama_guru + (data.nip_guru ? ` (${data.nip_guru})` : '') + ' — Saat Ini';
                    tsGuruWali.addOption({
                        value: String(data.guru_id),
                        text: labelSaatIni
                    });
                }

                // Masukkan daftar guru yang belum menjadi wali kelas
                GURU_TERSEDIA.forEach(g => {
                    const label = g.nama_lengkap + (g.nip ? ` (${g.nip})` : '');
                    tsGuruWali.addOption({
                        value: String(g.id),
                        text: label
                    });
                });

                tsGuruWali.refreshOptions(false);

                if (data.guru_id) {
                    tsGuruWali.setValue(String(data.guru_id), true);
                }
            }

            modalWali.show();
        };

        // Pencarian kelas / wali kelas di tabel
        const inputCari = document.getElementById('cariKelasWali');
        if (inputCari) {
            inputCari.addEventListener('input', function() {
                const kw = this.value.toLowerCase().trim();
                document.querySelectorAll('.baris-wali').forEach(row => {
                    row.style.display = (row.dataset.search || '').includes(kw) ? '' : 'none';
                });
            });
        }
    </script>
@endpush
