@extends('layouts.app')

@section('title', 'แก้ไขคำสั่งใช้ยาเคมีบำบัด (เภสัชกร) - ' . $order->or_id)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h4 class="fw-bold text-warning-emphasis mb-0">
            <i class="bi bi-pencil-square text-warning me-2"></i>แก้ไขคำสั่งใช้ยาเคมีบำบัดฉบับเต็ม (สำหรับเภสัชกรหลัง Consult แพทย์): {{ $order->or_id }}
        </h4>
        <small class="text-secondary">
            เภสัชกรสามารถแก้ไขได้ครบทุกส่วน: ข้อมูลผู้ป่วย/หอผู้ป่วย/สิทธิการรักษา/BSA-GFR, รายการยาเคมีบำบัด (<code>order_d</code>), และยาสนับสนุน/สารน้ำร่วมรักษาครบ 5 กลุ่ม (<code>order_supportive_meds</code>)
        </small>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('pharmacist.show', $order->or_id) }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> ยกเลิกและกลับหน้าคำสั่งยา
        </a>
    </div>
</div>

<form method="POST" action="{{ route('pharmacist.update', $order->or_id) }}" id="pharmEditOrderForm">
    @csrf
    @method('PUT')
    <input type="hidden" name="supportive_submitted" value="1">

    <!-- ส่วนที่ 1: ข้อมูลผู้ป่วย หอผู้ป่วย สิทธิการรักษา และค่าทางคลินิก (แก้ไขได้ครบทุกช่อง) -->
    <div class="card card-medical bg-white mb-4 border-start border-4 border-warning">
        <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span class="fw-bold text-dark">
                <i class="bi bi-person-vcard-fill text-primary me-1"></i>
                1. ข้อมูลผู้ป่วย หอผู้ป่วย สิทธิการรักษา และค่าทางคลินิก (<code>order_h</code>)
                <span class="badge bg-dark ms-1">HN: {{ $order->or_hn }}</span>
            </span>
            <div class="small">
                แพทย์ผู้สั่งเดิม: <strong>{{ $order->or_doctor_name ?? '-' }}</strong> |
                @if($order->or_confirm == 1)
                    <span class="badge bg-success">รับคำสั่งแล้ว</span>
                @else
                    <span class="badge bg-warning text-dark">รอ Confirm</span>
                @endif
            </div>
        </div>
        <div class="card-body py-3">
            <div class="row g-2">
                <div class="col-md-4">
                    <label class="form-label small fw-bold mb-1">ชื่อ-นามสกุลผู้ป่วย:</label>
                    <input type="text" name="or_patname" class="form-control form-control-sm fw-semibold"
                           value="{{ old('or_patname', $order->or_patname) }}" required>
                </div>
                <div class="col-md-1">
                    <label class="form-label small fw-bold mb-1">อายุ (ปี):</label>
                    <input type="number" name="or_age" id="edit_age" class="form-control form-control-sm text-center"
                           value="{{ old('or_age', $order->or_age) }}" min="1" max="120" oninput="recalcPharmBsaGfr()">
                </div>
                <div class="col-md-1">
                    <label class="form-label small fw-bold mb-1">เพศ:</label>
                    <select name="or_sex" id="edit_sex" class="form-select form-select-sm" onchange="recalcPharmBsaGfr()">
                        <option value="M" {{ old('or_sex', $order->or_sex) === 'M' ? 'selected' : '' }}>ชาย</option>
                        <option value="F" {{ old('or_sex', $order->or_sex) === 'F' ? 'selected' : '' }}>หญิง</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold mb-1">หอผู้ป่วย / หน่วยงาน:</label>
                    <select name="or_ward" class="form-select form-select-sm fw-semibold">
                        @foreach($wards as $w)
                            <option value="{{ $w->wd_code }}" {{ old('or_ward', $order->or_ward) == $w->wd_code ? 'selected' : '' }}>
                                [{{ $w->wd_code }}] {{ $w->wd_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold mb-1 text-primary">สิทธิการรักษาผู้ป่วย:</label>
                    <select name="or_right_code" class="form-select form-select-sm border-primary fw-semibold">
                        <option value="">-- ไม่ระบุ --</option>
                        @foreach($patientRights as $pr)
                            <option value="{{ $pr->right_code }}" {{ old('or_right_code', $order->or_right_code) === $pr->right_code ? 'selected' : '' }}>
                                [{{ optional($pr->fund)->fund_short ?? $pr->fund_code }}] {{ $pr->right_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label small fw-bold mb-1">สูตรยา (Regimen):</label>
                    <input type="text" name="or_reg_code" class="form-control form-control-sm fw-bold text-primary"
                           value="{{ old('or_reg_code', $order->or_reg_code) }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold mb-1">วันที่เริ่มให้ยา (Day 1):</label>
                    <input type="date" name="or_date" class="form-control form-control-sm"
                           value="{{ old('or_date', \Carbon\Carbon::parse($order->or_date)->format('Y-m-d')) }}">
                </div>
                <div class="col-md-1">
                    <label class="form-label small fw-bold mb-1">Cycle:</label>
                    <input type="number" name="or_cycle" class="form-control form-control-sm text-center fw-bold"
                           value="{{ old('or_cycle', $order->or_cycle ?? 1) }}" min="1" max="99">
                </div>
                <div class="col-md-1">
                    <label class="form-label small fw-bold mb-1">น.น.(kg):</label>
                    <input type="number" step="0.1" name="or_wt" id="edit_wt" class="form-control form-control-sm text-end"
                           value="{{ old('or_wt', $order->or_wt) }}" oninput="recalcPharmBsaGfr()">
                </div>
                <div class="col-md-1">
                    <label class="form-label small fw-bold mb-1">สูง(cm):</label>
                    <input type="number" step="0.1" name="or_ht" id="edit_ht" class="form-control form-control-sm text-end"
                           value="{{ old('or_ht', $order->or_ht) }}" oninput="recalcPharmBsaGfr()">
                </div>
                <div class="col-md-1">
                    <label class="form-label small fw-bold mb-1">SCr:</label>
                    <input type="number" step="0.01" name="or_scr" id="edit_scr" class="form-control form-control-sm text-end"
                           value="{{ old('or_scr', $order->or_scr) }}" oninput="recalcPharmBsaGfr()">
                </div>
                <div class="col-md-1">
                    <label class="form-label small fw-bold mb-1 text-primary">BSA (m&sup2;):</label>
                    <input type="number" step="0.01" name="or_bsa" id="edit_bsa" class="form-control form-control-sm text-end fw-bold text-primary bg-light"
                           value="{{ old('or_bsa', $order->or_bsa) }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold mb-1 text-success">GFR (mL/min):</label>
                    <input type="number" step="0.1" name="or_gfr" id="edit_gfr" class="form-control form-control-sm text-end fw-bold text-success bg-light"
                           value="{{ old('or_gfr', $order->or_gfr) }}">
                </div>
            </div>
        </div>
    </div>

    <!-- หมายเหตุการปรึกษาแพทย์ (Clinical Intervention Note) -->
    <div class="card card-medical bg-white mb-4">
        <div class="card-body py-3">
            <div class="row g-3 align-items-center">
                <div class="col-md-8">
                    <label for="edit_reason" class="form-label fw-bold text-dark mb-1">
                        <i class="bi bi-chat-left-text-fill text-primary me-1"></i>
                        บันทึกการปรึกษาแพทย์ / เหตุผลการแก้ไขคำสั่งยา (Intervention Note):
                    </label>
                    <input type="text" name="edit_reason" id="edit_reason" class="form-control"
                           value="{{ old('edit_reason') }}"
                           placeholder="เช่น ปรึกษา นพ./พญ. ... เรียบร้อยแล้ว ปรับลดขนาดยา / เปลี่ยนสารน้ำ / ผสมรวมถุง...">
                    @if($order->or_adjust_reason)
                        <small class="text-secondary d-block mt-1">
                            <strong>หมายเหตุเดิม:</strong> {{ $order->or_adjust_reason }}
                        </small>
                    @endif
                </div>
                <div class="col-md-4">
                    @if($order->or_confirm == 1)
                        <div class="form-check form-switch bg-success-subtle border border-success-subtle rounded-3 p-2 ps-5">
                            <input class="form-check-input" type="checkbox" role="switch" id="resync_day_records"
                                   name="resync_day_records" value="1" checked>
                            <label class="form-check-label small fw-bold text-success-emphasis" for="resync_day_records">
                                แตกคำสั่งรายวัน (<code>onc_dayrecord</code>) ใหม่อัตโนมัติหลังบันทึก
                            </label>
                            <div class="text-secondary" style="font-size: 0.72rem;">
                                เพื่อให้สติกเกอร์และหน้าพยาบาลตรงกับคำสั่งที่แก้ทันที
                            </div>
                        </div>
                    @else
                        <div class="alert alert-info py-2 px-3 mb-0 small">
                            <i class="bi bi-info-circle me-1"></i> คำสั่งนี้ยังไม่ได้กด Confirm หลังบันทึกการแก้ไขแล้ว สามารถกด Confirm แตกวันได้ในหน้าคำสั่งยา
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- ตารางแก้ไขรายการยาเคมีบำบัด -->
    <div class="card card-medical bg-white">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h6 class="fw-bold mb-0 text-dark">
                    <i class="bi bi-prescription2 text-danger me-1"></i> รายการยาเคมีบำบัดที่แก้ไขได้ (<code>order_d</code>)
                </h6>
                <small class="text-secondary">
                    สามารถเปลี่ยนตัวยา, ปรับขนาดยา / % ลดขนาด, เปลี่ยนสารน้ำ, เลือกผสมรวมถุงเดียวกัน, เพิ่มสารผสมในขวด, และปรับช่วงวันที่ได้ครบถ้วน
                </small>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-sm btn-outline-primary fw-bold" onclick="addNewChemoRow()">
                    <i class="bi bi-plus-circle-fill me-1"></i> เพิ่มตัวยาเคมีบำบัด
                </button>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered align-middle mb-0" style="font-size: 0.85rem;">
                <thead class="table-light text-center">
                    <tr>
                        <th style="width: 115px;">ลำดับ / ถุงรวม</th>
                        <th style="min-width: 210px;">ตัวยาเคมีบำบัด</th>
                        <th style="width: 115px;">ขนาดตั้งต้น<br>(Std Dose)</th>
                        <th style="width: 145px;" class="bg-warning-subtle">ปรับลด (%)</th>
                        <th style="min-width: 175px;">ขนาดยาสุทธิ (Final)<br>&amp; ดูดยา (mL)</th>
                        <th style="min-width: 220px;">สารน้ำเจือจาง &amp; สารผสมในขวด</th>
                        <th style="width: 120px;">ปริมาตรสารน้ำ<br>(mL)</th>
                        <th style="min-width: 155px;">วิถีทาง / เวลาให้ยา</th>
                        <th style="min-width: 165px;">วันที่เริ่ม &ndash; วันที่สิ้นสุด</th>
                    </tr>
                </thead>
                <tbody id="editMedItemsBody"></tbody>
            </table>
        </div>
    </div>

    <!-- ส่วนที่ 4: แก้ไขรายการยาสนับสนุนและสารน้ำร่วมรักษาครบ 5 กลุ่ม (order_supportive_meds) -->
    <div class="card card-medical bg-white mt-4 mb-4">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h6 class="fw-bold mb-0 text-dark">
                    <i class="bi bi-shield-plus text-info me-1"></i> รายการยาสนับสนุนและสารน้ำร่วมรักษา (Pre-med / Hydration / Post-med / Home-med)
                </h6>
                <small class="text-secondary">
                    เภสัชกรสามารถเพิ่ม แก้ไขขนาด/วิถีทาง/คำแนะนำ หรือลบรายการยาสนับสนุนและสารน้ำร่วมรักษาได้ครบทุกหมวด
                </small>
            </div>
            <div class="d-flex gap-2 align-items-center flex-wrap">
                <select id="supPresetSelect" class="form-select form-select-sm" style="max-width: 310px;">
                    <option value="">-- เลือกเพิ่มจากบัญชีมาตรฐาน (supportive_meds) --</option>
                    @php
                        $supCatLabels = [
                            'pre_med_antiemetic'       => 'Pre-med (Antiemetics)',
                            'pre_med_hypersensitivity' => 'Pre-med (Anti-HSR)',
                            'pre_hydration'            => 'Pre-hydration',
                            'post_hydration'           => 'Post-hydration',
                            'post_medication'          => 'Post-medication (MESNA)',
                            'home_med'                 => 'Home-medication',
                        ];
                    @endphp
                    @foreach($supportiveMaster->groupBy('category') as $catKey => $catList)
                        <optgroup label="{{ $supCatLabels[$catKey] ?? $catKey }}">
                            @foreach($catList as $sm)
                                <option value="{{ $sm->sm_code }}">{{ $sm->sm_name }} ({{ $sm->default_dose }})</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                <button type="button" class="btn btn-sm btn-outline-info fw-bold text-dark" onclick="addSupportiveFromPreset()">
                    <i class="bi bi-plus-circle me-1"></i> เพิ่มจากบัญชี
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary fw-semibold" onclick="addSupportiveRow()">
                    <i class="bi bi-pencil-square me-1"></i> เพิ่มรายการพิมพ์เอง
                </button>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle mb-0" style="font-size: 0.84rem;">
                <thead class="table-light">
                    <tr>
                        <th style="width: 195px;">หมวดหมู่</th>
                        <th style="min-width: 210px;">ชื่อยา / สารน้ำสนับสนุน</th>
                        <th style="width: 155px;">ขนาดยา / ปริมาตร</th>
                        <th style="width: 115px;">วิถีทาง (Route)</th>
                        <th style="min-width: 200px;">คำแนะนำ / เวลาให้</th>
                        <th style="width: 50px;" class="text-center">ลบ</th>
                    </tr>
                </thead>
                <tbody id="editSupportiveBody"></tbody>
            </table>
        </div>
        <!-- แผงตรวจความเข้ากันได้ของสารน้ำ & ความเข้มข้นคงตัวแบบ Real-Time (CDS) -->
        <div id="pharmCdsPanel" class="px-3 pt-3 d-none"></div>

        <div class="card-footer bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="small text-secondary">
                <i class="bi bi-shield-check text-success me-1"></i>
                ระบบจะคำนวณ <strong>ปริมาตรยาที่ดูด (Working mL)</strong> และ <strong>ปริมาตรรวมสุทธิ (Total Vol)</strong> ให้อัตโนมัติพร้อมอัปเดตทั้งใบสั่งยาเมื่อบันทึก
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('pharmacist.show', $order->or_id) }}" class="btn btn-outline-secondary">
                    ยกเลิก
                </a>
                <button type="submit" id="saveEditBtn" class="btn btn-success btn-lg fw-bold shadow-sm">
                    <i class="bi bi-check-circle-fill me-1"></i> บันทึกการแก้ไขคำสั่งยาทั้งหมด
                </button>
            </div>
        </div>
    </div>
</form>

<!-- Popup แจ้งเตือนความปลอดภัย HARD STOP (สำหรับเภสัชกร) -->
<div class="modal fade" id="pharmCdsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-danger border-2 shadow-lg">
            <div class="modal-header bg-danger text-white py-2">
                <h5 class="modal-title fw-bold">
                    <i class="bi bi-sign-stop-fill me-2"></i>แจ้งเตือนความปลอดภัยทางคลินิก (HARD STOP)
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="ปิด"></button>
            </div>
            <div class="modal-body" id="pharmCdsModalBody"></div>
            <div class="modal-footer bg-light py-2 d-flex justify-content-between">
                <span class="small text-danger fw-semibold">
                    <i class="bi bi-shield-exclamation me-1"></i>ระบบจะไม่อนุญาตให้บันทึกจนกว่าจะแก้ไขให้ผ่านเกณฑ์
                </span>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-success fw-bold" onclick="fixAllPharmCds()">
                        <i class="bi bi-magic me-1"></i>ปรับแก้ทั้งหมดตามคำแนะนำอัตโนมัติ
                    </button>
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">ปิดเพื่อแก้ไขเอง</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('js_after')
<script>
    const MEDS_LIST      = @json($meds->values());
    const UNITS_LIST     = @json($units->values());
    const SOLUTIONS_LIST = @json($solutions->values());
    const ROUTES_LIST    = @json($routes->values());
    const TIMINGS_LIST   = @json($timings->values());
    const ADDITIVES_LIST = @json($additives->values());
    const DEFAULT_DATE   = @json(\Carbon\Carbon::parse($order->or_date)->format('Y-m-d'));

    const BAG_GROUP_META = {
        'BAG-A': { label: 'ถุงรวม A', color: '#7c3aed', bg: '#f5f3ff' },
        'BAG-B': { label: 'ถุงรวม B', color: '#0d9488', bg: '#f0fdfa' },
        'BAG-C': { label: 'ถุงรวม C', color: '#ea580c', bg: '#fff7ed' },
        'BAG-D': { label: 'ถุงรวม D', color: '#db2777', bg: '#fdf2f8' },
    };

    let editItems = @json($initialItems);

    function escapeAttr(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    }

    function syncEditStateFromDom() {
        editItems.forEach((item, idx) => {
            const ordEl  = document.getElementById(`orderno_${idx}`);
            const bagEl  = document.getElementById(`bag_group_${idx}`);
            const medEl  = document.getElementById(`medcode_${idx}`);
            const stdEl  = document.getElementById(`std_dose_${idx}`);
            const redEl  = document.getElementById(`reduce_pct_${idx}`);
            const doseEl = document.getElementById(`meddose_${idx}`);
            const unitEl = document.getElementById(`medunit_${idx}`);
            const solEl  = document.getElementById(`soln_${idx}`);
            const volEl  = document.getElementById(`solvol_${idx}`);
            const rtEl   = document.getElementById(`medroute_${idx}`);
            const tmEl   = document.getElementById(`medtime_${idx}`);
            const stEl   = document.getElementById(`or_start_${idx}`);
            const spEl   = document.getElementById(`or_stop_${idx}`);

            if (ordEl)  item.orderno    = parseInt(ordEl.value) || (idx + 1);
            if (bagEl)  item.bag_group  = bagEl.value || '';
            if (medEl)  item.medcode    = medEl.value;
            if (stdEl)  item.std_dose   = parseFloat(stdEl.value) || 0;
            if (redEl)  item.reduce_pct = parseFloat(redEl.value) || 0;
            if (doseEl) item.meddose    = parseFloat(doseEl.value) || 0;
            if (unitEl) item.medunit    = unitEl.value;
            if (solEl)  item.soln       = solEl.value;
            if (volEl)  item.solvol     = parseFloat(volEl.value) || 0;
            if (rtEl)   item.medroute   = rtEl.value;
            if (tmEl)   item.medtime    = tmEl.value;
            if (stEl)   item.or_start   = stEl.value;
            if (spEl)   item.or_stop    = spEl.value;
            if (!Array.isArray(item.additives)) item.additives = [];
        });
    }

    function addNewChemoRow() {
        syncEditStateFromDom();
        const defMed = MEDS_LIST.length > 0 ? MEDS_LIST[0] : { dg_code: '5FU', dg_name: 'Fluorouracil', dg_conc: 50 };
        editItems.push({
            orderno: editItems.length + 1,
            bag_group: '',
            additives: [],
            medcode: defMed.dg_code,
            dg_name: defMed.dg_name,
            dg_conc: parseFloat(defMed.dg_conc) || 1,
            std_dose: 100,
            reduce_pct: 0,
            meddose: 100,
            medunit: '01',
            soln: 'NSS',
            solvol: 250,
            medroute: '01',
            medtime: '03',
            or_start: DEFAULT_DATE,
            or_stop: DEFAULT_DATE,
        });
        renderEditTable();
    }

    function removeChemoRow(idx) {
        if (editItems.length <= 1) {
            alert('ต้องมีรายการยาเคมีบำบัดอย่างน้อย 1 รายการ');
            return;
        }
        syncEditStateFromDom();
        editItems.splice(idx, 1);
        renderEditTable();
    }

    function onMedChange(idx, medcode) {
        syncEditStateFromDom();
        const found = MEDS_LIST.find(m => m.dg_code === medcode);
        if (found && editItems[idx]) {
            editItems[idx].medcode = found.dg_code;
            editItems[idx].dg_name = found.dg_name;
            editItems[idx].dg_conc = parseFloat(found.dg_conc) || 1;
        }
        renderEditTable();
    }

    function onBagGroupChange(idx, group) {
        syncEditStateFromDom();
        if (!editItems[idx]) return;
        editItems[idx].bag_group = group || '';
        if (group) {
            const peer = editItems.find((it, i) => i !== idx && it.bag_group === group);
            if (peer) {
                editItems[idx].soln = peer.soln;
                editItems[idx].solvol = peer.solvol;
                editItems[idx].medroute = peer.medroute;
                editItems[idx].medtime = peer.medtime;
            }
        }
        renderEditTable();
    }

    function onBagSharedFieldChange(idx, field, val) {
        if (!editItems[idx]) return;
        editItems[idx][field] = (field === 'solvol') ? (parseFloat(val) || 0) : val;
        const group = editItems[idx].bag_group;
        if (group) {
            editItems.forEach((it, i) => {
                if (i !== idx && it.bag_group === group) {
                    it[field] = editItems[idx][field];
                    const el = document.getElementById(`${field}_${i}`);
                    if (el) el.value = val;
                }
            });
        }
        updateRowCalculations(idx);
    }

    function onStdOrReduceChange(idx) {
        const stdEl  = document.getElementById(`std_dose_${idx}`);
        const redEl  = document.getElementById(`reduce_pct_${idx}`);
        const doseEl = document.getElementById(`meddose_${idx}`);
        if (!editItems[idx]) return;

        const std = parseFloat(stdEl?.value) || 0;
        const red = Math.max(0, Math.min(90, parseFloat(redEl?.value) || 0));
        const finalDose = Math.round(std * (1 - red / 100) * 100) / 100;

        editItems[idx].std_dose = std;
        editItems[idx].reduce_pct = red;
        editItems[idx].meddose = finalDose;

        if (doseEl) doseEl.value = finalDose.toFixed(2);
        updateRowCalculations(idx);
    }

    function setQuickReduce(idx, pct) {
        const redEl = document.getElementById(`reduce_pct_${idx}`);
        if (redEl) redEl.value = pct;
        onStdOrReduceChange(idx);
    }

    function onFinalDoseManual(idx, val) {
        if (!editItems[idx]) return;
        editItems[idx].meddose = parseFloat(val) || 0;
        updateRowCalculations(idx);
    }

    function updateRowCalculations(idx) {
        const item = editItems[idx];
        if (!item) return;
        const conc = item.dg_conc > 0 ? item.dg_conc : 1;
        const workVol = item.meddose / conc;
        const workEl = document.getElementById(`work_vol_${idx}`);
        if (workEl) workEl.innerText = `ดูดยา: ${workVol.toFixed(2)} mL`;

        const addVol = (item.additives || []).reduce((acc, a) => acc + (parseFloat(a.vol_ml) || 0), 0);
        const totalVol = (parseFloat(item.solvol) || 0) + workVol + addVol;
        const totEl = document.getElementById(`total_vol_${idx}`);
        if (totEl) totEl.innerText = `รวม ~${totalVol.toFixed(1)} mL`;

        updateDaysLabel(idx);
    }

    function updateDaysLabel(idx) {
        const stEl = document.getElementById(`or_start_${idx}`);
        const spEl = document.getElementById(`or_stop_${idx}`);
        const lbl  = document.getElementById(`days_lbl_${idx}`);
        if (!stEl || !spEl || !lbl) return;
        if (stEl.value && spEl.value) {
            const d1 = new Date(stEl.value);
            const d2 = new Date(spEl.value);
            const diff = Math.floor((d2 - d1) / (1000 * 60 * 60 * 24)) + 1;
            lbl.innerText = diff >= 1 ? `รวม ${diff} วัน` : 'วันที่สิ้นสุดน้อยกว่าเริ่ม!';
            lbl.className = diff >= 1 ? 'badge bg-info-subtle text-dark border mt-1' : 'badge bg-danger text-white mt-1';
        }
    }

    function addAdditive(idx) {
        syncEditStateFromDom();
        if (!editItems[idx]) return;
        if (!Array.isArray(editItems[idx].additives)) editItems[idx].additives = [];
        const firstAd = ADDITIVES_LIST.length > 0 ? ADDITIVES_LIST[0] : { ad_code: 'CUSTOM', ad_name: '', default_dose: '', default_unit: '', default_vol_ml: 0 };
        editItems[idx].additives.push({
            code: firstAd.ad_code,
            name: firstAd.ad_name,
            dose: firstAd.default_dose || '',
            unit: firstAd.default_unit || '',
            vol_ml: parseFloat(firstAd.default_vol_ml) || 0,
        });
        renderEditTable();
    }

    function onAdditivePresetChange(idx, adIdx, code) {
        if (!editItems[idx]?.additives?.[adIdx]) return;
        if (code === 'CUSTOM') {
            editItems[idx].additives[adIdx] = { code: 'CUSTOM', name: '', dose: '', unit: 'mEq', vol_ml: 0 };
        } else {
            const found = ADDITIVES_LIST.find(a => a.ad_code === code);
            if (found) {
                editItems[idx].additives[adIdx] = {
                    code: found.ad_code,
                    name: found.ad_name,
                    dose: found.default_dose || '',
                    unit: found.default_unit || '',
                    vol_ml: parseFloat(found.default_vol_ml) || 0,
                };
            }
        }
        renderEditTable();
    }

    function onAdditiveFieldChange(idx, adIdx, field, val) {
        if (!editItems[idx]?.additives?.[adIdx]) return;
        editItems[idx].additives[adIdx][field] = (field === 'vol_ml') ? (parseFloat(val) || 0) : val;
        const hiddenEl = document.getElementById(`additives_json_${idx}`);
        if (hiddenEl) hiddenEl.value = JSON.stringify(editItems[idx].additives);
        updateRowCalculations(idx);
    }

    function removeAdditive(idx, adIdx) {
        syncEditStateFromDom();
        if (!editItems[idx]?.additives) return;
        editItems[idx].additives.splice(adIdx, 1);
        renderEditTable();
    }

    function renderEditTable() {
        const tbody = document.getElementById('editMedItemsBody');
        const bagCounts = {};
        editItems.forEach(it => {
            if (it.bag_group) bagCounts[it.bag_group] = (bagCounts[it.bag_group] || 0) + 1;
        });

        let html = '';
        editItems.forEach((item, idx) => {
            const bagMeta = (item.bag_group && BAG_GROUP_META[item.bag_group]) ? BAG_GROUP_META[item.bag_group] : null;
            const rowStyle = bagMeta ? `border-left: 5px solid ${bagMeta.color}; background-color: ${bagMeta.bg};` : '';

            const medOpts = MEDS_LIST.map(m =>
                `<option value="${m.dg_code}" ${m.dg_code === item.medcode ? 'selected' : ''}>[${m.dg_code}] ${m.dg_name} (${m.dg_conc} mg/mL)</option>`
            ).join('');

            const unitOpts = UNITS_LIST.map(u =>
                `<option value="${u.un_code}" ${u.un_code === item.medunit ? 'selected' : ''}>${u.un_unit}</option>`
            ).join('');

            const solOpts = SOLUTIONS_LIST.map(s =>
                `<option value="${s.so_code}" ${s.so_code === item.soln ? 'selected' : ''}>${s.so_code} - ${s.so_name}</option>`
            ).join('');

            const routeOpts = ROUTES_LIST.map(r =>
                `<option value="${r.rt_code}" ${r.rt_code === item.medroute ? 'selected' : ''}>${r.rt_name}</option>`
            ).join('');

            const timeOpts = TIMINGS_LIST.map(t =>
                `<option value="${t.tm_code}" ${t.tm_code === item.medtime ? 'selected' : ''}>${t.tm_time}</option>`
            ).join('');

            const bagOpts = [
                { code: '', label: 'แยกขวดเดี่ยว' },
                { code: 'BAG-A', label: 'ผสมรวมถุง A' },
                { code: 'BAG-B', label: 'ผสมรวมถุง B' },
                { code: 'BAG-C', label: 'ผสมรวมถุง C' },
                { code: 'BAG-D', label: 'ผสมรวมถุง D' },
            ].map(bg => `<option value="${bg.code}" ${bg.code === (item.bag_group || '') ? 'selected' : ''}>${bg.label}</option>`).join('');

            const additivesArr = Array.isArray(item.additives) ? item.additives : [];
            const additivesHtml = additivesArr.map((ad, adIdx) => {
                const isCustom = ad.code === 'CUSTOM';
                const presetOpts = ADDITIVES_LIST.map(a =>
                    `<option value="${a.ad_code}" ${a.ad_code === ad.code ? 'selected' : ''}>${a.ad_name}</option>`
                ).join('') + `<option value="CUSTOM" ${isCustom ? 'selected' : ''}>อื่นๆ (พิมพ์เอง)...</option>`;

                return `
                    <div class="border rounded-2 p-1 bg-white mt-1 shadow-sm" style="font-size: 0.72rem;">
                        <div class="d-flex gap-1 align-items-center mb-1">
                            <span class="badge bg-info text-dark px-1">+สาร</span>
                            <select class="form-select form-select-sm py-0 px-1" style="font-size: 0.72rem;"
                                onchange="onAdditivePresetChange(${idx}, ${adIdx}, this.value)">
                                ${presetOpts}
                            </select>
                            <button type="button" class="btn btn-xs btn-outline-danger py-0 px-1" style="font-size: 0.68rem;"
                                onclick="removeAdditive(${idx}, ${adIdx})">&times;</button>
                        </div>
                        ${isCustom ? `
                            <input type="text" class="form-control form-control-sm py-0 px-1 mb-1" style="font-size: 0.72rem;"
                                placeholder="ชื่อสารผสม..." value="${escapeAttr(ad.name)}"
                                oninput="onAdditiveFieldChange(${idx}, ${adIdx}, 'name', this.value)">
                        ` : ''}
                        <div class="d-flex gap-1">
                            <input type="text" class="form-control form-control-sm py-0 px-1 text-end" style="font-size: 0.72rem; width: 42%;"
                                placeholder="ขนาด" value="${escapeAttr(ad.dose)}"
                                oninput="onAdditiveFieldChange(${idx}, ${adIdx}, 'dose', this.value)">
                            <input type="text" class="form-control form-control-sm py-0 px-1" style="font-size: 0.72rem; width: 28%;"
                                placeholder="หน่วย" value="${escapeAttr(ad.unit)}"
                                oninput="onAdditiveFieldChange(${idx}, ${adIdx}, 'unit', this.value)">
                            <input type="number" step="0.5" min="0" class="form-control form-control-sm py-0 px-1 text-end" style="font-size: 0.7rem; width: 30%;"
                                placeholder="mL" title="ปริมาตรสารผสม (mL)" value="${ad.vol_ml || 0}"
                                oninput="onAdditiveFieldChange(${idx}, ${adIdx}, 'vol_ml', this.value)">
                        </div>
                    </div>
                `;
            }).join('');

            html += `
                <tr style="${rowStyle}">
                    <td class="text-center">
                        <div class="d-flex flex-column gap-1">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text px-1">#</span>
                                <input type="number" min="1" max="99" name="items[${idx}][orderno]" id="orderno_${idx}"
                                    class="form-control text-center fw-bold" value="${item.orderno}" required>
                            </div>
                            <select name="items[${idx}][bag_group]" id="bag_group_${idx}"
                                class="form-select form-select-sm py-0 px-1 fw-semibold"
                                style="font-size: 0.72rem; ${bagMeta ? 'border-color:' + bagMeta.color + '; color:' + bagMeta.color + ';' : ''}"
                                onchange="onBagGroupChange(${idx}, this.value)">
                                ${bagOpts}
                            </select>
                            <button type="button" class="btn btn-outline-danger btn-sm py-0" style="font-size: 0.7rem;"
                                onclick="removeChemoRow(${idx})">
                                <i class="bi bi-trash"></i> ลบแถว
                            </button>
                        </div>
                    </td>
                    <td>
                        <select name="items[${idx}][medcode]" id="medcode_${idx}"
                            class="form-select form-select-sm fw-bold text-primary mb-1"
                            onchange="onMedChange(${idx}, this.value)" required>
                            ${medOpts}
                        </select>
                        <small class="text-secondary">Conc: <strong>${item.dg_conc} mg/mL</strong></small>
                        ${bagMeta ? `<div class="mt-1"><span class="badge text-white" style="background-color:${bagMeta.color}; font-size:0.7rem;"><i class="bi bi-layers-fill me-1"></i>${bagMeta.label} (${bagCounts[item.bag_group]} ตัว)</span></div>` : ''}
                    </td>
                    <td>
                        <input type="number" step="0.01" min="0" name="items[${idx}][std_dose]" id="std_dose_${idx}"
                            class="form-control form-control-sm text-end fw-semibold"
                            value="${Number(item.std_dose || 0).toFixed(2)}"
                            oninput="onStdOrReduceChange(${idx})">
                        <small class="text-muted d-block text-end mt-1">ขนาดเดิม</small>
                    </td>
                    <td class="bg-warning-subtle">
                        <div class="input-group input-group-sm mb-1">
                            <span class="input-group-text px-1 bg-white">ลด</span>
                            <input type="number" step="1" min="0" max="90" name="items[${idx}][reduce_pct]" id="reduce_pct_${idx}"
                                class="form-control text-center fw-bold text-danger px-1"
                                value="${item.reduce_pct || 0}"
                                oninput="onStdOrReduceChange(${idx})">
                            <span class="input-group-text px-1 bg-white">%</span>
                        </div>
                        <div class="d-flex flex-wrap gap-1 justify-content-center">
                            ${[0, 10, 20, 25, 30, 50].map(p =>
                                `<button type="button" class="btn btn-outline-danger py-0 px-1" style="font-size:0.65rem;" onclick="setQuickReduce(${idx}, ${p})">${p === 0 ? '0%' : '-' + p + '%'}</button>`
                            ).join('')}
                        </div>
                    </td>
                    <td>
                        <div class="input-group input-group-sm mb-1">
                            <input type="number" step="0.01" min="0.01" name="items[${idx}][meddose]" id="meddose_${idx}"
                                class="form-control text-end fw-bold text-danger fs-6"
                                value="${Number(item.meddose || 0).toFixed(2)}"
                                oninput="onFinalDoseManual(${idx}, this.value)" required>
                            <select name="items[${idx}][medunit]" id="medunit_${idx}" class="form-select form-select-sm" style="max-width: 72px;">
                                ${unitOpts}
                            </select>
                        </div>
                        <div class="d-flex justify-content-between small">
                            <span class="fw-semibold text-primary" id="work_vol_${idx}">ดูดยา: 0.00 mL</span>
                            <span class="text-secondary" id="total_vol_${idx}">รวม 0 mL</span>
                        </div>
                    </td>
                    <td>
                        <select name="items[${idx}][soln]" id="soln_${idx}" class="form-select form-select-sm"
                            onchange="onBagSharedFieldChange(${idx}, 'soln', this.value)">
                            ${solOpts}
                        </select>
                        <input type="hidden" name="items[${idx}][additives_json]" id="additives_json_${idx}"
                            value="${escapeAttr(JSON.stringify(additivesArr))}">
                        ${additivesHtml}
                        <button type="button" class="btn btn-outline-info btn-sm py-0 px-2 mt-1 w-100 fw-semibold" style="font-size: 0.7rem;"
                            onclick="addAdditive(${idx})">
                            <i class="bi bi-plus-circle me-1"></i>ผสมสารอื่นในขวดนี้
                        </button>
                    </td>
                    <td>
                        <div class="input-group input-group-sm">
                            <input type="number" step="1" min="0" name="items[${idx}][solvol]" id="solvol_${idx}"
                                class="form-control text-end fw-bold"
                                value="${item.solvol || 0}"
                                oninput="onBagSharedFieldChange(${idx}, 'solvol', this.value)" required>
                            <span class="input-group-text px-1">mL</span>
                        </div>
                    </td>
                    <td>
                        <select name="items[${idx}][medroute]" id="medroute_${idx}" class="form-select form-select-sm mb-1"
                            onchange="onBagSharedFieldChange(${idx}, 'medroute', this.value)">
                            ${routeOpts}
                        </select>
                        <select name="items[${idx}][medtime]" id="medtime_${idx}" class="form-select form-select-sm"
                            onchange="onBagSharedFieldChange(${idx}, 'medtime', this.value)">
                            ${timeOpts}
                        </select>
                    </td>
                    <td>
                        <div class="mb-1">
                            <label class="small text-muted d-block" style="font-size: 0.7rem;">เริ่มให้ยา:</label>
                            <input type="date" name="items[${idx}][or_start]" id="or_start_${idx}"
                                class="form-control form-control-sm" value="${item.or_start}"
                                onchange="updateDaysLabel(${idx})" required>
                        </div>
                        <div>
                            <label class="small text-muted d-block" style="font-size: 0.7rem;">สิ้นสุด:</label>
                            <input type="date" name="items[${idx}][or_stop]" id="or_stop_${idx}"
                                class="form-control form-control-sm" value="${item.or_stop}"
                                onchange="updateDaysLabel(${idx})" required>
                        </div>
                        <div class="text-center">
                            <span id="days_lbl_${idx}" class="badge bg-info-subtle text-dark border mt-1">-</span>
                        </div>
                    </td>
                </tr>
            `;
        });

        tbody.innerHTML = html;
        editItems.forEach((_, idx) => updateRowCalculations(idx));
    }

    const SUPPORTIVE_MASTER = @json($supportiveMaster->values());
    let editSupportive = @json($initialSupportive);

    const SUP_CATEGORIES = [
        { key: 'pre_med_antiemetic',       label: 'Pre-med (Antiemetics)' },
        { key: 'pre_med_hypersensitivity', label: 'Pre-med (Anti-HSR)' },
        { key: 'pre_hydration',            label: 'Pre-hydration' },
        { key: 'post_hydration',           label: 'Post-hydration' },
        { key: 'post_medication',          label: 'Post-medication (MESNA)' },
        { key: 'home_med',                 label: 'Home-medication' }
    ];

    function recalcPharmBsaGfr() {
        const wt  = parseFloat(document.getElementById('edit_wt')?.value || '0');
        const ht  = parseFloat(document.getElementById('edit_ht')?.value || '0');
        const scr = parseFloat(document.getElementById('edit_scr')?.value || '0');
        const age = parseFloat(document.getElementById('edit_age')?.value || '0');
        const sex = document.getElementById('edit_sex')?.value || 'M';

        if (wt > 0 && ht > 0) {
            const bsa = Math.sqrt((wt * ht) / 3600);
            const bsaEl = document.getElementById('edit_bsa');
            if (bsaEl) bsaEl.value = bsa.toFixed(2);
        }
        if (wt > 0 && age > 0 && scr > 0) {
            let gfr = ((140 - age) * wt) / (72 * scr);
            if (sex === 'F') gfr *= 0.85;
            const gfrEl = document.getElementById('edit_gfr');
            if (gfrEl) gfrEl.value = Math.max(1, gfr).toFixed(1);
        }
    }

    function syncSupportiveFromDom() {
        editSupportive.forEach((s, idx) => {
            const cEl = document.getElementById(`sup_cat_${idx}`);
            const nEl = document.getElementById(`sup_name_${idx}`);
            const dEl = document.getElementById(`sup_dose_${idx}`);
            const rEl = document.getElementById(`sup_route_${idx}`);
            const iEl = document.getElementById(`sup_inst_${idx}`);
            if (cEl) s.category = cEl.value;
            if (nEl) s.sm_name = nEl.value;
            if (dEl) s.dose = dEl.value;
            if (rEl) s.route = rEl.value;
            if (iEl) s.instruction = iEl.value;
        });
    }

    function addSupportiveRow(item = null) {
        syncSupportiveFromDom();
        editSupportive.push(item || {
            category: 'pre_med_antiemetic',
            sm_code: 'CUSTOM',
            sm_name: '',
            dose: '',
            route: 'IV',
            instruction: ''
        });
        renderSupportiveEditor();
    }

    function addSupportiveFromPreset() {
        const sel = document.getElementById('supPresetSelect');
        if (!sel || !sel.value) return;
        const found = SUPPORTIVE_MASTER.find(x => x.sm_code === sel.value);
        if (!found) return;
        addSupportiveRow({
            category: found.category,
            sm_code: found.sm_code,
            sm_name: found.sm_name,
            dose: found.default_dose || '',
            route: found.default_route || '',
            instruction: found.default_instruction || ''
        });
        sel.value = '';
    }

    function removeSupportiveRow(idx) {
        syncSupportiveFromDom();
        editSupportive.splice(idx, 1);
        renderSupportiveEditor();
    }

    function renderSupportiveEditor() {
        const tbody = document.getElementById('editSupportiveBody');
        if (!tbody) return;

        if (!editSupportive || editSupportive.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center py-3 text-muted">ยังไม่มีรายการยาสนับสนุน/สารน้ำร่วมรักษา — กดปุ่มด้านบนเพื่อเพิ่มได้ทันที</td></tr>';
            return;
        }

        let html = '';
        editSupportive.forEach((s, idx) => {
            const catOpts = SUP_CATEGORIES.map(c =>
                `<option value="${c.key}" ${s.category === c.key ? 'selected' : ''}>${c.label}</option>`
            ).join('');

            html += `
                <tr>
                    <td>
                        <input type="hidden" name="supportive[${idx}][sm_code]" value="${escapeAttr(s.sm_code || 'CUSTOM')}">
                        <select name="supportive[${idx}][category]" id="sup_cat_${idx}" class="form-select form-select-sm">
                            ${catOpts}
                        </select>
                    </td>
                    <td>
                        <input type="text" name="supportive[${idx}][sm_name]" id="sup_name_${idx}"
                               class="form-control form-control-sm fw-semibold" value="${escapeAttr(s.sm_name)}"
                               placeholder="ชื่อยา / สารน้ำ" required>
                    </td>
                    <td>
                        <input type="text" name="supportive[${idx}][dose]" id="sup_dose_${idx}"
                               class="form-control form-control-sm" value="${escapeAttr(s.dose)}"
                               placeholder="เช่น 8 mg, 500 mL">
                    </td>
                    <td>
                        <input type="text" name="supportive[${idx}][route]" id="sup_route_${idx}"
                               class="form-control form-control-sm" value="${escapeAttr(s.route)}"
                               placeholder="IV / PO">
                    </td>
                    <td>
                        <input type="text" name="supportive[${idx}][instruction]" id="sup_inst_${idx}"
                               class="form-control form-control-sm" value="${escapeAttr(s.instruction)}"
                               placeholder="คำแนะนำ / เวลาให้ยา">
                    </td>
                    <td class="text-center">
                        <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="removeSupportiveRow(${idx})" title="ลบรายการนี้">
                            <i class="bi bi-trash"></i>
                        </button>
                    </td>
                </tr>
            `;
        });
        tbody.innerHTML = html;
    }

    const PHARM_CDS_BAG_VOLS = [50, 100, 250, 500, 1000];
    function pickPharmCdsVol(dose, minC, maxC, dir) {
        const list = dir === 'down' ? [...PHARM_CDS_BAG_VOLS].reverse() : PHARM_CDS_BAG_VOLS;
        for (const v of list) {
            const c = dose / v;
            if ((maxC === null || c <= maxC) && (minC === null || c >= minC)) return v;
        }
        if (dir === 'up' && maxC > 0) return Math.max(50, Math.ceil((dose / maxC) / 50) * 50);
        if (dir === 'down' && minC > 0) return Math.max(50, Math.floor((dose / minC) / 50) * 50);
        return 250;
    }

    let lastPharmCdsKey = '';
    let pharmCdsTimer = null;
    let currentPharmHardStops = [];

    function evaluatePharmCdsAll(forcePopup = false) {
        const panel = document.getElementById('pharmCdsPanel');
        const saveBtn = document.getElementById('saveEditBtn');
        if (!panel) return;

        let hardStops = [];

        editItems.forEach((item, idx) => {
            const medEl  = document.getElementById(`medcode_${idx}`);
            const doseEl = document.getElementById(`meddose_${idx}`);
            const solEl  = document.getElementById(`soln_${idx}`);
            const volEl  = document.getElementById(`solvol_${idx}`);

            const medCode = medEl ? medEl.value : item.medcode;
            const med = MEDS_LIST.find(m => m.dg_code === medCode);
            if (!med) return;

            const dose   = doseEl ? (parseFloat(doseEl.value) || 0) : (parseFloat(item.meddose) || 0);
            const sol    = solEl ? String(solEl.value || '').toUpperCase().trim() : String(item.soln || '').toUpperCase().trim();
            const solVol = volEl ? (parseFloat(volEl.value) || 0) : (parseFloat(item.solvol) || 0);
            const conc   = parseFloat(med.dg_conc) || 1;
            const workVol = dose > 0 ? (dose / conc) : 0;

            if (dose <= 0) return;

            if (med.dg_forbidden_sol && sol && sol !== 'NONE') {
                const forbid = String(med.dg_forbidden_sol).split(',').map(s => s.trim().toUpperCase()).filter(Boolean);
                if (forbid.includes(sol)) {
                    const recSol = med.dg_rec_sol || 'D5W';
                    hardStops.push({
                        idx,
                        key: `${idx}:${med.dg_code}:sol:${sol}`,
                        fixType: 'sol',
                        fixVal: recSol,
                        drug: `[${med.dg_code}] ${med.dg_name}`,
                        msg: `ห้ามผสมในสารน้ำ ${sol} เด็ดขาด (Incompatible!)` + (med.dg_stability_note ? ` — ${med.dg_stability_note}` : ''),
                        fixHtml: `<button type="button" class="btn btn-sm btn-danger text-white fw-bold ms-2" onclick="fixPharmCdsSol(${idx}, '${recSol}')"><i class="bi bi-magic me-1"></i>ปรับเป็น ${recSol} ทันที</button>`
                    });
                }
            }

            const totalVol = solVol + workVol;
            if (sol !== 'NONE' && totalVol > 0) {
                const finalConc = dose / totalVol;
                const minC = med.dg_min_conc !== null && med.dg_min_conc !== '' ? parseFloat(med.dg_min_conc) : null;
                const maxC = med.dg_max_conc !== null && med.dg_max_conc !== '' ? parseFloat(med.dg_max_conc) : null;

                if (maxC !== null && finalConc > maxC) {
                    const recVol = pickPharmCdsVol(dose, minC, maxC, 'up');
                    hardStops.push({
                        idx,
                        key: `${idx}:${med.dg_code}:max:${recVol}`,
                        fixType: 'vol',
                        fixVal: recVol,
                        drug: `[${med.dg_code}] ${med.dg_name}`,
                        msg: `ความเข้มข้นสูงเกินเกณฑ์คงตัว: ปัจจุบัน <strong>${finalConc.toFixed(2)} mg/mL</strong> (สูงสุดไม่เกิน ${maxC} mg/mL เสี่ยงตกตะกอน)`,
                        fixHtml: `<button type="button" class="btn btn-sm btn-danger text-white fw-bold ms-2" onclick="fixPharmCdsVol(${idx}, ${recVol})"><i class="bi bi-magic me-1"></i>ปรับสารน้ำเป็น ${recVol} mL ทันที</button>`
                    });
                } else if (minC !== null && finalConc < minC) {
                    const recVol = pickPharmCdsVol(dose, minC, maxC, 'down');
                    hardStops.push({
                        idx,
                        key: `${idx}:${med.dg_code}:min:${recVol}`,
                        fixType: 'vol',
                        fixVal: recVol,
                        drug: `[${med.dg_code}] ${med.dg_name}`,
                        msg: `เจือจางเกินเกณฑ์คงตัว: ปัจจุบัน <strong>${finalConc.toFixed(2)} mg/mL</strong> (ต่ำสุดไม่น้อยกว่า ${minC} mg/mL)`,
                        fixHtml: `<button type="button" class="btn btn-sm btn-danger text-white fw-bold ms-2" onclick="fixPharmCdsVol(${idx}, ${recVol})"><i class="bi bi-magic me-1"></i>ปรับสารน้ำเป็น ${recVol} mL ทันที</button>`
                    });
                }
            }
        });

        currentPharmHardStops = hardStops;

        let html = '';
        if (hardStops.length > 0) {
            html += `<div class="alert alert-danger border-danger border-2 shadow-sm mb-2">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
                    <div class="fw-bold fs-6"><i class="bi bi-sign-stop-fill me-1"></i>HARD STOP: พบความไม่เข้ากันของสารน้ำหรือความเข้มข้นเกินเกณฑ์คงตัว (ไม่สามารถบันทึกได้จนกว่าจะแก้ไข)</div>
                    <button type="button" class="btn btn-sm btn-success fw-bold" onclick="fixAllPharmCds()"><i class="bi bi-magic me-1"></i>ปรับแก้ทั้งหมดอัตโนมัติ</button>
                </div>
                <ul class="mb-0 ps-3 small">${hardStops.map(h => `<li class="mb-1"><strong>${h.drug}:</strong> ${h.msg} ${h.fixHtml}</li>`).join('')}</ul>
            </div>`;
        }

        if (html !== '') {
            panel.innerHTML = html;
            panel.classList.remove('d-none');
        } else {
            panel.innerHTML = '';
            panel.classList.add('d-none');
        }

        if (saveBtn) {
            saveBtn.disabled = hardStops.length > 0;
            if (hardStops.length > 0) {
                saveBtn.classList.remove('btn-success');
                saveBtn.classList.add('btn-danger');
                saveBtn.innerHTML = '<i class="bi bi-sign-stop-fill me-1"></i> ไม่สามารถบันทึกได้ (กรุณาแก้สารน้ำ/ความเข้มข้น)';
            } else {
                saveBtn.classList.remove('btn-danger');
                saveBtn.classList.add('btn-success');
                saveBtn.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i> บันทึกการแก้ไขคำสั่งยาทั้งหมด';
            }
        }

        const modalEl = document.getElementById('pharmCdsModal');
        const modalBody = document.getElementById('pharmCdsModalBody');
        const newKey = hardStops.map(h => h.key).join('|');
        if (hardStops.length > 0 && modalEl && modalBody) {
            modalBody.innerHTML = `
                <div class="alert alert-danger bg-danger-subtle text-danger-emphasis border-danger mb-0">
                    <div class="fw-bold mb-2">พบรายการยาที่ไม่ผ่านเกณฑ์ความปลอดภัย ${hardStops.length} รายการ:</div>
                    <ul class="mb-0 ps-3">
                        ${hardStops.map(h => `<li class="mb-2"><strong>${h.drug}:</strong> ${h.msg}<div class="mt-1">${h.fixHtml}</div></li>`).join('')}
                    </ul>
                </div>`;
            if (forcePopup || newKey !== lastPharmCdsKey) {
                lastPharmCdsKey = newKey;
                const bsModal = bootstrap.Modal.getOrCreateInstance(modalEl);
                bsModal.show();
            }
        } else {
            lastPharmCdsKey = '';
            if (modalEl) {
                const bsModal = bootstrap.Modal.getInstance(modalEl);
                if (bsModal) bsModal.hide();
            }
        }
    }

    function fixPharmCdsSol(idx, recSol) {
        const el = document.getElementById(`soln_${idx}`);
        if (el) {
            el.value = recSol;
            el.dispatchEvent(new Event('change', { bubbles: true }));
        }
        evaluatePharmCdsAll(false);
    }

    function fixPharmCdsVol(idx, recVol) {
        const el = document.getElementById(`solvol_${idx}`);
        if (el) {
            el.value = recVol;
            el.dispatchEvent(new Event('input', { bubbles: true }));
        }
        evaluatePharmCdsAll(false);
    }

    function fixAllPharmCds() {
        const list = [...currentPharmHardStops];
        list.forEach(h => {
            if (h.fixType === 'sol') fixPharmCdsSol(h.idx, h.fixVal);
            else if (h.fixType === 'vol') fixPharmCdsVol(h.idx, h.fixVal);
        });
        evaluatePharmCdsAll(false);
    }

    document.addEventListener('DOMContentLoaded', function () {
        renderEditTable();
        renderSupportiveEditor();
        evaluatePharmCdsAll(false);
        const form = document.getElementById('pharmEditOrderForm');
        form?.addEventListener('change', () => {
            clearTimeout(pharmCdsTimer);
            evaluatePharmCdsAll(false);
        });
        form?.addEventListener('input', () => {
            clearTimeout(pharmCdsTimer);
            pharmCdsTimer = setTimeout(() => evaluatePharmCdsAll(false), 450);
        });
    });
</script>
@endsection
