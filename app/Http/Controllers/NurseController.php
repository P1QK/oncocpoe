<?php

namespace App\Http\Controllers;

use App\Models\OncDayRecord;
use App\Models\OrderHeader;
use App\Models\Ward;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class NurseController extends Controller
{
    public function index(Request $request)
    {
        // แสดงเฉพาะยาที่ให้ตรงวัน (ค่าเริ่มต้นคือวันนี้) ไม่ดึงของวันถัดไปมาปน
        $selectedDate = $request->input('date') ?: today()->format('Y-m-d');
        $selectedWard = $request->input('ward');

        $query = OncDayRecord::with([
            'orderHeader.ward',
            'orderHeader.supportiveMeds',
            'medication',
            'unit',
            'solution',
            'route',
            'timing',
        ])
            ->whereDate('or_daterec', $selectedDate)
            ->where(function ($q) {
                $q->whereNull('or_discont')->orWhere('or_discont', 0);
            })
            ->whereHas('orderHeader', function ($q) {
                $q->where(function ($sub) {
                    $sub->whereNull('or_cancel')->orWhere('or_cancel', 0);
                });
            })
            ->orderBy('or_id')
            ->orderBy('or_orderno');

        if ($selectedWard) {
            $query->whereHas('orderHeader', function ($q) use ($selectedWard) {
                $q->where('or_ward', $selectedWard);
            });
        }

        if ($request->filled('search')) {
            $kw = trim($request->input('search'));
            $query->whereHas('orderHeader', function ($q) use ($kw) {
                $q->where('or_hn', 'like', "%{$kw}%")
                  ->orWhere('or_patname', 'like', "%{$kw}%")
                  ->orWhere('or_id', 'like', "%{$kw}%");
            });
        }

        $dayRecords = $query->get();

        // จัดกลุ่มตามผู้ป่วย (Order / HN) เพื่อแสดง HN ชื่อ-นามสกุลผู้ป่วยเป็นหัวข้อหลัก และรายการยาย่อยอยู่ด้านใต้
        $patientsGroup = $dayRecords->groupBy('or_id')->map(function ($items, $orId) {
            $first = $items->first();
            $header = $first->orderHeader;

            return (object) [
                'or_id'             => $orId,
                'or_hn'             => optional($header)->or_hn ?? '-',
                'or_patname'        => optional($header)->or_patname ?? '-',
                'or_age'            => optional($header)->or_age,
                'or_sex'            => optional($header)->or_sex,
                'or_wt'             => optional($header)->or_wt,
                'or_ht'             => optional($header)->or_ht,
                'or_bsa'            => optional($header)->or_bsa,
                'or_gfr'            => optional($header)->or_gfr,
                'or_reg_code'       => optional($header)->or_reg_code ?? '-',
                'or_cycle'          => optional($header)->or_cycle ?? 1,
                'or_doctor_name'    => optional($header)->or_doctor_name,
                'or_adjust_percent' => optional($header)->or_adjust_percent ?? 0,
                'or_adjust_reason'  => optional($header)->or_adjust_reason,
                'ward_code'         => optional($header)->or_ward ?? '-',
                'ward_name'         => optional(optional($header)->ward)->wd_name ?? optional($header)->or_ward ?? '-',
                'doses_count'      => $items->count(),
                'prep_count'       => $items->where('or_prep', 1)->count(),
                'dispatched_count' => $items->where('or_dispatch', 1)->count(),
                'send_count'       => $items->where('or_send', 1)->count(),
                'all_dispatched'   => $items->every(fn ($item) => (int) ($item->or_dispatch ?? 0) === 1),
                'all_sent'         => $items->every(fn ($item) => (int) $item->or_send === 1),
                'dispatched_at'    => $items->pluck('or_dispatched_at')->filter()->sort()->last(),
                'dispatch_batch'   => $items->pluck('or_dispatch_batch')->filter()->first(),
                'pre_meds'          => optional($header)->supportiveMeds
                    ? $header->supportiveMeds->whereIn('category', ['pre_med_antiemetic', 'pre_med_hypersensitivity'])->values()
                    : collect(),
                'pre_hydrations'    => optional($header)->supportiveMeds
                    ? $header->supportiveMeds->where('category', 'pre_hydration')->values()
                    : collect(),
                'post_meds'         => optional($header)->supportiveMeds
                    ? $header->supportiveMeds->where('category', 'post_medication')->values()
                    : collect(),
                'post_hydrations'   => optional($header)->supportiveMeds
                    ? $header->supportiveMeds->where('category', 'post_hydration')->values()
                    : collect(),
                'home_meds'         => optional($header)->supportiveMeds
                    ? $header->supportiveMeds->where('category', 'home_med')->values()
                    : collect(),
                'items'             => $items->sortBy('or_orderno')->values(),
            ];
        })->values();

        $wards = Ward::orderBy('wd_code')->get();

        $activeBase = OncDayRecord::whereDate('or_daterec', $selectedDate)
            ->where(fn ($q) => $q->whereNull('or_discont')->orWhere('or_discont', 0))
            ->whereHas('orderHeader', fn ($q) => $q->where(fn ($s) => $s->whereNull('or_cancel')->orWhere('or_cancel', 0)));

        $stats = [
            'patients_today' => $patientsGroup->count(),
            'today_doses'    => (clone $activeBase)->count(),
            'ready_to_send'  => (clone $activeBase)->where('or_prep', 1)->where('or_dispatch', 0)->where('or_send', 0)->count(),
            'in_transit'     => (clone $activeBase)->where('or_dispatch', 1)->where('or_send', 0)->count(),
            'delivered'      => (clone $activeBase)->where('or_send', 1)->count(),
        ];

        return view('nurse.index', compact(
            'dayRecords',
            'patientsGroup',
            'wards',
            'stats',
            'selectedDate',
            'selectedWard'
        ));
    }

    public function acknowledge(Request $request)
    {
        $request->validate([
            'or_id'            => ['required', 'string'],
            'or_daterec'       => ['required', 'date'],
            'or_orderno'       => ['nullable', 'integer'],
            'admin_start_time' => ['nullable', 'date_format:H:i'],
            'admin_end_time'   => ['nullable', 'date_format:H:i'],
            'admin_note'       => ['nullable', 'string', 'max:255'],
        ]);

        $baseDateStr = Carbon::parse($request->input('or_daterec'))->format('Y-m-d');
        $startTimeStr = $request->input('admin_start_time');
        $endTimeStr   = $request->input('admin_end_time');

        $startAt = $startTimeStr
            ? Carbon::parse("{$baseDateStr} {$startTimeStr}:00")
            : now();

        $endAt = null;
        if ($endTimeStr) {
            $endAt = Carbon::parse("{$baseDateStr} {$endTimeStr}:00");
            // กรณีให้ยาข้ามคืน (เวลาสิ้นสุดน้อยกว่าเวลาเริ่ม เช่น เริ่ม 22:00 จบ 02:00)
            if ($endAt->lt($startAt)) {
                $endAt->addDay();
            }
        }

        $query = DB::table('onc_dayrecord')
            ->where('or_id', $request->input('or_id'))
            ->whereDate('or_daterec', $baseDateStr);

        if ($request->filled('or_orderno')) {
            $query->where('or_orderno', $request->input('or_orderno'));
        }

        // ตรวจสอบความปลอดภัย: เภสัชกรต้องกดส่งยา (or_dispatch = 1) แล้วเท่านั้น พยาบาลจึงจะยืนยันให้ยาได้
        $undispatchedCount = (clone $query)
            ->where(fn ($q) => $q->whereNull('or_dispatch')->orWhere('or_dispatch', 0))
            ->count();

        if ($undispatchedCount > 0) {
            return back()->with('error', 'ไม่สามารถยืนยันการให้ยาได้ เนื่องจากเภสัชกรยังไม่ได้เลือกส่งยารายการนี้มายังหอผู้ป่วย');
        }

        $updateData = [
            'or_send'            => 1,
            'or_administered_at' => $startAt,
            'or_administered_by' => Auth::user()->name ?? 'พยาบาลหอผู้ป่วย',
        ];

        if ($request->has('admin_end_time')) {
            $updateData['or_admin_end_at'] = $endAt;
        }
        if ($request->has('admin_note')) {
            $updateData['or_admin_note'] = trim((string) $request->input('admin_note')) ?: null;
        }

        $query->update($updateData);
        OrderHeader::where('or_id', $request->input('or_id'))->update(['or_sendflag' => 1]);

        $msg = 'บันทึกการรับยา/บริหารยาเรียบร้อยแล้ว (เริ่ม: ' . $startAt->format('H:i น.');
        if ($endAt) {
            $msg .= ' – สิ้นสุด: ' . $endAt->format('H:i น.');
        }
        $msg .= ')';

        return back()->with('success', $msg);
    }
}
