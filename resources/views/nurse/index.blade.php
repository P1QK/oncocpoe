@extends('layouts.app')

@section('title', 'ระบบพยาบาล - บริหารยาเคมีบำบัด')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h4 class="fw-bold text-info mb-1">
            <i class="bi bi-clipboard2-pulse-fill me-2"></i>ระบบพยาบาล: ตรวจสอบและบริหารยาเคมีบำบัดรายวัน (Nurse Station)
        </h4>
        <small class="text-secondary">
            แสดง <strong>เฉพาะรายการยาที่ให้ตรงวัน</strong>
            (ประจำวันที่ <strong class="text-dark">{{ \Carbon\Carbon::parse($selectedDate)->format('d/m/Y') }}</strong> &mdash; ไม่แสดงรายการยาของวันถัดไป)
            จัดกลุ่มตามผู้ป่วยพร้อมรายการยาย่อยด้านใต้
        </small>
    </div>
    <div>
        <span class="badge bg-info text-dark fs-6 px-3 py-2 shadow-sm">
            <i class="bi bi-calendar-check-fill me-1"></i>
            วันที่ให้ยา: {{ \Carbon\Carbon::parse($selectedDate)->format('d/m/Y') }}
            @if($selectedDate === today()->format('Y-m-d'))
                (วันนี้)
            @endif
        </span>
    </div>
</div>

<!-- สรุปสถิติประจำวันที่เลือก -->
<div class="row g-3 mb-4">
    <div class="col-md col-6">
        <div class="card card-medical bg-white p-3 border-start border-4 border-dark">
            <div class="small text-secondary">ผู้ป่วยวันนี้ (ราย)</div>
            <div class="fs-3 fw-bold text-dark">{{ $stats['patients_today'] }}</div>
        </div>
    </div>
    <div class="col-md col-6">
        <div class="card card-medical bg-white p-3 border-start border-4 border-secondary">
            <div class="small text-secondary">รายการยารวม (โดส)</div>
            <div class="fs-3 fw-bold text-secondary">{{ $stats['today_doses'] }}</div>
        </div>
    </div>
    <div class="col-md col-6">
        <div class="card card-medical bg-white p-3 border-start border-4 border-info">
            <div class="small text-secondary">เตรียมยาแล้วรอส่ง</div>
            <div class="fs-3 fw-bold text-info">{{ $stats['ready_to_send'] }}</div>
        </div>
    </div>
    <div class="col-md col-6">
        <div class="card card-medical bg-white p-3 border-start border-4" style="border-left-color: #7c3aed !important;">
            <div class="small text-secondary">ส่งยาให้หอผู้ป่วยแล้ว</div>
            <div class="fs-3 fw-bold" style="color: #7c3aed;">{{ $stats['in_transit'] }}</div>
        </div>
    </div>
    <div class="col-md col-12">
        <div class="card card-medical bg-white p-3 border-start border-4 border-success">
            <div class="small text-secondary">รับยา/บริหารยาแล้ว</div>
            <div class="fs-3 fw-bold text-success">{{ $stats['delivered'] }}</div>
        </div>
    </div>
</div>

