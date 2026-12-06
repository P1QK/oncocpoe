<?php

namespace App\Http\Controllers;

use App\Models\ChemoAdditive;
use App\Models\Medcyto;
use App\Models\OrderDetail;
use App\Models\OrderHeader;
use App\Models\OrderSupportiveMed;
use App\Models\PatientRight;
use App\Models\RegimenHeader;
use App\Models\Route;
use App\Models\Solution;
use App\Models\SupportiveMed;
use App\Models\Timing;
use App\Models\Unit;
use App\Models\Ward;
use App\Services\ClinicalStabilityService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DoctorController extends Controller
{
    public function index(Request $request)
    {
        // แสดงเฉพาะคำสั่งใช้ยาตามวันที่ที่เลือก (ค่าเริ่มต้น = วันที่ปัจจุบัน)
        $selectedDate = $request->input('date') ?: today()->format('Y-m-d');

        $query = OrderHeader::with(['details.medication', 'details.unit', 'details.solution', 'ward', 'fund'])
            ->whereDate('or_date', $selectedDate)
            ->orderByDesc('or_date')
            ->orderByDesc('or_id');

        if ($request->filled('search')) {
            $kw = trim($request->input('search'));
            $query->where(function ($q) use ($kw) {
                $q->where('or_hn', 'like', "%{$kw}%")
                  ->orWhere('or_patname', 'like', "%{$kw}%")
                  ->orWhere('or_id', 'like', "%{$kw}%")
                  ->orWhere('or_reg_code', 'like', "%{$kw}%");
            });
        }

        if ($request->filled('status')) {
            if ($request->input('status') === 'pending') {
                $query->where('or_cancel', 0)->where('or_confirm', 0);
            } elseif ($request->input('status') === 'confirmed') {
                $query->where('or_cancel', 0)->where('or_confirm', 1);
            } elseif ($request->input('status') === 'cancelled') {
                $query->where('or_cancel', 1);
            }
        }

        $orders = $query->paginate(15)->withQueryString();

        $stats = [
            'total'     => OrderHeader::whereDate('or_date', $selectedDate)->where('or_cancel', 0)->count(),
            'pending'   => OrderHeader::whereDate('or_date', $selectedDate)->where('or_cancel', 0)->where('or_confirm', 0)->count(),
            'confirmed' => OrderHeader::whereDate('or_date', $selectedDate)->where('or_cancel', 0)->where('or_confirm', 1)->count(),
            'cancelled' => OrderHeader::whereDate('or_date', $selectedDate)->where('or_cancel', 1)->count(),
            'today'     => OrderHeader::whereDate('or_date', today())->where('or_cancel', 0)->count(),
        ];

        return view('doctor.index', compact('orders', 'stats', 'selectedDate'));
    }

    /**
     * แพทย์ยกเลิกคำสั่งใช้ยา (ไม่ลบข้อมูล เปลี่ยนสถานะเป็นยกเลิกเพื่อเก็บประวัติ Audit Trail)
     */
    public function cancel(Request $request, string $orId)
    {
        $order = OrderHeader::findOrFail($orId);

        if ((int) $order->or_cancel === 1) {
            return redirect()
                ->route('doctor.show', $order->or_id)
                ->with('success', 'คำสั่งใช้ยานี้ถูกยกเลิกไปแล้ว');
        }

        $validated = $request->validate([
            'cancel_reason' => ['required', 'string', 'max:500'],
        ], [
            'cancel_reason.required' => 'กรุณาระบุเหตุผลการยกเลิกคำสั่งใช้ยา',
        ]);

        DB::transaction(function () use ($order, $validated) {
            $order->update([
                'or_cancel'        => 1,
                'or_cancel_reason' => trim($validated['cancel_reason']),
                'or_cancelled_by'  => '[แพทย์] ' . Auth::user()->name,
                'or_cancelled_at'  => now(),
            ]);

            DB::table('order_d')->where('or_id', $order->or_id)->update(['or_discont' => 1]);
            DB::table('onc_dayrecord')->where('or_id', $order->or_id)->update(['or_discont' => 1]);
        });

        return redirect()
            ->route('doctor.show', $order->or_id)
            ->with('success', 'ยกเลิกคำสั่งใช้ยาเลขที่ ' . $order->or_id . ' เรียบร้อยแล้ว (เก็บประวัติไว้ในระบบไม่ถูกลบ)');
    }

    public function create()
    {
        $regimens = RegimenHeader::where('rh_used', 1)
            ->with(['details.medication', 'details.unit', 'details.solution', 'details.route', 'details.timing', 'supportiveMeds'])
            ->orderBy('rh_code')
            ->get();

        $wards         = Ward::orderBy('wd_code')->get();
        $patientRights = PatientRight::with('fund')->where('is_active', true)->orderBy('sort_order')->get();
        // แพทย์เลือกจากยาต้นแบบ (CSMBS/ED 34 ชนิด) เท่านั้น ไม่ต้องเปลี่ยนรหัสตามสิทธิเอง
        $meds          = Medcyto::where('dg_fund_code', 'CSMBS')->orderBy('dg_code')->get()->keyBy('dg_code');
        $solutions = Solution::orderBy('so_code')->get();
        $routes    = Route::orderBy('rt_code')->get();
        $timings   = Timing::orderBy('tm_code')->get();
        $units     = Unit::orderBy('un_code')->get();
        $additives = ChemoAdditive::where('is_active', true)->orderBy('sort_order')->get();

        $preMedAntiemetics = SupportiveMed::where('category', 'pre_med_antiemetic')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $preMedHypersensitivity = SupportiveMed::where('category', 'pre_med_hypersensitivity')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $preHydrations = SupportiveMed::where('category', 'pre_hydration')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $postHydrations = SupportiveMed::where('category', 'post_hydration')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $homeMeds = SupportiveMed::where('category', 'home_med')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        // Prepare JSON structure for front-end dynamic calculation
        $regimensJson = $regimens->map(function ($reg) {
            return [
                'rh_id'    => $reg->rh_id,
                'rh_code'  => $reg->rh_code,
                'pre_meds' => $reg->supportiveMeds->mapWithKeys(function ($sm) {
                    return [
                        $sm->sm_code => [
                            'override_dose'        => $sm->override_dose,
                            'override_route'       => $sm->override_route,
                            'override_instruction' => $sm->override_instruction,
                            'is_default'           => (bool) $sm->is_default,
                        ],
                    ];
                }),
                'items'    => $reg->details->values()->map(function ($d, $idx) {
                    return [
                        'rd_orderno'    => (int) ($d->rd_orderno ?: ($idx + 1)),
                        'rd_bag_group'  => $d->rd_bag_group ?: '',
                        'rd_additives'  => is_array($d->rd_additives) ? $d->rd_additives : [],
                        'rd_medcode'    => $d->rd_medcode,
                        'dg_name'       => optional($d->medication)->dg_name ?? $d->rd_medcode,
                        'dg_conc'       => (float) (optional($d->medication)->dg_conc ?? 1),
                        'dg_precaution' => optional($d->medication)->dg_precaution ?? '',
                        'rd_meddose'    => (float) $d->rd_meddose,
                        'rd_medunit'    => $d->rd_medunit,
                        'un_unit'       => optional($d->unit)->un_unit ?? 'mg/m2',
                        'rd_sol'        => $d->rd_sol,
                        'so_name'       => optional($d->solution)->so_name ?? $d->rd_sol,
                        'rd_solvol'     => (float) $d->rd_solvol,
                        'rd_medroute'   => $d->rd_medroute,
                        'rt_name'       => optional($d->route)->rt_name ?? $d->rd_medroute,
                        'rd_medtime'    => $d->rd_medtime,
                        'tm_time'       => optional($d->timing)->tm_time ?? $d->rd_medtime,
                        'rd_start'      => (int) ($d->rd_start ?: 1),
                        'rd_duration'   => (int) ($d->rd_duration ?: 1),
                    ];
                })->values(),
            ];
        })->keyBy('rh_id');

        return view('doctor.create', compact(
            'regimens',
            'regimensJson',
            'wards',
            'patientRights',
            'meds',
            'solutions',
            'routes',
            'timings',
            'units',
            'additives',
            'preMedAntiemetics',
            'preMedHypersensitivity',
            'preHydrations',
            'postHydrations',
            'homeMeds'
        ));
    }

    /**
     * ตรวจสอบประวัติการได้รับยาเคมีบำบัดและคำนวณ Cycle ถัดไปอัตโนมัติตาม HN และสูตรยา
     */
    public function patientHistory(Request $request)
    {
        $hn = trim((string) $request->query('hn', ''));
        $regCode = trim((string) $request->query('reg_code', ''));

        if ($hn === '') {
            return response()->json([
                'found'      => false,
                'next_cycle' => 1,
            ]);
        }

        $orders = OrderHeader::where('or_hn', $hn)
            ->orderByDesc('or_date')
            ->orderByDesc('or_id')
            ->get([
                'or_id', 'or_hn', 'or_patname', 'or_age', 'or_sex',
                'or_wt', 'or_ht', 'or_scr', 'or_bsa', 'or_gfr',
                'or_ward', 'or_right_code', 'or_right_name', 'or_fund_code', 'or_reg_code', 'or_cycle', 'or_date',
                'or_adjust_percent', 'or_adjust_reason',
            ]);

        if ($orders->isEmpty()) {
            return response()->json([
                'found'      => false,
                'hn'         => $hn,
                'next_cycle' => 1,
                'message'    => 'ไม่พบประวัติการรับยาเคมีบำบัดเดิม (ผู้ป่วยรายใหม่ -> เริ่ม Cycle #1)',
            ]);
        }

        $latest = $orders->first();

        // คำนวณ Cycle ถัดไปแยกตามแต่ละสูตรยาที่ผู้ป่วยเคยได้รับ
        $cyclesByRegimen = $orders->groupBy(fn ($o) => strtoupper((string) $o->or_reg_code))
            ->map(function ($group) {
                $maxCycle = (int) $group->max('or_cycle');
                $latestInReg = $group->first();
                return [
                    'reg_code'   => $latestInReg->or_reg_code,
                    'last_cycle' => $maxCycle,
                    'next_cycle' => $maxCycle + 1,
                    'last_date'  => Carbon::parse($latestInReg->or_date)->format('d/m/Y'),
                    'count'      => $group->count(),
                ];
            });

        $targetRegKey = strtoupper($regCode);
        if ($targetRegKey !== '' && $targetRegKey !== 'CUSTOM' && $cyclesByRegimen->has($targetRegKey)) {
            $regInfo = $cyclesByRegimen->get($targetRegKey);
            $nextCycle = $regInfo['next_cycle'];
            $lastCycle = $regInfo['last_cycle'];
            $matchedRegCode = $regInfo['reg_code'];
            $lastDate = $regInfo['last_date'];
        } elseif ($targetRegKey !== '' && $targetRegKey !== 'CUSTOM' && !$cyclesByRegimen->has($targetRegKey)) {
            // เลือกสูตรยาใหม่ที่ผู้ป่วยยังไม่เคยได้รับมาก่อน -> เริ่ม Cycle 1 สำหรับสูตรนี้
            $nextCycle = 1;
            $lastCycle = 0;
            $matchedRegCode = $regCode;
            $lastDate = null;
        } else {
            // ยังไม่ได้เลือกสูตรยา -> อ้างอิงจากคำสั่งล่าสุดของผู้ป่วย
            $maxLatestRegCycle = (int) $orders->where('or_reg_code', $latest->or_reg_code)->max('or_cycle');
            $nextCycle = max(1, $maxLatestRegCycle) + 1;
            $lastCycle = $maxLatestRegCycle;
            $matchedRegCode = $latest->or_reg_code;
            $lastDate = Carbon::parse($latest->or_date)->format('d/m/Y');
        }

        return response()->json([
            'found'             => true,
            'hn'                => $latest->or_hn,
            'patient'           => [
                'or_patname' => $latest->or_patname,
                'or_age'     => $latest->or_age,
                'or_sex'     => $latest->or_sex,
                'or_wt'      => (float) $latest->or_wt,
                'or_ht'      => (float) $latest->or_ht,
                'or_scr'     => (float) $latest->or_scr,
                'or_ward'       => $latest->or_ward,
                'or_right_code' => $latest->or_right_code,
                'last_reg'      => $latest->or_reg_code,
                'last_cycle' => (int) $latest->or_cycle,
                'last_date'  => Carbon::parse($latest->or_date)->format('d/m/Y'),
            ],
            'matched_reg_code'  => $matchedRegCode,
            'last_cycle'        => $lastCycle,
            'next_cycle'        => $nextCycle,
            'last_date'         => $lastDate,
            'cycles_by_regimen' => $cyclesByRegimen->values(),
            'history'           => $orders->take(5)->map(fn ($o) => [
                'or_id'       => $o->or_id,
                'or_date'     => Carbon::parse($o->or_date)->format('d/m/Y'),
                'or_reg_code' => $o->or_reg_code,
                'or_cycle'    => (int) $o->or_cycle,
            ])->values(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'or_hn'             => ['required', 'string', 'max:10'],
            'or_patname'        => ['required', 'string', 'max:250'],
            'or_age'            => ['required', 'integer', 'min:1', 'max:120'],
            'or_sex'            => ['required', 'in:M,F'],
            'or_ward'           => ['required', 'string', 'max:4'],
            'or_right_code'     => ['required', 'string', 'max:20', 'exists:patient_rights,right_code'],
            'or_date'           => ['required', 'date'],
            'or_cycle'          => ['required', 'integer', 'min:1', 'max:99'],
            'or_wt'             => ['required', 'numeric', 'min:1', 'max:300'],
            'or_ht'             => ['required', 'numeric', 'min:30', 'max:250'],
            'or_scr'            => ['required', 'numeric', 'min:0.1', 'max:30'],
            'or_bsa'            => ['required', 'numeric', 'min:0.1', 'max:5'],
            'or_gfr'            => ['required', 'numeric', 'min:1', 'max:400'],
            'or_reg_code'       => ['required', 'string', 'max:80'],
            'or_adjust_percent' => ['nullable', 'numeric', 'min:0', 'max:90'],
            'or_adjust_reason'  => ['nullable', 'string', 'max:1000'],
            'items'                  => ['required', 'array', 'min:1'],
            'items.*.orderno'        => ['nullable', 'integer', 'min:1', 'max:99'],
            'items.*.bag_group'      => ['nullable', 'string', 'max:20'],
            'items.*.additives_json' => ['nullable', 'string'],
            'items.*.medcode'        => ['required', 'string', 'max:20'],
            'items.*.std_dose'  => ['required', 'numeric', 'min:0'],
            'items.*.reduce_pct'=> ['nullable', 'numeric', 'min:0', 'max:90'],
            'items.*.meddose'   => ['required', 'numeric', 'min:0.01'],
            'items.*.medunit'   => ['required', 'string', 'max:2'],
            'items.*.soln'      => ['required', 'string', 'max:8'],
            'items.*.solvol'    => ['required', 'numeric', 'min:0'],
            'items.*.medroute'  => ['required', 'string', 'max:2'],
            'items.*.medtime'   => ['required', 'string', 'max:3'],
            'items.*.start_day' => ['required', 'integer', 'min:1'],
            'items.*.duration'  => ['required', 'integer', 'min:1', 'max:30'],
            'pre_meds'               => ['nullable', 'array'],
            'pre_meds.*.enabled'     => ['nullable'],
            'pre_meds.*.sm_code'     => ['nullable', 'string', 'max:20'],
            'pre_meds.*.sm_name'     => ['nullable', 'string', 'max:150'],
            'pre_meds.*.category'    => ['nullable', 'string', 'max:40'],
            'pre_meds.*.dose'        => ['nullable', 'string', 'max:50'],
            'pre_meds.*.route'       => ['nullable', 'string', 'max:40'],
            'pre_meds.*.instruction' => ['nullable', 'string', 'max:255'],
        ], [
            'or_hn.required'      => 'กรุณาระบุ HN ผู้ป่วย',
            'or_patname.required' => 'กรุณาระบุชื่อ-สกุลผู้ป่วย',
            'items.required'      => 'กรุณาเลือก Regimen และตรวจสอบรายการยาอย่างน้อย 1 รายการ',
        ]);

        // Check if any reduction was applied
        $headerReducePct = (float) ($validated['or_adjust_percent'] ?? 0);
        $maxItemReducePct = collect($validated['items'])->max(fn ($i) => (float) ($i['reduce_pct'] ?? 0));
        $effectiveReducePct = max($headerReducePct, $maxItemReducePct);

        if ($effectiveReducePct > 0 && empty(trim($validated['or_adjust_reason'] ?? ''))) {
            return back()
                ->withErrors(['or_adjust_reason' => 'กรุณาระบุเหตุผลในการปรับลดขนาดยา (เนื่องจากมีการปรับลดขนาดยา ' . number_format($effectiveReducePct, 0) . '%)'])
                ->withInput();
        }

        // Generate unique or_id (max 20 chars)
        $prefix = 'OR' . now()->format('ymdHis');
        $orId = $prefix . rand(10, 99);
        while (OrderHeader::where('or_id', $orId)->exists()) {
            $orId = $prefix . rand(10, 99);
        }

        $medsMap = Medcyto::whereIn('dg_code', collect($validated['items'])->pluck('medcode'))
            ->get()
            ->keyBy('dg_code');

        // Backend Hard Stop: ตรวจความเข้ากันได้ของยากับสารน้ำก่อนบันทึกลงฐานข้อมูล
        $hardStopErrors = [];
        foreach ($validated['items'] as $item) {
            $med = $medsMap->get($item['medcode']);
            $conc = ($med && $med->dg_conc > 0) ? (float) $med->dg_conc : 1.0;
            $workVol = round(((float) $item['meddose']) / $conc, 2);
            $eval = ClinicalStabilityService::evaluate(
                $med,
                (float) $item['meddose'],
                (string) $item['soln'],
                (float) $item['solvol'],
                $workVol
            );
            if ($eval['hard_stop']) {
                foreach ($eval['issues'] as $iss) {
                    if ($iss['severity'] === 'hard_stop') {
                        $hardStopErrors[] = $iss['message'] . ' (' . $iss['fix_label'] . ')';
                    }
                }
            }
        }
        if (!empty($hardStopErrors)) {
            return back()
                ->withErrors(['cds_hard_stop' => $hardStopErrors])
                ->withInput();
        }

        $selectedRight = PatientRight::where('right_code', $validated['or_right_code'])->first();

        DB::transaction(function () use ($validated, $orId, $effectiveReducePct, $medsMap, $selectedRight) {
            OrderHeader::create([
                'or_id'             => $orId,
                'or_guid'           => (string) Str::uuid(),
                'or_hn'             => $validated['or_hn'],
                'or_patname'        => $validated['or_patname'],
                'or_age'            => (int) $validated['or_age'],
                'or_sex'            => $validated['or_sex'],
                'or_wt'             => (float) $validated['or_wt'],
                'or_ht'             => (float) $validated['or_ht'],
                'or_bsa'            => (float) $validated['or_bsa'],
                'or_scr'            => (float) $validated['or_scr'],
                'or_gfr'            => (float) $validated['or_gfr'],
                'or_reg_code'       => $validated['or_reg_code'],
                'or_cycle'          => (int) $validated['or_cycle'],
                'or_date'           => $validated['or_date'],
                'or_created_at'     => now(),
                'or_prnflag'        => 1,
                'or_chkflag'        => 0,
                'or_prepflag'       => 0,
                'or_sendflag'       => 0,
                'or_ward'           => $validated['or_ward'],
                'or_right_code'     => $selectedRight ? $selectedRight->right_code : null,
                'or_right_name'     => $selectedRight ? $selectedRight->right_name : null,
                'or_fund_code'      => $selectedRight ? $selectedRight->fund_code : 'CSMBS',
                'or_fund_mapped'    => ($selectedRight && $selectedRight->fund_code === 'CSMBS') ? 1 : 0,
                'or_daily'          => 0,
                'or_hold'           => 0,
                'or_confirm'        => 0,
                'or_adjust_percent' => $effectiveReducePct,
                'or_adjust_reason'  => $validated['or_adjust_reason'] ?? null,
                'or_doctor_id'      => Auth::id(),
                'or_doctor_name'    => Auth::user()->name,
            ]);

            $baseDate = Carbon::parse($validated['or_date']);

            foreach (array_values($validated['items']) as $idx => $item) {
                $med = $medsMap->get($item['medcode']);
                $conc = ($med && $med->dg_conc > 0) ? (float) $med->dg_conc : 1.0;

                $finalDose = round((float) $item['meddose'], 2);
                $solVol    = round((float) $item['solvol'], 2);
                $workingVol = round($finalDose / $conc, 2);

                // Parse additives (สารเติมแต่งที่ผสมลงในขวดเดียวกัน เช่น 7.5% NaHCO3, Mannitol, KCl)
                $parsedAdditives = [];
                $additiveVol = 0.0;
                if (!empty($item['additives_json'])) {
                    $decoded = json_decode($item['additives_json'], true);
                    if (is_array($decoded)) {
                        foreach ($decoded as $ad) {
                            $adName = trim((string) ($ad['name'] ?? ''));
                            if ($adName === '') continue;
                            $adVol = max(0, (float) ($ad['vol_ml'] ?? 0));
                            $additiveVol += $adVol;
                            $parsedAdditives[] = [
                                'code'   => trim((string) ($ad['code'] ?? 'CUSTOM')),
                                'name'   => $adName,
                                'dose'   => trim((string) ($ad['dose'] ?? '')),
                                'unit'   => trim((string) ($ad['unit'] ?? '')),
                                'vol_ml' => round($adVol, 2),
                            ];
                        }
                    }
                }

                $bagGroup = trim((string) ($item['bag_group'] ?? '')) ?: null;
                $totalVol = round($solVol + $workingVol + $additiveVol, 2);

                $startDayOffset = max(0, ((int) $item['start_day']) - 1);
                $durationDays   = max(1, (int) $item['duration']);

                $orStart = $baseDate->copy()->addDays($startDayOffset);
                $orStop  = $orStart->copy()->addDays($durationDays - 1);

                $reducePct = (float) ($item['reduce_pct'] ?? 0);
                $stdDose   = round((float) $item['std_dose'], 2);
                $rawReduced = round($stdDose * (1 - $reducePct / 100), 2);
                $bandDiffPct = $rawReduced > 0 ? round((($finalDose - $rawReduced) / $rawReduced) * 100, 1) : 0;

                $noteText = $reducePct > 0
                    ? "ลด {$reducePct}% (จาก " . number_format($stdDose, 2) . " -> " . number_format($rawReduced, 2) . " mg)"
                    : "คำนวณ " . number_format($stdDose, 2) . " mg";

                if (abs($finalDose - $rawReduced) >= 0.01) {
                    $sign = $bandDiffPct > 0 ? '+' : '';
                    $noteText .= " | Banded: " . number_format($finalDose, 2) . " mg ({$sign}{$bandDiffPct}%)";
                }

                OrderDetail::create([
                    'or_id'         => $orId,
                    'or_medcode'    => $item['medcode'],
                    'or_std_dose'   => round((float) $item['std_dose'], 2),
                    'or_reduce_pct' => $reducePct,
                    'or_meddose'    => $finalDose,
                    'or_medunit'    => '01', // Final dose is always in mg (01)
                    'or_soln'       => $item['soln'],
                    'or_medroute'   => substr($item['medroute'], 0, 2),
                    'or_solvol'     => $solVol,
                    'or_additives'  => !empty($parsedAdditives) ? $parsedAdditives : null,
                    'or_medtime'    => $item['medtime'],
                    'or_hold'       => 0,
                    'or_discont'    => 0,
                    'or_orderno'    => (int) ($item['orderno'] ?? ($idx + 1)),
                    'or_bag_group'  => $bagGroup,
                    'or_start'      => $orStart->format('Y-m-d'),
                    'or_stop'       => $orStop->format('Y-m-d'),
                    'or_duration'   => $durationDays,
                    'or_working'    => $workingVol,
                    'or_totalvol'   => $totalVol,
                    'or_addition'   => '00',
                    'or_text'       => $noteText,
                    'or_cf'         => 0,
                ]);
            }

            // บันทึกรายการ Pre-medication (Antiemetics & Anti-Hypersensitivity) ที่แพทย์เลือกสั่งใช้
            $preMedSort = 1;
            foreach (($validated['pre_meds'] ?? []) as $pm) {
                if (empty($pm['enabled']) || empty(trim((string) ($pm['sm_name'] ?? '')))) {
                    continue;
                }
                OrderSupportiveMed::create([
                    'or_id'       => $orId,
                    'sm_code'     => $pm['sm_code'] ?? null,
                    'sm_name'     => trim((string) $pm['sm_name']),
                    'category'    => $pm['category'] ?? 'pre_med_antiemetic',
                    'dose'        => trim((string) ($pm['dose'] ?? '-')),
                    'route'       => trim((string) ($pm['route'] ?? '')),
                    'instruction' => trim((string) ($pm['instruction'] ?? '')),
                    'sort_order'  => $preMedSort++,
                ]);
            }
        });

        return redirect()
            ->route('doctor.show', $orId)
            ->with('success', "บันทึกและส่งคำสั่งใช้ยาเคมีบำบัดเลขที่ {$orId} ไปยังห้องเตรียมยาเภสัชกรรมเรียบร้อยแล้ว");
    }

    public function show(string $orId)
    {
        $order = OrderHeader::with([
            'details.medication',
            'details.unit',
            'details.solution',
            'details.route',
            'details.timing',
            'dayRecords.medication',
            'dayRecords.solution',
            'dayRecords.route',
            'dayRecords.timing',
            'supportiveMeds',
            'ward',
        ])->findOrFail($orId);

        return view('doctor.show', compact('order'));
    }

    /**
     * พิมพ์ใบสั่งใช้ยาเคมีบำบัดเต็มรูปแบบ (A4) เรียงตามลำดับการให้ยา
     */
    public function printOrder(string $orId)
    {
        $order = OrderHeader::with([
            'details.medication',
            'details.unit',
            'details.solution',
            'details.route',
            'details.timing',
            'supportiveMeds',
            'ward',
        ])->findOrFail($orId);

        return view('doctor.print-order', compact('order'));
    }
}
