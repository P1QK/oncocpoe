<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'COPS - Chemotherapy Ordering & Preparation System')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/red-cross.svg') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --cops-sidebar-w: 264px;
        }
        body {
            font-family: 'Sarabun', sans-serif;
            background-color: #f4f7fb;
            color: #1e293b;
        }

        /* ===== Left Sidebar (Desktop Fixed + Mobile Offcanvas Hamburger) ===== */
        .cops-sidebar {
            width: var(--cops-sidebar-w) !important;
            background: linear-gradient(180deg, #0f172a 0%, #172f6b 55%, #0c4a6e 100%);
            color: #e2e8f0;
            box-shadow: 4px 0 20px rgba(15, 23, 42, 0.16);
            z-index: 1045;
        }
        @media (min-width: 992px) {
            .cops-sidebar.offcanvas-lg {
                position: fixed;
                top: 0;
                bottom: 0;
                left: 0;
                transform: none !important;
                visibility: visible !important;
                transition: margin-left 0.22s ease;
            }
            body.sidebar-collapsed .cops-sidebar.offcanvas-lg {
                margin-left: calc(var(--cops-sidebar-w) * -1);
            }
            .cops-main-wrapper {
                margin-left: var(--cops-sidebar-w);
                transition: margin-left 0.22s ease;
            }
            body.sidebar-collapsed .cops-main-wrapper {
                margin-left: 0;
            }
        }
        .cops-sidebar-brand {
            padding: 1rem 1.1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.12);
        }
        .cops-sidebar-body {
            overflow-y: auto;
            padding: 0.75rem 0.75rem 1.25rem;
        }
        .cops-nav-section {
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: rgba(148, 163, 184, 0.9);
            padding: 0.75rem 0.75rem 0.3rem;
        }
        .cops-sidebar .nav-link {
            color: rgba(226, 232, 240, 0.88);
            border-radius: 10px;
            padding: 0.58rem 0.85rem;
            margin-bottom: 3px;
            font-weight: 500;
            font-size: 0.94rem;
            display: flex;
            align-items: center;
            gap: 0.65rem;
            transition: background-color 0.15s ease, color 0.15s ease, transform 0.12s ease;
        }
        .cops-sidebar .nav-link i {
            font-size: 1.05rem;
            width: 20px;
            text-align: center;
            opacity: 0.9;
        }
        .cops-sidebar .nav-link:hover {
            background-color: rgba(255, 255, 255, 0.11);
            color: #ffffff;
        }
        .cops-sidebar .nav-link.active {
            background: linear-gradient(90deg, rgba(56, 189, 248, 0.28) 0%, rgba(255, 255, 255, 0.14) 100%);
            color: #ffffff !important;
            font-weight: 700;
            box-shadow: inset 3px 0 0 #38bdf8;
        }
        .cops-sidebar .nav-link.active i {
            color: #7dd3fc;
            opacity: 1;
        }

        /* ===== Top Bar ===== */
        .cops-topbar {
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
            position: sticky;
            top: 0;
            z-index: 1020;
            min-height: 60px;
        }
        .cops-hamburger-btn {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            color: #0f172a;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: background-color 0.15s ease, border-color 0.15s ease;
        }
        .cops-hamburger-btn:hover {
            background: #e2e8f0;
            border-color: #94a3b8;
        }

        /* ===== Shared Medical UI Components ===== */
        .card-medical {
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .card-hover:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px rgba(15, 23, 42, 0.1);
        }
        .badge-high-alert {
            background-color: #dc2626;
            color: #fff;
            font-weight: 600;
        }

        /* ===== Print Safety (Hide Sidebar & Topbar cleanly) ===== */
        @media print {
            .cops-sidebar,
            .cops-topbar,
            .no-print {
                display: none !important;
            }
            .cops-main-wrapper {
                margin-left: 0 !important;
                width: 100% !important;
            }
        }
    </style>
    @yield('css_before')
</head>
<body class="d-flex flex-column min-vh-100">

