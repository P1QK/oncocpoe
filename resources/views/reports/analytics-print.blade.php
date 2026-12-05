<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ภาพก่อนพิมพ์ (A4) — {{ $reportTitle }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Sarabun', -apple-system, BlinkMacSystemFont, sans-serif;
            background: #e2e8f0;
            color: #0f172a;
            margin: 0;
            padding: 0 0 40px 0;
            font-size: 13px;
        }
        /* แถบควบคุมภาพก่อนพิมพ์ (ซ่อนเมื่อพิมพ์จริง) */
        .preview-toolbar {
            position: sticky;
            top: 0;
            z-index: 1000;
            background: #0f172a;
            color: #fff;
            padding: 10px 18px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.25);
        }
        .preview-toolbar .nav-pill-btn {
            font-size: 12px;
            padding: 4px 10px;
            border-radius: 999px;
            text-decoration: none;
            color: #cbd5e1;
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: all 0.15s ease;
            white-space: nowrap;
        }
        .preview-toolbar .nav-pill-btn:hover {
            background: rgba(255, 255, 255, 0.15);
            color: #fff;
        }
        .preview-toolbar .nav-pill-btn.active {
            background: #0284c7;
            border-color: #38bdf8;
            color: #fff;
            font-weight: 700;
        }

        /* แผ่นกระดาษจำลองขนาด A4 จริง */
        .a4-sheet {
            width: 210mm;
            min-height: 297mm;
            margin: 22px auto;
            padding: 12mm 14mm;
            background: #fff;
            box-shadow: 0 10px 32px rgba(15, 23, 42, 0.22);
            border-radius: 3px;
            display: flex;
            flex-direction: column;
        }
        .a4-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #1e3a8a;
            padding-bottom: 8px;
            margin-bottom: 14px;
        }
        .a4-section-title {
            font-size: 14px;
            font-weight: 700;
            color: #1e3a8a;
            background: #eff6ff;
            border-left: 4px solid #1d4ed8;
            padding: 6px 10px;
            margin-bottom: 10px;
        }
        .a4-sub-title {
            font-size: 12.5px;
            font-weight: 700;
            color: #0f172a;
            margin: 12px 0 6px 0;
            padding-bottom: 3px;
            border-bottom: 1px solid #cbd5e1;
        }
        .a4-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11.5px;
            margin-bottom: 12px;
        }
        .a4-table th,
        .a4-table td {
            border: 1px solid #94a3b8;
            padding: 5px 7px;
            vertical-align: middle;
        }
        .a4-table thead th {
            background: #f1f5f9;
            color: #0f172a;
            font-weight: 700;
            text-align: center;
        }
        .a4-table tbody tr:nth-child(even) {
            background: #f8fafc;
        }
        .a4-kpi-strip {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 6px;
            margin-bottom: 14px;
        }
        .a4-kpi-box {
            border: 1px solid #cbd5e1;
            border-top: 3px solid #1d4ed8;
            border-radius: 4px;
            padding: 6px 7px;
            text-align: center;
            background: #f8fafc;
        }
        .a4-kpi-box .lbl { font-size: 10px; color: #475569; }
        .a4-kpi-box .val { font-size: 15px; font-weight: 700; color: #0f172a; line-height: 1.25; }
        .a4-kpi-box .sub { font-size: 9.5px; color: #64748b; }

        .a4-footer {
            margin-top: auto;
            padding-top: 18px;
            display: flex;
            justify-content: space-between;
            font-size: 11.5px;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .a4-page-break {
            page-break-before: always;
            break-before: page;
            margin-top: 20px;
            padding-top: 14px;
            border-top: 2px dashed #cbd5e1;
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
            body {
                background: #fff !important;
                padding: 0 !important;
            }
            .no-print {
                display: none !important;
            }
            .a4-sheet {
                width: 100% !important;
                min-height: auto !important;
                margin: 0 !important;
                padding: 0 !important;
                box-shadow: none !important;
                border-radius: 0 !important;
            }
            .a4-page-break {
                border-top: none !important;
                margin-top: 0 !important;
                padding-top: 0 !important;
            }
            thead { display: table-header-group; }
            tr { page-break-inside: avoid; break-inside: avoid; }
        }
    </style>
</head>
<body>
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
    $queryParams = array_filter([
        'start_date' => $startDate,
        'end_date'   => $endDate,
        'ward'       => $selectedWard,
        'fund'       => $selectedFund,
    ]);
    $selectedWardObj = $selectedWard ? $wards->firstWhere('wd_code', $selectedWard) : null;
    $selectedWardLabel = $selectedWardObj
        ? '[' . $selectedWardObj->wd_code . '] ' . $selectedWardObj->wd_name
        : 'ทุกหอผู้ป่วย (OPD + IPD)';
    $selectedFundObj = $selectedFund ? $funds->firstWhere('fund_code', $selectedFund) : null;
    $selectedFundLabel = $selectedFundObj ? $selectedFundObj->fund_name : 'ทุกกองทุน (ทั้ง 4 กลุ่ม)';

    $shortTabs = [
        'drugs'    => '1. ยาแต่ละชนิด',
        'regimens' => '2. อันดับสูตรยา',
        'diluents' => '3. สารน้ำ/ยาเสริม',
        'tat'      => '4. TAT KPI',
        'wards'    => '5. หอผู้ป่วย',
        'safety'   => '6. ความปลอดภัย',
        'savings'  => '7. ประหยัดยา',
        'all'      => 'รวมครบ 7 หมวด',
    ];
@endphp

<!-- แถบควบคุมภาพก่อนพิมพ์ (Toolbar) -->
<div class="preview-toolbar no-print">
    <div class="container-fluid d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="fw-bold text-info small me-1">
                <i class="bi bi-file-earmark-text-fill me-1"></i>ภาพก่อนพิมพ์ (A4):
            </span>
            @foreach($shortTabs as $secKey => $secLabel)
                <a href="{{ route('reports.analytics.print', array_merge($queryParams, ['section' => $secKey])) }}"
                   class="nav-pill-btn {{ $section === $secKey ? 'active' : '' }}">
                    {{ $secLabel }}
                </a>
            @endforeach
        </div>
        <div class="d-flex align-items-center gap-2">
            <button type="button" onclick="window.print()" class="btn btn-sm btn-success fw-bold px-3">
                <i class="bi bi-printer-fill me-1"></i>สั่งพิมพ์ลงกระดาษ A4
            </button>
            <a href="{{ route('reports.analytics.index', $queryParams) }}" class="btn btn-sm btn-outline-light">
                <i class="bi bi-arrow-left me-1"></i>กลับหน้ารายงาน
            </a>
            <button type="button" onclick="window.close()" class="btn btn-sm btn-outline-secondary text-white">
                <i class="bi bi-x-lg"></i> ปิด
            </button>
        </div>
    </div>
</div>

<!-- แผ่นกระดาษ A4 -->
<div class="a4-sheet">
    <!-- หัวกระดาษมาตรฐานโรงพยาบาล -->
    <div class="a4-header">
        <div class="d-flex align-items-center gap-2">
            <img src="{{ asset('images/spr.jpg') }}" alt="SPR" width="46" height="46" class="rounded-circle border border-dark">
            <div>
                <div class="fw-bold" style="font-size: 14.5px; color: #0f172a;">{{ $reportTitle }}</div>
                <div style="font-size: 11px; color: #475569;">หน่วยผลิตยาปราศจากเชื้อและยาเคมีบำบัด &bull; กลุ่มงานเภสัชกรรม โรงพยาบาลสวรรค์ประชารักษ์ (COPS™)</div>
                <div style="font-size: 11px; color: #1e293b;">ขอบเขตหอผู้ป่วย: <strong>{{ $selectedWardLabel }}</strong> &bull; กองทุน: <strong>{{ $selectedFundLabel }}</strong></div>
            </div>
        </div>
        <div class="text-end" style="font-size: 11px;">
            <div class="fw-bold text-dark">ช่วงวันที่: {{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }} &ndash; {{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}</div>
            <div class="text-secondary">พิมพ์เมื่อ: {{ now()->format('d/m/Y H:i น.') }}</div>
            <div class="text-secondary">ผู้จัดทำ: {{ auth()->user()->name ?? '-' }}</div>
        </div>
    </div>

    <!-- แถบ KPI สรุปภาพรวม (แสดงในหน้า 'all' และ 'tat') -->
    @if(in_array($section, ['all', 'tat']))
        <div class="a4-kpi-strip">
            <div class="a4-kpi-box">
                <div class="lbl">คำสั่งยาจริง</div>
                <div class="val">{{ number_format($kpi['active_orders']) }}</div>
                <div class="sub">{{ number_format($kpi['unique_patients']) }} ราย (HN)</div>
            </div>
            <div class="a4-kpi-box" style="border-top-color:#0284c7;">
                <div class="lbl">ถุงยาเคมีรวม</div>
                <div class="val">{{ number_format($kpi['total_bags']) }}</div>
                <div class="sub">ถุงรวม {{ number_format($kpi['admix_bags']) }}</div>
            </div>
            <div class="a4-kpi-box" style="border-top-color:#16a34a;">
                <div class="lbl">เฉลี่ย End-to-End</div>
                <div class="val" style="font-size:12.5px;">{{ $fmtMin($kpi['avg_total_tat']) }}</div>
                <div class="sub">สั่ง &rarr; ให้ยา</div>
            </div>
            <div class="a4-kpi-box" style="border-top-color:#7c3aed;">
                <div class="lbl">รอบใบนำส่งยา</div>
                <div class="val">{{ number_format($kpi['dispatch_rounds']) }}</div>
                <div class="sub">Batch Slips</div>
            </div>
            <div class="a4-kpi-box" style="border-top-color:#d97706;">
                <div class="lbl">ปรับลดขนาดยา</div>
                <div class="val">{{ number_format($kpi['reduced_count']) }}</div>
                <div class="sub">{{ $kpi['reduced_pct'] }}% | แก้ {{ $kpi['intervention_count'] }}</div>
            </div>
            <div class="a4-kpi-box" style="border-top-color:#16a34a;">
                <div class="lbl">ประหยัดแชร์ขวด</div>
                <div class="val" style="color:#15803d;">{{ number_format($kpi['total_cost_saved'], 0) }} ฿</div>
                <div class="sub">{{ number_format($kpi['total_vials_saved']) }} ขวด | ยกเลิก {{ number_format($kpi['cancelled_orders']) }}</div>
            </div>
        </div>
    @endif

    <!-- SECTION 1: ปริมาณการใช้ยาแต่ละชนิด -->
    @if(in_array($section, ['drugs', 'all']))
        <div class="a4-section-title">1. รายงานปริมาณการใช้ยาเคมีบำบัดแต่ละชนิด (เรียงจากมากไปน้อย — {{ $drugUtilization->count() }} ชนิดยา)</div>
        <table class="a4-table">
            <thead>
                <tr>
                    <th style="width: 42px;">อันดับ</th>
                    <th class="text-start">รหัส / ชื่อยาเคมีบำบัด</th>
                    <th style="width: 68px;">คำสั่ง (ครั้ง)</th>
                    <th style="width: 68px;">โดส (วัน)</th>
                    <th style="width: 110px;">ปริมาณยารวม</th>
                    <th style="width: 90px;">Working mL</th>
                    <th style="width: 78px;">ประมาณการขวด</th>
                    <th style="width: 92px;">มูลค่า (บาท)</th>
                </tr>
            </thead>
            <tbody>
                @php $sumCost = 0; $sumVials = 0; @endphp
                @forelse($drugUtilization as $i => $d)
                    @php $sumCost += $d->est_cost; $sumVials += $d->est_vials; @endphp
                    <tr>
                        <td class="text-center fw-bold">{{ $i + 1 }}</td>
                        <td class="fw-bold">[{{ $d->medcode }}] {{ $d->dg_name }}</td>
                        <td class="text-center">{{ number_format($d->orders_count) }}</td>
                        <td class="text-center fw-bold">{{ number_format($d->doses_count) }}</td>
                        <td class="text-end fw-bold text-danger">{{ number_format($d->total_dose, 2) }} {{ $d->unit }}</td>
                        <td class="text-end">{{ number_format($d->total_working_ml, 2) }} mL</td>
                        <td class="text-center fw-bold">{{ $d->est_vials > 0 ? number_format($d->est_vials) . ' ขวด' : '-' }}</td>
                        <td class="text-end">{{ $d->est_cost > 0 ? number_format($d->est_cost, 2) : '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center py-3 text-muted">ไม่พบข้อมูลการใช้ยาในช่วงวันที่เลือก</td></tr>
                @endforelse
                @if($drugUtilization->count() > 0)
                    <tr style="background:#eff6ff; font-weight:700;">
                        <td colspan="6" class="text-end">รวมประมาณการขวดยาและมูลค่าทั้งสิ้น</td>
                        <td class="text-center">{{ $sumVials > 0 ? number_format($sumVials) . ' ขวด' : '-' }}</td>
                        <td class="text-end">{{ $sumCost > 0 ? number_format($sumCost, 2) : '-' }}</td>
                    </tr>
                @endif
            </tbody>
        </table>
    @endif

    <!-- SECTION 2: อันดับสูตรยา (Regimen) -->
    @if(in_array($section, ['regimens', 'all']))
        <div class="{{ $section === 'all' ? 'a4-page-break' : '' }}">
            <div class="a4-section-title">2. รายงานสูตรยาเคมีบำบัดที่ถูกสั่งทั้งหมด เรียงลำดับจากมากไปน้อย ({{ $regimenRanking->count() }} สูตรยา)</div>
            <table class="a4-table">
                <thead>
                    <tr>
                        <th style="width: 48px;">อันดับ</th>
                        <th class="text-start">ชื่อสูตรยาเคมีบำบัด (Regimen Code)</th>
                        <th style="width: 70px;">ประเภท</th>
                        <th style="width: 85px;">จำนวนคำสั่ง</th>
                        <th style="width: 95px;">ผู้ป่วยไม่ซ้ำ (HN)</th>
                        <th style="width: 85px;">สัดส่วน (%)</th>
                        <th style="width: 80px;">Cycle เฉลี่ย</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($regimenRanking as $i => $r)
                        <tr>
                            <td class="text-center fw-bold">{{ $i + 1 }}</td>
                            <td class="fw-bold">{{ $r->reg_code }}</td>
                            <td class="text-center">{{ $r->setting }}</td>
                            <td class="text-center fw-bold">{{ number_format($r->orders_count) }}</td>
                            <td class="text-center">{{ number_format($r->unique_patients) }} ราย</td>
                            <td class="text-end fw-bold">{{ $r->share_pct }}%</td>
                            <td class="text-center">{{ $r->avg_cycle }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center py-3 text-muted">ไม่พบข้อมูลในช่วงวันที่เลือก</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif

    <!-- SECTION 3: สารน้ำ / สารผสม / ยาสนับสนุน -->
    @if(in_array($section, ['diluents', 'all']))
        <div class="{{ $section === 'all' ? 'a4-page-break' : '' }}">
            <div class="a4-section-title">3. รายงานปริมาณการใช้สารน้ำ สารผสมเพิ่มเติมในขวดยา และยาสนับสนุนร่วมรักษา</div>

            <div class="a4-sub-title">3.1 ปริมาณการใช้สารน้ำเจือจาง (Diluent Bags)</div>
            <table class="a4-table">
                <thead>
                    <tr>
                        <th class="text-start">ชนิดสารน้ำ (Diluent)</th>
                        <th style="width: 110px;">ขนาดบรรจุ / ถุง</th>
                        <th style="width: 100px;">จำนวนถุงที่ใช้</th>
                        <th style="width: 120px;">ปริมาตรรวม (ลิตร)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($diluentUsage as $dl)
                        <tr>
                            <td class="fw-bold">{{ $dl->sol_label }}</td>
                            <td class="text-end">{{ number_format($dl->sol_vol) }} mL</td>
                            <td class="text-center fw-bold">{{ number_format($dl->bags_count) }} ถุง</td>
                            <td class="text-end fw-bold">{{ number_format($dl->total_ml / 1000, 2) }} L</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center py-2 text-muted">ไม่มีข้อมูลการใช้สารน้ำ</td></tr>
                    @endforelse
                </tbody>
            </table>

            <div class="a4-sub-title">3.2 สารผสมเพิ่มเติมในขวดยา (In-Bag Additives)</div>
            <table class="a4-table">
                <thead>
                    <tr>
                        <th class="text-start">ชื่อสารผสมเพิ่มเติม</th>
                        <th style="width: 120px;">จำนวนครั้งที่ใช้</th>
                        <th style="width: 120px;">ปริมาตรรวม (mL)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($additiveUsage as $ad)
                        <tr>
                            <td class="fw-bold">{{ $ad->name }}</td>
                            <td class="text-center fw-bold">{{ number_format($ad->times_used) }} ครั้ง</td>
                            <td class="text-end">{{ number_format($ad->total_vol, 1) }} mL</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center py-2 text-muted">ไม่มีการใช้สารผสมเพิ่มเติมในช่วงวันที่เลือก</td></tr>
                    @endforelse
                </tbody>
            </table>

            <div class="a4-sub-title">3.3 ยาสนับสนุนและสารน้ำร่วมรักษา (Pre-med / Hydration / Post-med / Home-med)</div>
            <table class="a4-table">
                <thead>
                    <tr>
                        <th style="width: 145px;">หมวดหมู่</th>
                        <th class="text-start">ชื่อยา / สารน้ำสนับสนุน</th>
                        <th class="text-start">ขนาดมาตรฐาน</th>
                        <th style="width: 90px;">จำนวนครั้ง</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($supportiveUsage as $su)
                        <tr>
                            <td>{{ $catLabels[$su->category] ?? $su->category }}</td>
                            <td class="fw-bold">{{ $su->sm_name }}</td>
                            <td>{{ $su->sample_dose }}</td>
                            <td class="text-center fw-bold">{{ number_format($su->times_used) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center py-2 text-muted">ไม่พบข้อมูล</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif

    <!-- SECTION 4: ประสิทธิภาพเวลา (TAT KPI) -->
    @if(in_array($section, ['tat', 'all']))
        <div class="{{ $section === 'all' ? 'a4-page-break' : '' }}">
            <div class="a4-section-title">4. รายงานตัวชี้วัดระยะเวลารอคอยและประสิทธิภาพกระบวนการ (Turnaround Time — TAT KPI)</div>
            <table class="a4-table text-center">
                <thead>
                    <tr>
                        <th class="text-start">กลุ่มบริการ</th>
                        <th>แพทย์สั่ง &rarr; รับคำสั่ง</th>
                        <th>รับคำสั่ง &rarr; เตรียมเสร็จ</th>
                        <th>เตรียมเสร็จ &rarr; ส่งให้หอฯ</th>
                        <th>ส่งให้หอฯ &rarr; เริ่มให้ยา</th>
                        <th style="background:#fef3c7;">รวมทั้งหมด (End-to-End TAT)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach(['ALL' => 'ภาพรวมทั้งหมด (All)', 'OPD' => 'ผู้ป่วยนอก (OPD Chemo)', 'IPD' => 'ผู้ป่วยใน (IPD Wards)'] as $gKey => $gLabel)
                        <tr>
                            <td class="text-start fw-bold">{{ $gLabel }}</td>
                            @foreach(['o2c', 'c2p', 'p2d', 'd2a', 'tot'] as $mKey)
                                @php $stat = $tatSummary[$gKey][$mKey] ?? null; @endphp
                                <td style="{{ $mKey === 'tot' ? 'background:#fef3c7;' : '' }}">
                                    @if($stat)
                                        <div class="fw-bold {{ $mKey === 'tot' ? 'text-danger' : '' }}">{{ $fmtMin($stat->avg) }}</div>
                                        <div style="font-size: 9.5px; color:#475569;">Min {{ $stat->min }} / Max {{ $stat->max }} น. (n={{ $stat->count }})</div>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="small text-secondary mt-2">
                <strong>หมายเหตุ:</strong> คำนวณเฉพาะคำสั่งที่มีบันทึกเวลาจริงในแต่ละขั้นตอน (Timestamp ครบถ้วน) โดยแสดงค่าเฉลี่ย (Mean) และช่วงต่ำสุด–สูงสุด (Min–Max) หน่วยเป็นนาที/ชั่วโมง
            </div>
        </div>
    @endif

    <!-- SECTION 5: ภาระงานรายหอผู้ป่วย -->
    @if(in_array($section, ['wards', 'all']))
        <div class="{{ $section === 'all' ? 'a4-page-break' : '' }}">
            <div class="a4-section-title">5. รายงานภาระงานเคมีบำบัดแยกตามหอผู้ป่วย ({{ $wardWorkload->count() }} หอผู้ป่วย | {{ $dispatchBatches->count() }} รอบใบนำส่ง)</div>
            <table class="a4-table">
                <thead>
                    <tr>
                        <th class="text-start">หอผู้ป่วย (Ward)</th>
                        <th style="width: 90px;">คำสั่ง (Orders)</th>
                        <th style="width: 95px;">ผู้ป่วยไม่ซ้ำ (HN)</th>
                        <th style="width: 95px;">ถุงยาที่เตรียม</th>
                        <th style="width: 95px;">ถุงผสมรวมยา</th>
                        <th style="width: 105px;">อัตราให้ยาครบ (%)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($wardWorkload as $w)
                        <tr>
                            <td class="fw-bold">[{{ $w->ward_code }}] {{ $w->ward_name }}</td>
                            <td class="text-center fw-bold">{{ number_format($w->orders_count) }}</td>
                            <td class="text-center">{{ number_format($w->unique_patients) }} ราย</td>
                            <td class="text-center fw-bold">{{ number_format($w->bags_count) }} ถุง</td>
                            <td class="text-center">{{ $w->admix_bags > 0 ? number_format($w->admix_bags) . ' ถุง' : '-' }}</td>
                            <td class="text-center fw-bold">{{ $w->admin_rate }}%</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center py-3 text-muted">ไม่พบข้อมูลในช่วงวันที่เลือก</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif

    <!-- SECTION 6: ความปลอดภัย & การแทรกแซง -->
    @if(in_array($section, ['safety', 'all']))
        <div class="{{ $section === 'all' ? 'a4-page-break' : '' }}">
            <div class="a4-section-title">6. รายงานความปลอดภัยด้านยา การแทรกแซงโดยเภสัชกร และรายการยกเลิกคำสั่ง</div>

            <div class="a4-sub-title">6.1 รายการปรับลดขนาดยาและการแทรกแซงโดยเภสัชกร ({{ $reducedOrders->count() }} รายการ)</div>
            <table class="a4-table">
                <thead>
                    <tr>
                        <th style="width: 100px;">วันที่ / Order</th>
                        <th class="text-start" style="width: 175px;">ผู้ป่วย / สูตรยา</th>
                        <th style="width: 65px;">ลดขนาด</th>
                        <th class="text-start">เหตุผล / Intervention Note</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($reducedOrders as $ro)
                        <tr>
                            <td class="text-center">{{ \Carbon\Carbon::parse($ro->or_date)->format('d/m/Y') }}<br><strong>{{ $ro->or_id }}</strong></td>
                            <td><strong>{{ $ro->or_patname }}</strong><br>{{ $ro->or_reg_code }}</td>
                            <td class="text-center fw-bold text-danger">-{{ number_format($ro->or_adjust_percent, 0) }}%</td>
                            <td>{{ $ro->or_adjust_reason ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center py-2 text-muted">ไม่มีรายการปรับลดขนาดยาในช่วงเวลานี้</td></tr>
                    @endforelse
                </tbody>
            </table>

            <div class="a4-sub-title">6.2 รายการยกเลิกคำสั่งใช้ยา — Cost Avoidance ({{ $cancelledOrders->count() }} รายการ)</div>
            <table class="a4-table">
                <thead>
                    <tr>
                        <th style="width: 100px;">วันที่ / Order</th>
                        <th class="text-start" style="width: 175px;">ผู้ป่วย / สูตรยา</th>
                        <th style="width: 110px;">ผู้ยกเลิก</th>
                        <th class="text-start">เหตุผลการยกเลิก</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($cancelledOrders as $co)
                        <tr>
                            <td class="text-center">{{ \Carbon\Carbon::parse($co->or_date)->format('d/m/Y') }}<br><strong>{{ $co->or_id }}</strong></td>
                            <td><strong>{{ $co->or_patname }}</strong><br>{{ $co->or_reg_code }}</td>
                            <td class="text-center">{{ $co->or_cancelled_by ?: '-' }}</td>
                            <td>{{ $co->or_cancel_reason ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center py-2 text-muted">ไม่มีรายการยกเลิกคำสั่งในช่วงเวลานี้</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif

    <!-- SECTION 7: มูลค่าการประหยัดยาจากการผสมรวมศูนย์ (Centralized Vial Sharing) -->
    @if(in_array($section, ['savings', 'all']))
        <div class="{{ $section === 'all' ? 'a4-page-break' : '' }}">
            <div class="a4-section-title" style="color:#15803d; background:#f0fdf4; border-left-color:#16a34a;">
                7. รายงานมูลค่าการประหยัดยาจากการผสมรวมศูนย์ (Centralized Same-Day Vial Sharing — {{ $vialSavings->count() }} ชนิดยาฉีด)
            </div>

            <div style="display:grid; grid-template-columns: repeat(4, 1fr); gap: 6px; margin-bottom: 10px;">
                <div class="a4-kpi-box" style="border-top-color:#475569;">
                    <div class="lbl">หากจ่ายแยกรายคน</div>
                    <div class="val">{{ number_format($vialSavingsSummary['total_ind_vials']) }} ขวด</div>
                    <div class="sub">เสียทิ้ง {{ number_format($vialSavingsSummary['total_ind_waste_mg'], 1) }} mg/U</div>
                </div>
                <div class="a4-kpi-box" style="border-top-color:#1d4ed8;">
                    <div class="lbl">แชร์ขวดรายวันจริง</div>
                    <div class="val">{{ number_format($vialSavingsSummary['total_shared_vials']) }} ขวด</div>
                    <div class="sub">เหลือทิ้ง {{ number_format($vialSavingsSummary['total_shared_waste_mg'], 1) }} mg/U</div>
                </div>
                <div class="a4-kpi-box" style="border-top-color:#0284c7;">
                    <div class="lbl">ลดการสูญเสียยา</div>
                    <div class="val">{{ number_format($vialSavingsSummary['total_vials_saved']) }} ขวด</div>
                    <div class="sub">-{{ number_format($vialSavingsSummary['total_mg_saved'], 1) }} ({{ $vialSavingsSummary['waste_reduction_pct'] }}%)</div>
                </div>
                <div class="a4-kpi-box" style="border-top-color:#16a34a; background:#f0fdf4;">
                    <div class="lbl" style="color:#166534; font-weight:700;">มูลค่าประหยัดได้จริง</div>
                    <div class="val" style="color:#15803d;">{{ number_format($vialSavingsSummary['total_cost_saved'], 2) }} ฿</div>
                    <div class="sub">ราคาทุน (dg_price)</div>
                </div>
            </div>

            <table class="a4-table">
                <thead>
                    <tr>
                        <th class="text-start">รหัส / ชื่อยาเคมีบำบัด</th>
                        <th style="width: 68px;">ขนาด/ขวด</th>
                        <th style="width: 68px;">ราคาทุน</th>
                        <th style="width: 48px;">โดส</th>
                        <th style="width: 82px;">ใช้จริงรวม</th>
                        <th style="width: 88px;">จ่ายแยก<br>(ขวด/ทิ้ง)</th>
                        <th style="width: 88px;">แชร์รายวัน<br>(ขวด/เหลือ)</th>
                        <th style="width: 86px; background:#dcfce7;">ประหยัดได้<br>(ขวด/ลดทิ้ง)</th>
                        <th style="width: 82px; background:#dcfce7;">มูลค่าประหยัด (บาท)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($vialSavings as $s)
                        <tr>
                            <td class="fw-bold">[{{ $s->medcode }}] {{ $s->dg_name }}</td>
                            <td class="text-end">{{ number_format($s->vial_strength, 0) }} {{ $s->unit }}</td>
                            <td class="text-end">{{ $s->vial_price > 0 ? number_format($s->vial_price, 2) : '-' }}</td>
                            <td class="text-center">{{ number_format($s->doses_count) }}</td>
                            <td class="text-end">{{ number_format($s->total_dose, 1) }} {{ $s->unit }}</td>
                            <td class="text-center">
                                <strong>{{ number_format($s->ind_vials) }} ขวด</strong><br>
                                <span class="text-danger" style="font-size:10px;">ทิ้ง {{ number_format($s->ind_waste_mg, 1) }}</span>
                            </td>
                            <td class="text-center">
                                <strong>{{ number_format($s->shared_vials) }} ขวด</strong><br>
                                <span class="text-secondary" style="font-size:10px;">เหลือ {{ number_format($s->shared_waste_mg, 1) }}</span>
                            </td>
                            <td class="text-center" style="background:#f0fdf4;">
                                <strong style="color:#15803d;">{{ number_format($s->vials_saved) }} ขวด</strong><br>
                                <span style="font-size:10px; color:#15803d;">-{{ number_format($s->mg_saved, 1) }}</span>
                            </td>
                            <td class="text-end fw-bold" style="background:#f0fdf4; color:#15803d;">
                                {{ $s->vial_price > 0 ? number_format($s->cost_saved, 2) : '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center py-3 text-muted">ไม่พบข้อมูลยาเคมีบำบัดชนิดฉีดในช่วงวันที่เลือก</td></tr>
                    @endforelse
                    @if($vialSavings->count() > 0)
                        <tr style="background:#dcfce7; font-weight:700;">
                            <td colspan="5" class="text-end">รวมความประหยัดทั้งสิ้น</td>
                            <td class="text-center">{{ number_format($vialSavingsSummary['total_ind_vials']) }} ขวด<br><span style="font-size:10px;" class="text-danger">ทิ้ง {{ number_format($vialSavingsSummary['total_ind_waste_mg'], 1) }}</span></td>
                            <td class="text-center">{{ number_format($vialSavingsSummary['total_shared_vials']) }} ขวด<br><span style="font-size:10px;">เหลือ {{ number_format($vialSavingsSummary['total_shared_waste_mg'], 1) }}</span></td>
                            <td class="text-center" style="color:#15803d;">{{ number_format($vialSavingsSummary['total_vials_saved']) }} ขวด<br><span style="font-size:10px;">-{{ number_format($vialSavingsSummary['total_mg_saved'], 1) }} ({{ $vialSavingsSummary['waste_reduction_pct'] }}%)</span></td>
                            <td class="text-end" style="color:#15803d;">{{ number_format($vialSavingsSummary['total_cost_saved'], 2) }}</td>
                        </tr>
                    @endif
                </tbody>
            </table>
            <div style="font-size: 10px; color: #475569; margin-top: 4px;">
                <strong>หลักการคำนวณ:</strong> คำนวณแยกตามวันที่บริหารยาจริงของแต่ละชนิดยา (Same-Day Vial Sharing) โดยขนาดยาต่อขวด = <code>dg_conc × dg_vol</code> และมูลค่าประหยัด = <code>จำนวนขวดที่ประหยัดได้ × ราคาทุนต่อขวด (dg_price)</code> (ไม่รวมยาเม็ดรับประทาน)
            </div>
        </div>
    @endif

    <!-- ช่องลงนามท้ายเอกสาร A4 -->
    <div class="a4-footer">
        <div class="text-center" style="width: 45%;">
            <div style="margin-bottom: 26px;">ลงชื่อ.................................................................ผู้จัดทำรายงาน</div>
            <div>({{ auth()->user()->name ?? '.........................................................' }})</div>
            <div class="text-secondary">วันที่ {{ now()->format('d/m/Y') }}</div>
        </div>
        <div class="text-center" style="width: 45%;">
            <div style="margin-bottom: 26px;">ลงชื่อ.................................................................ผู้ตรวจสอบ / หัวหน้าหน่วยผลิตยาปราศจากเชื้อ</div>
            <div>(.................................................................)</div>
            <div class="text-secondary">วันที่ ........../........../..........</div>
        </div>
    </div>
</div>
</body>
</html>
