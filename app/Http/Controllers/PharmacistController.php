<?php

namespace App\Http\Controllers;

use App\Models\ChemoAdditive;
use App\Models\DispatchBatch;
use App\Models\InsuranceFund;
use App\Models\Medcyto;
use App\Models\OncDayRecord;
use App\Models\OrderDetail;
use App\Models\OrderHeader;
use App\Models\OrderSupportiveMed;
use App\Models\PatientRight;
use App\Models\RegimenHeader;
use App\Models\Route as MedRoute;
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

class PharmacistController extends Controller
{
    public function index(Request $request)
    {
        // แสดงเฉพาะคำสั่งใช้ยาตามวันที่ที่เลือก (ค่าเริ่มต้น = วันที่ปัจจุบัน)
        $selectedDate = $request->input('date') ?: today()->format('Y-m-d');

        $query = OrderHeader::with(['details.medication', 'details.solution', 'dayRecords', 'ward', 'fund'])
            ->whereDate('or_date', $selectedDate)
            ->orderBy('or_confirm', 'asc') // แสดงคำสั่งที่ยังไม่รับคำสั่งขึ้นก่อน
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

        // กรองหอผู้ป่วย: เลือกเฉพาะหอที่ต้องการ (ward) และ/หรือ ซ่อนหอผู้ป่วยที่ไม่ต้องการแสดง (exclude_wards[])
        $selectedWard = trim((string) $request->input('ward', ''));
        $excludedWards = array_values(array_filter(array_map('trim', (array) $request->input('exclude_wards', []))));

        if ($selectedWard !== '') {
            $query->where('or_ward', $selectedWard);
        }
        if (!empty($excludedWards)) {
            $query->whereNotIn('or_ward', $excludedWards);
        }

        $orders = $query->paginate(15)->withQueryString();
        $wards  = Ward::orderBy('wd_code')->get();

        $stats = $this->getStats($selectedDate);
        $latestToken = $this->getStateToken($selectedDate);

        return view('pharmacist.index', compact(
            'orders',
            'stats',
            'latestToken',
            'selectedDate',
            'wards',
            'selectedWard',
            'excludedWards'
        ));
    }

    /**
     * เภสัชกรยกเลิกคำสั่งใช้ยา (ไม่ลบข้อมูล เปลี่ยนสถานะเป็นยกเลิกเพื่อเก็บประวัติ Audit Trail)
     */
    public function cancel(Request $request, string $orId)
    {
        $order = OrderHeader::findOrFail($orId);

        if ((int) $order->or_cancel === 1) {
            return redirect()
                ->route('pharmacist.show', $order->or_id)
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
                'or_cancelled_by'  => '[เภสัชกร] ' . Auth::user()->name,
                'or_cancelled_at'  => now(),
            ]);

