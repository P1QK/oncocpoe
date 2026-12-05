<?php

namespace App\Http\Controllers;

use App\Models\DispatchBatch;
use App\Models\InsuranceFund;
use App\Models\Medcyto;
use App\Models\OrderHeader;
use App\Models\Ward;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AnalyticsReportController extends Controller
{
    public function index(Request $request)
    {
        $data = $this->buildAnalyticsData($request);
        return view('reports.analytics', $data);
    }

    public function printPreview(Request $request, string $section)
    {
        $titles = [
            'drugs'    => '1. รายงานปริมาณการใช้ยาเคมีบำบัดแต่ละชนิด (Drug Utilization Report)',
            'regimens' => '2. รายงานสูตรยาเคมีบำบัดที่ถูกสั่งทั้งหมด เรียงลำดับ (Top Regimen Ranking)',
            'diluents' => '3. รายงานปริมาณการใช้สารน้ำ สารผสมเพิ่มเติม และยาสนับสนุน (Diluents & Supportive Meds)',
            'tat'      => '4. รายงานตัวชี้วัดระยะเวลารอคอยและประสิทธิภาพกระบวนการ (Turnaround Time — TAT KPI)',
            'wards'    => '5. รายงานภาระงานเคมีบำบัดแยกตามหอผู้ป่วยและรอบจัดส่ง (Ward Workload & Dispatch)',
            'safety'   => '6. รายงานความปลอดภัยด้านยา การแทรกแซง และรายการยกเลิกคำสั่ง (Clinical Safety & Cost Avoidance)',
            'savings'  => '7. รายงานมูลค่าการประหยัดยาจากการผสมรวมศูนย์ (Centralized Vial Sharing & Cost Savings)',
            'all'      => 'รายงานสรุปสถิติการใช้ยาและตัวชี้วัดประสิทธิภาพงานเคมีบำบัด (Executive Summary — ครบ 7 หมวด)',
        ];

        if (!array_key_exists($section, $titles)) {
            abort(404, 'ไม่พบหมวดรายงานที่ระบุ');
        }

        $data = $this->buildAnalyticsData($request);
        $data['section'] = $section;
        $data['reportTitle'] = $titles[$section];
        $data['allTitles'] = $titles;

        return view('reports.analytics-print', $data);
    }

    public function exportCsv(Request $request)
    {
        $section = $request->query('section', 'drugs');
        $data = $this->buildAnalyticsData($request);
        $filename = "COPS_Report_{$section}_{$data['startDate']}_to_{$data['endDate']}.csv";

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($section, $data) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM for Microsoft Excel Thai support
            fwrite($out, "\xEF\xBB\xBF");

            if ($section === 'regimens') {
                fputcsv($out, ['อันดับ', 'รหัสสูตรยา (Regimen)', 'ประเภท', 'จำนวนคำสั่ง (ครั้ง)', 'ผู้ป่วยไม่ซ้ำราย (HN)', 'สัดส่วน (%)', 'Cycle เฉลี่ย']);
                foreach ($data['regimenRanking'] as $i => $r) {
                    fputcsv($out, [$i + 1, $r->reg_code, $r->setting, $r->orders_count, $r->unique_patients, $r->share_pct, $r->avg_cycle]);
                }
            } elseif ($section === 'diluents') {
                fputcsv($out, ['สารน้ำเจือจาง (Diluent)', 'ปริมาตรต่อถุง (mL)', 'จำนวนถุงที่ใช้', 'ปริมาตรรวม (mL)', 'ปริมาตรรวม (ลิตร)']);
                foreach ($data['diluentUsage'] as $d) {
                    fputcsv($out, [$d->sol_label, $d->sol_vol, $d->bags_count, $d->total_ml, round($d->total_ml / 1000, 2)]);
                }
            } elseif ($section === 'wards') {
                fputcsv($out, ['รหัสหอผู้ป่วย', 'ชื่อหอผู้ป่วย', 'จำนวนใบสั่งยา', 'ผู้ป่วยไม่ซ้ำราย', 'จำนวนถุงยา', 'ถุงผสมรวมหลายยา', 'บริหารยาแล้ว (%)']);
                foreach ($data['wardWorkload'] as $w) {
                    fputcsv($out, [$w->ward_code, $w->ward_name, $w->orders_count, $w->unique_patients, $w->bags_count, $w->admix_bags, $w->admin_rate]);
                }
            } elseif ($section === 'savings') {
                fputcsv($out, [
                    'รหัสยา', 'ชื่อยาเคมีบำบัด', 'ขนาดต่อขวด (mg/vial)', 'ราคาทุน/ขวด (บาท)',
                    'จำนวนโดส', 'ปริมาณยาใช้จริง', 'ขวดหากจ่ายแยก', 'ยาเหลือทิ้งหากจ่ายแยก',
                    'ขวดผสมรวม (แชร์รายวัน)', 'ยาเหลือทิ้งหลังแชร์', 'ประหยัดได้ (ขวด)',
                    'ลดยาสูญเสียได้ (mg)', 'มูลค่าประหยัดได้จริง (บาท)'
                ]);
                foreach ($data['vialSavings'] as $s) {
                    fputcsv($out, [
                        $s->medcode, $s->dg_name, $s->vial_strength, $s->vial_price,
                        $s->doses_count, $s->total_dose, $s->ind_vials, $s->ind_waste_mg,
                        $s->shared_vials, $s->shared_waste_mg, $s->vials_saved,
                        $s->mg_saved, $s->cost_saved,
                    ]);
                }
            } else {
                // Default: drugs
                fputcsv($out, ['รหัสยา', 'ชื่อยาเคมีบำบัด', 'จำนวนโดส (วัน)', 'ปริมาณยารวม (mg/Units)', 'ปริมาตรดูดยารวม (mL)', 'ประมาณการจำนวนขวด', 'ประมาณการมูลค่า (บาท)']);
                foreach ($data['drugUtilization'] as $d) {
                    fputcsv($out, [$d->medcode, $d->dg_name, $d->doses_count, $d->total_dose, $d->total_working_ml, $d->est_vials, $d->est_cost]);
                }
            }

            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function buildAnalyticsData(Request $request): array
    {
        $startDate = $request->query('start_date', today()->startOfMonth()->format('Y-m-d'));
        $endDate   = $request->query('end_date', today()->format('Y-m-d'));
        $selectedWard = trim((string) $request->query('ward', ''));
        $selectedFund = strtoupper(trim((string) $request->query('fund', '')));

        if ($endDate < $startDate) {
            $endDate = $startDate;
        }

        $ordersQuery = OrderHeader::with([
            'details.medication',
            'details.unit',
            'details.solution',
            'dayRecords',
            'supportiveMeds',
            'ward',
            'fund',
        ])
            ->whereDate('or_date', '>=', $startDate)
            ->whereDate('or_date', '<=', $endDate)
            ->orderByDesc('or_date')
            ->orderByDesc('or_id');

        if ($selectedWard !== '') {
            $ordersQuery->where('or_ward', $selectedWard);
        }
        if ($selectedFund !== '') {
            $ordersQuery->where('or_fund_code', $selectedFund);
        }

        $allOrders       = $ordersQuery->get();
        $activeOrders    = $allOrders->where('or_cancel', 0)->values();
        $cancelledOrders = $allOrders->where('or_cancel', 1)->values();
        $medsMap         = Medcyto::all()->keyBy('dg_code');
        $wards           = Ward::orderBy('wd_code')->get();
        $funds           = InsuranceFund::orderBy('sort_order')->get();

        // ------------------------------------------------------------------
        // 1. รายงานการใช้ยาเคมีบำบัดแต่ละชนิด (Drug Utilization)
        // ------------------------------------------------------------------
        $drugAgg = [];
        $diluentAgg = [];
        $additiveAgg = [];
        $dailyDrugDoses = []; // [$medcode][$Y-m-d][] = dose (สำหรับคำนวณ Vial Sharing รายวัน)
        $oralDrugCodes = ['CAPE']; // ยาเม็ดรับประทาน ไม่นับใน Vial Sharing ยาฉีด
        $totalPhysicalBags = 0;
        $totalAdmixBags = 0;

        foreach ($activeOrders as $ord) {
            // ใช้รายละเอียดจาก order_d × จำนวนวัน เพื่อให้ครอบคลุมทั้งคำสั่งที่ Confirm แล้วและเพิ่งสั่ง
            $bagSeenInOrder = [];

            foreach ($ord->details as $d) {
                if ((int) ($d->or_discont ?? 0) === 1) {
                    continue;
                }
                $days = 1;
                if ($d->or_start && $d->or_stop) {
                    $days = max(1, Carbon::parse($d->or_start)->diffInDays(Carbon::parse($d->or_stop)) + 1);
                }

                $code = $d->or_medcode;
                $med  = $medsMap->get($code);
                $doseTotal = (float) $d->or_meddose * $days;
                $workTotal = (float) ($d->or_working ?? 0) * $days;

                if (!isset($drugAgg[$code])) {
                    $drugAgg[$code] = [
                        'medcode'          => $code,
                        'dg_name'          => optional($med)->dg_name ?? $code,
                        'dg_vol'           => (float) (optional($med)->dg_vol ?: 0),
                        'dg_price'         => (float) (optional($med)->dg_price ?: 0),
                        'unit'             => optional($d->unit)->un_unit ?? 'mg',
                        'orders_count'     => 0,
                        'doses_count'      => 0,
                        'total_dose'       => 0.0,
                        'total_working_ml' => 0.0,
                    ];
                }
                $drugAgg[$code]['orders_count'] += 1;
                $drugAgg[$code]['doses_count'] += $days;
                $drugAgg[$code]['total_dose'] += $doseTotal;
                $drugAgg[$code]['total_working_ml'] += $workTotal;

                // บันทึกขนาดยารายวันสำหรับคำนวณ Centralized Vial Sharing (เฉพาะยาฉีด)
                $singleDose = (float) $d->or_meddose;
                $baseMedCode = preg_replace('/^(UC-|SSO-|฿฿-)/u', '', strtoupper((string) $code));
                if ($singleDose > 0 && !in_array($baseMedCode, $oralDrugCodes, true)) {
                    $baseDay = $d->or_start
                        ? Carbon::parse($d->or_start)
                        : ($ord->or_date ? Carbon::parse($ord->or_date) : today());
                    for ($dayOffset = 0; $dayOffset < $days; $dayOffset++) {
                        $dayKey = $baseDay->copy()->addDays($dayOffset)->format('Y-m-d');
                        $dailyDrugDoses[$code][$dayKey][] = $singleDose;
                    }
                }

                // นับสารผสมเพิ่มเติมในขวด (or_additives)
                if (!empty($d->or_additives) && is_array($d->or_additives)) {
                    foreach ($d->or_additives as $ad) {
                        $adName = trim((string) ($ad['name'] ?? ''));
                        if ($adName === '') {
                            continue;
                        }
                        if (!isset($additiveAgg[$adName])) {
                            $additiveAgg[$adName] = [
                                'name'        => $adName,
                                'times_used'  => 0,
                                'total_vol'   => 0.0,
                                'sample_dose' => trim(($ad['dose'] ?? '') . ' ' . ($ad['unit'] ?? '')),
                            ];
                        }
                        $additiveAgg[$adName]['times_used'] += $days;
                        $additiveAgg[$adName]['total_vol'] += ((float) ($ad['vol_ml'] ?? 0)) * $days;
                    }
                }

                // นับถุงสารน้ำจริง (หากอยู่ใน bag_group เดียวกันให้นับเป็น 1 ถุงต่อวัน!)
                $bagKey = !empty($d->or_bag_group)
                    ? ('BAG:' . $d->or_bag_group)
                    : ('SINGLE:' . $d->or_orderno . '_' . $code);

                if (!isset($bagSeenInOrder[$bagKey])) {
                    $bagSeenInOrder[$bagKey] = [
                        'days'      => $days,
                        'is_admix'  => !empty($d->or_bag_group),
                        'drugs_cnt' => 1,
                        'sol_code'  => $d->or_soln ?: 'NONE',
                        'sol_name'  => optional($d->solution)->so_name ?? ($d->or_soln ?: 'ไม่ผสมสารน้ำ'),
                        'sol_vol'   => (float) ($d->or_solvol ?? 0),
                    ];
                } else {
                    $bagSeenInOrder[$bagKey]['drugs_cnt'] += 1;
                }
            }

            foreach ($bagSeenInOrder as $bInfo) {
                $totalPhysicalBags += $bInfo['days'];
                if ($bInfo['drugs_cnt'] > 1) {
                    $totalAdmixBags += $bInfo['days'];
                }
                if ($bInfo['sol_code'] !== 'NONE' && $bInfo['sol_vol'] > 0) {
                    $dKey = $bInfo['sol_code'] . '|' . (int) $bInfo['sol_vol'];
                    if (!isset($diluentAgg[$dKey])) {
                        $diluentAgg[$dKey] = [
                            'sol_code'   => $bInfo['sol_code'],
                            'sol_label'  => $bInfo['sol_name'],
                            'sol_vol'    => (int) $bInfo['sol_vol'],
                            'bags_count' => 0,
                            'total_ml'   => 0.0,
                        ];
                    }
                    $diluentAgg[$dKey]['bags_count'] += $bInfo['days'];
                    $diluentAgg[$dKey]['total_ml'] += $bInfo['sol_vol'] * $bInfo['days'];
                }
            }
        }

        $drugUtilization = collect($drugAgg)->map(function ($d) {
            $vials = ($d['dg_vol'] > 0) ? (int) ceil($d['total_working_ml'] / $d['dg_vol']) : 0;
            $cost  = ($vials > 0 && $d['dg_price'] > 0) ? round($vials * $d['dg_price'], 2) : 0.0;
            return (object) [
                'medcode'          => $d['medcode'],
                'dg_name'          => $d['dg_name'],
                'unit'             => $d['unit'],
                'orders_count'     => $d['orders_count'],
                'doses_count'      => $d['doses_count'],
                'total_dose'       => round($d['total_dose'], 2),
                'total_working_ml' => round($d['total_working_ml'], 2),
                'est_vials'        => $vials,
                'est_cost'         => $cost,
            ];
        })->sortByDesc('doses_count')->values();

        $diluentUsage = collect($diluentAgg)->map(fn ($x) => (object) $x)->sortByDesc('bags_count')->values();
        $additiveUsage = collect($additiveAgg)->map(fn ($x) => (object) $x)->sortByDesc('times_used')->values();

        // ยาสนับสนุนร่วมรักษา (Supportive Meds Consumption)
        $supAgg = [];
        foreach ($activeOrders as $ord) {
            foreach ($ord->supportiveMeds as $sm) {
                $sKey = $sm->category . '|' . $sm->sm_name;
                if (!isset($supAgg[$sKey])) {
                    $supAgg[$sKey] = [
                        'category'   => $sm->category,
                        'sm_name'    => $sm->sm_name,
                        'times_used' => 0,
                        'sample_dose'=> $sm->dose,
                    ];
                }
                $supAgg[$sKey]['times_used'] += 1;
            }
        }
        $supportiveUsage = collect($supAgg)->map(fn ($x) => (object) $x)->sortByDesc('times_used')->values();

        // ------------------------------------------------------------------
        // 2. รายงานสูตรยาที่ถูกสั่งทั้งหมด เรียงลำดับ (Top Regimen Ranking)
        // ------------------------------------------------------------------
        $totalActiveCount = max(1, $activeOrders->count());
        $regimenRanking = $activeOrders->groupBy(fn ($o) => $o->or_reg_code ?: 'CUSTOM')
            ->map(function ($group, $regCode) use ($totalActiveCount) {
                $setting = str_contains(strtoupper($regCode), '(IPD)') ? 'IPD'
                    : (str_contains(strtoupper($regCode), '(OPD)') ? 'OPD'
                    : ($group->first()->or_ward === '000' ? 'OPD' : 'IPD'));
                return (object) [
                    'reg_code'        => $regCode,
                    'setting'         => $setting,
                    'orders_count'    => $group->count(),
                    'unique_patients' => $group->pluck('or_hn')->unique()->count(),
                    'share_pct'       => round(($group->count() / $totalActiveCount) * 100, 1),
                    'avg_cycle'       => round((float) $group->avg('or_cycle'), 1),
                ];
            })
            ->sortByDesc('orders_count')
            ->values();

        // ------------------------------------------------------------------
        // 3. รายงานระยะเวลารอคอยและประสิทธิภาพกระบวนการ (TAT KPI: All / OPD / IPD)
        // ------------------------------------------------------------------
        $tatBuckets = [
            'ALL' => ['o2c' => [], 'c2p' => [], 'p2d' => [], 'd2a' => [], 'tot' => []],
            'OPD' => ['o2c' => [], 'c2p' => [], 'p2d' => [], 'd2a' => [], 'tot' => []],
            'IPD' => ['o2c' => [], 'c2p' => [], 'p2d' => [], 'd2a' => [], 'tot' => []],
        ];

        foreach ($activeOrders as $ord) {
            $bucketKey = ($ord->or_ward === '000') ? 'OPD' : 'IPD';
            $oAt = $ord->or_created_at ? Carbon::parse($ord->or_created_at) : null;
            $cAt = $ord->or_confirmed_at ? Carbon::parse($ord->or_confirmed_at) : null;
            $pAt = $ord->dayRecords->pluck('or_prepared_at')->filter()->sort()->first();
            $dAt = $ord->dayRecords->pluck('or_dispatched_at')->filter()->sort()->first();
            $aAt = $ord->dayRecords->pluck('or_administered_at')->filter()->sort()->last();

            $pC = $pAt ? Carbon::parse($pAt) : null;
            $dC = $dAt ? Carbon::parse($dAt) : null;
            $aC = $aAt ? Carbon::parse($aAt) : null;

            $pairs = [
                'o2c' => [$oAt, $cAt],
                'c2p' => [$cAt, $pC],
                'p2d' => [$pC, $dC],
                'd2a' => [$dC, $aC],
                'tot' => [$oAt, $aC],
            ];
            foreach ($pairs as $k => [$s, $e]) {
                if ($s && $e && $e->gte($s)) {
                    $mins = (int) $s->diffInMinutes($e);
                    $tatBuckets['ALL'][$k][] = $mins;
                    $tatBuckets[$bucketKey][$k][] = $mins;
                }
            }
        }

        $tatSummary = [];
        foreach (['ALL', 'OPD', 'IPD'] as $grp) {
            $tatSummary[$grp] = [];
            foreach (['o2c', 'c2p', 'p2d', 'd2a', 'tot'] as $k) {
                $arr = $tatBuckets[$grp][$k];
                $tatSummary[$grp][$k] = count($arr) > 0
                    ? (object) [
                        'count' => count($arr),
                        'avg'   => (int) round(array_sum($arr) / count($arr)),
                        'min'   => min($arr),
                        'max'   => max($arr),
                    ]
                    : null;
            }
        }

        // ------------------------------------------------------------------
        // 4. รายงานภาระงานรายหอผู้ป่วย & ประสิทธิภาพรอบจัดส่ง (Ward Workload)
        // ------------------------------------------------------------------
        $wardWorkload = $activeOrders->groupBy('or_ward')->map(function ($group, $wardCode) {
            $wardName = optional($group->first()->ward)->wd_name ?? $wardCode;
            $bags = 0;
            $admix = 0;
            $totalRecs = 0;
            $sentRecs = 0;

            foreach ($group as $ord) {
                $seen = [];
                foreach ($ord->details as $d) {
                    $days = ($d->or_start && $d->or_stop)
                        ? max(1, Carbon::parse($d->or_start)->diffInDays(Carbon::parse($d->or_stop)) + 1)
                        : 1;
                    $bk = !empty($d->or_bag_group) ? ('B:' . $d->or_bag_group) : ('S:' . $d->or_orderno . '_' . $d->or_medcode);
                    if (!isset($seen[$bk])) {
                        $seen[$bk] = ['days' => $days, 'cnt' => 1];
                    } else {
                        $seen[$bk]['cnt'] += 1;
                    }
                }
                foreach ($seen as $s) {
                    $bags += $s['days'];
                    if ($s['cnt'] > 1) {
                        $admix += $s['days'];
                    }
                }
                $totalRecs += $ord->dayRecords->count();
                $sentRecs  += $ord->dayRecords->where('or_send', 1)->count();
            }

            return (object) [
                'ward_code'       => $wardCode,
                'ward_name'       => $wardName,
                'orders_count'    => $group->count(),
                'unique_patients' => $group->pluck('or_hn')->unique()->count(),
                'bags_count'      => $bags,
                'admix_bags'      => $admix,
                'admin_rate'      => $totalRecs > 0 ? round(($sentRecs / $totalRecs) * 100, 1) : 0,
            ];
        })->sortByDesc('orders_count')->values();

        $dispatchBatches = DispatchBatch::whereDate('dispatch_date', '>=', $startDate)
            ->whereDate('dispatch_date', '<=', $endDate)
            ->orderByDesc('dispatched_at')
            ->get();

        // ------------------------------------------------------------------
        // 5. รายงานความปลอดภัยด้านยา การลดขนาดยา การแทรกแซง และยกเลิก (Safety & Interventions)
        // ------------------------------------------------------------------
        $reducedOrders = $activeOrders->filter(fn ($o) => (float) ($o->or_adjust_percent ?? 0) > 0 || $o->details->contains(fn ($d) => (float) ($d->or_reduce_pct ?? 0) > 0))->values();
        $interventionOrders = $activeOrders->filter(fn ($o) => str_contains((string) ($o->or_adjust_reason ?? ''), '[เภสัชกร'))->values();

        // ------------------------------------------------------------------
        // 6. รายงานมูลค่าการประหยัดยาจากการผสมรวมศูนย์ (Centralized Vial Sharing — รายวัน)
        // ------------------------------------------------------------------
        $vialSavingsList = [];
        $missingPriceCount = 0;

        foreach ($dailyDrugDoses as $code => $datesMap) {
            $med = $medsMap->get($code);
            $conc = (float) (optional($med)->dg_conc ?: 0);
            $vol  = (float) (optional($med)->dg_vol ?: 0);
            $vialStrength = round($conc * $vol, 2);
            if ($vialStrength <= 0) {
                continue;
            }

            $vialPrice = (float) (optional($med)->dg_price ?: 0);
            if ($vialPrice <= 0) {
                $missingPriceCount++;
            }

            $indVials = 0;
            $indWaste = 0.0;
            $sharedVials = 0;
            $sharedWaste = 0.0;
            $dosesCount = 0;
            $totalDose = 0.0;

            foreach ($datesMap as $dayKey => $doses) {
                $daySum = 0.0;
                foreach ($doses as $doseVal) {
                    $v = (int) ceil($doseVal / $vialStrength);
                    $indVials += $v;
                    $indWaste += max(0.0, ($v * $vialStrength) - $doseVal);
                    $daySum += $doseVal;
                    $dosesCount++;
                }
                $totalDose += $daySum;
                $sv = (int) ceil($daySum / $vialStrength);
                $sharedVials += $sv;
                $sharedWaste += max(0.0, ($sv * $vialStrength) - $daySum);
            }

            $vialsSaved = max(0, $indVials - $sharedVials);
            $mgSaved    = round(max(0.0, $indWaste - $sharedWaste), 2);
            $indCost    = round($indVials * $vialPrice, 2);
            $sharedCost = round($sharedVials * $vialPrice, 2);
            $costSaved  = round($vialsSaved * $vialPrice, 2);

            $vialSavingsList[] = (object) [
                'medcode'         => $code,
                'dg_name'         => optional($med)->dg_name ?? $code,
                'unit'            => $drugAgg[$code]['unit'] ?? 'mg',
                'vial_strength'   => $vialStrength,
                'vial_price'      => $vialPrice,
                'days_count'      => count($datesMap),
                'doses_count'     => $dosesCount,
                'total_dose'      => round($totalDose, 2),
                'ind_vials'       => $indVials,
                'ind_waste_mg'    => round($indWaste, 2),
                'ind_cost'        => $indCost,
                'shared_vials'    => $sharedVials,
                'shared_waste_mg' => round($sharedWaste, 2),
                'shared_cost'     => $sharedCost,
                'vials_saved'     => $vialsSaved,
                'mg_saved'        => $mgSaved,
                'cost_saved'      => $costSaved,
            ];
        }

        $vialSavings = collect($vialSavingsList)
            ->sortByDesc(fn ($x) => [$x->cost_saved, $x->vials_saved, $x->ind_waste_mg])
            ->values();

        $totalIndWaste = round($vialSavings->sum('ind_waste_mg'), 2);
        $totalMgSaved  = round($vialSavings->sum('mg_saved'), 2);
        $vialSavingsSummary = [
            'total_ind_vials'      => (int) $vialSavings->sum('ind_vials'),
            'total_shared_vials'   => (int) $vialSavings->sum('shared_vials'),
            'total_vials_saved'    => (int) $vialSavings->sum('vials_saved'),
            'total_ind_waste_mg'   => $totalIndWaste,
            'total_shared_waste_mg'=> round($vialSavings->sum('shared_waste_mg'), 2),
            'total_mg_saved'       => $totalMgSaved,
            'total_ind_cost'       => round($vialSavings->sum('ind_cost'), 2),
            'total_shared_cost'    => round($vialSavings->sum('shared_cost'), 2),
            'total_cost_saved'     => round($vialSavings->sum('cost_saved'), 2),
            'waste_reduction_pct'  => $totalIndWaste > 0 ? round(($totalMgSaved / $totalIndWaste) * 100, 1) : 0,
            'missing_price_count'  => $missingPriceCount,
        ];

        $kpi = [
            'active_orders'      => $activeOrders->count(),
            'cancelled_orders'   => $cancelledOrders->count(),
            'unique_patients'    => $activeOrders->pluck('or_hn')->unique()->count(),
            'total_bags'         => $totalPhysicalBags,
            'admix_bags'         => $totalAdmixBags,
            'dispatch_rounds'    => $dispatchBatches->count(),
            'reduced_count'      => $reducedOrders->count(),
            'reduced_pct'        => $activeOrders->count() > 0 ? round(($reducedOrders->count() / $activeOrders->count()) * 100, 1) : 0,
            'intervention_count' => $interventionOrders->count(),
            'avg_total_tat'      => $tatSummary['ALL']['tot'] ? $tatSummary['ALL']['tot']->avg : null,
            'total_est_cost'     => round($drugUtilization->sum('est_cost'), 2),
            'total_vials_saved'  => $vialSavingsSummary['total_vials_saved'],
            'total_cost_saved'   => $vialSavingsSummary['total_cost_saved'],
        ];

        return compact(
            'startDate',
            'endDate',
            'selectedWard',
            'selectedFund',
            'wards',
            'funds',
            'kpi',
            'drugUtilization',
            'regimenRanking',
            'diluentUsage',
            'additiveUsage',
            'supportiveUsage',
            'tatSummary',
            'wardWorkload',
            'dispatchBatches',
            'reducedOrders',
            'interventionOrders',
            'cancelledOrders',
            'vialSavings',
            'vialSavingsSummary'
        );
    }
}
