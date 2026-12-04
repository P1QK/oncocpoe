@extends('layouts.app')

@section('title', 'จัดส่งยาและพิมพ์ใบนำส่งยา (Batch Dispatch)')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h4 class="fw-bold mb-1" style="color: #6d28d9;">
            <i class="bi bi-truck me-2"></i>ศูนย์จัดส่งยาและออกใบนำส่งยาเคมีบำบัด (Batch Dispatch &amp; Delivery Slip)
        </h4>
        <small class="text-secondary">
            เลือกผู้ป่วยที่ต้องการนำส่งในรอบนี้เพื่อเปลี่ยนสถานะเป็น <strong>"ส่งยาให้หอผู้ป่วยแล้ว"</strong> และพิมพ์ใบนำส่งยา (A4) &mdash;
            <strong>เคสที่ส่งออกไปแล้วจะไม่กลับมาปนในใบนำส่งรอบใหม่</strong>
        </small>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('pharmacist.index', ['date' => $selectedDate]) }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> กลับหน้าหลักเภสัชกร
        </a>
    </div>
</div>

<!-- ตัวกรองวันที่และหอผู้ป่วย -->
<div class="card card-medical bg-white mb-4 border-top border-4" style="border-top-color: #7c3aed !important;">
    <div class="card-body py-3">
        <form method="GET" action="{{ route('pharmacist.dispatch.index') }}" id="dispatchFilterForm">
            <div class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-bold text-secondary mb-1">วันที่ให้ยา / วันที่นำส่ง:</label>
                    <input type="date" name="date" class="form-control fw-bold" style="border-color: #7c3aed;"
                           value="{{ $selectedDate }}" onchange="this.form.submit()">
                </div>
                <div class="col-md-5">
                    <label class="form-label small fw-bold text-secondary mb-1">เลือกแสดงเฉพาะหอผู้ป่วย:</label>
                    <select name="ward" class="form-select" onchange="this.form.submit()">
                        <option value="">-- ทุกหอผู้ป่วย (All Wards) --</option>
                        @foreach($wards as $w)
                            <option value="{{ $w->wd_code }}" {{ $selectedWard === $w->wd_code ? 'selected' : '' }}>
                                [{{ $w->wd_code }}] {{ $w->wd_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 d-flex gap-2 justify-content-md-end">
                    <button type="submit" class="btn text-white fw-semibold" style="background-color: #7c3aed;">
                        <i class="bi bi-funnel-fill me-1"></i> กรองคิวรอส่ง
                    </button>
                    <a href="{{ route('pharmacist.dispatch.index') }}" class="btn btn-outline-secondary">วันนี้</a>
                </div>
            </div>

            <!-- ซ่อนหอผู้ป่วยที่ไม่ต้องการแสดง -->
            <div class="mt-3 pt-2 border-top d-flex flex-wrap align-items-center gap-2">
                <span class="small fw-bold text-danger text-nowrap">
                    <i class="bi bi-eye-slash-fill me-1"></i>ซ่อนหอผู้ป่วย:
                </span>
                @foreach($wards as $w)
                    @php $isExcl = in_array($w->wd_code, $excludedWards ?? [], true); @endphp
                    <label class="btn btn-sm py-0 px-2 {{ $isExcl ? 'btn-danger fw-bold' : 'btn-outline-secondary' }}" style="font-size: 0.78rem; cursor: pointer;">
                        <input type="checkbox" name="exclude_wards[]" value="{{ $w->wd_code }}" class="d-none"
                               {{ $isExcl ? 'checked' : '' }} onchange="document.getElementById('dispatchFilterForm').submit()">
                        <i class="bi {{ $isExcl ? 'bi-eye-slash-fill' : 'bi-hospital' }} me-1"></i>{{ $w->wd_name }}
                    </label>
                @endforeach
            </div>
        </form>
    </div>
</div>

<!-- ส่วนที่ 1: คิวผู้ป่วยรอจัดส่ง (เฉพาะเคสที่ยังไม่เคยออกใบนำส่ง) -->
<div class="card card-medical bg-white mb-4">
    <form method="POST" action="{{ route('pharmacist.dispatch.store') }}" id="dispatchCreateForm">
        @csrf
        <input type="hidden" name="dispatch_date" value="{{ $selectedDate }}">

        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h6 class="fw-bold mb-0 text-dark">
                    <i class="bi bi-box-seam-fill text-primary me-1"></i>
                    1. คิวผู้ป่วยรอจัดส่งประจำวันที่ <span class="text-primary">{{ \Carbon\Carbon::parse($selectedDate)->format('d/m/Y') }}</span>
                    <span class="badge bg-primary ms-1">{{ $pendingPatients->count() }} ราย</span>
                </h6>
                <small class="text-secondary">แสดงเฉพาะเคสที่อยู่ในสถานะ <strong>"เตรียมยาแล้วรอส่ง"</strong> (คลิกพิมพ์ใบจัดยาแล้ว) และยังไม่ได้ออกใบนำส่งยา</small>
            </div>
            @if($pendingPatients->isNotEmpty())
                <div class="d-flex gap-2 flex-wrap">
                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="selectDispatchRows('all')">เลือกทั้งหมด</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="selectDispatchRows('none')">ยกเลิกการเลือก</button>
                </div>
            @endif
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="text-center" style="width: 55px;">เลือก</th>
                        <th>หอผู้ป่วย</th>
                        <th>HN / ชื่อ-นามสกุลผู้ป่วย</th>
                        <th>สูตรยา / รายการยาเคมีบำบัดวันนี้</th>
                        <th class="text-center">จำนวนถุง/ขวด</th>
                        <th class="text-center">สถานะเตรียมยา</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pendingPatients as $pat)
                        <tr class="{{ $pat->all_prepped ? 'table-info' : '' }}">
                            <td class="text-center">
                                <input class="form-check-input dispatch-chk" type="checkbox"
                                       name="or_ids[]" value="{{ $pat->or_id }}"
                                       data-prepped="{{ $pat->all_prepped ? '1' : '0' }}"
                                       style="width: 1.25rem; height: 1.25rem; cursor: pointer;"
                                       {{ $pat->all_prepped ? 'checked' : '' }}
                                       onchange="updateDispatchSelectionCount()">
                            </td>
                            <td>
                                <span class="badge bg-dark px-2 py-1">{{ $pat->ward_name }}</span>
                            </td>
                            <td>
                                <div class="fw-bold text-dark">{{ $pat->or_patname }}</div>
                                <span class="badge bg-light text-dark border">HN: {{ $pat->or_hn }}</span>
                                <small class="text-muted ms-1">{{ $pat->or_id }}</small>
                            </td>
                            <td class="small">
                                <span class="badge bg-primary-subtle text-primary fw-bold mb-1">{{ $pat->or_reg_code }} (C#{{ $pat->or_cycle }})</span>
                                @foreach($pat->items as $it)
                                    <div>
                                        @if($it->or_bag_group)
                                            <span class="badge text-white" style="background-color:#7c3aed; font-size:0.66rem;">{{ $it->or_bag_group }}</span>
                                        @endif
                                        <strong>{{ optional($it->medication)->dg_name ?? $it->or_medcode }}</strong>
                                        <span class="text-danger fw-bold">{{ number_format($it->or_meddose, 2) }} {{ optional($it->unit)->un_unit ?? 'mg' }}</span>
                                        <span class="text-secondary">({{ $it->or_soln }} {{ number_format($it->or_solvol, 0) }} mL)</span>
                                    </div>
                                @endforeach
                            </td>
                            <td class="text-center">
                                <span class="badge bg-primary fs-6">{{ $pat->bags_count }} ถุง</span>
                                <div class="small text-muted">({{ $pat->doses_count }} ตัวยา)</div>
                            </td>
                            <td class="text-center">
                                @if($pat->all_prepped)
                                    <span class="badge bg-info text-dark px-2 py-1">
                                        <i class="bi bi-box-seam-fill me-1"></i>เตรียมยาแล้วรอส่ง
                                    </span>
                                @else
                                    <span class="badge bg-warning text-dark px-2 py-1">
                                        <i class="bi bi-hourglass-split me-1"></i>รอผสม/กำลังเตรียม
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-secondary">
                                <i class="bi bi-check2-all fs-1 d-block mb-2 text-success opacity-75"></i>
                                <h6 class="fw-bold text-dark">ไม่มีเคสค้างรอจัดส่งในวันที่ {{ \Carbon\Carbon::parse($selectedDate)->format('d/m/Y') }}</h6>
                                <div class="small">รายการทั้งหมดอาจถูกออกใบนำส่งไปแล้ว (ตรวจสอบได้ในตารางประวัติใบนำส่งด้านล่าง) หรือยังไม่ได้กด Confirm แตกวัน</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($pendingPatients->isNotEmpty())
            <div class="card-footer bg-light py-3">
                <div class="row g-2 align-items-center">
                    <div class="col-md-4">
                        <input type="text" name="runner_name" class="form-control form-control-sm"
                               placeholder="ชื่อพนักงานนำส่งยา (ไม่บังคับ)...">
                    </div>
                    <div class="col-md-4">
                        <input type="text" name="note" class="form-control form-control-sm"
                               placeholder="หมายเหตุรอบส่ง เช่น รอบเช้า / กระเป๋าควบคุมอุณหภูมิ...">
                    </div>
                    <div class="col-md-4 text-md-end">
                        <button type="submit" id="submitDispatchBtn" class="btn text-white fw-bold shadow-sm w-100"
                                style="background-color: #7c3aed;">
                            <i class="bi bi-truck me-1"></i>
                            ยืนยันส่งยาให้หอผู้ป่วย &amp; พิมพ์ใบนำส่ง (<span id="selectedDispatchCount">0</span> ราย)
                        </button>
                    </div>
                </div>
            </div>
        @endif
    </form>
</div>

<!-- ส่วนที่ 2: ประวัติใบนำส่งยาที่ออกไปแล้วในวันที่เลือก -->
<div class="card card-medical bg-white">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <div>
            <h6 class="fw-bold mb-0 text-dark">
                <i class="bi bi-journal-check text-success me-1"></i>
                2. ประวัติใบนำส่งยาที่ออกไปแล้วประจำวันที่ {{ \Carbon\Carbon::parse($selectedDate)->format('d/m/Y') }}
            </h6>
            <small class="text-secondary">สามารถกดดูหรือพิมพ์ใบนำส่งยาของรอบก่อนหน้าซ้ำได้ตลอดเวลา</small>
        </div>
        <span class="badge bg-success">{{ $dispatchedBatches->count() }} ใบนำส่ง</span>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-3">เลขที่ใบนำส่ง (Batch No.)</th>
                    <th>เวลาส่งออก</th>
                    <th class="text-center">จำนวนผู้ป่วย / ถุงยา</th>
                    <th>เภสัชกรผู้จ่ายยา</th>
                    <th>พนักงานนำส่ง / หมายเหตุ</th>
                    <th class="text-end pe-3">พิมพ์ใบนำส่ง (A4)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($dispatchedBatches as $b)
                    <tr>
                        <td class="ps-3 fw-bold" style="color: #6d28d9;">{{ $b->batch_no }}</td>
                        <td class="fw-semibold">{{ \Carbon\Carbon::parse($b->dispatched_at)->format('d/m/Y H:i น.') }}</td>
                        <td class="text-center">
                            <span class="badge bg-dark">{{ $b->patients_count }} ราย</span>
                            <span class="badge bg-primary">{{ $b->bags_count }} ถุง</span>
                        </td>
                        <td>{{ $b->dispatched_by }}</td>
                        <td class="small text-secondary">
                            @if($b->runner_name)<strong>ผู้ส่ง:</strong> {{ $b->runner_name }}@endif
                            @if($b->note) <div>{{ $b->note }}</div>@endif
                            @if(!$b->runner_name && !$b->note) - @endif
                        </td>
                        <td class="text-end pe-3">
                            <a href="{{ route('pharmacist.dispatch.print', $b->batch_no) }}" target="_blank" class="btn btn-sm btn-outline-dark fw-semibold">
                                <i class="bi bi-printer-fill me-1"></i> พิมพ์ใบนำส่ง (A4)
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted small">ยังไม่มีใบนำส่งยาที่ออกในวันที่เลือก</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@section('js_after')
<script>
    function updateDispatchSelectionCount() {
        const checked = document.querySelectorAll('.dispatch-chk:checked').length;
        const el = document.getElementById('selectedDispatchCount');
        const btn = document.getElementById('submitDispatchBtn');
        if (el) el.innerText = checked;
        if (btn) btn.disabled = (checked === 0);
    }

    function selectDispatchRows(mode) {
        document.querySelectorAll('.dispatch-chk').forEach(chk => {
            if (mode === 'all') chk.checked = true;
            else if (mode === 'none') chk.checked = false;
            else if (mode === 'prepped') chk.checked = (chk.getAttribute('data-prepped') === '1');
        });
        updateDispatchSelectionCount();
    }

    document.addEventListener('DOMContentLoaded', updateDispatchSelectionCount);
</script>
@endsection
