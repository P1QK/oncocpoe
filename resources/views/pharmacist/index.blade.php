@extends('layouts.app')

@section('title', 'ระบบเภสัชกร - รับคำสั่งและเตรียมยาเคมีบำบัด')

@section('css_before')
<style>
    /* พื้นหลังสีเขียวอ่อนสำหรับคำสั่งใช้ยาที่เภสัชกรรับคำสั่งแล้ว */
    .table tbody tr.row-confirmed {
        --bs-table-bg: #dcfce7;
        --bs-table-hover-bg: #bbf7d0;
    }
    /* พื้นหลังสีเหลืองอ่อนสำหรับคำสั่งใช้ยาที่รอเภสัชกรรับคำสั่ง */
    .table tbody tr.row-pending {
        --bs-table-bg: #fef9c3;
        --bs-table-hover-bg: #fef08a;
    }
</style>
@endsection

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h4 class="fw-bold text-success mb-1">
            <i class="bi bi-capsule-pill me-2"></i>ระบบเภสัชกร: รับคำสั่งใช้ยาและเตรียมยาเคมีบำบัด (Pharmacist Station)
        </h4>
        <small class="text-secondary">
            แสดงเฉพาะคำสั่งใช้ยาประจำวันที่เลือก (<strong class="text-dark">{{ \Carbon\Carbon::parse($selectedDate)->format('d/m/Y') }}</strong>)
            &mdash; ตรวจสอบคำสั่งใหม่แบบ Real-time อัตโนมัติ ยืนยันรับคำสั่ง แตกคำสั่งรายวัน และพิมพ์ใบจัดยา (A5 แนวนอน) / ฉลากยา
        </small>
    </div>
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <span class="badge bg-success-subtle text-success border border-success fs-6 px-3 py-2">
            <i class="bi bi-calendar-event me-1"></i>
            วันที่แสดงผล: {{ \Carbon\Carbon::parse($selectedDate)->format('d/m/Y') }}
            @if($selectedDate === today()->format('Y-m-d'))
                (วันนี้)
            @endif
        </span>
        <a href="{{ route('pharmacist.dispatch.index', ['date' => $selectedDate]) }}" class="btn text-white fw-semibold shadow-sm" style="background-color: #7c3aed;">
            <i class="bi bi-truck me-1"></i> ส่งยา &amp; พิมพ์ใบนำส่งยา
        </a>
        <a href="{{ route('pharmacist.stickers', ['date' => $selectedDate]) }}" class="btn btn-primary fw-semibold shadow-sm">
            <i class="bi bi-tags-fill me-1"></i> พิมพ์สติกเกอร์ตามวันที่ให้ยา (รวมทุกผู้ป่วย)
        </a>
        <span class="badge bg-success-subtle text-success border border-success px-3 py-2 d-flex align-items-center gap-2">
            <span class="spinner-grow spinner-grow-sm text-success" role="status"></span>
            <span>Auto-Refresh Real-time (<span id="lastCheckTime">{{ now()->format('H:i:s') }}</span>)</span>
        </span>
        <a href="{{ route('pharmacist.index', ['date' => $selectedDate]) }}" class="btn btn-outline-success btn-sm">
            <i class="bi bi-arrow-clockwise me-1"></i> รีเฟรชทันที
        </a>
    </div>
</div>

<!-- สรุปสถิติ Real-time -->
<div class="row g-3 mb-4">
    <div class="col-md-3 col-6">
        <div class="card card-medical bg-white p-3 border-start border-4 border-danger">
            <div class="small text-secondary fw-semibold">รอรับคำสั่ง (วันที่เลือก)</div>
            <div class="fs-3 fw-bold text-danger" id="statPending">{{ $stats['pending'] }}</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card card-medical bg-white p-3 border-start border-4 border-success">
            <div class="small text-secondary fw-semibold">รับคำสั่งแล้ว (วันที่เลือก)</div>
            <div class="fs-3 fw-bold text-success" id="statConfirmed">{{ $stats['confirmed'] }}</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card card-medical bg-white p-3 border-start border-4 border-primary">
            <div class="small text-secondary fw-semibold">คำสั่งทั้งหมด (วันที่เลือก)</div>
            <div class="fs-3 fw-bold text-primary" id="statTotal">{{ $stats['total'] }}</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card card-medical bg-white p-3 border-start border-4 border-info">
            <div class="small text-secondary fw-semibold">รายการยารายวัน ({{ \Carbon\Carbon::parse($selectedDate)->format('d/m/Y') }})</div>
            <div class="fs-3 fw-bold text-info" id="statTodayDoses">{{ $stats['today_doses'] }}</div>
        </div>
    </div>
