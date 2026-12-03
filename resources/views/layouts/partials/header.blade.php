<header class="top-navbar sticky-top px-3 px-md-4 d-flex align-items-center justify-content-between">
    <!-- Kiri: Tombol Menu HP & Judul Halaman -->
    <div class="d-flex align-items-center gap-3">
        <button class="btn btn-light border d-lg-none" type="button" data-bs-toggle="offcanvas"
            data-bs-target="#mobileSidebar">
            <i class="bi bi-list fs-5"></i>
        </button>
        <div>
            <h6 class="fw-bold mb-0 text-dark">@yield('title', 'Dashboard Utama')</h6>
            <small class="text-muted d-none d-sm-inline-block" style="font-size: 0.75rem;">
                Sistem Informasi Nilai & Rapor Siswa
            </small>
        </div>
    </div>

    <!-- Kanan: Jam Real-Time, Notifikasi & Profil -->
    <div class="d-flex align-items-center gap-2 gap-md-3">

        <!-- Tampilan Tanggal & Jam Digital Real-Time -->
        <div class="d-flex align-items-center bg-light border rounded-pill px-3 py-1 shadow-sm">
            <i class="bi bi-clock-fill text-primary me-2"></i>
            <span id="tanggal-realtime" class="small text-secondary fw-medium d-none d-md-inline me-2 border-end pe-2">
                Memuat tanggal...
            </span>
            <span id="jam-realtime" class="small fw-bold text-dark"
                style="font-variant-numeric: tabular-nums; letter-spacing: 0.5px;">
                00:00:00
            </span>
        </div>

        @auth
            @php
                $authUser = Auth::user();
                $isAdminNav = $authUser->isAdmin();
                $isWaliNav = $authUser->isGuru() && $authUser->waliKelasAktif();
                $showNotifBell = $isAdminNav || $isWaliNav;

                $notifList = collect();
                $unreadCount = 0;

                if ($showNotifBell && \Illuminate\Support\Facades\Schema::hasTable('notifikasis')) {
                    $notifList = \App\Models\Notifikasi::where('user_id', $authUser->id)
                        ->latest()
                        ->take(15)
                        ->get();

                    $unreadCount = \App\Models\Notifikasi::where('user_id', $authUser->id)
                        ->where('is_read', false)
                        ->count();
                }

                $namaParts = preg_split('/\s+/', trim($authUser->name));
                $avatarInisial = strtoupper(
                    mb_substr($namaParts[0] ?? 'A', 0, 1) .
                        (isset($namaParts[1]) ? mb_substr($namaParts[1], 0, 1) : mb_substr($namaParts[0] ?? 'D', 1, 1)),
                );
            @endphp

            <!-- Dropdown Notifikasi (Admin & Wali Kelas) -->
            @if ($showNotifBell)
                <div class="dropdown">
                    <button type="button" class="btn btn-light border rounded-circle position-relative"
                        style="width: 40px; height: 40px;" id="dropdownNotifNavbar" data-bs-toggle="dropdown"
                        data-bs-auto-close="outside" aria-expanded="false" title="Notifikasi">
                        <i class="bi {{ $unreadCount > 0 ? 'bi-bell-fill text-primary' : 'bi-bell text-secondary' }}"></i>
                        @if ($unreadCount > 0)
                            <span
                                class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger border border-light"
                                style="font-size: 0.65rem;">
                                {{ $unreadCount > 9 ? '9+' : $unreadCount }}
                            </span>
                        @endif
                    </button>

                    <div class="dropdown-menu dropdown-menu-end border-0 shadow-lg rounded-4 mt-2 p-0 overflow-hidden"
                        aria-labelledby="dropdownNotifNavbar" style="width: 350px; max-width: 92vw;">
                        <!-- Header Dropdown Notifikasi -->
                        <div class="px-3 py-2.5 bg-light border-bottom d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center gap-2">
                                <span class="fw-bold text-dark small">Notifikasi</span>
                                @if ($unreadCount > 0)
                                    <span class="badge bg-danger rounded-pill" style="font-size: 0.68rem;">
                                        {{ $unreadCount }} Baru
                                    </span>
                                @endif
                            </div>

                            @if ($unreadCount > 0)
                                <form action="{{ route('notifikasi.baca-semua') }}" method="POST" class="m-0">
                                    @csrf
                                    <button type="submit"
                                        class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold"
                                        style="font-size: 0.74rem;">
                                        Tandai semua dibaca
                                    </button>
                                </form>
                            @endif
                        </div>

                        <!-- Daftar Notifikasi -->
                        <div class="overflow-y-auto" style="max-height: 360px;">
                            @forelse ($notifList as $notif)
                                @php
                                    $iconMeta = match ($notif->tipe) {
                                        'validasi_selesai' => ['icon' => 'bi-patch-check-fill', 'color' => 'text-success bg-success-subtle'],
                                        'tim_pengajar'     => ['icon' => 'bi-people-fill', 'color' => 'text-info bg-info-subtle'],
                                        'batal_validasi'   => ['icon' => 'bi-exclamation-triangle-fill', 'color' => 'text-danger bg-danger-subtle'],
                                        default            => ['icon' => 'bi-bell-fill', 'color' => 'text-primary bg-primary-subtle'],
                                    };
                                @endphp
                                <a href="{{ route('notifikasi.baca', $notif->id) }}"
                                    class="dropdown-item px-3 py-2.5 border-bottom text-wrap d-flex align-items-start gap-2.5 {{ $notif->is_read ? 'bg-white' : 'bg-primary-subtle bg-opacity-25' }}">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 mt-0.5 {{ $iconMeta['color'] }}"
                                        style="width: 34px; height: 34px;">
                                        <i class="bi {{ $iconMeta['icon'] }}"></i>
                                    </div>
                                    <div class="flex-grow-1 min-w-0">
                                        <div class="d-flex justify-content-between align-items-start gap-1">
                                            <div class="fw-bold text-dark lh-sm" style="font-size: 0.78rem;">
                                                {{ $notif->judul }}
                                            </div>
                                            @if (!$notif->is_read)
                                                <span class="bg-primary rounded-circle flex-shrink-0 mt-1"
                                                    style="width: 7px; height: 7px;"></span>
                                            @endif
                                        </div>
                                        <div class="text-secondary mt-1 lh-sm" style="font-size: 0.74rem;">
                                            {{ $notif->pesan }}
                                        </div>
                                        <div class="text-muted mt-1" style="font-size: 0.68rem;">
                                            <i class="bi bi-clock me-1"></i>{{ $notif->created_at->diffForHumans() }}
                                        </div>
                                    </div>
                                </a>
                            @empty
                                <div class="text-center py-5 px-3 text-muted">
                                    <i class="bi bi-bell-slash fs-2 d-block mb-2 opacity-50"></i>
                                    <div class="small fw-semibold">Belum ada notifikasi</div>
                                    <div style="font-size: 0.73rem;">
                                        Pemberitahuan validasi nilai akan muncul di sini.
                                    </div>
                                </div>
                            @endforelse
                        </div>

                        <!-- Footer Dropdown Notifikasi -->
                        @if ($notifList->where('is_read', true)->isNotEmpty())
                            <div class="px-3 py-2 bg-light border-top text-center">
                                <form action="{{ route('notifikasi.bersihkan') }}" method="POST" class="m-0">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="btn btn-link btn-sm p-0 text-muted text-decoration-none"
                                        style="font-size: 0.74rem;">
                                        <i class="bi bi-trash3 me-1"></i>Bersihkan notifikasi yang sudah dibaca
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            <div class="vr text-secondary opacity-25 my-1 d-none d-sm-block"></div>

            <!-- Dropdown Profil -->
            <div class="dropdown">
                <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle gap-2 text-dark"
                    id="dropdownUserNavbar" data-bs-toggle="dropdown" aria-expanded="false">
                    <div class="rounded-circle bg-primary text-white fw-bold d-flex align-items-center justify-content-center"
                        style="width: 38px; height: 38px; font-size: 0.9rem;">
                        {{ $avatarInisial }}
                    </div>
                    <div class="text-start d-none d-sm-block lh-sm">
                        <div class="fw-bold text-dark" style="font-size: 0.88rem;">{{ $authUser->name }}</div>
                        <small class="text-muted" style="font-size: 0.75rem;">
                            {{ $isAdminNav ? 'Administrator' : ($isWaliNav ? 'Wali Kelas' : 'Guru') }}
                        </small>
                    </div>
                </a>

                <ul class="dropdown-menu dropdown-menu-end border-0 shadow-lg rounded-3 mt-2 py-2"
                    aria-labelledby="dropdownUserNavbar" style="min-width: 210px;">
                    <li>
                        <a class="dropdown-item py-2 d-flex align-items-center gap-2" href="{{ route('profile.edit') }}">
                            <i class="bi bi-person text-primary"></i>
                            <span>Profil Guru/Admin</span>
                        </a>
                    </li>
                    @if ($isAdminNav)
                        <li>
                            <a class="dropdown-item py-2 d-flex align-items-center gap-2" href="{{ url('/pengaturan') }}">
                                <i class="bi bi-gear text-secondary"></i>
                                <span>Pengaturan Sistem</span>
                            </a>
                        </li>
                    @endif
                    <li>
                        <hr class="dropdown-divider my-1">
                    </li>
                    <li>
                        <button type="button"
                            class="dropdown-item py-2 d-flex align-items-center gap-2 text-danger fw-semibold"
                            onclick="konfirmasiLogout()">
                            <i class="bi bi-box-arrow-right"></i>
                            <span>Keluar Aplikasi</span>
                        </button>
                    </li>
                </ul>
            </div>

            <form id="formLogout" action="{{ route('logout') }}" method="POST" class="d-none">
                @csrf
            </form>
        @endauth
    </div>
</header>

<!-- Script Jam & Tanggal Real-Time -->
<script>
    function updateWaktuHeader() {
        const sekarang = new Date();

        const opsiTanggal = {
            weekday: 'long',
            year: 'numeric',
            month: 'short',
            day: 'numeric'
        };
        const tanggalIndo = sekarang.toLocaleDateString('id-ID', opsiTanggal);

        const jam = String(sekarang.getHours()).padStart(2, '0');
        const menit = String(sekarang.getMinutes()).padStart(2, '0');
        const detik = String(sekarang.getSeconds()).padStart(2, '0');

        const elTanggal = document.getElementById('tanggal-realtime');
        const elJam = document.getElementById('jam-realtime');

        if (elTanggal) elTanggal.textContent = tanggalIndo;
        if (elJam) elJam.textContent = `${jam}:${menit}:${detik}`;
    }

    setInterval(updateWaktuHeader, 1000);
    document.addEventListener('DOMContentLoaded', updateWaktuHeader);
    updateWaktuHeader();
</script>