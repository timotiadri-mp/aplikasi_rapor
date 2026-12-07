<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') - E-Rapor SMK</title>
    @php
        $logoPath = $sekolah?->logo ?? ($sekolah?->logo_sekolah ?? null);
        $faviconUrl =
            $logoPath && is_file(storage_path('app/public/' . $logoPath))
                ? asset('storage/' . $logoPath) . '?v=' . ($sekolah?->updated_at?->timestamp ?? '1')
                : asset('favicon.ico');
    @endphp

    <link rel="icon" href="{{ $faviconUrl }}">
    <link rel="shortcut icon" href="{{ $faviconUrl }}">
    <link rel="apple-touch-icon" href="{{ $faviconUrl }}">
    <!-- Favicon / Icon Tab Browser Menggunakan File PNG di Folder Public -->
    <link rel="icon" type="image/png" href="{{ asset('images/logo_smks_wira_harapan.jpg') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo_smks_wira_harapan.jpg') }}">
    <!-- Google Fonts: Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3 CSS & Bootstrap Icons (CDN Stabil) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f1f5f9;
            color: #334155;
            overflow-x: hidden;
        }

        /* Struktur Utama Layout */
        .app-wrapper {
            display: flex;
            min-height: 100vh;
            width: 100%;
        }

        /* Sidebar Desktop */
        .sidebar-desktop {
            width: 265px;
            background-color: #0f172a;
            color: #f8fafc;
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
        }

        /* Area Konten Kanan (Header + Main + Footer) */
        .content-wrapper {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            min-width: 0;
            /* Mencegah tabel melebar keluar layar */
        }

        /* Styling Menu Navigasi Sidebar */
        .sidebar-brand {
            height: 68px;
            display: flex;
            align-items: center;
            padding: 0 1.25rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }

        .nav-section-title {
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #64748b;
            padding: 1.25rem 1rem 0.5rem;
        }

        .sidebar-nav .nav-link {
            color: #94a3b8;
            font-size: 0.9rem;
            font-weight: 500;
            padding: 0.65rem 1rem;
            margin: 0.15rem 0.75rem;
            border-radius: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            transition: all 0.2s ease;
        }

        .sidebar-nav .nav-link i {
            font-size: 1.1rem;
        }

        .sidebar-nav .nav-link:hover {
            color: #ffffff;
            background-color: rgba(255, 255, 255, 0.06);
        }

        .sidebar-nav .nav-link.active {
            color: #ffffff;
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.35);
            font-weight: 600;
        }

        /* Navbar Atas */
        .top-navbar {
            height: 68px;
            background-color: #ffffff;
            border-bottom: 1px solid #e2e8f0;
        }

        /* Card & Tabel Modern */
        .card-modern {
            border: 1px solid #e2e8f0;
            border-radius: 0.85rem;
            background-color: #ffffff;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .card-modern:hover {
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05);
        }

        .stat-icon {
            width: 52px;
            height: 52px;
            border-radius: 0.75rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            flex-shrink: 0;
        }

        .sidebar-chevron {
            transition: transform 0.25s ease;
        }

        a[aria-expanded="true"] .sidebar-chevron {
            transform: rotate(180deg);
        }

        /* Rapikan tampilan pagination Bootstrap 5 di dalam card-footer */
        .card-footer .pagination {
            margin-bottom: 0;
        }

        .card-footer nav p.small.text-muted {
            display: none;
        }
    </style>
    @stack('styles')
</head>

<body>

    <div class="app-wrapper">
        <!-- 1. SIDEBAR (MENU SAMPING) -->
        @include('layouts.partials.sidebar')


        <!-- 2. AREA KONTEN UTAMA -->
        <div class="content-wrapper">

            <!-- HEADER (NAVBAR ATAS) -->
            @include('layouts.partials.header')

            <!-- ISI HALAMAN (MAIN CONTENT) -->
            <main class="flex-grow-1 p-3 p-md-4">
                <div class="container-fluid px-0">
                    @yield('content')
                </div>
            </main>

            <!-- FOOTER -->
            @include('layouts.partials.footer')
        </div>
    </div>

    <!-- Script Bootstrap 5.3 & SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- INTEGRASI SWEETALERT2 -->
    @include('layouts.partials.sweetalert')
    <script>
        window.konfirmasiLogout = function() {
            const form = document.getElementById('formLogout');
            if (!form) return;

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Keluar dari Aplikasi?',
                    text: 'Sesi login Anda akan diakhiri.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Ya, Keluar',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            } else if (confirm('Keluar dari aplikasi?')) {
                form.submit();
            }
        };
    </script>

    @stack('scripts')

</body>

</html>
