<?php

namespace App\Services;

use App\Models\Medcyto;

class ClinicalStabilityService
{
    public const STANDARD_BAG_VOLUMES = [50, 100, 250, 500, 1000];

    /**
     * ตรวจสอบความเข้ากันได้ของยากับสารน้ำ และความเข้มข้นคงตัวหลังเจือจางสำหรับรายการยา 1 แถว
     *
     * @return array{hard_stop: bool, issues: array<int, array<string, mixed>>, final_conc: float|null}
     */
    public static function evaluate(?Medcyto $med, float $dose, string $solCode, float $solVol, float $workingVol = 0.0, float $additiveVol = 0.0): array
    {
        if (!$med || $dose <= 0) {
            return ['hard_stop' => false, 'issues' => [], 'final_conc' => null];
        }

        $solUpper = strtoupper(trim($solCode));
        $issues = [];
        $hardStop = false;

        // 1. ตรวจสารน้ำที่ห้ามใช้เด็ดขาด (Incompatible Diluent -> HARD STOP)
        if (!empty($med->dg_forbidden_sol) && $solUpper !== '' && $solUpper !== 'NONE') {
            $forbiddenList = array_filter(array_map(fn ($s) => strtoupper(trim($s)), explode(',', (string) $med->dg_forbidden_sol)));
            if (in_array($solUpper, $forbiddenList, true)) {
                $hardStop = true;
                $recSol = $med->dg_rec_sol ?: 'D5W';
                $issues[] = [
                    'type'       => 'incompatible_diluent',
                    'severity'   => 'hard_stop',
                    'message'    => "ห้ามผสม {$med->dg_name} ในสารน้ำ {$solUpper} เด็ดขาด (Incompatible!)" . ($med->dg_stability_note ? " — {$med->dg_stability_note}" : ''),
                    'fix_action' => 'change_sol',
                    'fix_value'  => $recSol,
                    'fix_label'  => "ปรับสารน้ำเป็น {$recSol} ทันที",
                ];
            }
        }

        // 2. ตรวจความเข้มข้นหลังเจือจาง (Min/Max Final Concentration Stability)
        $totalVol = $solVol + $workingVol + $additiveVol;
        $finalConc = ($solUpper !== 'NONE' && $totalVol > 0) ? round($dose / $totalVol, 3) : null;

        if ($finalConc !== null) {
            $minConc = $med->dg_min_conc !== null ? (float) $med->dg_min_conc : null;
            $maxConc = $med->dg_max_conc !== null ? (float) $med->dg_max_conc : null;

            if ($maxConc !== null && $finalConc > $maxConc) {
                $hardStop = true;
                $minNeededVol = ceil($dose / $maxConc);
                $recBagVol = self::pickStandardBagVolume($dose, $minConc, $maxConc, 'up');
                $issues[] = [
                    'type'       => 'exceeds_max_conc',
                    'severity'   => 'hard_stop',
                    'message'    => "ความเข้มข้นสูงเกินเกณฑ์คงตัว: ปัจจุบัน {$finalConc} mg/mL (สูงสุดไม่เกิน {$maxConc} mg/mL เสี่ยงตกตะกอน — ต้องใช้ปริมาตรอย่างน้อย {$minNeededVol} mL)",
                    'fix_action' => 'change_vol',
                    'fix_value'  => $recBagVol,
                    'fix_label'  => "ปรับปริมาตรสารน้ำเป็น {$recBagVol} mL",
                ];
            } elseif ($minConc !== null && $finalConc < $minConc) {
                $hardStop = true;
                $maxAllowedVol = floor($dose / $minConc);
                $recBagVol = self::pickStandardBagVolume($dose, $minConc, $maxConc, 'down');
                $issues[] = [
                    'type'       => 'below_min_conc',
                    'severity'   => 'hard_stop',
                    'message'    => "เจือจางเกินเกณฑ์คงตัว: ปัจจุบัน {$finalConc} mg/mL (ต่ำสุดต้องไม่น้อยกว่า {$minConc} mg/mL — ปริมาตรรวมไม่ควรเกิน {$maxAllowedVol} mL)",
                    'fix_action' => 'change_vol',
                    'fix_value'  => $recBagVol,
                    'fix_label'  => "ปรับปริมาตรสารน้ำเป็น {$recBagVol} mL",
                ];
            }
        }

        return [
            'hard_stop'  => $hardStop,
            'issues'     => $issues,
            'final_conc' => $finalConc,
        ];
    }

    /**
     * เลือกขนาดถุงสารน้ำมาตรฐาน (50 / 100 / 250 / 500 / 1000 mL) ที่ทำให้ความเข้มข้นอยู่ในช่วงปลอดภัย
     */
    public static function pickStandardBagVolume(float $dose, ?float $minConc, ?float $maxConc, string $direction = 'up'): int
    {
        $candidates = $direction === 'down'
            ? array_reverse(self::STANDARD_BAG_VOLUMES)
            : self::STANDARD_BAG_VOLUMES;

        foreach ($candidates as $vol) {
            $conc = $dose / $vol;
            $okMax = ($maxConc === null || $conc <= $maxConc);
            $okMin = ($minConc === null || $conc >= $minConc);
            if ($okMax && $okMin) {
                return $vol;
            }
        }

        if ($direction === 'up' && $maxConc !== null && $maxConc > 0) {
            return (int) max(50, ceil(($dose / $maxConc) / 50) * 50);
        }
        if ($direction === 'down' && $minConc !== null && $minConc > 0) {
            return (int) max(50, floor(($dose / $minConc) / 50) * 50);
        }
        return 250;
    }
}
