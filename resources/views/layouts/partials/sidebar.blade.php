@php
    $identitasSekolah = \App\Models\Sekolah::first();
    $logoApp = $identitasSekolah && $identitasSekolah->logo ? asset('storage/' . $identitasSekolah->logo) : null;
    $namaApp = $identitasSekolah && $identitasSekolah->nama_sekolah ? $identitasSekolah->nama_sekolah : 'E-RAPOR SMK';

    // Ambil data pengaturan yang is_active = true
    $pengaturanAktif = \App\Models\Pengaturan::where('is_active', true)->first() ?? \App\Models\Pengaturan::first();

    $semesterAktif = $pengaturanAktif->semester ?? 'Ganjil';
    $tahunAktif = $pengaturanAktif->tahun_ajaran ?? '2026/2027';
    $jenisRaporAktif = $pengaturanAktif->jenis_rapor ?? 'Kurikulum Merdeka';

    // Tentukan URL Dashboard sesuai role user yang login
    $authUser = Auth::user();
    $isAdmin = $authUser && $authUser->isAdmin();
    $isGuru = $authUser && $authUser->isGuru();
    $waliKelasMenu = $isGuru ? $authUser->waliKelasAktif() : null;
    $dashboardUrl = $isGuru ? route('guru.dashboard') : url('/dashboard');

    // Data Tugas Tambahan & Hak Akses Modul Khusus Guru (mis. Wakil Kepala Sekolah)
    $tugasTambahanGuru =
        $isGuru && method_exists($authUser, 'tugasTambahanAktif') ? $authUser->tugasTambahanAktif() : collect();
    $modulTugasTambahan =
        $isGuru && method_exists($authUser, 'modulTugasTambahan') ? $authUser->modulTugasTambahan() : [];
    $petaModulSidebar = class_exists(\App\Models\TugasTambahan::class)
        ? \App\Models\TugasTambahan::daftarModulTersedia()
        : [];

    // Deteksi apakah guru login mengampu kegiatan kokurikuler pada TA aktif
    $guruIdSidebar = null;
    if ($isGuru) {
        $guruIdSidebar =
            $authUser->guru_id ?:
            (!empty($authUser->email)
                ? \App\Models\Guru::where('email', $authUser->email)->value('id')
                : null);
    }

    $hasKokurikulerMenu = false;
    if ($isGuru && $pengaturanAktif && $guruIdSidebar) {
        $hasKokurikulerMenu = \App\Models\Kokurikuler::where('pengaturan_id', $pengaturanAktif->pengaturan_id)
            ->where(function ($q) use ($guruIdSidebar) {
                $q->where('guru_id', $guruIdSidebar);
                if (\Illuminate\Support\Facades\Schema::hasTable('kokurikuler_guru')) {
                    $q->orWhereHas('gurus', fn($sub) => $sub->where('gurus.id', $guruIdSidebar));
                }
            })
            ->exists();
    }

    $kokurikulerUrl = $isGuru
        ? (Route::has('guru.kokurikuler.index')
            ? route('guru.kokurikuler.index')
            : (Route::has('kokurikuler.index')
                ? route('kokurikuler.index')
                : $dashboardUrl))
        : (Route::has('kokurikuler.index')
            ? route('kokurikuler.index')
            : $dashboardUrl);

    // Deteksi apakah salah satu halaman Master Data sedang aktif (khusus Admin)
    $isMasterActive = request()->is(
        'kepala-sekolah*',
        'sekolah*',
        'guru*',
        'jurusan*',
        'kelas',
        'kelas/*',
        'wali-kelas*',
        'tugas-tambahan*',
        'siswa*',
        'ekstrakurikuler*',
        'prestasi*',
        'alumni*',
        'anggota-kelas*',
        'mata-pelajaran*',
        'mapel-angkatan*',
        'pembelajaran*',
        'kelas-pilihan*',
        'leger*',
    );
@endphp