            DB::table('order_d')->where('or_id', $order->or_id)->update(['or_discont' => 1]);
            DB::table('onc_dayrecord')->where('or_id', $order->or_id)->update(['or_discont' => 1]);
        });

        return redirect()
            ->route('pharmacist.show', $order->or_id)
            ->with('success', 'ยกเลิกคำสั่งใช้ยาเลขที่ ' . $order->or_id . ' เรียบร้อยแล้ว (เก็บประวัติไว้ในระบบไม่ถูกลบ)');
    }

    /**
     * AJAX Polling Endpoint สำหรับตรวจสอบคำสั่งใหม่แบบ Real-time
     */
    public function poll(Request $request)
    {
        $selectedDate = $request->input('date') ?: today()->format('Y-m-d');

        return response()->json([
            'token'   => $this->getStateToken($selectedDate),
            'stats'   => $this->getStats($selectedDate),
            'time'    => now()->format('H:i:s'),
        ]);
    }

    private function getStats(?string $selectedDate = null): array
    {
        $date = $selectedDate ?: today()->format('Y-m-d');

        return [
            'total'       => OrderHeader::whereDate('or_date', $date)->where('or_cancel', 0)->count(),
            'pending'     => OrderHeader::whereDate('or_date', $date)->where('or_cancel', 0)->where('or_confirm', 0)->count(),
            'confirmed'   => OrderHeader::whereDate('or_date', $date)->where('or_cancel', 0)->where('or_confirm', 1)->count(),
            'cancelled'   => OrderHeader::whereDate('or_date', $date)->where('or_cancel', 1)->count(),
            'today_doses' => OncDayRecord::whereDate('or_daterec', $date)->where(fn ($q) => $q->whereNull('or_discont')->orWhere('or_discont', 0))->count(),
        ];
    }

    private function getStateToken(?string $selectedDate = null): string
    {
        $date = $selectedDate ?: today()->format('Y-m-d');
        $count = OrderHeader::whereDate('or_date', $date)->count();
        $pending = OrderHeader::whereDate('or_date', $date)->where('or_cancel', 0)->where('or_confirm', 0)->count();
        $cancelled = OrderHeader::whereDate('or_date', $date)->where('or_cancel', 1)->count();
        $latestId = OrderHeader::whereDate('or_date', $date)->orderByDesc('or_id')->value('or_id') ?? 'none';
        return md5("{$date}|{$count}|{$pending}|{$cancelled}|{$latestId}");
    }

    public function show(string $orId)
    {
        $order = OrderHeader::with([
            'details.medication.fund',
            'details.unit',
            'details.solution',
            'details.route',
            'details.timing',
            'dayRecords.medication',
            'dayRecords.unit',
            'dayRecords.solution',
            'dayRecords.route',
            'dayRecords.timing',
            'supportiveMeds',
            'ward',
            'fund',
        ])->findOrFail($orId);

        $groupedDayRecords = $order->dayRecords->groupBy('or_daterec');

        $hasRegimen = !empty($order->or_reg_code)
            && strtoupper($order->or_reg_code) !== 'CUSTOM'
            && RegimenHeader::where('rh_code', $order->or_reg_code)->exists();

        $funds = InsuranceFund::where('is_active', true)->orderBy('sort_order')->get();
        $patientRights = PatientRight::with('fund')->where('is_active', true)->orderBy('sort_order')->get();
        $allMeds = Medcyto::with('fund')
            ->where('dg_is_active', true)
            ->orderByRaw("FIELD(dg_fund_code, 'CSMBS', 'UCS', 'SSS', 'SELF')")
            ->orderBy('dg_code')
            ->get();

        // ตรวจสอบเฉพาะยาที่มีรหัสแยกตามกองทุนจริงใน medcyto + ตรวจความเข้ากันได้ของสารน้ำ/ความเข้มข้นคงตัว (CDS)
        $orderFundCode = $order->or_fund_code ?: 'CSMBS';
        $variantsByItem = [];
        $cdsByItem = [];
        $unmappedCount = 0;

        foreach ($order->details as $d) {
            if ((int) ($d->or_discont ?? 0) === 1) continue;
            $hasVariants = Medcyto::hasFundVariants((string) $d->or_medcode);
            if ($hasVariants) {
                $variantsByItem[$d->or_orderno] = Medcyto::variantsForBase((string) $d->or_medcode);
                $medFund = optional($d->medication)->dg_fund_code ?: 'CSMBS';
                if ($medFund !== $orderFundCode && !($medFund === 'SELF' && $orderFundCode !== 'CSMBS')) {
                    $unmappedCount++;
                }
            }
            $addVol = 0.0;
            if (!empty($d->or_additives) && is_array($d->or_additives)) {
                foreach ($d->or_additives as $ad) {
                    $addVol += max(0.0, (float) ($ad['vol_ml'] ?? 0));
                }
            }
            $cdsByItem[$d->or_orderno] = ClinicalStabilityService::evaluate(
                $d->medication,
                (float) $d->or_meddose,
                (string) ($d->or_soln ?? ''),
                (float) ($d->or_solvol ?? 0),
                (float) ($d->or_working ?? 0),
                $addVol
            );
        }

        return view('pharmacist.show', compact(
            'order',
            'groupedDayRecords',
            'hasRegimen',
            'funds',
            'patientRights',
            'unmappedCount',
            'variantsByItem',
            'cdsByItem',
            'allMeds'
        ));
    }

    /**
     * เภสัชกรปรับเปลี่ยนรหัสยาตามสิทธิการรักษา / กองทุน (ทั้งใบอัตโนมัติ หรือสลับเฉพาะรายตัวยาเป็นรหัสจริงของกองทุน)
     */
    public function mapFundCodes(Request $request, string $orId)
    {
        $order = OrderHeader::with(['details.medication'])->findOrFail($orId);

        if ((int) $order->or_cancel === 1) {
            return redirect()->route('pharmacist.show', $order->or_id)
                ->with('error', 'ไม่สามารถปรับรหัสยาได้ เนื่องจากคำสั่งใช้ยานี้ถูกยกเลิกแล้ว');
        }

        $validated = $request->validate([
            'mode'           => ['required', 'in:auto,item'],
            'or_right_code'  => ['nullable', 'string', 'max:20', 'exists:patient_rights,right_code'],
            'target_fund'    => ['nullable', 'string', 'in:CSMBS,UCS,SSS,SELF'],
            'target_medcode' => ['nullable', 'string', 'max:20', 'exists:medcyto,dg_code'],
            'order_no'       => ['nullable', 'integer', 'min:1'],
            'old_medcode'    => ['nullable', 'string', 'max:20'],
        ]);

        $changedCount = 0;
        $skippedMeds = [];

        DB::transaction(function () use ($order, $validated, &$changedCount, &$skippedMeds) {
            if (!empty($validated['or_right_code'])) {
                $pr = PatientRight::where('right_code', $validated['or_right_code'])->first();
                if ($pr) {
                    $order->or_right_code = $pr->right_code;
                    $order->or_right_name = $pr->right_name;
                    $order->or_fund_code  = $pr->fund_code;
                }
            }

            if ($validated['mode'] === 'auto') {
                $targetFund = ($validated['target_fund'] ?? null) ?: ($order->or_fund_code ?: 'CSMBS');

                foreach ($order->details as $d) {
                    if ((int) ($d->or_discont ?? 0) === 1) continue;
                    // ข้ามยา ED พื้นฐานที่ไม่มีรหัสแยกตามกองทุน
                    if (!Medcyto::hasFundVariants((string) $d->or_medcode)) {
                        continue;
                    }
                    $resolved = Medcyto::resolveCodeForFund((string) $d->or_medcode, $targetFund);
                    if (!$resolved) {
                        $skippedMeds[] = $d->or_medcode;
                        continue;
                    }
                    if ($resolved->dg_code !== $d->or_medcode) {
                        $oldCode = $d->or_medcode;
                        DB::table('order_d')
                            ->where('or_id', $order->or_id)
                            ->where('or_orderno', $d->or_orderno)
                            ->where('or_medcode', $oldCode)
                            ->update(['or_medcode' => $resolved->dg_code]);

                        DB::table('onc_dayrecord')
                            ->where('or_id', $order->or_id)
                            ->where('or_orderno', $d->or_orderno)
                            ->where('or_medcode', $oldCode)
                            ->update(['or_medcode' => $resolved->dg_code]);

                        $changedCount++;
                    }
                }
            } else {
                // mode = 'item' (สลับเฉพาะรายการยาตัวเดียวตามรหัสยาจริงหรือกลุ่มกองทุน)
                $oldCode       = (string) ($validated['old_medcode'] ?? '');
                $orderNo       = (int) ($validated['order_no'] ?? 0);
                $targetMedCode = (string) ($validated['target_medcode'] ?? '');
                $targetFund    = ($validated['target_fund'] ?? null) ?: 'SELF';

                if ($oldCode !== '' && $orderNo > 0) {
                    $resolved = $targetMedCode !== ''
                        ? Medcyto::find($targetMedCode)
                        : Medcyto::resolveCodeForFund($oldCode, $targetFund);

                    if (!$resolved) {
                        $skippedMeds[] = $oldCode;
                    } elseif ($resolved->dg_code !== $oldCode) {
                        $detailRow = DB::table('order_d')
                            ->where('or_id', $order->or_id)
                            ->where('or_orderno', $orderNo)
                            ->where('or_medcode', $oldCode)
                            ->first();

                        $updatePayload = ['or_medcode' => $resolved->dg_code];
                        if ($detailRow && (float) ($resolved->dg_conc ?? 0) > 0) {
                            $newConc = (float) $resolved->dg_conc;
                            $newWorking = round((float) $detailRow->or_meddose / $newConc, 2);
                            $addVol = 0.0;
                            if (!empty($detailRow->or_additives)) {
                                $decoded = is_string($detailRow->or_additives)
                                    ? json_decode($detailRow->or_additives, true)
                                    : $detailRow->or_additives;
                                if (is_array($decoded)) {
                                    foreach ($decoded as $ad) {
                                        $addVol += max(0.0, (float) ($ad['vol_ml'] ?? 0));
                                    }
                                }
                            }
                            $newTotalVol = round((float) ($detailRow->or_solvol ?? 0) + $newWorking + $addVol, 2);
                            $updatePayload['or_working']  = $newWorking;
                            $updatePayload['or_totalvol'] = $newTotalVol;
                        }

                        DB::table('order_d')
                            ->where('or_id', $order->or_id)
                            ->where('or_orderno', $orderNo)
                            ->where('or_medcode', $oldCode)
                            ->update($updatePayload);

                        DB::table('onc_dayrecord')
                            ->where('or_id', $order->or_id)
                            ->where('or_orderno', $orderNo)
                            ->where('or_medcode', $oldCode)
                            ->update($updatePayload);

                        $changedCount++;
                    }
                }
            }

            $order->or_fund_mapped    = 1;
            $order->or_fund_mapped_by = Auth::user()->name;
            $order->or_fund_mapped_at = now();
            $order->save();
        });

        $msg = $changedCount > 0
            ? "ปรับรหัสยาตามสิทธิการรักษาเรียบร้อยแล้ว (เปลี่ยนรหัส {$changedCount} รายการ)"
            : 'บันทึกสิทธิการรักษาเรียบร้อยแล้ว (รายการยาทั้งหมดเป็นยา ED พื้นฐานหรือตรงสิทธิแล้ว)';
        if (!empty($skippedMeds)) {
            $msg .= ' — หมายเหตุ: ไม่พบรหัสยาในกลุ่มเป้าหมายสำหรับ ' . implode(', ', $skippedMeds) . ' (อาจต้องสลับเป็นรหัส ฿฿ ชำระเงินเอง)';
        }

        return redirect()
            ->route('pharmacist.show', $order->or_id)
            ->with('success', $msg);
    }

    /**
     * หน้าแก้ไขคำสั่งใช้ยาเคมีบำบัดฉบับเต็มสำหรับเภสัชกร (หลังปรึกษาแพทย์ทางโทรศัพท์ — แก้ไขได้ทุกส่วน)
     */
    public function edit(string $orId)
    {
        $order = OrderHeader::with([
            'details.medication',
            'details.unit',
            'details.solution',
            'details.route',
            'details.timing',
            'supportiveMeds',
            'ward',
            'fund',
        ])->findOrFail($orId);

        $meds             = Medcyto::where('dg_is_active', true)->orderBy('dg_code')->get();
        $units            = Unit::orderBy('un_code')->get();
        $solutions        = Solution::orderBy('so_code')->get();
        $routes           = MedRoute::orderBy('rt_code')->get();
        $timings          = Timing::orderBy('tm_code')->get();
        $additives        = ChemoAdditive::where('is_active', true)->orderBy('sort_order')->get();
        $wards            = Ward::orderBy('wd_code')->get();
        $patientRights    = PatientRight::with('fund')->where('is_active', true)->orderBy('sort_order')->get();
        $supportiveMaster = SupportiveMed::where('is_active', true)->orderBy('category')->orderBy('sort_order')->get();

        $initialItems = $order->details->sortBy('or_orderno')->values()->map(function ($d, $idx) use ($order) {
            return [
                'orderno'    => (int) ($d->or_orderno ?: ($idx + 1)),
                'bag_group'  => $d->or_bag_group ?? '',
                'additives'  => is_array($d->or_additives) ? $d->or_additives : [],
                'medcode'    => $d->or_medcode,
                'dg_name'    => optional($d->medication)->dg_name ?? $d->or_medcode,
                'dg_conc'    => (float) (optional($d->medication)->dg_conc ?: 1),
                'std_dose'   => (float) ($d->or_std_dose ?? $d->or_meddose ?? 0),
                'reduce_pct' => (float) ($d->or_reduce_pct ?? 0),
                'meddose'    => (float) ($d->or_meddose ?? 0),
                'medunit'    => $d->or_medunit ?: '01',
                'soln'       => $d->or_soln ?: 'NSS',
                'solvol'     => (float) ($d->or_solvol ?? 0),
                'medroute'   => $d->or_medroute ?: '01',
                'medtime'    => $d->or_medtime ?: '03',
                'or_start'   => $d->or_start ? Carbon::parse($d->or_start)->format('Y-m-d') : Carbon::parse($order->or_date)->format('Y-m-d'),
                'or_stop'    => $d->or_stop ? Carbon::parse($d->or_stop)->format('Y-m-d') : Carbon::parse($order->or_date)->format('Y-m-d'),
            ];
        })->values();

        $initialSupportive = $order->supportiveMeds->values()->map(function ($sm) {
            return [
                'category'    => $sm->category,
                'sm_code'     => $sm->sm_code ?: 'CUSTOM',
                'sm_name'     => $sm->sm_name,
                'dose'        => $sm->dose ?? '',
                'route'       => $sm->route ?? '',
                'instruction' => $sm->instruction ?? '',
            ];
        })->values();

        return view('pharmacist.edit', compact(
            'order',
            'meds',
            'units',
            'solutions',
            'routes',
            'timings',
            'additives',
            'wards',
            'patientRights',
            'supportiveMaster',
            'initialItems',
            'initialSupportive'
        ));
    }

    /**
     * บันทึกการแก้ไขคำสั่งใช้ยาเคมีบำบัดฉบับเต็มโดยเภสัชกร (ข้อมูลผู้ป่วย/หอผู้ป่วย/สิทธิ + order_d + order_supportive_meds + onc_dayrecord)
     */
    public function update(Request $request, string $orId)
    {
        $order = OrderHeader::with(['details'])->findOrFail($orId);

        $validated = $request->validate([
            'or_patname'             => ['nullable', 'string', 'max:250'],
            'or_age'                 => ['nullable', 'integer', 'min:1', 'max:120'],
            'or_sex'                 => ['nullable', 'in:M,F'],
            'or_ward'                => ['nullable', 'string', 'max:4'],
            'or_right_code'          => ['nullable', 'string', 'max:20', 'exists:patient_rights,right_code'],
            'or_date'                => ['nullable', 'date'],
            'or_cycle'               => ['nullable', 'integer', 'min:1', 'max:99'],
            'or_reg_code'            => ['nullable', 'string', 'max:80'],
            'or_wt'                  => ['nullable', 'numeric', 'min:1', 'max:300'],
            'or_ht'                  => ['nullable', 'numeric', 'min:30', 'max:250'],
            'or_scr'                 => ['nullable', 'numeric', 'min:0.1', 'max:30'],
            'or_bsa'                 => ['nullable', 'numeric', 'min:0.1', 'max:5'],
            'or_gfr'                 => ['nullable', 'numeric', 'min:1', 'max:400'],
            'edit_reason'            => ['nullable', 'string', 'max:255'],
            'resync_day_records'     => ['nullable', 'boolean'],
            'items'                  => ['required', 'array', 'min:1'],
            'items.*.orderno'        => ['required', 'integer', 'min:1', 'max:99'],
            'items.*.bag_group'      => ['nullable', 'string', 'max:20'],
            'items.*.additives_json' => ['nullable', 'string'],
            'items.*.medcode'        => ['required', 'string', 'max:20'],
            'items.*.std_dose'       => ['nullable', 'numeric', 'min:0'],
            'items.*.reduce_pct'     => ['nullable', 'numeric', 'min:0', 'max:90'],
            'items.*.meddose'        => ['required', 'numeric', 'min:0.01'],
            'items.*.medunit'        => ['required', 'string', 'max:10'],
            'items.*.soln'           => ['required', 'string', 'max:20'],
            'items.*.solvol'         => ['required', 'numeric', 'min:0'],
            'items.*.medroute'       => ['required', 'string', 'max:10'],
            'items.*.medtime'        => ['required', 'string', 'max:10'],
            'items.*.or_start'       => ['required', 'date'],
            'items.*.or_stop'        => ['required', 'date'],
            'supportive_submitted'   => ['nullable', 'boolean'],
            'supportive'             => ['nullable', 'array'],
            'supportive.*.category'  => ['required_with:supportive', 'string', 'max:40'],
            'supportive.*.sm_code'   => ['nullable', 'string', 'max:30'],
            'supportive.*.sm_name'   => ['required_with:supportive', 'string', 'max:150'],
            'supportive.*.dose'      => ['nullable', 'string', 'max:100'],
            'supportive.*.route'     => ['nullable', 'string', 'max:50'],
            'supportive.*.instruction' => ['nullable', 'string', 'max:255'],
        ]);

        $medsMap = Medcyto::all()->keyBy('dg_code');

        // Backend Hard Stop: ห้ามบันทึกสารน้ำที่เข้ากันไม่ได้เด็ดขาด (Incompatible Diluent)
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

        $resyncDays = $order->or_confirm == 1 && $request->boolean('resync_day_records', true);

        DB::transaction(function () use ($order, $validated, $medsMap, $resyncDays) {
            // เรียงรายการตาม or_orderno
            $items = collect($validated['items'])->sortBy(fn ($i) => (int) $i['orderno'])->values();

            // 1. แทนที่เฉพาะรายการยาเคมีบำบัดใน order_d (ไม่แตะต้อง order_supportive_meds)
            DB::table('order_d')->where('or_id', $order->or_id)->delete();

            $createdDetails = [];
            $maxReducePct = 0;

            foreach ($items as $idx => $item) {
                $med = $medsMap->get($item['medcode']);
                $conc = ($med && $med->dg_conc > 0) ? (float) $med->dg_conc : 1.0;

                $finalDose = (float) $item['meddose'];
                $stdDose   = isset($item['std_dose']) && $item['std_dose'] > 0 ? (float) $item['std_dose'] : $finalDose;
                $reducePct = (float) ($item['reduce_pct'] ?? 0);
                if ($reducePct > $maxReducePct) {
                    $maxReducePct = $reducePct;
                }

                $workingVol = round($finalDose / $conc, 2);
                $solVol     = (float) $item['solvol'];

                // Parse additives JSON
                $additives = [];
                $additiveVol = 0.0;
                if (!empty($item['additives_json'])) {
                    $decoded = json_decode($item['additives_json'], true);
                    if (is_array($decoded)) {
                        foreach ($decoded as $ad) {
                            $adName = trim((string) ($ad['name'] ?? ''));
                            if ($adName !== '') {
                                $vol = (float) ($ad['vol_ml'] ?? 0);
                                $additives[] = [
                                    'code'   => (string) ($ad['code'] ?? 'CUSTOM'),
                                    'name'   => $adName,
                                    'dose'   => trim((string) ($ad['dose'] ?? '')),
                                    'unit'   => trim((string) ($ad['unit'] ?? '')),
                                    'vol_ml' => $vol,
                                ];
                                $additiveVol += $vol;
                            }
                        }
                    }
                }

                $totalVol = round($solVol + $workingVol + $additiveVol, 2);
                $startDate = Carbon::parse($item['or_start']);
                $stopDate  = Carbon::parse($item['or_stop']);
                if ($stopDate->lt($startDate)) {
                    $stopDate = $startDate->copy();
                }

                $bagGroup = !empty($item['bag_group']) ? strtoupper(trim($item['bag_group'])) : null;

                $detail = OrderDetail::create([
                    'or_id'         => $order->or_id,
                    'or_medcode'    => $item['medcode'],
                    'or_meddose'    => $finalDose,
                    'or_std_dose'   => $stdDose,
                    'or_reduce_pct' => $reducePct,
                    'or_medunit'    => $item['medunit'],
                    'or_soln'       => $item['soln'],
                    'or_medroute'   => $item['medroute'],
                    'or_solvol'     => $solVol,
                    'or_additives'  => !empty($additives) ? $additives : null,
                    'or_medtime'    => $item['medtime'],
                    'or_orderno'    => (int) ($item['orderno'] ?: ($idx + 1)),
                    'or_bag_group'  => $bagGroup,
                    'or_start'      => $startDate->format('Y-m-d'),
                    'or_stop'       => $stopDate->format('Y-m-d'),
                    'or_working'    => $workingVol,
                    'or_totalvol'   => $totalVol,
                    'or_cf'         => $order->or_confirm == 1 ? 1 : 0,
                    'or_hold'       => 0,
                    'or_discont'    => 0,
                ]);

                $createdDetails[] = $detail;
            }

            // 2. อัปเดตข้อมูลหัวใบสั่งยา (order_h: ผู้ป่วย/หอผู้ป่วย/สิทธิ/วันเริ่ม/BSA/GFR + หมายเหตุปรึกษาแพทย์)
            $editReason = trim((string) ($validated['edit_reason'] ?? ''));
            $headerUpdate = [
                'or_pharmacist_id'   => Auth::id(),
                'or_pharmacist_name' => Auth::user()->name,
            ];
            foreach (['or_patname', 'or_age', 'or_sex', 'or_ward', 'or_date', 'or_cycle', 'or_reg_code', 'or_wt', 'or_ht', 'or_scr', 'or_bsa', 'or_gfr'] as $hf) {
                if (isset($validated[$hf]) && $validated[$hf] !== null && $validated[$hf] !== '') {
                    $headerUpdate[$hf] = $validated[$hf];
                }
            }
            if (!empty($validated['or_right_code'])) {
                $pr = PatientRight::where('right_code', $validated['or_right_code'])->first();
                if ($pr) {
                    $headerUpdate['or_right_code'] = $pr->right_code;
                    $headerUpdate['or_right_name'] = $pr->right_name;
                    $headerUpdate['or_fund_code']  = $pr->fund_code;
                }
            }
            if ($maxReducePct > 0 && (float) ($order->or_adjust_percent ?? 0) === 0.0) {
                $headerUpdate['or_adjust_percent'] = $maxReducePct;
            }
            if ($editReason !== '') {
                $stamp = '[เภสัชกร ' . Auth::user()->name . ' แก้ไข ' . now()->format('d/m H:i') . ': ' . $editReason . ']';
                $existingReason = trim((string) ($order->or_adjust_reason ?? ''));
                $combined = $existingReason !== '' ? ($existingReason . ' | ' . $stamp) : $stamp;
                $headerUpdate['or_adjust_reason'] = mb_substr($combined, 0, 250);
            }
            $order->update($headerUpdate);

            // 2.5 อัปเดตรายการยาสนับสนุนและสารน้ำร่วมรักษา (Pre-med / Hydration / Post-med / Home-med)
            if (!empty($validated['supportive_submitted'])) {
                DB::table('order_supportive_meds')->where('or_id', $order->or_id)->delete();
                $supRows = $validated['supportive'] ?? [];
                foreach (array_values($supRows) as $sIdx => $sr) {
                    $smName = trim((string) ($sr['sm_name'] ?? ''));
                    if ($smName === '') continue;
                    OrderSupportiveMed::create([
                        'or_id'       => $order->or_id,
                        'sm_code'     => trim((string) ($sr['sm_code'] ?? 'CUSTOM')) ?: 'CUSTOM',
                        'sm_name'     => $smName,
                        'category'    => $sr['category'],
                        'dose'        => trim((string) ($sr['dose'] ?? '')),
                        'route'       => trim((string) ($sr['route'] ?? '')),
                        'instruction' => trim((string) ($sr['instruction'] ?? '')),
                        'sort_order'  => $sIdx + 1,
                    ]);
                }
            }

            // 3. หากเคยกด Confirm แตกวันแล้ว ให้แตก onc_dayrecord ใหม่ให้ตรงกับคำสั่งที่แก้ทันที
            if ($resyncDays) {
                DB::table('onc_dayrecord')->where('or_id', $order->or_id)->delete();

                foreach ($createdDetails as $detail) {
                    $startDate = Carbon::parse($detail->or_start);
                    $stopDate  = Carbon::parse($detail->or_stop);
                    $totalDays = $startDate->diffInDays($stopDate) + 1;
                    $curr = $startDate->copy();
                    $dayIdx = 1;

                    while ($curr->lte($stopDate)) {
                        OncDayRecord::create([
                            'or_check'     => 1,
                            'or_prep'      => 0,
                            'or_send'      => 0,
                            'or_id'        => $order->or_id,
                            'or_medcode'   => $detail->or_medcode,
                            'or_meddose'   => $detail->or_meddose,
                            'or_medunit'   => $detail->or_medunit,
                            'or_soln'      => $detail->or_soln,
                            'or_medroute'  => $detail->or_medroute,
                            'or_solvol'    => $detail->or_solvol,
                            'or_additives' => $detail->or_additives,
                            'or_medtime'   => $detail->or_medtime,
                            'or_orderno'   => $detail->or_orderno,
                            'or_bag_group' => $detail->or_bag_group,
                            'or_daterec'   => $curr->format('Y-m-d'),
                            'or_start'     => $startDate->format('Y-m-d'),
                            'or_stop'      => $stopDate->format('Y-m-d'),
                            'or_working'   => $detail->or_working ?? 0,
                            'or_totalvol'  => $detail->or_totalvol ?? 0,
                            'or_text'      => "Day {$dayIdx}/{$totalDays}",
                            'or_recstamp'  => now(),
                            'or_hold'      => 0,
                            'or_discont'   => 0,
                        ]);

                        $curr->addDay();
                        $dayIdx++;
                    }
                }
            }
        });

        $msg = 'บันทึกการแก้ไขคำสั่งใช้ยาเคมีบำบัดเรียบร้อยแล้ว';
        if ($resyncDays) {
            $msg .= ' พร้อมอัปเดตตารางแตกคำสั่งรายวัน (onc_dayrecord) ใหม่โดยอัตโนมัติ';
        }

        return redirect()
            ->route('pharmacist.show', $order->or_id)
            ->with('success', $msg);
    }

    /**
     * บันทึก/แก้ไขลำดับการให้ยา (or_orderno) ในหน้ารายละเอียดคำสั่งใช้ยาของเภสัชกร (กรณีไม่มี Regimen หรือปรับลำดับ)
     */
    public function updateSequence(Request $request, string $orId)
    {
        $order = OrderHeader::with(['details'])->findOrFail($orId);

        $validated = $request->validate([
            'sequences'   => ['required', 'array'],
            'sequences.*' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        DB::transaction(function () use ($order, $validated) {
            $existingDetails = $order->details->values();

            // เก็บสถานะเตรียมยา/บริหารยาเดิมของ onc_dayrecord (กรณีเคยกด Confirm ไปแล้ว)
            $existingDayStatus = DB::table('onc_dayrecord')
                ->where('or_id', $order->or_id)
                ->get()
                ->keyBy(fn ($r) => $r->or_daterec . '|' . $r->or_orderno . '|' . $r->or_medcode);

            DB::table('order_d')->where('or_id', $order->or_id)->delete();

            $updatedItems = [];
            foreach ($existingDetails as $idx => $detail) {
                $newSeq = (int) ($validated['sequences'][$idx] ?? $detail->or_orderno ?? ($idx + 1));
                $data = $detail->toArray();
                $data['or_orderno'] = $newSeq;
                $data['old_orderno'] = $detail->or_orderno;
                $updatedItems[] = $data;
            }

            usort($updatedItems, fn ($a, $b) => $a['or_orderno'] <=> $b['or_orderno']);

            foreach ($updatedItems as $item) {
                $oldOrderNo = $item['old_orderno'];
                unset($item['old_orderno'], $item['medication'], $item['unit'], $item['solution'], $item['route'], $item['timing']);
                OrderDetail::create($item);

                // หากเคยแตกรายวันไว้แล้ว ให้ปรับลำดับ or_orderno ใน onc_dayrecord ตามด้วย
                if ($existingDayStatus->isNotEmpty()) {
                    DB::table('onc_dayrecord')
                        ->where('or_id', $order->or_id)
                        ->where('or_orderno', $oldOrderNo)
                        ->where('or_medcode', $item['or_medcode'])
                        ->update(['or_orderno' => $item['or_orderno']]);
                }
            }
        });

        return redirect()
            ->route('pharmacist.show', $order->or_id)
            ->with('success', 'บันทึกลำดับการให้ยาเคมีบำบัดเรียบร้อยแล้ว');
    }

    /**
     * เภสัชกรกด Confirm รับคำสั่งใช้ยา และแตก order_d ออกเป็นรายวันลงในตาราง onc_dayrecord
     */
    public function confirm(Request $request, string $orId)
    {
        $order = OrderHeader::with(['details.medication'])->findOrFail($orId);

        DB::transaction(function () use ($request, $order) {
            // หากเภสัชกรกรอกลำดับการให้ยาเข้ามาพร้อมการกด Confirm ให้อัปเดตลำดับใน order_d ก่อนแตกรายวัน
            if ($request->filled('sequences') && is_array($request->input('sequences'))) {
                $sequences = $request->input('sequences');
                $existingDetails = $order->details->values();
                DB::table('order_d')->where('or_id', $order->or_id)->delete();

                foreach ($existingDetails as $idx => $detail) {
                    $newSeq = (int) ($sequences[$idx] ?? $detail->or_orderno ?? ($idx + 1));
                    $data = $detail->toArray();
                    $data['or_orderno'] = $newSeq;
                    unset($data['medication'], $data['unit'], $data['solution'], $data['route'], $data['timing']);
                    OrderDetail::create($data);
                }

                $order->load(['details.medication']);
            }
            // 1. Update order_h status -> รับคำสั่งแล้ว
            $order->update([
                'or_confirm'         => 1,
                'or_chkflag'         => 1,
                'or_daily'           => 1,
                'or_pharmacist_id'   => Auth::id(),
                'or_pharmacist_name' => Auth::user()->name,
                'or_confirmed_at'    => now(),
            ]);

            // 2. ล้างรายการรายวันเดิมของ or_id นี้ (กรณีเคยแตกไปแล้วเพื่อป้องกันซ้ำซ้อน)
            DB::table('onc_dayrecord')->where('or_id', $order->or_id)->delete();

            // 3. แตกคำสั่งใช้ยา (order_d) เป็นรายวันตามช่วงวันที่ or_start ถึง or_stop
            foreach ($order->details as $detail) {
                $startDate = Carbon::parse($detail->or_start ?: $order->or_date);
                $stopDate  = Carbon::parse($detail->or_stop ?: $startDate);

                if ($stopDate->lt($startDate)) {
                    $stopDate = $startDate->copy();
                }

                $totalDays = $startDate->diffInDays($stopDate) + 1;
                $currentDate = $startDate->copy();
                $dayIndex = 1;

                while ($currentDate->lte($stopDate)) {
                    OncDayRecord::create([
                        'or_check'    => 1,
                        'or_prep'     => 0,
                        'or_send'     => 0,
                        'or_id'       => $order->or_id,
                        'or_medcode'  => $detail->or_medcode,
                        'or_meddose'  => $detail->or_meddose,
                        'or_medunit'  => $detail->or_medunit,
                        'or_soln'      => $detail->or_soln,
                        'or_medroute'  => $detail->or_medroute,
                        'or_solvol'    => $detail->or_solvol,
                        'or_additives' => $detail->or_additives,
                        'or_medtime'   => $detail->or_medtime,
                        'or_orderno'   => $detail->or_orderno,
                        'or_bag_group' => $detail->or_bag_group,
                        'or_daterec'  => $currentDate->format('Y-m-d'),
                        'or_start'    => $startDate->format('Y-m-d'),
                        'or_stop'     => $stopDate->format('Y-m-d'),
                        'or_working'  => $detail->or_working ?? 0,
                        'or_totalvol' => $detail->or_totalvol ?? 0,
                        'or_text'     => "Day {$dayIndex}/{$totalDays}",
                        'or_recstamp' => now(),
                        'or_hold'     => 0,
                        'or_discont'  => 0,
                    ]);

                    $currentDate->addDay();
                    $dayIndex++;
                }

                // Update or_cf in order_d
                DB::table('order_d')
                    ->where('or_id', $order->or_id)
                    ->where('or_orderno', $detail->or_orderno)
                    ->update(['or_cf' => 1]);
            }
        });

        return redirect()
            ->route('pharmacist.show', $order->or_id)
            ->with('success', 'ยืนยันรับคำสั่งใช้ยา ("รับคำสั่งแล้ว") และแตกคำสั่งใช้ยาเป็นรายวันลงตาราง onc_dayrecord เรียบร้อยแล้ว');
    }

    /**
     * อัปเดตสถานะการเตรียมยา / ส่งมอบยา ของแต่ละวัน
     */
    public function updateDayStatus(Request $request, string $orId)
    {
        $daterec = $request->input('or_daterec');
        $action  = $request->input('action'); // 'prep' or 'send'

        $query = DB::table('onc_dayrecord')->where('or_id', $orId);
        if ($daterec) {
            $query->where('or_daterec', $daterec);
        }

        if ($action === 'prep') {
            $query->update([
                'or_prep'        => 1,
                'or_prepared_at' => now(),
            ]);
            OrderHeader::where('or_id', $orId)->update(['or_prepflag' => 1]);
            $msg = 'อัปเดตสถานะเป็น "เตรียมยาแล้วรอส่ง" เรียบร้อยแล้ว';
        } elseif ($action === 'dispatch') {
            $query->update([
                'or_prep'          => 1,
                'or_dispatch'      => 1,
                'or_prepared_at'   => DB::raw('COALESCE(or_prepared_at, NOW())'),
                'or_dispatched_at' => now(),
                'or_dispatched_by' => Auth::user()->name,
            ]);
            OrderHeader::where('or_id', $orId)->update(['or_prepflag' => 1]);
            $msg = 'อัปเดตสถานะเป็น "ส่งยาให้หอผู้ป่วยแล้ว" เรียบร้อยแล้ว';
        } elseif ($action === 'send') {
            $query->update([
                'or_prep'     => 1,
                'or_dispatch' => 1,
                'or_send'     => 1,
            ]);
            OrderHeader::where('or_id', $orId)->update(['or_prepflag' => 1, 'or_sendflag' => 1]);
            $msg = 'บันทึกสถานะ "ส่งมอบ/บริหารยาแล้ว" เรียบร้อยแล้ว';
        } else {
            $msg = 'อัปเดตสถานะเรียบร้อยแล้ว';
        }

        return back()->with('success', $msg);
    }

    /**
     * พิมพ์ใบสั่งยาเคมีบำบัดเต็มรูปแบบ (ขนาด A4 แนวตั้ง — ใช้รูปแบบเดียวกับหน้าแพทย์)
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

        return view('doctor.print-order', [
            'order'   => $order,
            'backUrl' => route('pharmacist.show', $order->or_id),
            'listUrl' => route('pharmacist.index'),
        ]);
    }

    /**
     * พิมพ์ใบจัดยา (Working Formula) ขนาด A5 แนวนอน
     * เมื่อคลิกพิมพ์ใบจัดยา ให้เปลี่ยนสถานะจาก "รอผสม" เป็น "เตรียมยาแล้วรอส่ง" (or_prep = 1) อัตโนมัติ
     */
    public function workingFormula(string $orId)
    {
        $order = OrderHeader::with([
            'details.medication',
            'details.unit',
            'details.solution',
            'details.route',
            'details.timing',
            'dayRecords',
            'ward',
        ])->findOrFail($orId);

        // หากรับคำสั่งแล้วและยังไม่ถูกยกเลิก ให้อัปเดตสถานะเป็น "เตรียมยาแล้วรอส่ง" (or_prep = 1)
        if ((int) ($order->or_cancel ?? 0) === 0 && (int) ($order->or_confirm ?? 0) === 1) {
            DB::table('onc_dayrecord')
                ->where('or_id', $order->or_id)
                ->where('or_prep', 0)
                ->where(fn ($q) => $q->whereNull('or_discont')->orWhere('or_discont', 0))
                ->update([
                    'or_prep'        => 1,
                    'or_prepared_at' => DB::raw('COALESCE(or_prepared_at, NOW())'),
                ]);

            OrderHeader::where('or_id', $order->or_id)->update(['or_prepflag' => 1]);
        }

        return view('pharmacist.print-working-formula', compact('order'));
    }

    /**
     * พิมพ์ฉลากยาเคมีบำบัด (Medication Labels / Stickers)
     */
    public function medicationLabels(Request $request, string $orId)
    {
        $order = OrderHeader::with([
            'details.medication',
            'details.unit',
            'details.solution',
            'details.route',
            'details.timing',
            'dayRecords.medication',
            'dayRecords.unit',
            'dayRecords.solution',
            'dayRecords.route',
            'dayRecords.timing',
            'supportiveMeds',
            'ward',
        ])->findOrFail($orId);

        $filterDate = $request->query('date');
        $filterOrderNo = $request->query('orderno');

        $labels = $order->dayRecords;

        if ($filterDate) {
            $labels = $labels->where('or_daterec', $filterDate);
        }
        if ($filterOrderNo) {
            $labels = $labels->where('or_orderno', (int) $filterOrderNo);
        }

        // หากเพิ่งดูตัวอย่างก่อนกด Confirm (ยังไม่มี dayRecords) ให้สร้างจำลองจาก details เพื่อแสดงฉลากได้ทันที
        if ($labels->isEmpty() && $order->details->isNotEmpty()) {
            $virtualLabels = collect();
            foreach ($order->details as $d) {
                $start = Carbon::parse($d->or_start ?: $order->or_date);
                $stop  = Carbon::parse($d->or_stop ?: $start);
                $totalDays = $start->diffInDays($stop) + 1;
                $curr = $start->copy();
                $dayIdx = 1;
                while ($curr->lte($stop)) {
                    $virtualLabels->push((object) [
                        'or_id'       => $order->or_id,
                        'or_medcode'  => $d->or_medcode,
                        'or_meddose'  => $d->or_meddose,
                        'or_medunit'  => $d->or_medunit,
                        'or_soln'      => $d->or_soln,
                        'or_solvol'    => $d->or_solvol,
                        'or_additives' => $d->or_additives,
                        'or_medroute'  => $d->or_medroute,
                        'or_medtime'   => $d->or_medtime,
                        'or_orderno'   => $d->or_orderno,
                        'or_bag_group' => $d->or_bag_group,
                        'or_daterec'  => $curr->format('Y-m-d'),
                        'or_start'    => $d->or_start,
                        'or_stop'     => $d->or_stop,
                        'or_working'  => $d->or_working,
                        'or_totalvol' => $d->or_totalvol,
                        'or_text'     => "Day {$dayIdx}/{$totalDays}",
                        'medication'  => $d->medication,
                        'unit'        => $d->unit,
                        'solution'    => $d->solution,
                        'route'       => $d->route,
                        'timing'      => $d->timing,
                    ]);
                    $curr->addDay();
                    $dayIdx++;
                }
            }
            $labels = $virtualLabels;
        }

        $availableDates = $order->dayRecords->pluck('or_daterec')->unique()->sort()->values();

        return view('pharmacist.print-labels', compact('order', 'labels', 'filterDate', 'availableDates'));
    }

    /**
     * หน้าพิมพ์สติกเกอร์ยาเคมีบำบัดประจำวัน (รวมคนไข้ทุกรายตามวันที่ให้ยา เลือกพิมพ์รายคนไข้ / ทั้งหมดได้)
     */
    public function dailyStickers(Request $request)
    {
        $selectedDate = $request->query('date', today()->format('Y-m-d'));
        $selectedOrId = $request->query('or_id', '');

        // 1. ดึงรายการจาก onc_dayrecord ตามวันที่ให้ยา (or_daterec)
        $dayRecords = OncDayRecord::with([
            'orderHeader.ward',
            'medication',
            'unit',
            'solution',
            'route',
            'timing',
        ])
            ->whereDate('or_daterec', $selectedDate)
            ->where(fn ($q) => $q->whereNull('or_discont')->orWhere('or_discont', 0))
            ->whereHas('orderHeader', fn ($q) => $q->where('or_cancel', 0))
            ->orderBy('or_id')
            ->orderBy('or_orderno')
            ->get();

        $existingOrIds = $dayRecords->pluck('or_id')->unique()->toArray();

        // 2. ดึงรายการจาก order_d ที่อยู่ในช่วงวันที่ให้ยา (or_start <= selectedDate <= or_stop) แต่ยังไม่ได้กด Confirm แตกลง onc_dayrecord
        $pendingOrders = OrderHeader::with([
            'details.medication',
            'details.unit',
            'details.solution',
            'details.route',
            'details.timing',
            'ward',
        ])
            ->where('or_cancel', 0)
            ->whereNotIn('or_id', $existingOrIds)
            ->whereHas('details', function ($q) use ($selectedDate) {
                $q->whereDate('or_start', '<=', $selectedDate)
                  ->whereDate('or_stop', '>=', $selectedDate);
            })
            ->orderBy('or_id')
            ->get();

        $allStickersOnDate = collect($dayRecords);

        foreach ($pendingOrders as $order) {
            foreach ($order->details as $d) {
                $start = Carbon::parse($d->or_start ?: $order->or_date);
                $stop  = Carbon::parse($d->or_stop ?: $start);
                $target = Carbon::parse($selectedDate);

                if ($target->betweenIncluded($start, $stop)) {
                    $totalDays = $start->diffInDays($stop) + 1;
                    $dayIdx = $start->diffInDays($target) + 1;

                    $allStickersOnDate->push((object) [
                        'or_id'        => $order->or_id,
                        'or_medcode'   => $d->or_medcode,
                        'or_meddose'   => $d->or_meddose,
                        'or_medunit'   => $d->or_medunit,
                        'or_soln'       => $d->or_soln,
                        'or_solvol'     => $d->or_solvol,
                        'or_additives'  => $d->or_additives,
                        'or_medroute'   => $d->or_medroute,
                        'or_medtime'    => $d->or_medtime,
                        'or_orderno'    => $d->or_orderno,
                        'or_bag_group'  => $d->or_bag_group,
                        'or_daterec'   => $selectedDate,
                        'or_start'     => $d->or_start,
                        'or_stop'      => $d->or_stop,
                        'or_working'   => $d->or_working,
                        'or_totalvol'  => $d->or_totalvol,
                        'or_text'      => "Day {$dayIdx}/{$totalDays}",
                        'orderHeader'  => $order,
                        'medication'   => $d->medication,
                        'unit'         => $d->unit,
                        'solution'     => $d->solution,
                        'route'        => $d->route,
                        'timing'       => $d->timing,
                    ]);
                }
            }
        }

        // 3. จัดกลุ่มรายชื่อคนไข้ทั้งหมดที่มีคิวรับยาในวันที่เลือก (เพิ่มสติกเกอร์สรุปรายการยาประจำวันอีก 1 ดวงต่อคนไข้)
        $patientsGroup = $allStickersOnDate->groupBy('or_id')->map(function ($items, $orId) {
            $first = $items->first();
            $header = $first->orderHeader;
            return (object) [
                'or_id'          => $orId,
                'or_hn'          => optional($header)->or_hn ?? '-',
                'or_patname'     => optional($header)->or_patname ?? '-',
                'or_reg_code'    => optional($header)->or_reg_code ?? '-',
                'or_confirm'     => optional($header)->or_confirm ?? 0,
                'ward_name'      => optional(optional($header)->ward)->wd_name ?? optional($header)->or_ward ?? '-',
                'doses_count'    => $items->count(),
                'stickers_count' => $items->count() + 1, // ยารายขวด + 1 ดวงสรุปรายการยาประจำวัน
                'orderHeader'    => $header,
                'items'          => $items->sortBy('or_orderno')->values(),
            ];
        });

        // 4. กรองรายการสติกเกอร์ที่จะแสดงผล (ทั้งหมด หรือ เฉพาะคนไข้ที่เลือก)
        $stickers = $selectedOrId
            ? $allStickersOnDate->where('or_id', $selectedOrId)->values()
            : $allStickersOnDate->values();

        // 5. รวบรวมวันที่ที่มีรายการยาเพื่อแสดงปุ่มเลือกวันที่ด่วน
        $datesFromDayRecord = OncDayRecord::select('or_daterec')
            ->distinct()
            ->orderBy('or_daterec')
            ->pluck('or_daterec');

        $datesFromOrderD = DB::table('order_d')
            ->select('or_start', 'or_stop')
            ->whereNotNull('or_start')
            ->get();

        $dateSet = collect($datesFromDayRecord);
        foreach ($datesFromOrderD as $od) {
            $s = Carbon::parse($od->or_start);
            $e = Carbon::parse($od->or_stop ?: $od->or_start);
            while ($s->lte($e)) {
                $dateSet->push($s->format('Y-m-d'));
                $s->addDay();
            }
        }
        $activeDates = $dateSet->unique()->sort()->values();

        return view('pharmacist.daily-stickers', compact(
            'selectedDate',
            'selectedOrId',
            'patientsGroup',
            'stickers',
            'allStickersOnDate',
            'activeDates'
        ));
    }

    /**
     * ศูนย์จัดส่งยาและออกใบนำส่งยาแบบแยกรอบ (Batch Dispatch — เฉพาะเคสที่ยังไม่เคยส่ง)
     */
    public function dispatchIndex(Request $request)
    {
        $selectedDate  = $request->query('date', today()->format('Y-m-d'));
        $selectedWard  = trim((string) $request->query('ward', ''));
        $excludedWards = array_values(array_filter(array_map('trim', (array) $request->query('exclude_wards', []))));

        // คิวผู้ป่วยรอจัดส่ง: เฉพาะรายการที่ "เตรียมยาแล้วรอส่ง" (or_prep=1) และยังไม่เคยออกใบนำส่ง (or_dispatch=0, or_dispatch_batch IS NULL, or_send=0, ไม่ยกเลิก)
        $pendingQuery = OncDayRecord::with([
            'orderHeader.ward',
            'medication',
            'unit',
            'solution',
            'route',
            'timing',
        ])
            ->whereDate('or_daterec', $selectedDate)
            ->where('or_prep', 1)
            ->where('or_dispatch', 0)
            ->whereNull('or_dispatch_batch')
            ->where('or_send', 0)
            ->where(fn ($q) => $q->whereNull('or_discont')->orWhere('or_discont', 0))
            ->whereHas('orderHeader', function ($q) use ($selectedWard, $excludedWards) {
                $q->where('or_cancel', 0);
                if ($selectedWard !== '') {
                    $q->where('or_ward', $selectedWard);
                }
                if (!empty($excludedWards)) {
                    $q->whereNotIn('or_ward', $excludedWards);
                }
            })
            ->orderBy('or_id')
            ->orderBy('or_orderno');

        $pendingRecords = $pendingQuery->get();

        // จัดกลุ่มตามผู้ป่วย (1 แถว = 1 ผู้ป่วยในวันนั้น) พร้อมนับจำนวนถุงจริง (ตาม or_bag_group)
        $pendingPatients = $pendingRecords->groupBy('or_id')->map(function ($items, $orId) {
            $first  = $items->first();
            $header = $first->orderHeader;

            $bagKeys = $items->map(fn ($it, $i) => !empty($it->or_bag_group) ? ('BAG:' . $it->or_bag_group) : ('S:' . $it->or_orderno . '_' . $i))->unique();

            return (object) [
                'or_id'       => $orId,
                'or_hn'       => optional($header)->or_hn ?? '-',
                'or_patname'  => optional($header)->or_patname ?? '-',
                'or_reg_code' => optional($header)->or_reg_code ?? '-',
                'or_cycle'    => optional($header)->or_cycle ?? 1,
                'ward_code'   => optional($header)->or_ward ?? '-',
                'ward_name'   => optional(optional($header)->ward)->wd_name ?? optional($header)->or_ward ?? '-',
                'all_prepped' => $items->every(fn ($i) => (int) $i->or_prep === 1),
                'doses_count' => $items->count(),
                'bags_count'  => $bagKeys->count(),
                'items'       => $items->sortBy('or_orderno')->values(),
            ];
        })->sortBy('ward_name')->values();

        // ประวัติใบนำส่งยาที่ออกไปแล้วในวันที่เลือก (พิมพ์ซ้ำได้)
        $dispatchedBatches = DispatchBatch::whereDate('dispatch_date', $selectedDate)
            ->orderByDesc('dispatched_at')
            ->orderByDesc('id')
            ->get();

        $wards = Ward::orderBy('wd_code')->get();

        return view('pharmacist.dispatch', compact(
            'selectedDate',
            'selectedWard',
            'excludedWards',
            'wards',
            'pendingPatients',
            'dispatchedBatches'
        ));
    }

    /**
     * บันทึกการปล่อยยาออกรอบใหม่ -> เปลี่ยนสถานะเป็นกำลังนำส่ง & สร้างเลขที่ใบนำส่งใหม่ (ไม่มีเคสเก่าปน)
     */
    public function dispatchStore(Request $request)
    {
        $validated = $request->validate([
            'dispatch_date' => ['required', 'date'],
            'or_ids'        => ['required', 'array', 'min:1'],
            'or_ids.*'      => ['required', 'string', 'max:20'],
            'runner_name'   => ['nullable', 'string', 'max:150'],
            'note'          => ['nullable', 'string', 'max:255'],
        ], [
            'or_ids.required' => 'กรุณาติ๊กเลือกผู้ป่วยที่ต้องการนำส่งอย่างน้อย 1 ราย',
        ]);

        $dateStr = Carbon::parse($validated['dispatch_date'])->format('Y-m-d');
        $selectedOrIds = array_values(array_unique($validated['or_ids']));

        // กรองซ้ำระดับฐานข้อมูลอีกครั้ง เอาเฉพาะเคสที่เตรียมยาเสร็จแล้ว (or_prep=1) และยังไม่เคยถูกส่งออกจริง (ป้องกันกดซ้ำ/ปนเคสเก่า 100%)
        $eligibleRecords = OncDayRecord::whereDate('or_daterec', $dateStr)
            ->whereIn('or_id', $selectedOrIds)
            ->where('or_prep', 1)
            ->where('or_dispatch', 0)
            ->whereNull('or_dispatch_batch')
            ->where('or_send', 0)
            ->where(fn ($q) => $q->whereNull('or_discont')->orWhere('or_discont', 0))
            ->get();

        if ($eligibleRecords->isEmpty()) {
            return redirect()
                ->route('pharmacist.dispatch.index', ['date' => $dateStr])
                ->with('error', 'รายการที่เลือกถูกส่งออกไปแล้ว หรือไม่มีรายการที่พร้อมนำส่ง');
        }

        $batchNo = DB::transaction(function () use ($dateStr, $eligibleRecords, $validated) {
            $prefix = 'DISP-' . Carbon::parse($dateStr)->format('ymd') . '-';
            $existingCount = DispatchBatch::where('batch_no', 'like', $prefix . '%')->count();
            $seq = $existingCount + 1;
            $batchNo = $prefix . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
            while (DispatchBatch::where('batch_no', $batchNo)->exists()) {
                $seq++;
                $batchNo = $prefix . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
            }

            $orIdsToDispatch = $eligibleRecords->pluck('or_id')->unique()->values();
            $totalBags = 0;
            foreach ($eligibleRecords->groupBy('or_id') as $items) {
                $totalBags += $items->map(fn ($it, $i) => !empty($it->or_bag_group) ? ('BAG:' . $it->or_bag_group) : ('S:' . $it->or_orderno . '_' . $i))->unique()->count();
            }

            DispatchBatch::create([
                'batch_no'       => $batchNo,
                'dispatch_date'  => $dateStr,
                'patients_count' => $orIdsToDispatch->count(),
                'bags_count'     => $totalBags,
                'dispatched_by'  => Auth::user()->name,
                'runner_name'    => trim((string) ($validated['runner_name'] ?? '')) ?: null,
                'note'           => trim((string) ($validated['note'] ?? '')) ?: null,
                'dispatched_at'  => now(),
            ]);

            DB::table('onc_dayrecord')
                ->whereDate('or_daterec', $dateStr)
                ->whereIn('or_id', $orIdsToDispatch->toArray())
                ->where('or_dispatch', 0)
                ->whereNull('or_dispatch_batch')
                ->where('or_send', 0)
                ->update([
                    'or_prep'           => 1,
                    'or_dispatch'       => 1,
                    'or_dispatch_batch' => $batchNo,
                    'or_prepared_at'    => DB::raw('COALESCE(or_prepared_at, NOW())'),
                    'or_dispatched_at'  => now(),
                    'or_dispatched_by'  => Auth::user()->name,
                ]);

            OrderHeader::whereIn('or_id', $orIdsToDispatch->toArray())->update(['or_prepflag' => 1]);

            return $batchNo;
        });

        return redirect()
            ->route('pharmacist.dispatch.print', $batchNo)
            ->with('success', "สร้างใบนำส่งยาเลขที่ {$batchNo} และเปลี่ยนสถานะเป็น \"ส่งยาให้หอผู้ป่วยแล้ว\" เรียบร้อยแล้ว");
    }

    /**
     * พิมพ์ใบนำส่งยาเคมีบำบัด (ขนาด A4 — แสดงเฉพาะเคสในรอบ batch_no นี้เท่านั้น)
     */
    public function dispatchPrint(string $batchNo)
    {
        $batch = DispatchBatch::where('batch_no', $batchNo)->firstOrFail();

        $records = OncDayRecord::with([
            'orderHeader.ward',
            'medication',
            'unit',
            'solution',
            'route',
            'timing',
        ])
            ->where('or_dispatch_batch', $batch->batch_no)
            ->orderBy('or_id')
            ->orderBy('or_orderno')
            ->get();

        // จัดกลุ่มตามผู้ป่วย เรียงตามหอผู้ป่วย
        $patients = $records->groupBy('or_id')->map(function ($items, $orId) {
            $first  = $items->first();
            $header = $first->orderHeader;

            $sorted = $items->sortBy('or_orderno')->values();
            $bags = collect();
            $bMap = [];
            foreach ($sorted as $idx => $it) {
                $bKey = !empty($it->or_bag_group) ? ('BAG:' . $it->or_bag_group) : ('S:' . $it->or_orderno . '_' . $idx);
                if (!isset($bMap[$bKey])) {
                    $bMap[$bKey] = $bags->count();
                    $bags->push((object) ['bag_group' => $it->or_bag_group, 'items' => collect([$it])]);
                } else {
                    $bags[$bMap[$bKey]]->items->push($it);
                }
            }

            return (object) [
                'or_id'       => $orId,
                'or_hn'       => optional($header)->or_hn ?? '-',
                'or_patname'  => optional($header)->or_patname ?? '-',
                'or_reg_code' => optional($header)->or_reg_code ?? '-',
                'or_cycle'    => optional($header)->or_cycle ?? 1,
                'ward_code'   => optional($header)->or_ward ?? '-',
                'ward_name'   => optional(optional($header)->ward)->wd_name ?? optional($header)->or_ward ?? '-',
                'bags'        => $bags,
                'bags_count'  => $bags->count(),
            ];
        })->sortBy('ward_name')->values();

        return view('pharmacist.print-dispatch', compact('batch', 'patients'));
    }
}