@auth
    <!-- Left Sidebar (Fixed on Desktop >= 992px, Offcanvas Hamburger on Mobile/Tablet < 992px) -->
    <aside class="offcanvas-lg offcanvas-start cops-sidebar no-print" tabindex="-1" id="copsSidebar" aria-labelledby="copsSidebarLabel">
        <div class="cops-sidebar-brand d-flex align-items-center justify-content-between">
            <a class="d-flex align-items-center gap-2 text-decoration-none text-white" href="{{ route('home') }}" id="copsSidebarLabel">
                <img src="{{ asset('images/spr.jpg') }}" alt="SPR" width="40" height="40" class="rounded-circle border border-2 border-white flex-shrink-0">
                <div>
                    <div class="fs-5 fw-bold lh-1">COPS&trade; Oncology</div>
                    <small class="opacity-75 d-block mt-1" style="font-size: 0.72rem;">Chemotherapy System</small>
                </div>
            </a>
            <button type="button" class="btn-close btn-close-white d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#copsSidebar" aria-label="ปิดเมนู"></button>
        </div>

        <div class="offcanvas-body flex-column cops-sidebar-body p-0">
            <div class="cops-sidebar-body w-100">
                <div class="cops-nav-section">ภาพรวมระบบ</div>
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">
                            <i class="bi bi-grid-1x2-fill"></i>
                            <span>หน้าหลัก</span>
                        </a>
                    </li>
                </ul>

                <div class="cops-nav-section">งานคลินิก &amp; ปฏิบัติการ</div>
                <ul class="nav flex-column">
                    @if(auth()->user()->canAccessDoctor())
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('doctor.*') ? 'active' : '' }}" href="{{ route('doctor.index') }}">
                                <i class="bi bi-heart-pulse-fill"></i>
                                <span>ระบบแพทย์ (สั่งยา)</span>
                            </a>
                        </li>
                    @endif

                    @if(auth()->user()->canAccessPharmacist())
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('pharmacist.index') || request()->routeIs('pharmacist.show') || request()->routeIs('pharmacist.edit') ? 'active' : '' }}" href="{{ route('pharmacist.index') }}">
                                <i class="bi bi-capsule-pill"></i>
                                <span>ระบบเภสัชกร (รับคำสั่ง/เตรียมยา)</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('pharmacist.stickers') ? 'active' : '' }}" href="{{ route('pharmacist.stickers') }}">
                                <i class="bi bi-tags-fill"></i>
                                <span>พิมพ์สติกเกอร์ยารายวัน</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('pharmacist.dispatch.*') ? 'active' : '' }}" href="{{ route('pharmacist.dispatch.index') }}">
                                <i class="bi bi-truck"></i>
                                <span>ส่งยา &amp; ใบนำส่ง</span>
                            </a>
                        </li>
                    @endif

                    @if(auth()->user()->canAccessNurse())
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('nurse.*') ? 'active' : '' }}" href="{{ route('nurse.index') }}">
                                <i class="bi bi-clipboard2-pulse-fill"></i>
                                <span>ระบบพยาบาล (ให้ยา)</span>
                            </a>
                        </li>
                    @endif
                </ul>

                @if(auth()->user()->canAccessDoctor() || auth()->user()->canAccessPharmacist() || auth()->user()->isAdmin())
                    <div class="cops-nav-section">รายงาน &amp; วิเคราะห์</div>
                    <ul class="nav flex-column">
                        @if(auth()->user()->canAccessDoctor() || auth()->user()->canAccessPharmacist())
                            <li class="nav-item">
                                <a class="nav-link {{ (request()->routeIs('reports.patients.*') || request()->routeIs('reports.visit')) ? 'active' : '' }}" href="{{ route('reports.patients.index') }}">
                                    <i class="bi bi-person-lines-fill"></i>
                                    <span>Profile ผู้ป่วย / รายงาน</span>
                                </a>
                            </li>
                        @endif

                        @if(auth()->user()->isAdmin())
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('reports.analytics.*') ? 'active' : '' }}" href="{{ route('reports.analytics.index') }}">
                                    <i class="bi bi-bar-chart-line-fill"></i>
                                    <span>รายงานสถิติ / KPI</span>
                                </a>
                            </li>
                        @endif
                    </ul>
                @endif

                @if(auth()->user()->isAdmin() || auth()->user()->isSuperAdmin())
                    <div class="cops-nav-section">จัดการข้อมูลหลัก</div>
                    <ul class="nav flex-column">
                        @if(auth()->user()->isAdmin())
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('medcyto.*') ? 'active' : '' }}" href="{{ route('medcyto.index') }}">
                                    <i class="bi bi-capsule"></i>
                                    <span>จัดการยาเคมีบำบัด (medcyto)</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('regimens.*') ? 'active' : '' }}" href="{{ route('regimens.index') }}">
                                    <i class="bi bi-journal-medical"></i>
                                    <span>จัดการสูตรยา Regimen</span>
                                </a>
                            </li>
                        @endif

                        @if(auth()->user()->isSuperAdmin())
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}" href="{{ route('users.index') }}">
                                    <i class="bi bi-people-fill"></i>
                                    <span>จัดการผู้ใช้ (onc_users)</span>
                                </a>
                            </li>
                        @endif
                    </ul>
                @endif
            </div>
        </div>
    </aside>
@endauth