<!-- ตัวกรอง -->
<div class="card card-medical bg-white mb-4">
    <div class="card-body py-3">
        <form method="GET" action="{{ route('nurse.index') }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-bold text-secondary mb-1">ค้นหาผู้ป่วย (HN / ชื่อ-นามสกุล):</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" value="{{ request('search') }}" placeholder="ระบุ HN หรือ ชื่อ-นามสกุลผู้ป่วย...">
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold text-secondary mb-1">หอผู้ป่วย (Ward):</label>
                <select name="ward" class="form-select" onchange="this.form.submit()">
                    <option value="">-- ทุกหอผู้ป่วย --</option>
                    @foreach($wards as $w)
                        <option value="{{ $w->wd_code }}" {{ $selectedWard == $w->wd_code ? 'selected' : '' }}>
                            [{{ $w->wd_code }}] {{ $w->wd_name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold text-secondary mb-1">วันที่ให้ยา (แสดงเฉพาะตรงวัน):</label>
                <input type="date" name="date" class="form-control fw-bold border-info" value="{{ $selectedDate }}" onchange="this.form.submit()">
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-info text-dark fw-semibold w-100">
                    <i class="bi bi-funnel-fill me-1"></i> กรองข้อมูล
                </button>
                <a href="{{ route('nurse.index') }}" class="btn btn-outline-secondary" title="กลับสู่วันนี้">วันนี้</a>
            </div>
        </form>
    </div>
</div>

<!-- รายการผู้ป่วย (แสดงเฉพาะข้อมูลผู้ป่วยและหอผู้ป่วย + ปุ่มเปิด/ซ่อนรายการยา) -->
@if($patientsGroup->isNotEmpty())
    <div class="d-flex justify-content-between align-items-center mb-2">
        <div class="small fw-bold text-secondary">
            <i class="bi bi-people-fill text-info me-1"></i>รายชื่อผู้ป่วยที่ได้รับยาวันนี้ ({{ $patientsGroup->count() }} ราย) &mdash; คลิกปุ่ม <strong>"แสดงรายการยา"</strong> เพื่อดูรายละเอียดและยืนยันการให้ยา
        </div>
        <div class="d-flex gap-1">
            <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" onclick="toggleAllPatientMeds(true)">
                <i class="bi bi-arrows-expand me-1"></i>ขยายทั้งหมด
            </button>
            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" onclick="toggleAllPatientMeds(false)">
                <i class="bi bi-arrows-collapse me-1"></i>ย่อทั้งหมด
            </button>
        </div>
    </div>
@endif

@forelse($patientsGroup as $patIndex => $patient)
    @php
        $cardBorderClass = $patient->all_sent
            ? 'border-success'
            : ($patient->all_dispatched ? '' : 'border-info');
        $cardBorderStyle = (!$patient->all_sent && $patient->all_dispatched)
            ? 'border-top-color: #7c3aed !important;'
            : '';
    @endphp
    <div class="card card-medical bg-white mb-3 border-top border-4 {{ $cardBorderClass }}" style="{{ $cardBorderStyle }}">
        <!-- ส่วนหัวข้อมูลผู้ป่วย: HN, ชื่อ-นามสกุล, หอผู้ป่วย, รายละเอียดผู้ป่วย และปุ่มแสดงรายการยา -->
        <div class="card-header bg-light py-3 px-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <span class="badge bg-dark fs-6 px-3 py-2">
                        <i class="bi bi-person-vcard me-1"></i> HN: {{ $patient->or_hn }}
                    </span>
                    <h5 class="fw-bold text-dark mb-0 me-2">
                        {{ $patient->or_patname }}
                    </h5>
                    <span class="badge bg-secondary-subtle text-dark border px-2 py-1">
                        <i class="bi bi-hospital me-1"></i> หอผู้ป่วย: {{ $patient->ward_name }}
                    </span>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">
                        Regimen: {{ $patient->or_reg_code }} (Cycle #{{ $patient->or_cycle }})
                    </span>
                </div>

                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <button type="button"
                            class="btn btn-sm btn-primary fw-bold shadow-sm nurse-toggle-meds-btn"
                            data-bs-toggle="collapse"
                            data-bs-target="#patientMeds_{{ $patIndex }}"
                            aria-expanded="false"
                            aria-controls="patientMeds_{{ $patIndex }}">
                        <i class="bi bi-capsule-pill me-1"></i> แสดงรายการยา ({{ $patient->doses_count }} รายการ)
                        <i class="bi bi-chevron-down ms-1"></i>
                    </button>

                    @if($patient->all_sent)
                        <span class="badge bg-success px-3 py-2">
                            <i class="bi bi-check-circle-fill me-1"></i> บริหารยาครบแล้ว ({{ $patient->send_count }}/{{ $patient->doses_count }})
                        </span>
                    @elseif($patient->all_dispatched)
                        <span class="badge text-white px-3 py-2 shadow-sm" style="background-color: #7c3aed;">
                            <i class="bi bi-truck me-1"></i> ส่งยาให้หอผู้ป่วยแล้ว
                            @if($patient->dispatched_at)
                                ({{ \Carbon\Carbon::parse($patient->dispatched_at)->format('H:i น.') }})
                            @endif
                        </span>
                        <form method="POST" action="{{ route('nurse.acknowledge') }}" class="d-inline"
                              onsubmit="return confirm('ยืนยันการรับยาและบริหารยาครบทุกรายการของ {{ $patient->or_patname }} (HN: {{ $patient->or_hn }}) ประจำวันที่ {{ \Carbon\Carbon::parse($selectedDate)->format('d/m/Y') }} ใช่หรือไม่?');">
                            @csrf
                            <input type="hidden" name="or_id" value="{{ $patient->or_id }}">
                            <input type="hidden" name="or_daterec" value="{{ $selectedDate }}">
                            <button type="submit" class="btn btn-sm btn-success fw-semibold shadow-sm">
                                <i class="bi bi-check2-all me-1"></i> ยืนยันรับ/ให้ยาครบทุกรายการ
                            </button>
                        </form>
                    @elseif($patient->prep_count === $patient->doses_count)
                        <span class="badge bg-info text-dark px-3 py-2" title="ห้องยาเตรียมยาเสร็จแล้ว รอจัดส่ง">
                            <i class="bi bi-box-seam-fill me-1"></i> เตรียมยาแล้วรอส่ง
                        </span>
                    @else
                        <span class="badge bg-warning text-dark px-3 py-2" title="เภสัชกรกำลังเตรียมยาและยังไม่ได้ส่งมายังหอผู้ป่วย">
                            <i class="bi bi-hourglass-split me-1"></i> กำลังเตรียมยา (รอห้องยาส่งยา)
                        </span>
                    @endif
                </div>
            </div>

            <!-- ข้อมูลทางคลินิกเสริมของผู้ป่วย -->
            <div class="mt-2 pt-2 border-top d-flex flex-wrap gap-3 small text-secondary">
                <span><strong>เลขที่คำสั่ง (Order ID):</strong> {{ $patient->or_id }}</span>
                @if($patient->or_age)
                    <span><strong>อายุ/เพศ:</strong> {{ $patient->or_age }} ปี ({{ $patient->or_sex === 'F' ? 'หญิง' : 'ชาย' }})</span>
                @endif
                @if($patient->or_wt && $patient->or_ht)
                    <span><strong>น้ำหนัก/ส่วนสูง:</strong> {{ number_format($patient->or_wt, 1) }} kg / {{ number_format($patient->or_ht, 0) }} cm</span>
                @endif
                @if($patient->or_bsa)
                    <span><strong>BSA:</strong> <span class="text-primary fw-bold">{{ number_format($patient->or_bsa, 2) }} m&sup2;</span></span>
                @endif
                @if($patient->or_gfr)
                    <span><strong>GFR:</strong> <span class="text-success fw-bold">{{ number_format($patient->or_gfr, 1) }} mL/min</span></span>
                @endif
                @if($patient->or_doctor_name)
                    <span><strong>แพทย์ผู้สั่ง:</strong> {{ $patient->or_doctor_name }}</span>
                @endif
            </div>
        </div>

        <!-- ส่วนรายการยาทั้งหมด (ซ่อนไว้เป็นค่าเริ่มต้น เปิดเมื่อคลิกปุ่ม "แสดงรายการยา") -->
        <div class="collapse patient-meds-collapse" id="patientMeds_{{ $patIndex }}">

        <!-- แถบแสดงรายการ Pre-medication ที่ต้องให้ก่อนเริ่มยาเคมีบำบัด -->
        @if(isset($patient->pre_meds) && $patient->pre_meds->isNotEmpty())
            <div class="px-4 py-2 bg-info-subtle border-bottom">
                <div class="d-flex align-items-start flex-wrap gap-2 small">
                    <span class="fw-bold text-dark text-nowrap mt-1">
                        <i class="bi bi-shield-plus text-primary me-1"></i>Pre-medication (ให้ก่อนเริ่มยาเคมีบำบัด):
                    </span>
                    <div class="d-flex flex-wrap gap-1">
                        @foreach($patient->pre_meds as $pm)
                            <span class="badge bg-white text-dark border {{ $pm->category === 'pre_med_hypersensitivity' ? 'border-warning' : 'border-primary' }} px-2 py-1 text-start" title="{{ $pm->instruction }}">
                                <strong class="{{ $pm->category === 'pre_med_hypersensitivity' ? 'text-warning-emphasis' : 'text-primary' }}">{{ $pm->sm_name }}</strong>
                                {{ $pm->dose }}
                                @if($pm->route)({{ $pm->route }})@endif
                                @if($pm->instruction)
                                    <span class="text-secondary fw-normal">&mdash; {{ $pm->instruction }}</span>
                                @endif
                            </span>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        <!-- แถบแสดงรายการ Pre-hydration (สารน้ำก่อนเริ่มยาเคมีบำบัด) -->
        @if(isset($patient->pre_hydrations) && $patient->pre_hydrations->isNotEmpty())
            <div class="px-4 py-2 bg-primary-subtle border-bottom">
                <div class="d-flex align-items-start flex-wrap gap-2 small">
                    <span class="fw-bold text-primary text-nowrap mt-1">
                        <i class="bi bi-droplet-fill me-1"></i>Pre-hydration (ให้สารน้ำก่อนเริ่มยาเคมีบำบัด):
                    </span>
                    <div class="d-flex flex-wrap gap-1">
                        @foreach($patient->pre_hydrations as $ph)
                            <span class="badge bg-white text-dark border border-primary px-2 py-1 text-start" title="{{ $ph->instruction }}">
                                <strong class="text-primary">{{ $ph->sm_name }}</strong>
                                {{ $ph->dose }}
                                @if($ph->route)({{ $ph->route }})@endif
                                @if($ph->instruction)
                                    <span class="text-secondary fw-normal">&mdash; {{ $ph->instruction }}</span>
                                @endif
                            </span>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        <!-- รายการยาย่อยใต้ชื่อผู้ป่วย (เฉพาะยาที่ให้ตรงวันที่เลือก) -->
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small">
                        <tr>
                            <th class="ps-4" style="width: 70px;">ลำดับ</th>
                            <th>รายการยาย่อย &amp; ขนาดยา</th>
                            <th>สารน้ำ &amp; ปริมาตรรวม</th>
                            <th>วิธีบริหารยา / เวลา</th>
                            <th class="text-center">วันในคอร์ส (ตรงวัน)</th>
                            <th>ข้อควรระวัง (High-Alert)</th>
                            <th class="text-center">สถานะยา</th>
                            <th class="text-end pe-4">ยืนยันรับ/ให้ยา</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($patient->items as $idx => $rec)
                            <tr>
                                <td class="ps-4">
                                    <span class="badge bg-secondary rounded-pill">#{{ $rec->or_orderno }}</span>
                                </td>
                                <td>
                                    <div class="fw-bold text-danger">
                                        [{{ $rec->or_medcode }}] {{ optional($rec->medication)->dg_name ?? $rec->or_medcode }}
                                        @if($rec->or_bag_group)
                                            <span class="badge text-white ms-1" style="background-color: #7c3aed; font-size: 0.72rem;">
                                                <i class="bi bi-layers-fill me-1"></i>ผสมรวม {{ $rec->or_bag_group }}
                                            </span>
                                        @endif
                                    </div>
                                    <span class="badge bg-danger-subtle text-danger fs-6 mt-1">
                                        {{ number_format($rec->or_meddose, 2) }} {{ optional($rec->unit)->un_unit ?? 'mg' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ optional($rec->solution)->so_name ?? $rec->or_soln }} ({{ number_format($rec->or_solvol, 0) }} mL)</div>
                                    <small class="text-muted">
                                        ดูดยา: {{ number_format($rec->or_working, 2) }} mL |
                                        ปริมาตรรวม: <strong>{{ number_format($rec->or_totalvol, 2) }} mL</strong>
                                    </small>
                                    @if(!empty($rec->or_additives) && is_array($rec->or_additives))
                                        <div class="mt-1 d-flex flex-wrap gap-1">
                                            @foreach($rec->or_additives as $ad)
                                                <span class="badge bg-info-subtle text-dark border border-info-subtle" style="font-size: 0.72rem;">
                                                    + {{ $ad['name'] ?? '' }}
                                                    @if(!empty($ad['dose'])) {{ $ad['dose'] }} {{ $ad['unit'] ?? '' }}@endif
                                                    @if(!empty($ad['vol_ml']) && (float)$ad['vol_ml'] > 0) ({{ $ad['vol_ml'] }} mL)@endif
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ optional($rec->route)->rt_name ?? $rec->or_medroute }}</div>
                                    <small class="fw-bold text-primary">
                                        <i class="bi bi-clock me-1"></i>{{ optional($rec->timing)->tm_time ?? $rec->or_medtime }}
                                    </small>
                                </td>
                                <td class="text-center">
                                    <div class="fw-bold text-primary">{{ \Carbon\Carbon::parse($rec->or_daterec)->format('d/m/Y') }}</div>
                                    <span class="badge bg-light text-dark border">{{ $rec->or_text }}</span>
                                </td>
                                <td>
                                    <small class="text-danger">{{ optional($rec->medication)->dg_precaution ?? '-' }}</small>
                                </td>
                                <td class="text-center">
                                    @if($rec->or_send == 1)
                                        <span class="badge bg-success"><i class="bi bi-check-circle-fill me-1"></i>บริหารยาแล้ว</span>
                                        <div class="small text-dark mt-1" style="font-size: 0.72rem; line-height: 1.3;">
                                            @if($rec->or_administered_at)
                                                <div><strong>เริ่ม:</strong> {{ \Carbon\Carbon::parse($rec->or_administered_at)->format('H:i น.') }}</div>
                                            @endif
                                            @if($rec->or_admin_end_at)
                                                <div class="text-success"><strong>จบ:</strong> {{ \Carbon\Carbon::parse($rec->or_admin_end_at)->format('H:i น.') }}</div>
                                            @endif
                                            @if($rec->or_administered_by)
                                                <div class="text-secondary">{{ $rec->or_administered_by }}</div>
                                            @endif
                                            @if($rec->or_admin_note)
                                                <div class="text-primary fst-italic" title="{{ $rec->or_admin_note }}">{{ \Illuminate\Support\Str::limit($rec->or_admin_note, 28) }}</div>
                                            @endif
                                        </div>
                                    @elseif(($rec->or_dispatch ?? 0) == 1)
                                        <span class="badge text-white" style="background-color: #7c3aed;">
                                            <i class="bi bi-truck me-1"></i>ส่งยาให้หอผู้ป่วยแล้ว
                                        </span>
                                        @if($rec->or_dispatched_at)
                                            <div class="small text-muted mt-1" style="font-size: 0.72rem;">
                                                ส่งออก {{ \Carbon\Carbon::parse($rec->or_dispatched_at)->format('H:i น.') }}
                                            </div>
                                        @endif
                                    @elseif($rec->or_prep == 1)
                                        <span class="badge bg-info text-dark">
                                            <i class="bi bi-box-seam-fill me-1"></i>เตรียมยาแล้วรอส่ง
                                        </span>
                                        @if($rec->or_prepared_at)
                                            <div class="small text-muted mt-1" style="font-size: 0.72rem;">
                                                เสร็จ {{ \Carbon\Carbon::parse($rec->or_prepared_at)->format('H:i น.') }}
                                            </div>
                                        @endif
                                    @else
                                        <span class="badge bg-warning text-dark">
                                            <i class="bi bi-hourglass-split me-1"></i>กำลังเตรียมยา
                                        </span>
                                    @endif
                                </td>
                                <td class="text-end pe-4">
                                    @php
                                        $startVal = $rec->or_administered_at ? \Carbon\Carbon::parse($rec->or_administered_at)->format('H:i') : '';
                                        $endVal   = $rec->or_admin_end_at ? \Carbon\Carbon::parse($rec->or_admin_end_at)->format('H:i') : '';
                                        $drugLabel = optional($rec->medication)->dg_name ?? $rec->or_medcode;
                                    @endphp
                                    @if($rec->or_send == 0)
                                        @if((int) ($rec->or_dispatch ?? 0) === 1)
                                            <button type="button" class="btn btn-sm btn-outline-success fw-semibold"
                                                    onclick="openAdminTimeModal('{{ $rec->or_id }}', '{{ $rec->or_daterec }}', '{{ $rec->or_orderno }}', '{{ addslashes($patient->or_patname) }}', '{{ addslashes($drugLabel) }}', '', '', '')">
                                                <i class="bi bi-check2-circle me-1"></i> ยืนยันให้ยา
                                            </button>
                                        @else
                                            <button type="button" class="btn btn-sm btn-outline-secondary" disabled
                                                    title="เภสัชกรยังไม่ได้เลือกส่งยารายการนี้มายังหอผู้ป่วย">
                                                <i class="bi bi-lock-fill me-1"></i> รอห้องยาส่งยา
                                            </button>
                                        @endif
                                    @else
                                        <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size: 0.75rem;"
                                                onclick="openAdminTimeModal('{{ $rec->or_id }}', '{{ $rec->or_daterec }}', '{{ $rec->or_orderno }}', '{{ addslashes($patient->or_patname) }}', '{{ addslashes($drugLabel) }}', '{{ $startVal }}', '{{ $endVal }}', '{{ addslashes($rec->or_admin_note ?? '') }}')">
                                            <i class="bi bi-clock-history me-1"></i> ปรับเวลาเริ่ม–จบ
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- แถบแสดงรายการ Post-medication (เช่น MESNA 0-3-6 ชม.) ใต้ตารางยาเคมีบำบัด -->
        @if(isset($patient->post_meds) && $patient->post_meds->isNotEmpty())
            <div class="px-4 py-2 border-top" style="background-color: #f3e8ff;">
                <div class="d-flex align-items-start flex-wrap gap-2 small">
                    <span class="fw-bold text-nowrap mt-1" style="color: #5b21b6;">
                        <i class="bi bi-clock-history me-1"></i>Post-medication (หลัง/ระหว่างให้เคมีบำบัด):
                    </span>
                    <div class="d-flex flex-wrap gap-1">
                        @foreach($patient->post_meds as $pm)
                            <span class="badge bg-white text-dark border px-2 py-1 text-start" style="border-color: #6f42c1 !important;" title="{{ $pm->instruction }}">
                                <strong style="color: #5b21b6;">{{ $pm->sm_name }}</strong>
                                <span class="text-danger fw-bold">{{ $pm->dose }}</span>
                                @if($pm->route)({{ $pm->route }})@endif
                                @if($pm->instruction)
                                    <span class="text-secondary fw-normal">&mdash; {{ $pm->instruction }}</span>
                                @endif
                            </span>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        <!-- แถบแสดงรายการ Post-hydration (สารน้ำหลังให้ยาเคมีบำบัด) -->
        @if(isset($patient->post_hydrations) && $patient->post_hydrations->isNotEmpty())
            <div class="px-4 py-2 bg-success-subtle border-top">
                <div class="d-flex align-items-start flex-wrap gap-2 small">
                    <span class="fw-bold text-success-emphasis text-nowrap mt-1">
                        <i class="bi bi-droplet-half text-success me-1"></i>Post-hydration (ให้สารน้ำหลังเคมีบำบัด):
                    </span>
                    <div class="d-flex flex-wrap gap-1">
                        @foreach($patient->post_hydrations as $poh)
                            <span class="badge bg-white text-dark border border-success px-2 py-1 text-start" title="{{ $poh->instruction }}">
                                <strong class="text-success">{{ $poh->sm_name }}</strong>
                                {{ $poh->dose }}
                                @if($poh->route)({{ $poh->route }})@endif
                                @if($poh->instruction)
                                    <span class="text-secondary fw-normal">&mdash; {{ $poh->instruction }}</span>
                                @endif
                            </span>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        <!-- แถบแสดงรายการ Home-medication (ยากลับบ้าน) -->
        @if(isset($patient->home_meds) && $patient->home_meds->isNotEmpty())
            <div class="px-4 py-2 bg-warning-subtle border-top">
                <div class="d-flex align-items-start flex-wrap gap-2 small">
                    <span class="fw-bold text-dark text-nowrap mt-1">
                        <i class="bi bi-house-heart-fill text-warning me-1"></i>Home-medication (ยากลับบ้าน):
                    </span>
                    <div class="d-flex flex-wrap gap-1">
                        @foreach($patient->home_meds as $hm)
                            <span class="badge bg-white text-dark border border-warning px-2 py-1 text-start" title="{{ $hm->instruction }}">
                                <strong class="text-dark">{{ $hm->sm_name }}</strong>
                                {{ $hm->dose }}
                                @if($hm->route)({{ $hm->route }})@endif
                                @if($hm->instruction)
                                    <span class="text-secondary fw-normal">&mdash; {{ $hm->instruction }}</span>
                                @endif
                            </span>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif
        </div><!-- /.patient-meds-collapse -->
    </div>
@empty
    <div class="card card-medical bg-white">
        <div class="card-body text-center py-5 text-secondary">
            <i class="bi bi-calendar2-x fs-1 d-block mb-2 opacity-50"></i>
            <h6 class="fw-bold text-dark">ไม่มีรายการยาเคมีบำบัดที่ต้องให้ในวันที่ {{ \Carbon\Carbon::parse($selectedDate)->format('d/m/Y') }}</h6>
            <div class="small">
                ระบบแสดงเฉพาะยาที่ให้ตรงกับวันที่เลือกเท่านั้น (ไม่แสดงรายการยาของวันถัดไป)
                หากต้องการตรวจสอบวันอื่น สามารถเลือกวันที่จากตัวกรองด้านบนได้
            </div>
        </div>
    </div>
@endforelse
<!-- Modal บันทึก/ปรับเวลาเริ่ม–สิ้นสุดการบริหารยาจริง (พยาบาล) -->
<div class="modal fade" id="adminTimeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-success">
            <form method="POST" action="{{ route('nurse.acknowledge') }}">
                @csrf
                <input type="hidden" name="or_id" id="adm_or_id">
                <input type="hidden" name="or_daterec" id="adm_or_daterec">
                <input type="hidden" name="or_orderno" id="adm_or_orderno">

                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title fw-bold">
                        <i class="bi bi-clock-history me-2"></i>บันทึกเวลาเริ่ม &ndash; สิ้นสุดการให้ยา (5 Rights)
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-light border small mb-3">
                        <div><strong>ผู้ป่วย:</strong> <span id="adm_patname" class="text-dark fw-bold">-</span></div>
                        <div><strong>รายการยา:</strong> <span id="adm_drugname" class="text-danger fw-bold">-</span></div>
                    </div>

                    <div class="row g-3">
                        <div class="col-6">
                            <label class="form-label fw-bold text-primary small">เวลาเริ่มให้ยาจริง (Start Time) <span class="text-danger">*</span></label>
                            <input type="time" name="admin_start_time" id="adm_start_time" class="form-control form-control-lg fw-bold text-center" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-bold text-success small">เวลาสิ้นสุดการให้ยา (End Time)</label>
                            <input type="time" name="admin_end_time" id="adm_end_time" class="form-control form-control-lg fw-bold text-center">
                            <div class="d-flex justify-content-end mt-1">
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" onclick="setNowToEndTime()">ใช้เวลาปัจจุบัน</button>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold text-secondary">หมายเหตุการบริหารยา (ถ้ามี):</label>
                            <input type="text" name="admin_note" id="adm_note" class="form-control form-control-sm"
                                   placeholder="เช่น ให้ครบตามเวลา ไม่มีอาการแพ้ / เปลี่ยนตำแหน่ง IV...">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-success fw-bold">
                        <i class="bi bi-check-circle-fill me-1"></i> บันทึกเวลาการให้ยา
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('js_after')
<script>
    function getCurrentHHMM() {
        const now = new Date();
        return String(now.getHours()).padStart(2, '0') + ':' + String(now.getMinutes()).padStart(2, '0');
    }

    function openAdminTimeModal(orId, dateRec, orderNo, patName, drugName, startTime, endTime, note) {
        document.getElementById('adm_or_id').value = orId;
        document.getElementById('adm_or_daterec').value = dateRec;
        document.getElementById('adm_or_orderno').value = orderNo;
        document.getElementById('adm_patname').innerText = patName;
        document.getElementById('adm_drugname').innerText = drugName;
        document.getElementById('adm_start_time').value = startTime || getCurrentHHMM();
        document.getElementById('adm_end_time').value = endTime || '';
        document.getElementById('adm_note').value = note || '';

        const modalEl = document.getElementById('adminTimeModal');
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
    }

    function setNowToEndTime() {
        document.getElementById('adm_end_time').value = getCurrentHHMM();
    }

    function toggleAllPatientMeds(expand) {
        document.querySelectorAll('.patient-meds-collapse').forEach(el => {
            const inst = bootstrap.Collapse.getOrCreateInstance(el, { toggle: false });
            if (expand) inst.show();
            else inst.hide();
        });
    }
</script>
@endsection