<!-- A. SIDEBAR UNTUK DESKTOP (Layar Besar >= 992px) -->
<aside class="sidebar-desktop d-none d-lg-flex">
    <div class="sidebar-brand">
        <a href="{{ $dashboardUrl }}" class="text-decoration-none d-flex align-items-center gap-3">
            @if ($logoApp)
                <img src="{{ $logoApp }}" alt="Logo" class="rounded-3 object-fit-contain bg-white shadow-sm"
                    style="width: 40px; height: 40px;">
            @else
                <div class="bg-primary text-white rounded-3 d-flex align-items-center justify-content-center shadow-sm"
                    style="width: 40px; height: 40px;">
                    <i class="bi bi-mortarboard-fill fs-5"></i>
                </div>
            @endif
            <div style="max-width: 170px;">
                <div class="fw-bold text-white fs-6 text-truncate lh-1" title="{{ $namaApp }}">
                    APP NILAI & RAPOR
                </div>
                <small class="text-secondary d-block text-truncate mt-1" style="font-size: 0.72rem;">
                    {{ $namaApp }}
                </small>
            </div>
        </a>
    </div>

    <div class="flex-grow-1 overflow-y-auto py-2">
        @if ($isAdmin)
            <!-- ================= MENU ADMIN ================= -->
            <div class="nav-section-title">Menu Utama</div>
            <ul class="nav flex-column sidebar-nav">
                <li class="nav-item">
                    <a href="{{ url('/dashboard') }}"
                        class="nav-link {{ request()->is('dashboard*') ? 'active' : '' }}">
                        <i class="bi bi-grid-1x2-fill"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
            </ul>

            <div class="nav-section-title">Pengaturan APP & Aktivasi</div>
            <ul class="nav flex-column sidebar-nav">
                <li class="nav-item">
                    <a href="{{ url('/pengaturan') }}"
                        class="nav-link {{ request()->is('pengaturan*') ? 'active' : '' }}">
                        <i class="bi bi-gear-fill"></i>
                        <span>Set Aktif Tahun Pelajaran</span>
                    </a>
                </li>
            </ul>

            <div class="nav-section-title">Master Data Akademik</div>
            <ul class="nav flex-column sidebar-nav">
                <li class="nav-item">
                    <a class="nav-link d-flex justify-content-between align-items-center {{ $isMasterActive ? 'active' : 'collapsed' }}"
                        data-bs-toggle="collapse" href="#menuMasterData" role="button"
                        aria-expanded="{{ $isMasterActive ? 'true' : 'false' }}" aria-controls="menuMasterData">
                        <span>
                            <i class="bi bi-database-fill me-2"></i>
                            <span>Master Data</span>
                        </span>
                        <i class="bi bi-chevron-down small sidebar-chevron"></i>
                    </a>

                    <div class="collapse {{ $isMasterActive ? 'show' : '' }}" id="menuMasterData">
                        <ul
                            class="nav flex-column ms-3 ps-2 border-start border-secondary border-opacity-50 mt-1 gap-1">
                            <li class="nav-item">
                                <a href="{{ url('/kepala-sekolah') }}"
                                    class="nav-link py-2 small {{ request()->is('kepala-sekolah*') ? 'active' : '' }}">
                                    <i class="bi bi-person-vcard me-2"></i> Kepala Sekolah
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ url('/sekolah') }}"
                                    class="nav-link py-2 small {{ request()->is('sekolah*') ? 'active' : '' }}">
                                    <i class="bi bi-building me-2"></i> Identitas Sekolah
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('guru.index') }}"
                                    class="nav-link py-2 small {{ request()->is('guru*') ? 'active' : '' }}">
                                    <i class="bi bi-person-workspace me-2"></i> Data Guru
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ url('/jurusan') }}"
                                    class="nav-link py-2 small {{ request()->is('jurusan*') ? 'active' : '' }}">
                                    <i class="bi bi-diagram-3 me-2"></i> Data Jurusan
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ url('/kelas') }}"
                                    class="nav-link py-2 small {{ request()->is('kelas', 'kelas/*') ? 'active' : '' }}">
                                    <i class="bi bi-door-open me-2"></i> Data Kelas
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('wali-kelas.index') }}"
                                    class="nav-link py-2 small {{ request()->is('wali-kelas*') ? 'active' : '' }}">
                                    <i class="bi bi-person-badge me-2"></i> Data Wali Kelas
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ Route::has('tugas-tambahan.index') ? route('tugas-tambahan.index') : url('/tugas-tambahan') }}"
                                    class="nav-link py-2 small {{ request()->is('tugas-tambahan*') ? 'active' : '' }}">
                                    <i class="bi bi-briefcase me-2"></i> Tugas Tambahan
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ url('/siswa') }}"
                                    class="nav-link py-2 small {{ request()->is('siswa*') ? 'active' : '' }}">
                                    <i class="bi bi-people me-2"></i> Data Siswa
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('ekstrakurikuler.index') }}"
                                    class="nav-link py-2 small {{ request()->is('ekstrakurikuler*') ? 'active' : '' }}">
                                    <i class="bi bi-trophy me-2"></i> Ekstrakurikuler
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('prestasi.index') }}"
                                    class="nav-link py-2 small {{ request()->is('prestasi*') ? 'active' : '' }}">
                                    <i class="bi bi-award-fill me-2"></i> Data Prestasi
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('siswa.alumni') }}"
                                    class="nav-link py-2 small {{ request()->routeIs('siswa.alumni') || request()->is('alumni*') ? 'active' : '' }}">
                                    <i class="bi bi-mortarboard me-2"></i> Data Alumni
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ url('/anggota-kelas') }}"
                                    class="nav-link py-2 small {{ request()->is('anggota-kelas*') ? 'active' : '' }}">
                                    <i class="bi bi-person-lines-fill me-2"></i> Anggota Kelas
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ url('/mata-pelajaran') }}"
                                    class="nav-link py-2 small {{ request()->is('mata-pelajaran*') ? 'active' : '' }}">
                                    <i class="bi bi-book me-2"></i> Mata Pelajaran
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ url('/mapel-angkatan') }}"
                                    class="nav-link py-2 small {{ request()->is('mapel-angkatan*') ? 'active' : '' }}">
                                    <i class="bi bi-layers me-2"></i> Mapel per Tingkat
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ url('/pembelajaran') }}"
                                    class="nav-link py-2 small {{ request()->is('pembelajaran*') ? 'active' : '' }}">
                                    <i class="bi bi-journal-bookmark me-2"></i> Pembelajaran
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('kelas-pilihan.index') }}"
                                    class="nav-link py-2 small {{ request()->is('kelas-pilihan*') ? 'active' : '' }}">
                                    <i class="bi bi-collection-fill me-2"></i> Kelas Mapel Pilihan
                                </a>
                            </li>
                        </ul>
                    </div>
                </li>
            </ul>

            {{-- Menu Data Anggota Kelas --}}
            <div class="nav-section-title">Data Anggota Kelas</div>
            <ul class="nav flex-column sidebar-nav">
                <li class="nav-item">
                    <a href="{{ url('/anggota-kelas') }}"
                        class="nav-link {{ request()->is('anggota-kelas') || request()->is('anggota-kelas/*/manage') ? 'active' : '' }}">
                        <i class="bi bi-person-lines-fill"></i>
                        <span>Anggota Rombel</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('anggota-kelas.kenaikan') }}"
                        class="nav-link {{ request()->is('anggota-kelas/kenaikan*') ? 'active' : '' }}">
                        <i class="bi bi-arrow-up-right-square"></i>
                        <span>Kenaikan Kelas</span>
                    </a>
                </li>
            </ul>

            {{-- Menu Penilaian Guru --}}
            <div class="nav-section-title">Penilaian Guru</div>
            <ul class="nav flex-column sidebar-nav">
                <li class="nav-item">
                    <a href="{{ route('konfigurasi-nilai.index') }}"
                        class="nav-link {{ request()->is('konfigurasi-nilai*') ? 'active' : '' }}">
                        <i class="bi bi-sliders"></i>
                        <span>Konfigurasi Nilai</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('tujuan-pembelajaran.index') }}"
                        class="nav-link {{ request()->is('tujuan-pembelajaran*') ? 'active' : '' }}">
                        <i class="bi bi-bullseye"></i>
                        <span>Tujuan Pembelajaran</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('nilai-siswa.index') }}"
                        class="nav-link {{ request()->is('nilai-siswa*') ? 'active' : '' }}">
                        <i class="bi bi-journal-check"></i>
                        <span>Input Nilai Siswa</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('kokurikuler.index') }}"
                        class="nav-link {{ request()->is('kokurikuler*') ? 'active' : '' }}">
                        <i class="bi bi-award-fill"></i>
                        <span>Nilai Kokurikuler</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('nilai-pilihan.index') }}"
                        class="nav-link {{ request()->is('nilai-pilihan*') ? 'active' : '' }}">
                        <i class="bi bi-journal-bookmark-fill"></i>
                        <span>Nilai Mapel Pilihan</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('kehadiran-catatan.index') }}"
                        class="nav-link {{ request()->is('kehadiran-catatan*') ? 'active' : '' }}">
                        <i class="bi bi-calendar-check-fill"></i>
                        <span>Kehadiran & Catatan</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('nilai-ekstrakurikuler.index') }}"
                        class="nav-link {{ request()->is('nilai-ekstrakurikuler*') ? 'active' : '' }}">
                        <i class="bi bi-trophy-fill"></i>
                        <span>Nilai Ekstrakurikuler</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('leger.index') }}"
                        class="nav-link {{ request()->is('leger*') ? 'active' : '' }}">
                        <i class="bi bi-file-earmark-spreadsheet-fill"></i>
                        <span>Leger Siswa</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('pengaturan-rapor.index') }}"
                        class="nav-link {{ request()->routeIs('pengaturan-rapor.*') ? 'active' : '' }}">
                        <i class="bi bi-sliders2-vertical"></i>
                        <span>Pengaturan Rapor</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('peringkat.index') }}"
                        class="nav-link {{ request()->routeIs('peringkat.*') ? 'active' : '' }}">
                        <i class="bi bi-trophy-fill"></i>
                        <span>Rekap Peringkat Siswa</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('rapor.index') }}"
                        class="nav-link {{ request()->routeIs('rapor.*') ? 'active' : '' }}">
                        <i class="bi bi-printer-fill"></i>
                        <span>Cetak Rapor</span>
                    </a>
                </li>
            </ul>
        @elseif ($isGuru)
            <!-- ================= MENU GURU & WALI KELAS ================= -->
            <div class="nav-section-title">Menu Utama Guru</div>
            <ul class="nav flex-column sidebar-nav">
                <li class="nav-item">
                    <a href="{{ route('guru.dashboard') }}"
                        class="nav-link {{ request()->routeIs('guru.dashboard') ? 'active' : '' }}">
                        <i class="bi bi-grid-1x2-fill"></i>
                        <span>Dashboard Guru</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('tujuan-pembelajaran.index') }}"
                        class="nav-link {{ request()->is('tujuan-pembelajaran*') ? 'active' : '' }}">
                        <i class="bi bi-bullseye"></i>
                        <span>Tujuan Pembelajaran</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ Route::has('guru.nilai.index') ? route('guru.nilai.index') : route('guru.dashboard') }}"
                        class="nav-link {{ request()->routeIs('guru.nilai.*') ? 'active' : '' }}">
                        <i class="bi bi-journal-check"></i>
                        <span>Input Nilai Reguler</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ Route::has('guru.nilai-pilihan.index') ? route('guru.nilai-pilihan.index') : route('guru.dashboard') }}"
                        class="nav-link {{ request()->routeIs('guru.nilai-pilihan.*') ? 'active' : '' }}">
                        <i class="bi bi-collection-fill"></i>
                        <span>Input Nilai Mapel Pilihan</span>
                    </a>
                </li>
                @if ($hasKokurikulerMenu)
                    <li class="nav-item">
                        <a href="{{ $kokurikulerUrl }}"
                            class="nav-link {{ request()->routeIs('guru.kokurikuler.*') || request()->routeIs('kokurikuler.*') || request()->is('kokurikuler*') ? 'active' : '' }}">
                            <i class="bi bi-award-fill"></i>
                            <span>Nilai Kokurikuler</span>
                        </a>
                    </li>
                @endif
            </ul>

            {{-- Menu Wali Kelas --}}
            @if ($waliKelasMenu)
                <div class="nav-section-title">Wali Kelas ({{ $waliKelasMenu->kelas->nama_kelas ?? '' }})</div>
                <ul class="nav flex-column sidebar-nav">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('guru.wali-kelas.siswa.*') ? 'active' : '' }}"
                            href="{{ route('guru.wali-kelas.siswa.index') }}">
                            <i class="bi bi-people"></i>
                            <span>Data Siswa Kelas</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('guru.wali-kelas.leger.index') }}"
                            class="nav-link {{ request()->routeIs('guru.wali-kelas.leger.*') || request()->routeIs('leger.*') ? 'active' : '' }}">
                            <i class="bi bi-file-earmark-spreadsheet-fill"></i>
                            <span>Leger Nilai Kelas</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('guru.wali-kelas.peringkat.index') }}"
                            class="nav-link {{ request()->routeIs('guru.wali-kelas.peringkat.*') || request()->routeIs('peringkat.*') ? 'active' : '' }}">
                            <i class="bi bi-trophy-fill"></i>
                            <span>Rekap Peringkat Siswa</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ Route::has('guru.wali-kelas.rapor') ? route('guru.wali-kelas.rapor') : route('guru.dashboard') }}"
                            class="nav-link {{ request()->routeIs('guru.wali-kelas.rapor*') || request()->routeIs('rapor.*') ? 'active' : '' }}">
                            <i class="bi bi-printer-fill"></i>
                            <span>Cetak Rapor Kelas</span>
                        </a>
                    </li>
                </ul>
            @endif

            {{-- Menu Tugas Tambahan (Wakil Kepala Sekolah / Koordinator Bidang) --}}
            @if (!empty($modulTugasTambahan))
                <div class="nav-section-title" title="{{ $tugasTambahanGuru->pluck('nama_tugas')->implode(', ') }}">
                    Tugas Tambahan
                </div>
                <ul class="nav flex-column sidebar-nav">
                    @foreach ($modulTugasTambahan as $kodeMod)
                        @if (isset($petaModulSidebar[$kodeMod]) && Route::has($petaModulSidebar[$kodeMod]['route']))
                            @php
                                $modInfo = $petaModulSidebar[$kodeMod];
                                $isModActive = collect($modInfo['url_patterns'])->contains(
                                    fn($pat) => request()->is($pat),
                                );
                            @endphp
                            <li class="nav-item">
                                <a href="{{ route($modInfo['route']) }}"
                                    class="nav-link {{ $isModActive ? 'active' : '' }}">
                                    <i class="bi {{ $modInfo['icon'] }}"></i>
                                    <span>{{ $modInfo['label'] }}</span>
                                </a>
                            </li>
                        @endif
                    @endforeach
                </ul>
            @endif
        @endif
    </div>

    <!-- KOTAK STATUS DINAMIS DI BAGIAN BAWAH SIDEBAR DESKTOP -->
    <div class="p-3 m-3 rounded-3 border border-secondary border-opacity-25"
        style="background-color: rgba(255,255,255,0.04);">
        <div class="d-flex align-items-center justify-content-between mb-2">
            <span class="small text-secondary" style="font-size: 0.75rem;">SEMESTER AKTIF</span>
            <span class="badge bg-success-subtle text-success rounded-pill px-2">
                <i class="bi bi-check-circle-fill me-1"></i>{{ $semesterAktif }}
            </span>
        </div>
        <div class="fw-bold text-white fs-6 lh-sm">TA {{ $tahunAktif }}</div>
        <div class="text-white-50 mt-1 text-truncate" style="font-size: 0.72rem;">
            <i class="bi bi-file-earmark-check text-info me-1"></i>{{ $jenisRaporAktif }}
        </div>
    </div>