<!-- Main Area Wrapper -->
<div class="{{ auth()->check() ? 'cops-main-wrapper' : '' }} d-flex flex-column flex-grow-1 min-vh-100">
    <!-- Top Header Bar -->
    <header class="cops-topbar no-print d-flex align-items-center px-3 px-lg-4 py-2">
        <div class="d-flex align-items-center gap-2 me-auto">
            @auth
                <!-- Mobile/Tablet Hamburger Button (< 992px) -->
                <button class="cops-hamburger-btn d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#copsSidebar" aria-controls="copsSidebar" aria-label="เปิดเมนู">
                    <i class="bi bi-list fs-4"></i>
                </button>

                <!-- Desktop Sidebar Collapse/Expand Button (>= 992px) -->
                <button class="cops-hamburger-btn d-none d-lg-inline-flex" type="button" id="desktopSidebarToggle" onclick="toggleDesktopSidebar()" title="ย่อ/ขยายเมนูด้านซ้าย">
                    <i class="bi bi-list fs-5"></i>
                </button>

                <!-- Mobile Brand -->
                <a class="d-flex d-lg-none align-items-center gap-2 text-decoration-none text-dark fw-bold ms-1" href="{{ route('home') }}">
                    <img src="{{ asset('images/spr.jpg') }}" alt="SPR" width="32" height="32" class="rounded-circle border">
                    <span class="fs-6">COPS&trade; Oncology</span>
                </a>
            @else
                <a class="d-flex align-items-center gap-2 text-decoration-none text-dark fw-bold" href="{{ route('home') }}">
                    <img src="{{ asset('images/spr.jpg') }}" alt="SPR" width="36" height="36" class="rounded-circle border">
                    <div>
                        <div class="fs-6 lh-1">COPS&trade; Oncology</div>
                        <small class="text-secondary fw-normal" style="font-size: 0.72rem;">Chemotherapy Ordering &amp; Preparation System</small>
                    </div>
                </a>
            @endauth

            <!-- Page Title on Desktop -->
            <div class="d-none d-lg-block ms-2 text-secondary small fw-semibold text-truncate" style="max-width: 480px;">
                @yield('title', 'COPS - Chemotherapy Ordering & Preparation System')
            </div>
        </div>

        @auth
            <div class="d-flex align-items-center gap-2">
                <span class="badge {{ auth()->user()->roleBadgeClass() }} px-2 py-1 d-none d-sm-inline-block">
                    {{ strtoupper(auth()->user()->role) }}
                </span>
                <div class="dropdown">
                    <a href="#" class="btn btn-sm btn-outline-secondary dropdown-toggle d-flex align-items-center gap-1 fw-medium" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle fs-6 text-primary"></i>
                        <span class="d-none d-md-inline">{{ auth()->user()->name }}</span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow">
                        <li class="px-3 py-2 border-bottom">
                            <div class="fw-bold">{{ auth()->user()->name }}</div>
                            <small class="text-muted">{{ auth()->user()->roleTitle() }}</small>
                            @if(auth()->user()->license_no)
                                <div><small class="badge bg-light text-dark border mt-1">{{ auth()->user()->license_no }}</small></div>
                            @endif
                        </li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger fw-medium mt-1">
                                    <i class="bi bi-box-arrow-right me-1"></i> ออกจากระบบ (Logout)
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        @endauth
    </header>

    <main class="container-fluid px-3 px-lg-4 my-4 flex-grow-1">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show shadow-sm border-0 d-flex align-items-center" role="alert">
                <i class="bi bi-check-circle-fill fs-5 me-2"></i>
                <div>{{ session('success') }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0 d-flex align-items-center" role="alert">
                <i class="bi bi-exclamation-triangle-fill fs-5 me-2"></i>
                <div>{{ session('error') }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0" role="alert">
                <div class="fw-bold mb-1"><i class="bi bi-exclamation-octagon-fill me-1"></i> กรุณาตรวจสอบข้อมูลอีกครั้ง:</div>
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="bg-white border-top py-3 mt-auto no-print">
        <div class="container-fluid px-3 px-lg-4 d-flex flex-wrap justify-content-between align-items-center text-secondary small">
            <div>
                <strong>COPS&trade;</strong> &mdash; Chemotherapy Ordering &amp; Preparation System (Database: <code>oncospr</code>)
            </div>
            <div>
                Copyright &copy; {{ date('Y') }} Sterile Products Pharmacy Service, SPR Hospital.
            </div>
        </div>
    </footer>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    (function () {
        if (window.innerWidth >= 992 && localStorage.getItem('cops_sidebar_collapsed') === '1') {
            document.body.classList.add('sidebar-collapsed');
        }
    })();

    function toggleDesktopSidebar() {
        document.body.classList.toggle('sidebar-collapsed');
        localStorage.setItem(
            'cops_sidebar_collapsed',
            document.body.classList.contains('sidebar-collapsed') ? '1' : '0'
        );
    }
</script>
@yield('js_after')
</body>
</html>
