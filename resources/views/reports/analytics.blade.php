@extends('layouts.app')

@section('title', 'ศูนย์รายงานสถิติและตัวชี้วัดประสิทธิภาพงาน (Executive Analytics & KPI)')

@section('css_before')
<style>
    .print-only-header,
    .print-only-footer { display: none; }
    .kpi-card {
        border-radius: 12px;
        transition: transform 0.15s ease;
    }
    .kpi-card:hover { transform: translateY(-2px); }
    .tab-content.show-all-reports > .tab-pane {
        display: block !important;
        opacity: 1 !important;
        margin-bottom: 1.5rem;
    }
    .nav-tabs .nav-link.btn-show-all.active {
        background-color: #1e3a8a;
        color: #ffffff !important;
        border-color: #1e3a8a;
    }
    @page {
        size: A4 portrait;
        margin: 10mm 12mm;
    }
    @media print {
        * {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        html, body {
            background: #fff !important;
            margin: 0 !important;
            padding: 0 !important;
            font-size: 11px !important;
        }
        nav.navbar, footer, .no-print {
            display: none !important;
        }
        main.container, .container {
            max-width: 100% !important;
            width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
        }
        .print-only-header {
            display: flex !important;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #1e3a8a;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .print-only-footer {
            display: flex !important;
            justify-content: space-between;
            margin-top: 22px;
            padding-top: 10px;
            border-top: 1px dashed #94a3b8;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        /* โหมดพิมพ์ทีละรายงาน (Single Report A4) */
        body.print-single-mode .kpi-summary-row {
            display: none !important;
        }
        body.print-single-mode .tab-content > .tab-pane {
            display: none !important;
            opacity: 0 !important;
        }
        body.print-single-mode .tab-content > .tab-pane.print-target {
            display: block !important;
            opacity: 1 !important;
        }
        /* โหมดพิมพ์รวมทุกหมวด (All 6 Reports A4) */
        body.print-all-mode .tab-content > .tab-pane {
            display: block !important;
            opacity: 1 !important;
            margin-bottom: 16px;
        }
        body.print-all-mode .tab-content > .tab-pane:not(:first-child) {
            page-break-before: always;
            break-before: page;
        }
        /* ค่าเริ่มต้นกรณีผู้ใช้กด Cmd+P / Ctrl+P เอง -> พิมพ์เฉพาะแท็บที่เปิดอยู่ */
        body:not(.print-all-mode):not(.print-single-mode) .tab-content > .tab-pane {
            display: none !important;
        }
        body:not(.print-all-mode):not(.print-single-mode) .tab-content > .tab-pane.active {
            display: block !important;
            opacity: 1 !important;
        }
        .table-responsive { overflow: visible !important; }
        .card-medical { box-shadow: none !important; border: 1px solid #cbd5e1 !important; }
        table { width: 100% !important; border-collapse: collapse !important; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; break-inside: avoid; }
    }
</style>
@endsection

@section('content')
@php
    $fmtMin = [\App\Http\Controllers\PatientReportController::class, 'formatMinutes'];
    $catLabels = [
        'pre_med_antiemetic'       => 'Pre-med (Antiemetics)',
        'pre_med_hypersensitivity' => 'Pre-med (Anti-HSR)',
        'pre_hydration'            => 'Pre-hydration',
        'post_medication'          => 'Post-medication',
        'post_hydration'           => 'Post-hydration',
        'home_med'                 => 'Home-medication',
    ];
    $exportBaseParams = array_filter([
        'start_date' => $startDate,
        'end_date'   => $endDate,
        'ward'       => $selectedWard,
        'fund'       => $selectedFund,
    ]);
    $selectedWardObj = $selectedWard ? $wards->firstWhere('wd_code', $selectedWard) : null;
    $selectedWardLabel = $selectedWardObj
        ? '[' . $selectedWardObj->wd_code . '] ' . $selectedWardObj->wd_name
        : 'ทุกหอผู้ป่วย (OPD + IPD)';
@endphp

<!-- หัวเอกสารสำหรับตอนสั่งพิมพ์ A4 เท่านั้น -->
<div class="print-only-header">
    <div class="d-flex align-items-center gap-2">
        <img src="{{ asset('images/spr.jpg') }}" alt="SPR" width="44" height="44" class="rounded-circle border border-dark">
        <div>
            <div id="printReportTitle" class="fw-bold fs-6 text-dark">รายงานสรุปสถิติการใช้ยาและตัวชี้วัดประสิทธิภาพงานเคมีบำบัด (COPS™ EXECUTIVE KPI REPORT)</div>
            <div class="small text-secondary">หน่วยผลิตยาปราศจากเชื้อและยาเคมีบำบัด &bull; กลุ่มงานเภสัชกรรม โรงพยาบาลสวรรค์ประชารักษ์</div>
            <div class="small text-dark">ขอบเขตหอผู้ป่วย: <strong>{{ $selectedWardLabel }}</strong></div>
        </div>
    </div>
    <div class="text-end small">
        <div class="fw-bold">ช่วงวันที่: {{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }} &ndash; {{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}</div>
        <div class="text-secondary">พิมพ์เมื่อ: {{ now()->format('d/m/Y H:i น.') }}</div>
        <div class="text-secondary">ผู้พิมพ์: {{ auth()->user()->name ?? '-' }}</div>
    </div>
</div>

<!-- ส่วนหัวหน้าจอ -->
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2 no-print">
    <div>
        <h4 class="fw-bold text-primary mb-1">
            <i class="bi bi-bar-chart-line-fill me-2"></i>ศูนย์รายงานสถิติและตัวชี้วัดประสิทธิภาพงาน (Executive Analytics &amp; KPI)
        </h4>
        <small class="text-secondary">
            สรุปข้อมูลการใช้ยาเคมีบำบัด, อันดับสูตรยา, ปริมาณสารน้ำ/สารผสม, ระยะเวลารอคอย (TAT), ภาระงานรายหอผู้ป่วย และความปลอดภัยด้านยา (สิทธิ์ Admin / Superadmin)
        </small>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <button type="button" id="topShowAllBtn" onclick="enableShowAllReports()" class="btn btn-primary fw-semibold shadow-sm">
            <i class="bi bi-collection-fill me-1"></i> เปิดรายงานทั้งหมด (7 หมวด)
        </button>
        <a target="_blank" href="{{ route('reports.analytics.print', array_merge($exportBaseParams, ['section' => 'all'])) }}" class="btn btn-outline-dark fw-semibold shadow-sm">
            <i class="bi bi-files me-1"></i> ภาพก่อนพิมพ์ทั้งหมด (A4)
        </a>
        <div class="btn-group">
            <button type="button" class="btn btn-success fw-semibold dropdown-toggle shadow-sm" data-bs-toggle="dropdown">
                <i class="bi bi-file-earmark-spreadsheet-fill me-1"></i> ส่งออก Excel (CSV)
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="{{ route('reports.analytics.export', array_merge($exportBaseParams, ['section' => 'drugs'])) }}"><i class="bi bi-capsule me-2 text-primary"></i>1. รายงานการใช้ยาแต่ละชนิด (.csv)</a></li>
                <li><a class="dropdown-item" href="{{ route('reports.analytics.export', array_merge($exportBaseParams, ['section' => 'regimens'])) }}"><i class="bi bi-list-ol me-2 text-success"></i>2. รายงานสูตรยาที่ถูกสั่งเรียงลำดับ (.csv)</a></li>
                <li><a class="dropdown-item" href="{{ route('reports.analytics.export', array_merge($exportBaseParams, ['section' => 'diluents'])) }}"><i class="bi bi-droplet-fill me-2 text-info"></i>3. รายงานปริมาณการใช้สารน้ำ (.csv)</a></li>
                <li><a class="dropdown-item" href="{{ route('reports.analytics.export', array_merge($exportBaseParams, ['section' => 'wards'])) }}"><i class="bi bi-hospital me-2 text-warning"></i>4. รายงานภาระงานรายหอผู้ป่วย (.csv)</a></li>
                <li><a class="dropdown-item fw-semibold text-success" href="{{ route('reports.analytics.export', array_merge($exportBaseParams, ['section' => 'savings'])) }}"><i class="bi bi-piggy-bank-fill me-2 text-success"></i>5. รายงานมูลค่าการประหยัดยา (.csv)</a></li>
            </ul>
        </div>
        <div class="btn-group">
            <button type="button" onclick="openActivePrintPreview()" class="btn btn-dark fw-semibold shadow-sm">
                <i class="bi bi-file-earmark-text-fill me-1"></i> ภาพก่อนพิมพ์ (A4)
            </button>
            <button type="button" class="btn btn-dark dropdown-toggle dropdown-toggle-split shadow-sm" data-bs-toggle="dropdown" aria-expanded="false">
                <span class="visually-hidden">เลือกรายงาน</span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li class="dropdown-header small fw-bold text-secondary">เปิดภาพก่อนพิมพ์แยกทีละรายงาน (A4)</li>
                <li><a class="dropdown-item" target="_blank" href="{{ route('reports.analytics.print', array_merge($exportBaseParams, ['section' => 'drugs'])) }}"><i class="bi bi-eye me-2 text-primary"></i>1. รายงานการใช้ยาแต่ละชนิด (A4)</a></li>
                <li><a class="dropdown-item" target="_blank" href="{{ route('reports.analytics.print', array_merge($exportBaseParams, ['section' => 'regimens'])) }}"><i class="bi bi-eye me-2 text-success"></i>2. รายงานอันดับสูตรยา (A4)</a></li>
                <li><a class="dropdown-item" target="_blank" href="{{ route('reports.analytics.print', array_merge($exportBaseParams, ['section' => 'diluents'])) }}"><i class="bi bi-eye me-2 text-info"></i>3. รายงานสารน้ำ / สารผสม / ยาสนับสนุน (A4)</a></li>
                <li><a class="dropdown-item" target="_blank" href="{{ route('reports.analytics.print', array_merge($exportBaseParams, ['section' => 'tat'])) }}"><i class="bi bi-eye me-2 text-primary"></i>4. รายงานประสิทธิภาพเวลา TAT KPI (A4)</a></li>
                <li><a class="dropdown-item" target="_blank" href="{{ route('reports.analytics.print', array_merge($exportBaseParams, ['section' => 'wards'])) }}"><i class="bi bi-eye me-2 text-dark"></i>5. รายงานภาระงานรายหอผู้ป่วย (A4)</a></li>
                <li><a class="dropdown-item" target="_blank" href="{{ route('reports.analytics.print', array_merge($exportBaseParams, ['section' => 'safety'])) }}"><i class="bi bi-eye me-2 text-danger"></i>6. รายงานความปลอดภัย &amp; การแทรกแซง (A4)</a></li>
                <li><a class="dropdown-item fw-semibold text-success" target="_blank" href="{{ route('reports.analytics.print', array_merge($exportBaseParams, ['section' => 'savings'])) }}"><i class="bi bi-piggy-bank-fill me-2 text-success"></i>7. รายงานมูลค่าการประหยัดยา (A4)</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item fw-bold text-dark" target="_blank" href="{{ route('reports.analytics.print', array_merge($exportBaseParams, ['section' => 'all'])) }}"><i class="bi bi-files me-2"></i>เปิดภาพก่อนพิมพ์รวมทั้งหมด 7 รายงาน (A4)</a></li>
            </ul>
        </div>
    </div>
</div>

<!-- แผงตัวกรองช่วงวันที่และหอผู้ป่วย -->
<div class="card card-medical bg-white mb-4 border-top border-4 border-primary no-print">
    <div class="card-body py-3">
        <form method="GET" action="{{ route('reports.analytics.index') }}" class="row g-2 align-items-end">
            <div class="col-md-2">
                <label class="form-label small fw-bold text-secondary mb-1">ตั้งแต่วันที่:</label>
                <input type="date" name="start_date" class="form-control fw-bold" value="{{ $startDate }}">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold text-secondary mb-1">ถึงวันที่:</label>
                <input type="date" name="end_date" class="form-control fw-bold" value="{{ $endDate }}">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold text-secondary mb-1">หอผู้ป่วย (Ward):</label>
                <select name="ward" class="form-select">
                    <option value="">-- ทุกหอผู้ป่วย (OPD + IPD) --</option>
                    @foreach($wards as $w)
                        <option value="{{ $w->wd_code }}" {{ $selectedWard === $w->wd_code ? 'selected' : '' }}>
                            [{{ $w->wd_code }}] {{ $w->wd_name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold text-secondary mb-1">กองทุน / สิทธิการรักษา:</label>
                <select name="fund" class="form-select fw-semibold">
                    <option value="">-- ทุกกองทุน (ทั้ง 4 กลุ่ม) --</option>
                    @foreach($funds as $f)
                        <option value="{{ $f->fund_code }}" {{ $selectedFund === $f->fund_code ? 'selected' : '' }}>
                            {{ $f->fund_short }} ({{ $f->drug_prefix ?: 'ED' }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-primary fw-semibold w-100">
                    <i class="bi bi-funnel-fill me-1"></i> แสดงรายงาน
                </button>
            </div>
            <div class="col-12 mt-2 pt-2 border-top d-flex flex-wrap align-items-center gap-1 small">
                <span class="fw-bold text-secondary me-1">ช่วงเวลาด่วน:</span>
                <a href="{{ route('reports.analytics.index', array_filter(['start_date' => today()->format('Y-m-d'), 'end_date' => today()->format('Y-m-d'), 'ward' => $selectedWard, 'fund' => $selectedFund])) }}" class="btn btn-sm btn-outline-primary py-0 px-2">วันนี้</a>
                <a href="{{ route('reports.analytics.index', array_filter(['start_date' => today()->subDays(6)->format('Y-m-d'), 'end_date' => today()->format('Y-m-d'), 'ward' => $selectedWard, 'fund' => $selectedFund])) }}" class="btn btn-sm btn-outline-primary py-0 px-2">7 วันล่าสุด</a>
                <a href="{{ route('reports.analytics.index', array_filter(['start_date' => today()->startOfMonth()->format('Y-m-d'), 'end_date' => today()->format('Y-m-d'), 'ward' => $selectedWard, 'fund' => $selectedFund])) }}" class="btn btn-sm btn-outline-primary py-0 px-2">เดือนนี้</a>
                <a href="{{ route('reports.analytics.index', array_filter(['start_date' => today()->startOfYear()->format('Y-m-d'), 'end_date' => today()->format('Y-m-d'), 'ward' => $selectedWard, 'fund' => $selectedFund])) }}" class="btn btn-sm btn-outline-primary py-0 px-2">ปีนี้ทั้งหมด</a>
            </div>
        </form>
    </div>
</div>

<!-- KPI Summary Cards (6 ตัวชี้วัดหลักสำหรับผู้บริหาร) -->
<div class="row g-3 mb-4 kpi-summary-row">
    <div class="col-md-2 col-6">
        <div class="card card-medical kpi-card bg-white p-3 border-start border-4 border-primary h-100">
            <div class="small text-secondary">คำสั่งยาจริง (Orders)</div>
            <div class="fs-3 fw-bold text-primary">{{ number_format($kpi['active_orders']) }}</div>
            <small class="text-muted">ผู้ป่วย {{ number_format($kpi['unique_patients']) }} ราย (HN)</small>
        </div>
    </div>
    <div class="col-md-2 col-6">
        <div class="card card-medical kpi-card bg-white p-3 border-start border-4 border-info h-100">
            <div class="small text-secondary">ถุงยาเคมีบำบัดรวม</div>
            <div class="fs-3 fw-bold text-info">{{ number_format($kpi['total_bags']) }}</div>
            <small class="text-muted">ผสมรวมถุง {{ number_format($kpi['admix_bags']) }} ถุง</small>
        </div>
    </div>
    <div class="col-md-2 col-6">
        <div class="card card-medical kpi-card bg-white p-3 border-start border-4 border-success h-100">
            <div class="small text-secondary">เวลาเฉลี่ย (End-to-End)</div>
            <div class="fs-5 fw-bold text-success mt-1">{{ $fmtMin($kpi['avg_total_tat']) }}</div>
            <small class="text-muted">แพทย์สั่ง &rarr; พยาบาลให้ยา</small>
        </div>
    </div>
    <div class="col-md-2 col-6">
        <div class="card card-medical kpi-card bg-white p-3 border-start border-4" style="border-color:#7c3aed !important;">
            <div class="small text-secondary">รอบใบนำส่งยา</div>
            <div class="fs-3 fw-bold" style="color:#7c3aed;">{{ number_format($kpi['dispatch_rounds']) }}</div>
            <small class="text-muted">Batch Delivery Slips</small>
        </div>
    </div>
    <div class="col-md-2 col-6">
        <div class="card card-medical kpi-card bg-white p-3 border-start border-4 border-warning h-100">
            <div class="small text-secondary">ปรับลดขนาดยา / แก้ไข</div>
            <div class="fs-3 fw-bold text-warning-emphasis">{{ number_format($kpi['reduced_count']) }}</div>
            <small class="text-muted">{{ $kpi['reduced_pct'] }}% | เภสัชฯ แก้ {{ $kpi['intervention_count'] }}</small>
        </div>
    </div>
    <div class="col-md-2 col-6">
        <div class="card card-medical kpi-card bg-white p-3 border-start border-4 border-success h-100">
            <div class="small text-secondary">ประหยัดจากการแชร์ขวด</div>
            <div class="fs-4 fw-bold text-success">{{ number_format($kpi['total_cost_saved'], 0) }} <span class="fs-6">฿</span></div>
            <small class="text-muted">ประหยัด {{ number_format($kpi['total_vials_saved']) }} ขวด | ยกเลิก {{ number_format($kpi['cancelled_orders']) }}</small>
        </div>
    </div>
</div>

<!-- แถบแท็บหมวดหมู่รายงานทั้ง 7 รายงาน + ปุ่มเปิดทั้งหมด -->
<ul class="nav nav-tabs fw-semibold mb-3 no-print" id="analyticsTabs" role="tablist">
    <li class="nav-item">
        <button class="nav-link btn-show-all text-primary fw-bold" id="btnShowAllReports" type="button" onclick="enableShowAllReports()">
            <i class="bi bi-collection-fill me-1"></i>เปิดทั้งหมด (7 หมวด)
        </button>
    </li>
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-drugs" type="button"><i class="bi bi-capsule me-1"></i>1. การใช้ยาแต่ละชนิด</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-regimens" type="button"><i class="bi bi-list-ol me-1"></i>2. อันดับสูตรยา (Regimen)</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-diluents" type="button"><i class="bi bi-droplet-fill me-1"></i>3. สารน้ำ / สารผสม / ยาสนับสนุน</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-tat" type="button"><i class="bi bi-stopwatch-fill me-1"></i>4. ประสิทธิภาพเวลา (TAT KPI)</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-wards" type="button"><i class="bi bi-hospital me-1"></i>5. ภาระงานรายหอผู้ป่วย</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-safety" type="button"><i class="bi bi-shield-check me-1"></i>6. ความปลอดภัย &amp; การแทรกแซง</button></li>
    <li class="nav-item"><button class="nav-link text-success" data-bs-toggle="tab" data-bs-target="#tab-savings" type="button"><i class="bi bi-piggy-bank-fill me-1"></i>7. มูลค่าการประหยัดยา (Vial Sharing)</button></li>
</ul>

<div class="tab-content" id="analyticsTabContent">
    <!-- TAB 1: รายงานการใช้ยาเคมีบำบัดแต่ละชนิด -->
    <div class="tab-pane fade show active" id="tab-drugs">
        <div class="card card-medical bg-white">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h6 class="fw-bold text-primary mb-0"><i class="bi bi-capsule me-1"></i>1. รายงานปริมาณการใช้ยาเคมีบำบัดแต่ละชนิด (เรียงจากมากไปน้อย)</h6>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-primary">{{ $drugUtilization->count() }} ชนิดยา</span>
                    <a target="_blank" href="{{ route('reports.analytics.print', array_merge($exportBaseParams, ['section' => 'drugs'])) }}" class="btn btn-sm btn-outline-dark fw-semibold no-print">
                        <i class="bi bi-file-earmark-text-fill me-1"></i>ภาพก่อนพิมพ์ (A4)
                    </a>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" style="width: 50px;">อันดับ</th>
                            <th>รหัส / ชื่อยาเคมีบำบัด</th>
                            <th class="text-center">จำนวนคำสั่ง</th>
                            <th class="text-center">จำนวนโดส (วัน)</th>
                            <th class="text-end">ปริมาณยารวม (mg / Units)</th>
                            <th class="text-end">ปริมาตรดูดยารวม (Working mL)</th>
                            <th class="text-center">ประมาณการขวด (Vials)</th>
                            <th class="text-end pe-3">ประมาณการมูลค่า (บาท)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($drugUtilization as $i => $d)
                            <tr>
                                <td class="text-center fw-bold">{{ $i + 1 }}</td>
                                <td class="fw-bold text-primary">[{{ $d->medcode }}] {{ $d->dg_name }}</td>
                                <td class="text-center">{{ number_format($d->orders_count) }}</td>
                                <td class="text-center"><span class="badge bg-primary-subtle text-primary fs-6">{{ number_format($d->doses_count) }}</span></td>
                                <td class="text-end fw-bold text-danger">{{ number_format($d->total_dose, 2) }} {{ $d->unit }}</td>
                                <td class="text-end fw-semibold">{{ number_format($d->total_working_ml, 2) }} mL</td>
                                <td class="text-center fw-bold">{{ $d->est_vials > 0 ? number_format($d->est_vials) . ' ขวด' : '-' }}</td>
                                <td class="text-end pe-3 fw-semibold">{{ $d->est_cost > 0 ? number_format($d->est_cost, 2) : '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center py-4 text-muted">ไม่พบข้อมูลในช่วงวันที่เลือก</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 2: รายงานสูตรยาที่ถูกสั่งทั้งหมด เรียงลำดับ -->
    <div class="tab-pane fade" id="tab-regimens">
        <div class="card card-medical bg-white">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h6 class="fw-bold text-success mb-0"><i class="bi bi-list-ol me-1"></i>2. รายงานสูตรยาเคมีบำบัดที่ถูกสั่งทั้งหมด (เรียงลำดับจากมากไปน้อย)</h6>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-success">{{ $regimenRanking->count() }} สูตรยา</span>
                    <a target="_blank" href="{{ route('reports.analytics.print', array_merge($exportBaseParams, ['section' => 'regimens'])) }}" class="btn btn-sm btn-outline-dark fw-semibold no-print">
                        <i class="bi bi-file-earmark-text-fill me-1"></i>ภาพก่อนพิมพ์ (A4)
                    </a>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" style="width: 60px;">อันดับ</th>
                            <th>ชื่อสูตรยาเคมีบำบัด (Regimen Code)</th>
                            <th class="text-center">ประเภท</th>
                            <th class="text-center">จำนวนคำสั่ง (ครั้ง)</th>
                            <th class="text-center">ผู้ป่วยไม่ซ้ำราย (HN)</th>
                            <th style="width: 220px;">สัดส่วน (%)</th>
                            <th class="text-center">Cycle เฉลี่ย</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($regimenRanking as $i => $r)
                            <tr>
                                <td class="text-center fw-bold fs-6">{{ $i + 1 }}</td>
                                <td class="fw-bold text-dark">{{ $r->reg_code }}</td>
                                <td class="text-center">
                                    <span class="badge {{ $r->setting === 'IPD' ? 'bg-danger-subtle text-danger' : 'bg-info-subtle text-dark' }} border">
                                        {{ $r->setting }}
                                    </span>
                                </td>
                                <td class="text-center"><span class="badge bg-success fs-6">{{ number_format($r->orders_count) }}</span></td>
                                <td class="text-center fw-semibold">{{ number_format($r->unique_patients) }} ราย</td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="progress flex-grow-1" style="height: 8px;">
                                            <div class="progress-bar bg-success" style="width: {{ min(100, $r->share_pct) }}%"></div>
                                        </div>
                                        <span class="small fw-bold text-nowrap">{{ $r->share_pct }}%</span>
                                    </div>
                                </td>
                                <td class="text-center">{{ $r->avg_cycle }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center py-4 text-muted">ไม่พบข้อมูลในช่วงวันที่เลือก</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 3: รายงานปริมาณการใช้สารน้ำ สารผสม และยาสนับสนุน -->
    <div class="tab-pane fade" id="tab-diluents">
        <div class="d-flex justify-content-between align-items-center mb-2 no-print">
            <h6 class="fw-bold text-info-emphasis mb-0"><i class="bi bi-droplet-fill text-info me-1"></i>3. รายงานปริมาณการใช้สารน้ำ สารผสมเพิ่มเติม และยาสนับสนุน</h6>
            <a target="_blank" href="{{ route('reports.analytics.print', array_merge($exportBaseParams, ['section' => 'diluents'])) }}" class="btn btn-sm btn-outline-dark fw-semibold">
                <i class="bi bi-file-earmark-text-fill me-1"></i>ภาพก่อนพิมพ์ (A4)
            </a>
        </div>
        <div class="row g-3">
            <div class="col-md-6">
                <div class="card card-medical bg-white h-100">
                    <div class="card-header bg-white py-2 fw-bold text-info-emphasis">
                        <i class="bi bi-droplet-fill text-info me-1"></i>3.1 ปริมาณการใช้สารน้ำเจือจาง (Diluent Bags)
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">ชนิดสารน้ำ</th>
                                    <th class="text-end">ขนาดถุง</th>
                                    <th class="text-center">จำนวนถุง</th>
                                    <th class="text-end pe-3">ปริมาตรรวม</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($diluentUsage as $dl)
                                    <tr>
                                        <td class="ps-3 fw-semibold">{{ $dl->sol_label }}</td>
                                        <td class="text-end">{{ number_format($dl->sol_vol) }} mL</td>
                                        <td class="text-center"><span class="badge bg-info text-dark">{{ number_format($dl->bags_count) }} ถุง</span></td>
                                        <td class="text-end pe-3 fw-bold text-primary">{{ number_format($dl->total_ml / 1000, 2) }} L</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center py-3 text-muted">ไม่มีข้อมูลการใช้สารน้ำ</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card card-medical bg-white h-100">
                    <div class="card-header bg-white py-2 fw-bold" style="color: #6d28d9;">
                        <i class="bi bi-plus-circle-fill me-1"></i>3.2 สารผสมเพิ่มเติมในขวดยา (In-Bag Additives)
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">ชื่อสารผสม</th>
                                    <th class="text-center">จำนวนครั้งที่ใช้</th>
                                    <th class="text-end pe-3">ปริมาตรรวม (mL)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($additiveUsage as $ad)
                                    <tr>
                                        <td class="ps-3 fw-semibold">{{ $ad->name }}</td>
                                        <td class="text-center"><span class="badge text-white" style="background-color:#7c3aed;">{{ number_format($ad->times_used) }} ครั้ง</span></td>
                                        <td class="text-end pe-3 fw-bold">{{ number_format($ad->total_vol, 1) }} mL</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="text-center py-3 text-muted">ยังไม่มีการใช้สารผสมเพิ่มเติมในช่วงวันที่เลือก</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-12">
                <div class="card card-medical bg-white">
                    <div class="card-header bg-white py-2 fw-bold text-dark">
                        <i class="bi bi-shield-plus text-primary me-1"></i>3.3 สรุปปริมาณการใช้ยาสนับสนุนและสารน้ำร่วมรักษา (Pre-med / Hydration / Post-med / Home-med)
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">หมวดหมู่</th>
                                    <th>ชื่อยา / สารน้ำสนับสนุน</th>
                                    <th>ขนาดมาตรฐาน</th>
                                    <th class="text-center">จำนวนครั้งที่สั่งใช้</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($supportiveUsage as $su)
                                    <tr>
                                        <td class="ps-3"><span class="badge bg-light text-dark border">{{ $catLabels[$su->category] ?? $su->category }}</span></td>
                                        <td class="fw-semibold">{{ $su->sm_name }}</td>
                                        <td class="small text-secondary">{{ $su->sample_dose }}</td>
                                        <td class="text-center fw-bold text-primary">{{ number_format($su->times_used) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center py-3 text-muted">ไม่พบข้อมูล</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- TAB 4: รายงานประสิทธิภาพเวลา (Turnaround Time KPI) -->
    <div class="tab-pane fade" id="tab-tat">
        <div class="card card-medical bg-white">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h6 class="fw-bold text-primary mb-0"><i class="bi bi-stopwatch-fill me-1"></i>4. รายงานตัวชี้วัดระยะเวลารอคอยและประสิทธิภาพกระบวนการ (Turnaround Time — TAT KPI)</h6>
                    <small class="text-secondary">เปรียบเทียบค่าเฉลี่ย (Mean) และช่วงต่ำสุด–สูงสุด (Min–Max) ระหว่างผู้ป่วยนอก (OPD) และผู้ป่วยใน (IPD)</small>
                </div>
                <a target="_blank" href="{{ route('reports.analytics.print', array_merge($exportBaseParams, ['section' => 'tat'])) }}" class="btn btn-sm btn-outline-dark fw-semibold no-print">
                    <i class="bi bi-file-earmark-text-fill me-1"></i>ภาพก่อนพิมพ์ (A4)
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered align-middle text-center mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-start ps-3">กลุ่มบริการ</th>
                            <th>แพทย์สั่ง &rarr; รับคำสั่ง</th>
                            <th>รับคำสั่ง &rarr; เตรียมเสร็จ</th>
                            <th>เตรียมเสร็จ &rarr; ส่งให้หอฯ</th>
                            <th>ส่งให้หอฯ &rarr; เริ่มให้ยา</th>
                            <th class="bg-warning-subtle text-dark">รวมทั้งหมด (End-to-End TAT)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach(['ALL' => 'ภาพรวมทั้งหมด (All)', 'OPD' => 'ผู้ป่วยนอก (OPD Chemo)', 'IPD' => 'ผู้ป่วยใน (IPD Wards)'] as $gKey => $gLabel)
                            <tr>
                                <td class="text-start ps-3 fw-bold">{{ $gLabel }}</td>
                                @foreach(['o2c', 'c2p', 'p2d', 'd2a', 'tot'] as $mKey)
                                    @php $stat = $tatSummary[$gKey][$mKey] ?? null; @endphp
                                    <td class="{{ $mKey === 'tot' ? 'bg-warning-subtle' : '' }}">
                                        @if($stat)
                                            <div class="fw-bold {{ $mKey === 'tot' ? 'text-danger fs-6' : 'text-dark' }}">
                                                {{ $fmtMin($stat->avg) }}
                                            </div>
                                            <small class="text-secondary" style="font-size: 0.72rem;">
                                                Min {{ $stat->min }} / Max {{ $stat->max }} น. (n={{ $stat->count }})
                                            </small>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 5: รายงานภาระงานรายหอผู้ป่วยและรอบจัดส่ง -->
    <div class="tab-pane fade" id="tab-wards">
        <div class="card card-medical bg-white">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h6 class="fw-bold text-dark mb-0"><i class="bi bi-hospital text-primary me-1"></i>5. รายงานภาระงานเคมีบำบัดแยกตามหอผู้ป่วย (Ward Workload &amp; Administration Rate)</h6>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-dark">{{ $wardWorkload->count() }} หอผู้ป่วย | {{ $dispatchBatches->count() }} รอบใบนำส่ง</span>
                    <a target="_blank" href="{{ route('reports.analytics.print', array_merge($exportBaseParams, ['section' => 'wards'])) }}" class="btn btn-sm btn-outline-dark fw-semibold no-print">
                        <i class="bi bi-file-earmark-text-fill me-1"></i>ภาพก่อนพิมพ์ (A4)
                    </a>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">หอผู้ป่วย (Ward)</th>
                            <th class="text-center">จำนวนคำสั่ง (Orders)</th>
                            <th class="text-center">ผู้ป่วยไม่ซ้ำราย (HN)</th>
                            <th class="text-center">จำนวนถุงยาที่เตรียม</th>
                            <th class="text-center">ถุงผสมรวมหลายยา</th>
                            <th class="text-center">อัตราบริหารยาครบ (%)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($wardWorkload as $w)
                            <tr>
                                <td class="ps-3 fw-bold text-dark">[{{ $w->ward_code }}] {{ $w->ward_name }}</td>
                                <td class="text-center fw-bold text-primary">{{ number_format($w->orders_count) }}</td>
                                <td class="text-center">{{ number_format($w->unique_patients) }} ราย</td>
                                <td class="text-center"><span class="badge bg-info text-dark fs-6">{{ number_format($w->bags_count) }} ถุง</span></td>
                                <td class="text-center">{{ $w->admix_bags > 0 ? number_format($w->admix_bags) . ' ถุง' : '-' }}</td>
                                <td class="text-center">
                                    <span class="badge {{ $w->admin_rate >= 80 ? 'bg-success' : 'bg-warning text-dark' }}">
                                        {{ $w->admin_rate }}%
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center py-4 text-muted">ไม่พบข้อมูล</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 6: รายงานความปลอดภัยด้านยา การแทรกแซง และยกเลิก -->
    <div class="tab-pane fade" id="tab-safety">
        <div class="d-flex justify-content-between align-items-center mb-2 no-print">
            <h6 class="fw-bold text-danger mb-0"><i class="bi bi-shield-check me-1"></i>6. รายงานความปลอดภัยด้านยา การแทรกแซง และรายการยกเลิกคำสั่ง</h6>
            <a target="_blank" href="{{ route('reports.analytics.print', array_merge($exportBaseParams, ['section' => 'safety'])) }}" class="btn btn-sm btn-outline-dark fw-semibold">
                <i class="bi bi-file-earmark-text-fill me-1"></i>ภาพก่อนพิมพ์ (A4)
            </a>
        </div>
        <div class="row g-3">
            <div class="col-md-6">
                <div class="card card-medical bg-white h-100">
                    <div class="card-header bg-warning-subtle py-2 fw-bold text-dark">
                        <i class="bi bi-exclamation-triangle-fill text-warning me-1"></i>6.1 รายการปรับลดขนาดยา &amp; การแทรกแซงโดยเภสัชกร ({{ $reducedOrders->count() }} รายการ)
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0 small">
                            <thead class="table-light">
                                <tr><th class="ps-2">วันที่ / Order</th><th>ผู้ป่วย / สูตร</th><th>ลด %</th><th>เหตุผล / Intervention Note</th></tr>
                            </thead>
                            <tbody>
                                @forelse($reducedOrders as $ro)
                                    <tr>
                                        <td class="ps-2 text-nowrap">{{ \Carbon\Carbon::parse($ro->or_date)->format('d/m/Y') }}<br><span class="text-primary">{{ $ro->or_id }}</span></td>
                                        <td><strong>{{ $ro->or_patname }}</strong><br>{{ $ro->or_reg_code }}</td>
                                        <td class="text-danger fw-bold">-{{ number_format($ro->or_adjust_percent, 0) }}%</td>
                                        <td>{{ $ro->or_adjust_reason ?: '-' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center py-3 text-muted">ไม่มีรายการปรับลดขนาดยาในช่วงเวลานี้</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card card-medical bg-white h-100">
                    <div class="card-header bg-danger-subtle py-2 fw-bold text-danger">
                        <i class="bi bi-x-octagon-fill me-1"></i>6.2 รายการยกเลิกคำสั่งใช้ยา (Cost Avoidance — {{ $cancelledOrders->count() }} รายการ)
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0 small">
                            <thead class="table-light">
                                <tr><th class="ps-2">วันที่ / Order</th><th>ผู้ป่วย / สูตร</th><th>ผู้ยกเลิก</th><th>เหตุผลการยกเลิก</th></tr>
                            </thead>
                            <tbody>
                                @forelse($cancelledOrders as $co)
                                    <tr>
                                        <td class="ps-2 text-nowrap">{{ \Carbon\Carbon::parse($co->or_date)->format('d/m/Y') }}<br><span class="text-danger">{{ $co->or_id }}</span></td>
                                        <td><strong>{{ $co->or_patname }}</strong><br>{{ $co->or_reg_code }}</td>
                                        <td>{{ $co->or_cancelled_by ?: '-' }}</td>
                                        <td>{{ $co->or_cancel_reason ?: '-' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center py-3 text-muted">ไม่มีรายการยกเลิกคำสั่งในช่วงเวลานี้</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- TAB 7: รายงานมูลค่าการประหยัดยาจากการผสมรวมศูนย์ (Centralized Vial Sharing & Cost Savings) -->
    <div class="tab-pane fade" id="tab-savings">
        <!-- การ์ดสรุปความประหยัด 4 ช่อง -->
        <div class="row g-3 mb-3">
            <div class="col-md-3 col-6">
                <div class="card card-medical bg-white p-3 border-top border-4 border-secondary h-100">
                    <div class="small text-secondary">หากจ่ายแยกรายคน (Individual)</div>
                    <div class="fs-4 fw-bold text-dark">{{ number_format($vialSavingsSummary['total_ind_vials']) }} ขวด</div>
                    <small class="text-danger">เสียยาทิ้งรวม {{ number_format($vialSavingsSummary['total_ind_waste_mg'], 2) }} mg/U</small>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card card-medical bg-white p-3 border-top border-4 border-primary h-100">
                    <div class="small text-secondary">ผสมรวมศูนย์รายวัน (Vial Sharing)</div>
                    <div class="fs-4 fw-bold text-primary">{{ number_format($vialSavingsSummary['total_shared_vials']) }} ขวด</div>
                    <small class="text-secondary">เหลือทิ้งจริง {{ number_format($vialSavingsSummary['total_shared_waste_mg'], 2) }} mg/U</small>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card card-medical bg-white p-3 border-top border-4 border-info h-100">
                    <div class="small text-secondary">ลดการสูญเสียยาได้จริง</div>
                    <div class="fs-4 fw-bold text-info-emphasis">{{ number_format($vialSavingsSummary['total_vials_saved']) }} ขวด</div>
                    <small class="text-success fw-semibold">ลดทิ้ง {{ number_format($vialSavingsSummary['total_mg_saved'], 2) }} mg/U ({{ $vialSavingsSummary['waste_reduction_pct'] }}%)</small>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card card-medical bg-success-subtle p-3 border-top border-4 border-success h-100">
                    <div class="small text-success-emphasis fw-bold">มูลค่าประหยัดได้จริง (ราคาทุน)</div>
                    <div class="fs-3 fw-bold text-success">{{ number_format($vialSavingsSummary['total_cost_saved'], 2) }} <span class="fs-6">บาท</span></div>
                    <small class="text-success-emphasis">จาก {{ number_format($vialSavingsSummary['total_ind_cost'], 2) }} &rarr; {{ number_format($vialSavingsSummary['total_shared_cost'], 2) }} บ.</small>
                </div>
            </div>
        </div>

        @if($vialSavingsSummary['missing_price_count'] > 0)
            <div class="alert alert-warning py-2 px-3 small d-flex justify-content-between align-items-center mb-3 no-print">
                <div>
                    <i class="bi bi-info-circle-fill me-1"></i>
                    พบยาเคมีบำบัด <strong>{{ $vialSavingsSummary['missing_price_count'] }} รายการ</strong> ที่ยังไม่ได้ระบุราคาทุนต่อขวด (<code>dg_price</code>) จึงยังไม่ถูกนับเป็นตัวเงินบาท (แต่นับจำนวนขวดและ mg ที่ประหยัดให้ครบถ้วนแล้ว)
                </div>
                <a href="{{ route('medcyto.index') }}" class="btn btn-sm btn-warning fw-semibold text-nowrap ms-2">
                    <i class="bi bi-pencil-square me-1"></i>กรอกราคายาใน Medcyto
                </a>
            </div>
        @endif

        <div class="card card-medical bg-white">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h6 class="fw-bold text-success mb-0"><i class="bi bi-piggy-bank-fill me-1"></i>7. รายงานมูลค่าการประหยัดยาจากการผสมรวมศูนย์ (Centralized Same-Day Vial Sharing)</h6>
                    <small class="text-secondary">เปรียบเทียบการเปิดขวดแบบจ่ายแยกแต่ละราย vs แชร์ขวดรวมในวันเดียวกัน (คำนวณขนาดขวดจาก <code>dg_conc &times; dg_vol</code> และราคาทุน <code>dg_price</code>; ไม่รวมยาเม็ดรับประทาน)</small>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-success">{{ $vialSavings->count() }} ชนิดยาฉีด</span>
                    <a target="_blank" href="{{ route('reports.analytics.print', array_merge($exportBaseParams, ['section' => 'savings'])) }}" class="btn btn-sm btn-outline-dark fw-semibold no-print">
                        <i class="bi bi-file-earmark-text-fill me-1"></i>ภาพก่อนพิมพ์ (A4)
                    </a>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>รหัส / ชื่อยา</th>
                            <th class="text-end">ขนาด/ขวด</th>
                            <th class="text-end">ราคาทุน/ขวด</th>
                            <th class="text-center">โดส (วัน)</th>
                            <th class="text-end">ใช้จริงรวม</th>
                            <th class="text-center bg-light">จ่ายแยก<br><small class="fw-normal">(ขวด / เสียทิ้ง)</small></th>
                            <th class="text-center bg-primary-subtle">แชร์ขวดรายวัน<br><small class="fw-normal">(ขวด / เหลือทิ้ง)</small></th>
                            <th class="text-center bg-success-subtle text-success-emphasis">ประหยัดได้<br><small class="fw-normal">(ขวด / ลดทิ้ง)</small></th>
                            <th class="text-end pe-3 bg-success-subtle text-success-emphasis">มูลค่าประหยัด (บาท)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($vialSavings as $s)
                            <tr>
                                <td class="fw-bold text-dark">[{{ $s->medcode }}] {{ $s->dg_name }}</td>
                                <td class="text-end text-nowrap">{{ number_format($s->vial_strength, 0) }} {{ $s->unit }}</td>
                                <td class="text-end text-nowrap">
                                    @if($s->vial_price > 0)
                                        {{ number_format($s->vial_price, 2) }}
                                    @else
                                        <span class="badge bg-warning-subtle text-warning-emphasis border">ยังไม่ระบุ</span>
                                    @endif
                                </td>
                                <td class="text-center">{{ number_format($s->doses_count) }}</td>
                                <td class="text-end fw-semibold text-nowrap">{{ number_format($s->total_dose, 2) }} {{ $s->unit }}</td>
                                <td class="text-center bg-light">
                                    <strong>{{ number_format($s->ind_vials) }} ขวด</strong><br>
                                    <span class="text-danger">ทิ้ง {{ number_format($s->ind_waste_mg, 1) }} {{ $s->unit }}</span>
                                </td>
                                <td class="text-center bg-primary-subtle">
                                    <strong class="text-primary">{{ number_format($s->shared_vials) }} ขวด</strong><br>
                                    <span class="text-secondary">เหลือ {{ number_format($s->shared_waste_mg, 1) }} {{ $s->unit }}</span>
                                </td>
                                <td class="text-center bg-success-subtle">
                                    @if($s->vials_saved > 0)
                                        <span class="badge bg-success fs-6">{{ number_format($s->vials_saved) }} ขวด</span><br>
                                        <span class="text-success fw-semibold">-{{ number_format($s->mg_saved, 1) }} {{ $s->unit }}</span>
                                    @else
                                        <span class="text-muted">0 ขวด</span>
                                    @endif
                                </td>
                                <td class="text-end pe-3 bg-success-subtle fw-bold {{ $s->cost_saved > 0 ? 'text-success fs-6' : 'text-muted' }}">
                                    {{ $s->vial_price > 0 ? number_format($s->cost_saved, 2) : '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center py-4 text-muted">ไม่พบข้อมูลยาเคมีบำบัดชนิดฉีดในช่วงวันที่เลือก</td></tr>
                        @endforelse
                        @if($vialSavings->count() > 0)
                            <tr class="table-success fw-bold">
                                <td colspan="5" class="text-end">รวมทั้งสิ้น</td>
                                <td class="text-center">{{ number_format($vialSavingsSummary['total_ind_vials']) }} ขวด<br><small class="text-danger">ทิ้ง {{ number_format($vialSavingsSummary['total_ind_waste_mg'], 1) }}</small></td>
                                <td class="text-center">{{ number_format($vialSavingsSummary['total_shared_vials']) }} ขวด<br><small>เหลือ {{ number_format($vialSavingsSummary['total_shared_waste_mg'], 1) }}</small></td>
                                <td class="text-center text-success">{{ number_format($vialSavingsSummary['total_vials_saved']) }} ขวด<br><small>-{{ number_format($vialSavingsSummary['total_mg_saved'], 1) }} ({{ $vialSavingsSummary['waste_reduction_pct'] }}%)</small></td>
                                <td class="text-end pe-3 text-success fs-6">{{ number_format($vialSavingsSummary['total_cost_saved'], 2) }} บ.</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ส่วนท้ายเอกสารสำหรับลงนาม (แสดงเฉพาะตอนสั่งพิมพ์ A4) -->
<div class="print-only-footer small">
    <div class="text-center" style="width: 45%;">
        <div class="mb-4">ลงชื่อ.................................................................ผู้จัดทำรายงาน</div>
        <div>({{ auth()->user()->name ?? '.........................................................' }})</div>
        <div class="text-secondary">วันที่ {{ now()->format('d/m/Y') }}</div>
    </div>
    <div class="text-center" style="width: 45%;">
        <div class="mb-4">ลงชื่อ.................................................................ผู้ตรวจสอบ/หัวหน้ากลุ่มงาน</div>
        <div>(.................................................................)</div>
        <div class="text-secondary">วันที่ ........../........../..........</div>
    </div>
</div>

<script>
    const PRINT_PREVIEW_URLS = {
        'all':          @json(route('reports.analytics.print', array_merge($exportBaseParams, ['section' => 'all']))),
        'tab-drugs':    @json(route('reports.analytics.print', array_merge($exportBaseParams, ['section' => 'drugs']))),
        'tab-regimens': @json(route('reports.analytics.print', array_merge($exportBaseParams, ['section' => 'regimens']))),
        'tab-diluents': @json(route('reports.analytics.print', array_merge($exportBaseParams, ['section' => 'diluents']))),
        'tab-tat':      @json(route('reports.analytics.print', array_merge($exportBaseParams, ['section' => 'tat']))),
        'tab-wards':    @json(route('reports.analytics.print', array_merge($exportBaseParams, ['section' => 'wards']))),
        'tab-safety':   @json(route('reports.analytics.print', array_merge($exportBaseParams, ['section' => 'safety']))),
        'tab-savings':  @json(route('reports.analytics.print', array_merge($exportBaseParams, ['section' => 'savings'])))
    };

    function enableShowAllReports() {
        const content = document.getElementById('analyticsTabContent');
        const btnAll = document.getElementById('btnShowAllReports');
        if (!content) return;

        content.classList.add('show-all-reports');
        document.querySelectorAll('#analyticsTabs [data-bs-toggle="tab"]').forEach(btn => {
            btn.classList.remove('active');
            btn.setAttribute('aria-selected', 'false');
        });
        if (btnAll) {
            btnAll.classList.add('active');
        }
        content.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    document.querySelectorAll('#analyticsTabs [data-bs-toggle="tab"]').forEach(btn => {
        btn.addEventListener('click', function () {
            const content = document.getElementById('analyticsTabContent');
            const btnAll = document.getElementById('btnShowAllReports');
            if (content) content.classList.remove('show-all-reports');
            if (btnAll) btnAll.classList.remove('active');
        });
    });

    function openActivePrintPreview() {
        const content = document.getElementById('analyticsTabContent');
        if (content && content.classList.contains('show-all-reports')) {
            window.open(PRINT_PREVIEW_URLS['all'], '_blank');
            return;
        }
        const activePane = document.querySelector('.tab-content > .tab-pane.active');
        const tabId = activePane ? activePane.id : 'tab-drugs';
        const url = PRINT_PREVIEW_URLS[tabId] || PRINT_PREVIEW_URLS['tab-drugs'];
        window.open(url, '_blank');
    }
</script>
@endsection