</aside>

<!-- B. OFFCANVAS SIDEBAR UNTUK HP / TABLET (Layar < 992px) -->
<div class="offcanvas offcanvas-start d-lg-none" tabindex="-1" id="mobileSidebar"
    style="background-color: #0f172a; color: #f8fafc; width: 270px;">
    <div class="offcanvas-header border-bottom border-secondary border-opacity-25 py-3">
        <a href="{{ $dashboardUrl }}"
            class="text-decoration-none d-flex align-items-center gap-2 overflow-hidden pe-2">
            @if ($logoApp)
                <img src="{{ $logoApp }}" alt="Logo {{ $namaApp }}"
                    class="rounded-3 object-fit-contain bg-white p-1 shadow-sm flex-shrink-0"
                    style="width: 38px; height: 38px;">
            @else
                <div class="bg-primary text-white rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                    style="width: 38px; height: 38px;">
                    <i class="bi bi-mortarboard-fill"></i>
                </div>
            @endif
            <div class="overflow-hidden">
                <div class="fw-bold text-white text-truncate lh-1" style="font-size: 0.95rem;"
                    title="{{ $namaApp }}">
                    APP NILAI & RAPOR
                </div>
                <small class="text-secondary d-block text-truncate mt-1" style="font-size: 0.7rem;">
                    {{ $namaApp }}
                </small>
            </div>
        </a>
        <button type="button" class="btn-close btn-close-white ms-auto" data-bs-dismiss="offcanvas"
            aria-label="Close"></button>
    </div>

    <div class="offcanvas-body p-0 d-flex flex-column justify-content-between">
        <div class="py-2">
            @if ($isAdmin)
                <!-- ================= MENU ADMIN MOBILE ================= -->
                <div class="nav-section-title">Menu Utama</div>
                <ul class="nav flex-column sidebar-nav">
                    <li class="nav-item">
                        <a href="{{ url('/dashboard') }}"
                            class="nav-link {{ request()->is('dashboard*') ? 'active' : '' }}">
                            <i class="bi bi-grid-1x2-fill"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                </ul>

                <div class="nav-section-title">Pengaturan APP & Aktivasi</div>
                <ul class="nav flex-column sidebar-nav">
                    <li class="nav-item">
                        <a href="{{ url('/pengaturan') }}"
                            class="nav-link {{ request()->is('pengaturan*') ? 'active' : '' }}">
                            <i class="bi bi-gear-fill"></i>
                            <span>Set Aktif Tahun Pelajaran</span>
                        </a>
                    </li>
                </ul>

                <div class="nav-section-title">Master Data Akademik</div>
                <ul class="nav flex-column sidebar-nav">
                    <li class="nav-item">
                        <a class="nav-link d-flex justify-content-between align-items-center {{ $isMasterActive ? 'active' : 'collapsed' }}"
                            data-bs-toggle="collapse" href="#mobileMenuMasterData" role="button"
                            aria-expanded="{{ $isMasterActive ? 'true' : 'false' }}"
                            aria-controls="mobileMenuMasterData">
                            <span>
                                <i class="bi bi-database-fill me-2"></i>
                                <span>Master Data</span>
                            </span>
                            <i class="bi bi-chevron-down small sidebar-chevron"></i>
                        </a>

                        <div class="collapse {{ $isMasterActive ? 'show' : '' }}" id="mobileMenuMasterData">
                            <ul
                                class="nav flex-column ms-3 ps-2 border-start border-secondary border-opacity-50 mt-1 gap-1">
                                <li class="nav-item">
                                    <a href="{{ url('/kepala-sekolah') }}"
                                        class="nav-link py-2 small {{ request()->is('kepala-sekolah*') ? 'active' : '' }}">
                                        <i class="bi bi-person-vcard me-2"></i> Kepala Sekolah
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ url('/sekolah') }}"
                                        class="nav-link py-2 small {{ request()->is('sekolah*') ? 'active' : '' }}">
                                        <i class="bi bi-building me-2"></i> Identitas Sekolah
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('guru.index') }}"
                                        class="nav-link py-2 small {{ request()->is('guru*') ? 'active' : '' }}">
                                        <i class="bi bi-person-workspace me-2"></i> Data Guru
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ url('/jurusan') }}"
                                        class="nav-link py-2 small {{ request()->is('jurusan*') ? 'active' : '' }}">
                                        <i class="bi bi-diagram-3 me-2"></i> Data Jurusan
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ url('/kelas') }}"
                                        class="nav-link py-2 small {{ request()->is('kelas', 'kelas/*') ? 'active' : '' }}">
                                        <i class="bi bi-door-open me-2"></i> Data Kelas
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('wali-kelas.index') }}"
                                        class="nav-link py-2 small {{ request()->is('wali-kelas*') ? 'active' : '' }}">
                                        <i class="bi bi-person-badge me-2"></i> Data Wali Kelas
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ Route::has('tugas-tambahan.index') ? route('tugas-tambahan.index') : url('/tugas-tambahan') }}"
                                        class="nav-link py-2 small {{ request()->is('tugas-tambahan*') ? 'active' : '' }}">
                                        <i class="bi bi-briefcase me-2"></i> Tugas Tambahan
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ url('/siswa') }}"
                                        class="nav-link py-2 small {{ request()->is('siswa*') ? 'active' : '' }}">
                                        <i class="bi bi-people me-2"></i> Data Siswa
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('ekstrakurikuler.index') }}"
                                        class="nav-link py-2 small {{ request()->is('ekstrakurikuler*') ? 'active' : '' }}">
                                        <i class="bi bi-trophy me-2"></i> Ekstrakurikuler
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('prestasi.index') }}"
                                        class="nav-link py-2 small {{ request()->is('prestasi*') ? 'active' : '' }}">
                                        <i class="bi bi-award-fill me-2"></i> Data Prestasi
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('siswa.alumni') }}"
                                        class="nav-link py-2 small {{ request()->routeIs('siswa.alumni') || request()->is('alumni*') ? 'active' : '' }}">
                                        <i class="bi bi-mortarboard me-2"></i> Data Alumni
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ url('/anggota-kelas') }}"
                                        class="nav-link py-2 small {{ request()->is('anggota-kelas*') ? 'active' : '' }}">
                                        <i class="bi bi-person-lines-fill me-2"></i> Anggota Kelas
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ url('/mata-pelajaran') }}"
                                        class="nav-link py-2 small {{ request()->is('mata-pelajaran*') ? 'active' : '' }}">
                                        <i class="bi bi-book me-2"></i> Mata Pelajaran
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ url('/mapel-angkatan') }}"
                                        class="nav-link py-2 small {{ request()->is('mapel-angkatan*') ? 'active' : '' }}">
                                        <i class="bi bi-layers me-2"></i> Mapel per Tingkat
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ url('/pembelajaran') }}"
                                        class="nav-link py-2 small {{ request()->is('pembelajaran*') ? 'active' : '' }}">
                                        <i class="bi bi-journal-bookmark me-2"></i> Pembelajaran
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('kelas-pilihan.index') }}"
                                        class="nav-link py-2 small {{ request()->is('kelas-pilihan*') ? 'active' : '' }}">
                                        <i class="bi bi-collection-fill me-2"></i> Kelas Mapel Pilihan
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </li>
                </ul>

                {{-- Menu Data Anggota Kelas Mobile --}}
                <div class="nav-section-title">Data Anggota Kelas</div>
                <ul class="nav flex-column sidebar-nav">
                    <li class="nav-item">
                        <a href="{{ url('/anggota-kelas') }}"
                            class="nav-link {{ request()->is('anggota-kelas') || request()->is('anggota-kelas/*/manage') ? 'active' : '' }}">
                            <i class="bi bi-person-lines-fill"></i>
                            <span>Anggota Rombel</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('anggota-kelas.kenaikan') }}"
                            class="nav-link {{ request()->is('anggota-kelas/kenaikan*') ? 'active' : '' }}">
                            <i class="bi bi-arrow-up-right-square"></i>
                            <span>Kenaikan Kelas</span>
                        </a>
                    </li>
                </ul>

                {{-- Menu Penilaian Guru Mobile --}}
                <div class="nav-section-title">Penilaian Guru</div>
                <ul class="nav flex-column sidebar-nav">
                    <li class="nav-item">
                        <a href="{{ route('konfigurasi-nilai.index') }}"
                            class="nav-link {{ request()->is('konfigurasi-nilai*') ? 'active' : '' }}">
                            <i class="bi bi-sliders"></i>
                            <span>Konfigurasi Nilai</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('tujuan-pembelajaran.index') }}"
                            class="nav-link {{ request()->is('tujuan-pembelajaran*') ? 'active' : '' }}">
                            <i class="bi bi-bullseye"></i>
                            <span>Tujuan Pembelajaran</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('nilai-siswa.index') }}"
                            class="nav-link {{ request()->is('nilai-siswa*') ? 'active' : '' }}">
                            <i class="bi bi-journal-check"></i>
                            <span>Input Nilai Siswa</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('kokurikuler.index') }}"
                            class="nav-link {{ request()->is('kokurikuler*') ? 'active' : '' }}">
                            <i class="bi bi-award-fill"></i>
                            <span>Nilai Kokurikuler</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('nilai-pilihan.index') }}"
                            class="nav-link {{ request()->is('nilai-pilihan*') ? 'active' : '' }}">
                            <i class="bi bi-journal-bookmark-fill"></i>
                            <span>Nilai Mapel Pilihan</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('kehadiran-catatan.index') }}"
                            class="nav-link {{ request()->is('kehadiran-catatan*') ? 'active' : '' }}">
                            <i class="bi bi-calendar-check-fill"></i>
                            <span>Kehadiran & Catatan</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('nilai-ekstrakurikuler.index') }}"
                            class="nav-link {{ request()->is('nilai-ekstrakurikuler*') ? 'active' : '' }}">
                            <i class="bi bi-trophy-fill"></i>
                            <span>Nilai Ekstrakurikuler</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('leger.index') }}"
                            class="nav-link {{ request()->is('leger*') ? 'active' : '' }}">
                            <i class="bi bi-file-earmark-spreadsheet-fill"></i>
                            <span>Leger Siswa</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('pengaturan-rapor.index') }}"
                            class="nav-link {{ request()->routeIs('pengaturan-rapor.*') ? 'active' : '' }}">
                            <i class="bi bi-sliders2-vertical"></i>
                            <span>Pengaturan Rapor</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('peringkat.index') }}"
                            class="nav-link {{ request()->routeIs('peringkat.*') ? 'active' : '' }}">
                            <i class="bi bi-trophy-fill"></i>
                            <span>Rekap Peringkat Siswa</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('rapor.index') }}"
                            class="nav-link {{ request()->routeIs('rapor.*') ? 'active' : '' }}">
                            <i class="bi bi-printer-fill"></i>
                            <span>Cetak Rapor</span>
                        </a>
                    </li>
                </ul>
            @elseif ($isGuru)
                <!-- ================= MENU GURU & WALI KELAS MOBILE ================= -->
                <div class="nav-section-title">Menu Utama Guru</div>
                <ul class="nav flex-column sidebar-nav">
                    <li class="nav-item">
                        <a href="{{ route('guru.dashboard') }}"
                            class="nav-link {{ request()->routeIs('guru.dashboard') ? 'active' : '' }}">
                            <i class="bi bi-grid-1x2-fill"></i>
                            <span>Dashboard Guru</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('tujuan-pembelajaran.index') }}"
                            class="nav-link {{ request()->is('tujuan-pembelajaran*') ? 'active' : '' }}">
                            <i class="bi bi-bullseye"></i>
                            <span>Tujuan Pembelajaran</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ Route::has('guru.nilai.index') ? route('guru.nilai.index') : route('guru.dashboard') }}"
                            class="nav-link {{ request()->routeIs('guru.nilai.*') ? 'active' : '' }}">
                            <i class="bi bi-journal-check"></i>
                            <span>Input Nilai Reguler</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ Route::has('guru.nilai-pilihan.index') ? route('guru.nilai-pilihan.index') : route('guru.dashboard') }}"
                            class="nav-link {{ request()->routeIs('guru.nilai-pilihan.*') ? 'active' : '' }}">
                            <i class="bi bi-collection-fill"></i>
                            <span>Input Nilai Mapel Pilihan</span>
                        </a>
                    </li>
                    @if ($hasKokurikulerMenu)
                        <li class="nav-item">
                            <a href="{{ $kokurikulerUrl }}"
                                class="nav-link {{ request()->routeIs('guru.kokurikuler.*') || request()->routeIs('kokurikuler.*') || request()->is('kokurikuler*') ? 'active' : '' }}">
                                <i class="bi bi-award-fill"></i>
                                <span>Nilai Kokurikuler</span>
                            </a>
                        </li>
                    @endif
                </ul>

                {{-- Menu Wali Kelas Mobile --}}
                @if ($waliKelasMenu)
                    <div class="nav-section-title">Wali Kelas ({{ $waliKelasMenu->kelas->nama_kelas ?? '' }})</div>
                    <ul class="nav flex-column sidebar-nav">
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('guru.wali-kelas.siswa.*') ? 'active' : '' }}"
                                href="{{ route('guru.wali-kelas.siswa.index') }}">
                                <i class="bi bi-people"></i>
                                <span>Data Siswa Kelas</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('guru.wali-kelas.leger.index') }}"
                                class="nav-link {{ request()->routeIs('guru.wali-kelas.leger.*') || request()->routeIs('leger.*') ? 'active' : '' }}">
                                <i class="bi bi-file-earmark-spreadsheet-fill"></i>
                                <span>Leger Nilai Kelas</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('guru.wali-kelas.peringkat.index') }}"
                                class="nav-link {{ request()->routeIs('guru.wali-kelas.peringkat.*') || request()->routeIs('peringkat.*') ? 'active' : '' }}">
                                <i class="bi bi-trophy-fill"></i>
                                <span>Rekap Peringkat Siswa</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ Route::has('guru.wali-kelas.rapor') ? route('guru.wali-kelas.rapor') : route('guru.dashboard') }}"
                                class="nav-link {{ request()->routeIs('guru.wali-kelas.rapor*') || request()->routeIs('rapor.*') ? 'active' : '' }}">
                                <i class="bi bi-printer-fill"></i>
                                <span>Cetak Rapor Kelas</span>
                            </a>
                        </li>
                    </ul>
                @endif

                {{-- Menu Tugas Tambahan Mobile --}}
                @if (!empty($modulTugasTambahan))
                    <div class="nav-section-title"
                        title="{{ $tugasTambahanGuru->pluck('nama_tugas')->implode(', ') }}">
                        Tugas Tambahan
                    </div>
                    <ul class="nav flex-column sidebar-nav">
                        @foreach ($modulTugasTambahan as $kodeMod)
                            @if (isset($petaModulSidebar[$kodeMod]) && Route::has($petaModulSidebar[$kodeMod]['route']))
                                @php
                                    $modInfo = $petaModulSidebar[$kodeMod];
                                    $isModActive = collect($modInfo['url_patterns'])->contains(
                                        fn($pat) => request()->is($pat),
                                    );
                                @endphp
                                <li class="nav-item">
                                    <a href="{{ route($modInfo['route']) }}"
                                        class="nav-link {{ $isModActive ? 'active' : '' }}">
                                        <i class="bi {{ $modInfo['icon'] }}"></i>
                                        <span>{{ $modInfo['label'] }}</span>
                                    </a>
                                </li>
                            @endif
                        @endforeach
                    </ul>
                @endif
            @endif
        </div>

        <!-- Status TA Aktif di Mobile -->
        <div class="p-3 m-3 rounded-3 border border-secondary border-opacity-25"
            style="background-color: rgba(255,255,255,0.04);">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="small text-secondary" style="font-size: 0.72rem;">SEMESTER AKTIF</span>
                <span class="badge bg-success-subtle text-success rounded-pill px-2">
                    <i class="bi bi-check-circle-fill me-1"></i>{{ $semesterAktif }}
                </span>
            </div>
            <div class="fw-bold text-white small lh-sm">TA {{ $tahunAktif }}</div>
            <div class="text-white-50 mt-1 text-truncate" style="font-size: 0.72rem;">
                <i class="bi bi-file-earmark-check text-info me-1"></i>{{ $jenisRaporAktif }}
            </div>
        </div>
    </div>
</div>