</div>

<!-- ตัวกรองค้นหา -->
<div class="card card-medical bg-white mb-4">
    <div class="card-body py-3">
        <form method="GET" action="{{ route('pharmacist.index') }}" id="pharmacistFilterForm">
            <div class="row g-2 align-items-end">
                <div class="col-md-2">
                    <label class="form-label small fw-bold text-secondary mb-1">วันที่สั่งใช้ยา:</label>
                    <input type="date" name="date" class="form-control fw-bold border-success" value="{{ $selectedDate }}" onchange="this.form.submit()">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold text-secondary mb-1">ค้นหาผู้ป่วย / ใบสั่งยา:</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" class="form-control" value="{{ request('search') }}" placeholder="HN, ชื่อ, Order ID, สูตร...">
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold text-secondary mb-1">เลือกแสดงเฉพาะหอผู้ป่วย:</label>
                    <select name="ward" class="form-select border-primary" onchange="this.form.submit()">
                        <option value="">-- ทุกหอผู้ป่วย (All Wards) --</option>
                        @foreach($wards as $w)
                            <option value="{{ $w->wd_code }}" {{ $selectedWard === $w->wd_code ? 'selected' : '' }}>
                                [{{ $w->wd_code }}] {{ $w->wd_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold text-secondary mb-1">สถานะคำสั่ง:</label>
                    <select name="status" class="form-select" onchange="this.form.submit()">
                        <option value="">-- ทุกสถานะ --</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>รอรับคำสั่ง (Pending)</option>
                        <option value="confirmed" {{ request('status') === 'confirmed' ? 'selected' : '' }}>รับคำสั่งแล้ว (Confirmed)</option>
                        <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>ยกเลิกแล้ว (Cancelled)</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-success w-100"><i class="bi bi-funnel-fill me-1"></i> กรอง</button>
                    <a href="{{ route('pharmacist.index') }}" class="btn btn-outline-secondary" title="รีเซ็ตตัวกรองทั้งหมด">วันนี้</a>
                </div>
            </div>

            <!-- แถบเลือกซ่อนหอผู้ป่วยที่ไม่ต้องการแสดงผล (Exclude Wards) -->
            <div class="mt-3 pt-2 border-top d-flex flex-wrap align-items-center gap-2">
                <span class="small fw-bold text-danger text-nowrap">
                    <i class="bi bi-eye-slash-fill me-1"></i>ไม่แสดงผลจากหอผู้ป่วย (คลิกเพื่อซ่อน):
                </span>
                @foreach($wards as $w)
                    @php $isExcl = in_array($w->wd_code, $excludedWards ?? [], true); @endphp
                    <label class="btn btn-sm py-0 px-2 {{ $isExcl ? 'btn-danger fw-bold' : 'btn-outline-secondary' }}" style="font-size: 0.78rem; cursor: pointer;">
                        <input type="checkbox" name="exclude_wards[]" value="{{ $w->wd_code }}" class="d-none"
                               {{ $isExcl ? 'checked' : '' }} onchange="document.getElementById('pharmacistFilterForm').submit()">
                        <i class="bi {{ $isExcl ? 'bi-eye-slash-fill' : 'bi-hospital' }} me-1"></i>{{ $w->wd_name }}
                    </label>
                @endforeach
                @if(!empty($excludedWards))
                    <a href="{{ route('pharmacist.index', array_filter(['date' => $selectedDate, 'search' => request('search'), 'ward' => $selectedWard, 'status' => request('status')])) }}"
                       class="small text-primary text-decoration-none fw-semibold ms-1">
                        <i class="bi bi-x-circle me-1"></i>แสดงทุกหออีกครั้ง ({{ count($excludedWards) }} หอถูกซ่อน)
                    </a>
                @endif
            </div>
        </form>
    </div>
</div>

<!-- ตารางรายการคำสั่งใช้ยา -->
<div class="card card-medical bg-white">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>เลขที่ใบสั่งยา / วันที่</th>
                    <th>HN / ชื่อ-สกุลผู้ป่วย</th>
                    <th>หอผู้ป่วย</th>
                    <th>BSA / GFR</th>
                    <th>สูตร Regimen</th>
                    <th>การปรับลดขนาดยา</th>
                    <th>สถานะคำสั่ง</th>
                    <th class="text-end">การจัดการ (Confirm / พิมพ์)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                    @php $isCancelled = (int) ($order->or_cancel ?? 0) === 1; @endphp
                    <tr class="{{ $isCancelled ? 'table-secondary opacity-75' : ($order->or_confirm == 1 ? 'row-confirmed' : 'row-pending') }}">
                        <td>
                            <div class="fw-bold {{ $isCancelled ? 'text-decoration-line-through text-danger' : 'text-dark' }}">{{ $order->or_id }}</div>
                            <small class="text-secondary"><i class="bi bi-calendar3 me-1"></i>เริ่ม: {{ \Carbon\Carbon::parse($order->or_date)->format('d/m/Y') }}</small>
                        </td>
                        <td>
                            <div class="fw-bold">{{ $order->or_patname }}</div>
                            <a href="{{ route('reports.patients.profile', $order->or_hn) }}" class="badge bg-white text-primary border border-primary-subtle text-decoration-none" title="คลิกเพื่อเปิดดู Profile การรับยาของผู้ป่วยรายนี้">
                                <i class="bi bi-person-vcard me-1"></i>HN: {{ $order->or_hn }}
                            </a>
                            @if($order->or_fund_code)
                                <span class="badge ms-1" style="{{ optional($order->fund)->badgeStyle() ?: 'background-color:#475569; color:#fff;' }}">
                                    {{ optional($order->fund)->fund_short ?? $order->or_fund_code }}
                                </span>
                                @if($order->or_fund_code !== 'CSMBS' && !$order->or_fund_mapped && !$isCancelled)
                                    <span class="badge bg-warning text-dark ms-1" title="รอเภสัชกรปรับรหัสยาตามสิทธิ">รอปรับรหัส</span>
                                @endif
                            @endif
                            @if($order->or_doctor_name)
                                <small class="text-muted d-block mt-1">แพทย์: {{ $order->or_doctor_name }}</small>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-secondary-subtle text-dark">
                                {{ optional($order->ward)->wd_name ?? $order->or_ward }}
                            </span>
                        </td>
                        <td>
                            <div><strong>BSA:</strong> {{ number_format($order->or_bsa, 2) }} m&sup2;</div>
                            <small class="text-secondary">
                                GFR: {{ $order->or_gfr ? number_format($order->or_gfr, 1) : '-' }} | SCr: {{ $order->or_scr ?? '-' }}
                            </small>
                        </td>
                        <td>
                            <span class="badge bg-primary-subtle text-primary fw-bold px-2 py-1">{{ $order->or_reg_code }}</span>
                            <div class="small text-secondary mt-1">Cycle #{{ $order->or_cycle ?? 1 }} ({{ $order->details->count() }} ตัวยา)</div>
                        </td>
                        <td>
                            @if($order->or_adjust_percent > 0)
                                <span class="badge bg-danger">ลด {{ number_format($order->or_adjust_percent, 0) }}%</span>
                                <div class="small text-danger mt-1 text-truncate" style="max-width: 170px;" title="{{ $order->or_adjust_reason }}">
                                    {{ $order->or_adjust_reason }}
                                </div>
                            @else
                                <span class="badge bg-light text-secondary border">100% (Full Dose)</span>
                            @endif
                        </td>
                        <td>
                            @if($isCancelled)
                                <span class="badge bg-danger px-2 py-1">
                                    <i class="bi bi-x-octagon-fill me-1"></i>ยกเลิกแล้ว
                                </span>
                                @if($order->or_cancelled_by)
                                    <small class="d-block text-danger mt-1">{{ $order->or_cancelled_by }}</small>
                                @endif
                            @elseif($order->or_confirm == 1)
                                @php
                                    $todayRecs = $order->dayRecords->where('or_daterec', $selectedDate);
                                    $allSentToday = $todayRecs->isNotEmpty() && $todayRecs->every(fn($r) => (int)$r->or_send === 1);
                                    $anyDispatchedToday = $todayRecs->contains(fn($r) => (int)($r->or_dispatch ?? 0) === 1);
                                    $allPreppedToday = $todayRecs->isNotEmpty() && $todayRecs->every(fn($r) => (int)$r->or_prep === 1);
                                    $batchNoToday = $todayRecs->pluck('or_dispatch_batch')->filter()->first();
                                @endphp
                                @if($allSentToday)
                                    <span class="badge bg-success px-2 py-1">
                                        <i class="bi bi-check-circle-fill me-1"></i>พยาบาลบริหารยาแล้ว
                                    </span>
                                @elseif($anyDispatchedToday)
                                    <span class="badge text-white px-2 py-1" style="background-color: #7c3aed;">
                                        <i class="bi bi-truck me-1"></i>ส่งยาให้หอผู้ป่วยแล้ว
                                    </span>
                                    @if($batchNoToday)
                                        <small class="d-block fw-semibold mt-1" style="color: #6d28d9;">{{ $batchNoToday }}</small>
                                    @endif
                                @elseif($allPreppedToday)
                                    <span class="badge bg-info text-dark px-2 py-1">
                                        <i class="bi bi-box-seam-fill me-1"></i>เตรียมยาแล้วรอส่ง
                                    </span>
                                @else
                                    <span class="badge bg-success px-2 py-1">
                                        <i class="bi bi-check-circle-fill me-1"></i>รับคำสั่งแล้ว
                                    </span>
                                @endif
                                @if($order->or_pharmacist_name)
                                    <small class="d-block text-muted mt-1">{{ $order->or_pharmacist_name }}</small>
                                @endif
                            @else
                                <span class="badge bg-danger px-2 py-1">
                                    <i class="bi bi-bell-fill me-1"></i>รอรับคำสั่งใหม่
                                </span>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="d-flex justify-content-end gap-1 flex-wrap">
                                @if(!$isCancelled && $order->or_confirm == 0)
                                    <form method="POST" action="{{ route('pharmacist.confirm', $order->or_id) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-success fw-semibold">
                                            <i class="bi bi-check2-circle me-1"></i> Confirm รับคำสั่ง
                                        </button>
                                    </form>
                                @endif

                                <a href="{{ route('pharmacist.show', $order->or_id) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-folder2-open me-1"></i> รายละเอียด
                                </a>

                                @if(!$isCancelled)
                                    <a href="{{ route('pharmacist.print.working-formula', $order->or_id) }}" target="_blank" class="btn btn-sm btn-outline-dark" title="พิมพ์ใบจัดยา A5 แนวนอน">
                                        <i class="bi bi-printer-fill me-1"></i> ใบจัดยา (A5)
                                    </a>

                                    <a href="{{ route('pharmacist.print.labels', $order->or_id) }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="พิมพ์ฉลากยาเคมีบำบัด">
                                        <i class="bi bi-tag-fill me-1"></i> ฉลากยา
                                    </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-5 text-secondary">
                            <i class="bi bi-calendar2-x fs-1 d-block mb-2 opacity-50"></i>
                            ไม่มีรายการคำสั่งใช้ยาเคมีบำบัดในวันที่ <strong>{{ \Carbon\Carbon::parse($selectedDate)->format('d/m/Y') }}</strong>
                            <div class="small text-muted mt-1">สามารถเลือกวันที่อื่นจากช่องวันที่ด้านบนเพื่อตรวจสอบคำสั่งใช้ยาย้อนหลังหรือล่วงหน้า</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($orders->hasPages())
        <div class="card-footer bg-white">
            {{ $orders->links() }}
        </div>
    @endif
</div>
@endsection

@section('js_after')
<script>
    let currentStateToken = @json($latestToken);

    // ตรวจสอบคำสั่งใหม่จากแพทย์ทุกๆ 5 วินาที ตามวันที่ที่เลือก หากมีคำสั่งใหม่หรือมีการเปลี่ยนแปลงสถานะ ให้รีเฟรชหน้าทันที
    setInterval(function () {
        fetch(@json(route('pharmacist.poll', ['date' => $selectedDate])), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(data => {
            if (data.time) {
                document.getElementById('lastCheckTime').innerText = data.time;
            }
            if (data.token && data.token !== currentStateToken) {
                window.location.reload();
            }
        })
        .catch(() => {});
    }, 5000);
</script>
@endsection
