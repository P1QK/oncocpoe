<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ใบนำส่งยาเคมีบำบัด - {{ $batch->batch_no }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }
        * {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        body {
            font-family: 'Sarabun', sans-serif;
            background-color: #e2e8f0;
            color: #0f172a;
            font-size: 12.5px;
            line-height: 1.38;
        }
        .a4-sheet {
            width: 210mm;
            min-height: 297mm;
            margin: 14px auto;
            background: #fff;
            padding: 12mm 13mm;
            box-shadow: 0 8px 30px rgba(15, 23, 42, 0.16);
            box-sizing: border-box;
        }
        .doc-header {
            border-bottom: 2.5px solid #4c1d95;
            padding-bottom: 8px;
            margin-bottom: 10px;
        }
        .table-slip th, .table-slip td {
            border: 1px solid #334155 !important;
            padding: 5px 6px;
            vertical-align: top;
            font-size: 11.5px;
        }
        .table-slip th {
            background-color: #f3e8ff !important;
            color: #4c1d95;
            font-weight: 700;
            text-align: center;
        }
        .sig-grid {
            display: flex;
            gap: 12px;
            margin-top: 18px;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .sig-box {
            flex: 1 1 0;
            border: 1px solid #64748b;
            border-radius: 6px;
            padding: 8px 10px;
            font-size: 11.5px;
        }
        @media print {
            html, body {
                width: 100% !important;
                height: auto !important;
                background: #fff !important;
                margin: 0 !important;
                padding: 0 !important;
                overflow: visible !important;
            }
            .no-print { display: none !important; }
            .a4-sheet {
                width: 100% !important;
                min-height: auto !important;
                margin: 0 !important;
                padding: 0 !important;
                box-shadow: none !important;
            }
        }
    </style>
</head>
<body>

<div class="container py-3 no-print" style="max-width: 210mm;">
    <div class="card border-0 shadow-sm p-3 bg-white d-flex flex-row justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h5 class="fw-bold mb-0" style="color: #6d28d9;">
                <i class="bi bi-truck me-2"></i>ใบนำส่งยาเคมีบำบัด (Batch Delivery Slip): {{ $batch->batch_no }}
            </h5>
            <small class="text-secondary">
                จำนวนผู้ป่วยในรอบนี้: <strong>{{ $batch->patients_count }} ราย</strong> | รวม <strong>{{ $batch->bags_count }} ถุง/ขวด</strong>
            </small>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <button type="button" onclick="window.print()" class="btn text-white fw-bold shadow-sm" style="background-color: #7c3aed;">
                <i class="bi bi-printer-fill me-1"></i> พิมพ์ใบนำส่งยา (A4)
            </button>
            <a href="{{ route('pharmacist.dispatch.index', ['date' => $batch->dispatch_date]) }}" class="btn btn-outline-primary">
                <i class="bi bi-plus-circle me-1"></i> จัดส่งรอบถัดไป
            </a>
            <a href="{{ route('pharmacist.index', ['date' => $batch->dispatch_date]) }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> กลับหน้าเภสัชกร
            </a>
        </div>
    </div>
</div>

<div class="a4-sheet">
    <!-- หัวใบนำส่งยา -->
    <div class="doc-header d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-3">
            <img src="{{ asset('images/spr.jpg') }}" alt="SPR" width="46" height="46" class="rounded-circle border border-dark">
            <div>
                <div class="fw-bold fs-5 lh-1 text-dark">ใบนำส่งยาเคมีบำบัดชนิดฉีด (CHEMOTHERAPY DELIVERY SLIP)</div>
                <div class="small text-secondary mt-1">
                    หน่วยผลิตยาปราศจากเชื้อและยาเคมีบำบัด &bull; โรงพยาบาลสวรรค์ประชารักษ์ (COPS&trade; Oncology)
                </div>
            </div>
        </div>
        <div class="text-end">
            <svg id="batchBarcode" data-code="{{ $batch->batch_no }}" style="max-height: 36px;"></svg>
        </div>
    </div>

    <!-- ข้อมูลรอบการจัดส่ง -->
    <div class="border border-secondary rounded-2 p-2 bg-light mb-3">
        <div class="row g-2 small">
            <div class="col-4">
                <strong>เลขที่ใบนำส่ง:</strong> <span class="fw-bold" style="color: #6d28d9;">{{ $batch->batch_no }}</span><br>
                <strong>วันที่ให้ยา:</strong> {{ \Carbon\Carbon::parse($batch->dispatch_date)->format('d/m/Y') }}
            </div>
            <div class="col-4 border-start border-end px-2">
                <strong>เวลาส่งออกจากห้องยา:</strong> {{ \Carbon\Carbon::parse($batch->dispatched_at)->format('d/m/Y H:i น.') }}<br>
                <strong>เภสัชกรผู้จ่ายยา:</strong> {{ $batch->dispatched_by }}
            </div>
            <div class="col-4">
                <strong>จำนวนในรอบนี้:</strong> <strong class="text-primary">{{ $batch->patients_count }} ราย</strong> / <strong class="text-danger">{{ $batch->bags_count }} ถุง/ขวด</strong><br>
                <strong>พนักงานนำส่ง:</strong> {{ $batch->runner_name ?: '....................................' }}
            </div>
            @if($batch->note)
                <div class="col-12 border-top pt-1">
                    <strong>หมายเหตุรอบส่ง:</strong> {{ $batch->note }}
                </div>
            @endif
        </div>
    </div>

    <!-- ตารางรายชื่อผู้ป่วยในใบนำส่งรอบนี้ -->
    <table class="table table-slip mb-3">
        <thead>
            <tr>
                <th style="width: 30px;">ที่</th>
                <th style="width: 95px;">หอผู้ป่วย</th>
                <th style="width: 145px;">HN / ชื่อ-สกุลผู้ป่วย</th>
                <th>รายการยาเคมีบำบัด (ถุง/ขวด)</th>
                <th style="width: 48px;">จำนวน<br>ถุง</th>
                <th style="width: 50px;">ตรวจ<br>ครบ</th>
                <th style="width: 135px;">ลงชื่อพยาบาลผู้รับยา<br>&amp; เวลารับ</th>
            </tr>
        </thead>
        <tbody>
            @foreach($patients as $pIdx => $pat)
                <tr>
                    <td class="text-center fw-bold">{{ $pIdx + 1 }}</td>
                    <td class="fw-bold text-dark">{{ $pat->ward_name }}</td>
                    <td>
                        <div class="fw-bold text-dark">{{ $pat->or_patname }}</div>
                        <div class="small"><strong>HN:</strong> {{ $pat->or_hn }}</div>
                        <div class="small text-secondary">{{ $pat->or_reg_code }} (C#{{ $pat->or_cycle }})</div>
                    </td>
                    <td>
                        @foreach($pat->bags as $bIdx => $bag)
                            @php
                                $first = $bag->items->first();
                                $isMulti = $bag->items->count() > 1;
                                $drugsTxt = $bag->items->map(fn($it) => (optional($it->medication)->dg_name ?? $it->or_medcode) . ' ' . number_format($it->or_meddose, 1) . ' ' . (optional($it->unit)->un_unit ?? 'mg'))->implode(' + ');
                                $addList = [];
                                foreach ($bag->items as $bi) {
                                    if (!empty($bi->or_additives) && is_array($bi->or_additives)) {
                                        foreach ($bi->or_additives as $ad) {
                                            $addList[] = trim(($ad['name'] ?? '') . ' ' . ($ad['dose'] ?? '') . ' ' . ($ad['unit'] ?? ''));
                                        }
                                    }
                                }
                            @endphp
                            <div class="mb-1">
                                <span class="fw-bold">{{ $bIdx + 1 }}/{{ $pat->bags_count }}.</span>
                                @if($isMulti)<strong style="color:#6d28d9;">[รวม {{ $bag->bag_group }}]</strong> @endif
                                <strong>{{ $drugsTxt }}</strong>
                                @if(!empty($addList))
                                    <span class="text-primary">+ {{ implode(', ', $addList) }}</span>
                                @endif
                                <span class="text-secondary">({{ $first->or_soln }} {{ number_format($first->or_solvol, 0) }} mL)</span>
                            </div>
                        @endforeach
                    </td>
                    <td class="text-center fw-bold fs-6">{{ $pat->bags_count }}</td>
                    <td class="text-center">
                        <span style="display:inline-block; width:16px; height:16px; border:1.5px solid #0f172a; border-radius:2px;"></span>
                    </td>
                    <td>
                        <div class="mt-1">ลงชื่อ: ..............................</div>
                        <div class="mt-2">เวลา: .......... : .......... น.</div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <!-- ส่วนลงนามท้ายใบนำส่ง -->
    <div class="sig-grid">
        <div class="sig-box">
            <div class="fw-bold mb-2">1. เภสัชกรผู้จ่ายยา (Pharmacist)</div>
            <div class="mb-2">ลงชื่อ: .............................................</div>
            <div>({{ $batch->dispatched_by }})</div>
            <div class="text-secondary mt-1">เวลาส่งออก: {{ \Carbon\Carbon::parse($batch->dispatched_at)->format('H:i น.') }}</div>
        </div>
        <div class="sig-box">
            <div class="fw-bold mb-2">2. พนักงานนำส่งยา (Runner)</div>
            <div class="mb-2">ลงชื่อ: .............................................</div>
            <div>({{ $batch->runner_name ?: '.............................................' }})</div>
            <div class="text-secondary mt-1">วันที่: {{ \Carbon\Carbon::parse($batch->dispatch_date)->format('d/m/Y') }}</div>
        </div>
        <div class="sig-box">
            <div class="fw-bold mb-2">3. ผู้ตรวจสอบความถูกต้อง</div>
            <div class="mb-2">ลงชื่อ: .............................................</div>
            <div>(.............................................)</div>
            <div class="text-secondary mt-1">รวมทั้งหมด: {{ $batch->patients_count }} ราย / {{ $batch->bags_count }} ถุง</div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const el = document.getElementById('batchBarcode');
        if (el && typeof JsBarcode === 'function') {
            try {
                JsBarcode(el, el.getAttribute('data-code'), {
                    format: 'CODE128',
                    width: 1.3,
                    height: 24,
                    displayValue: true,
                    fontSize: 10,
                    margin: 0
                });
            } catch (e) {}
        }
    });
</script>
</body>
</html>
