<?php

namespace App\Http\Controllers;

use App\Models\InsuranceFund;
use App\Models\Medcyto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MedcytoController extends Controller
{
    /**
     * แสดงรายการข้อมูลยาเคมีบำบัดทั้งหมดจากตาราง medcyto แยกตาม 4 กลุ่มกองทุน
     */
    public function index(Request $request)
    {
        $selectedFund = strtoupper(trim((string) $request->input('fund', 'ALL')));
        $funds = InsuranceFund::orderBy('sort_order')->get();

        $query = Medcyto::with('fund')
            ->orderBy('dg_base_code')
            ->orderByRaw("FIELD(dg_fund_code, 'CSMBS', 'UCS', 'SSS', 'SELF')")
            ->orderBy('dg_code');

        if ($selectedFund !== '' && $selectedFund !== 'ALL') {
            $query->where('dg_fund_code', $selectedFund);
        }

        if ($request->filled('search')) {
            $kw = trim($request->input('search'));
            $query->where(function ($q) use ($kw) {
                $q->where('dg_code', 'like', "%{$kw}%")
                  ->orWhere('dg_base_code', 'like', "%{$kw}%")
                  ->orWhere('dg_hosxp_icode', 'like', "%{$kw}%")
                  ->orWhere('dg_name', 'like', "%{$kw}%")
                  ->orWhere('dg_brand', 'like', "%{$kw}%")
                  ->orWhere('dg_fullname', 'like', "%{$kw}%")
                  ->orWhere('dg_precaution', 'like', "%{$kw}%");
            });
        }

        $meds = $query->get();

        // ตรวจสอบรหัสยาที่ถูกใช้งานอยู่ในสูตรยา (reg_d) หรือใบสั่งยา (order_d)
        $usedInRegimens = DB::table('reg_d')
            ->select('rd_medcode', DB::raw('COUNT(*) as total'))
            ->groupBy('rd_medcode')
            ->pluck('total', 'rd_medcode');

        $usedInOrders = DB::table('order_d')
            ->select('or_medcode', DB::raw('COUNT(*) as total'))
            ->groupBy('or_medcode')
            ->pluck('total', 'or_medcode');

        $fundCounts = DB::table('medcyto')
            ->select('dg_fund_code', DB::raw('COUNT(*) as total'))
            ->groupBy('dg_fund_code')
            ->pluck('total', 'dg_fund_code');

        $stats = [
            'total_meds'      => Medcyto::count(),
            'with_precaution' => Medcyto::whereNotNull('dg_precaution')->where('dg_precaution', '!=', '')->count(),
            'in_regimens'     => $usedInRegimens->count(),
            'in_orders'       => $usedInOrders->count(),
        ];

        return view('medcyto', compact('meds', 'stats', 'usedInRegimens', 'usedInOrders', 'funds', 'fundCounts', 'selectedFund'));
    }

    /**
     * เพิ่มข้อมูลยาเคมีบำบัดใหม่ลงในตาราง medcyto (Create)
     */
    public function store(Request $request)
    {
        $request->merge([
            'dg_code' => strtoupper(trim((string) $request->input('dg_code'))),
        ]);

        $validated = $request->validate([
            'dg_code'        => ['required', 'string', 'max:20', Rule::unique('medcyto', 'dg_code')],
            'dg_fund_code'   => ['nullable', 'string', 'in:CSMBS,UCS,SSS,SELF'],
            'dg_base_code'   => ['nullable', 'string', 'max:20'],
            'dg_hosxp_icode' => ['nullable', 'string', 'max:20'],
            'dg_name'        => ['required', 'string', 'max:100'],
            'dg_brand'       => ['nullable', 'string', 'max:150'],
            'dg_fullname'    => ['nullable', 'string', 'max:250'],
            'dg_conc'        => ['required', 'numeric', 'min:0.01', 'max:99999'],
            'dg_vol'         => ['nullable', 'numeric', 'min:0', 'max:99999'],
            'dg_price'       => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'dg_saleprc'     => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'dg_recon'       => ['nullable', 'string', 'max:500'],
            'dg_precaution'  => ['nullable', 'string', 'max:500'],
            'dg_exprecon'    => ['nullable', 'integer', 'min:0', 'max:9999'],
            'dg_expdilute'   => ['nullable', 'integer', 'min:0', 'max:9999'],
            'dg_time'        => ['nullable', 'string', 'max:50'],
            'auto_create_all_funds' => ['nullable', 'boolean'],
        ], [
            'dg_code.required'  => 'กรุณาระบุรหัสยาเคมีบำบัด (dg_code)',
            'dg_code.unique'    => 'รหัสยาเคมีบำบัดนี้มีอยู่ในระบบแล้ว กรุณาใช้รหัสอื่น',
            'dg_code.max'       => 'รหัสยาเคมีบำบัดต้องไม่เกิน 20 ตัวอักษร',
            'dg_name.required'  => 'กรุณาระบุชื่อสามัญทางยา (Generic Name)',
            'dg_conc.required'  => 'กรุณาระบุความเข้มข้นของยา (mg/mL)',
            'dg_conc.min'       => 'ความเข้มข้นของยาต้องมากกว่า 0 mg/mL',
        ]);

        $fundCode = $validated['dg_fund_code'] ?? 'CSMBS';
        $baseCode = $validated['dg_base_code']
            ? strtoupper(trim($validated['dg_base_code']))
            : preg_replace('/^(UC-|SSO-|฿฿-)/u', '', $validated['dg_code']);

        Medcyto::create([
            'dg_code'        => $validated['dg_code'],
            'dg_base_code'   => $baseCode,
            'dg_fund_code'   => $fundCode,
            'dg_hosxp_icode' => $validated['dg_hosxp_icode'] ?? null,
            'dg_is_active'   => true,
            'dg_name'        => $validated['dg_name'],
            'dg_brand'       => $validated['dg_brand'] ?? '',
            'dg_fullname'    => $validated['dg_fullname'] ?: ($validated['dg_name'] . ' (' . $validated['dg_conc'] . ' mg/mL)'),
            'dg_conc'        => (float) $validated['dg_conc'],
            'dg_vol'         => (float) ($validated['dg_vol'] ?? 0),
            'dg_price'       => (float) ($validated['dg_price'] ?? 0),
            'dg_saleprc'     => (float) ($validated['dg_saleprc'] ?? 0),
            'dg_recon'       => $validated['dg_recon'] ?? '',
            'dg_precaution'  => $validated['dg_precaution'] ?? '',
            'dg_exprecon'    => (int) ($validated['dg_exprecon'] ?? 24),
            'dg_expdilute'   => (int) ($validated['dg_expdilute'] ?? 24),
            'dg_time'        => $validated['dg_time'] ?: 'ชั่วโมง',
        ]);

        // หากเพิ่มยากลุ่มหลัก CSMBS และเลือกสร้างครบทั้ง 4 กองทุนอัตโนมัติ
        if ($fundCode === 'CSMBS' && $request->boolean('auto_create_all_funds')) {
            $extraFunds = [
                ['fund_code' => 'UCS',  'drug_prefix' => 'UC-',  'name_prefix' => 'UC - '],
                ['fund_code' => 'SSS',  'drug_prefix' => 'SSO-', 'name_prefix' => 'SSO - '],
                ['fund_code' => 'SELF', 'drug_prefix' => '฿฿-',  'name_prefix' => '฿฿ - '],
            ];
            foreach ($extraFunds as $ef) {
                $newCode = $ef['drug_prefix'] . $baseCode;
                if (!Medcyto::where('dg_code', $newCode)->exists()) {
                    Medcyto::create([
                        'dg_code'        => $newCode,
                        'dg_base_code'   => $baseCode,
                        'dg_fund_code'   => $ef['fund_code'],
                        'dg_hosxp_icode' => null,
                        'dg_is_active'   => true,
                        'dg_name'        => mb_substr($ef['name_prefix'] . $validated['dg_name'], 0, 100),
                        'dg_brand'       => $validated['dg_brand'] ?? '',
                        'dg_fullname'    => $validated['dg_fullname'] ?: ($validated['dg_name'] . ' (' . $validated['dg_conc'] . ' mg/mL)'),
                        'dg_conc'        => (float) $validated['dg_conc'],
                        'dg_vol'         => (float) ($validated['dg_vol'] ?? 0),
                        'dg_price'       => (float) ($validated['dg_price'] ?? 0),
                        'dg_saleprc'     => (float) ($validated['dg_saleprc'] ?? 0),
                        'dg_recon'       => $validated['dg_recon'] ?? '',
                        'dg_precaution'  => $validated['dg_precaution'] ?? '',
                        'dg_exprecon'    => (int) ($validated['dg_exprecon'] ?? 24),
                        'dg_expdilute'   => (int) ($validated['dg_expdilute'] ?? 24),
                        'dg_time'        => $validated['dg_time'] ?: 'ชั่วโมง',
                    ]);
                }
            }
        }

        return redirect()
            ->route('medcyto.index')
            ->with('success', "เพิ่มข้อมูลยาเคมีบำบัด [{$validated['dg_code']}] {$validated['dg_name']} เรียบร้อยแล้ว");
    }

    /**
     * แก้ไขข้อมูลยาเคมีบำบัดในตาราง medcyto (Update)
     */
    public function update(Request $request, string $dgCode)
    {
        $med = Medcyto::findOrFail($dgCode);

        $validated = $request->validate([
            'dg_name'        => ['required', 'string', 'max:100'],
            'dg_brand'       => ['nullable', 'string', 'max:150'],
            'dg_fullname'    => ['nullable', 'string', 'max:250'],
            'dg_hosxp_icode' => ['nullable', 'string', 'max:20'],
            'dg_is_active'   => ['nullable', 'boolean'],
            'dg_conc'        => ['required', 'numeric', 'min:0.01', 'max:99999'],
            'dg_vol'         => ['nullable', 'numeric', 'min:0', 'max:99999'],
            'dg_price'       => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'dg_saleprc'     => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'dg_recon'       => ['nullable', 'string', 'max:500'],
            'dg_precaution'  => ['nullable', 'string', 'max:500'],
            'dg_exprecon'    => ['nullable', 'integer', 'min:0', 'max:9999'],
            'dg_expdilute'   => ['nullable', 'integer', 'min:0', 'max:9999'],
            'dg_time'        => ['nullable', 'string', 'max:50'],
        ], [
            'dg_name.required' => 'กรุณาระบุชื่อสามัญทางยา (Generic Name)',
            'dg_conc.required' => 'กรุณาระบุความเข้มข้นของยา (mg/mL)',
            'dg_conc.min'      => 'ความเข้มข้นของยาต้องมากกว่า 0 mg/mL',
        ]);

        $med->update([
            'dg_name'        => $validated['dg_name'],
            'dg_brand'       => $validated['dg_brand'] ?? '',
            'dg_fullname'    => $validated['dg_fullname'] ?: ($validated['dg_name'] . ' (' . $validated['dg_conc'] . ' mg/mL)'),
            'dg_hosxp_icode' => $validated['dg_hosxp_icode'] ?? null,
            'dg_is_active'   => $request->has('dg_is_active') ? $request->boolean('dg_is_active') : $med->dg_is_active,
            'dg_conc'        => (float) $validated['dg_conc'],
            'dg_vol'         => (float) ($validated['dg_vol'] ?? 0),
            'dg_price'       => (float) ($validated['dg_price'] ?? 0),
            'dg_saleprc'     => (float) ($validated['dg_saleprc'] ?? 0),
            'dg_recon'       => $validated['dg_recon'] ?? '',
            'dg_precaution'  => $validated['dg_precaution'] ?? '',
            'dg_exprecon'    => (int) ($validated['dg_exprecon'] ?? 24),
            'dg_expdilute'   => (int) ($validated['dg_expdilute'] ?? 24),
            'dg_time'        => $validated['dg_time'] ?: 'ชั่วโมง',
        ]);

        return redirect()
            ->route('medcyto.index')
            ->with('success', "อัปเดตข้อมูลยาเคมีบำบัด [{$med->dg_code}] {$med->dg_name} เรียบร้อยแล้ว");
    }

    /**
     * ลบข้อมูลยาเคมีบำบัดออกจากตาราง medcyto (Delete) พร้อมตรวจสอบ Referential Integrity
     */
    public function destroy(string $dgCode)
    {
        $med = Medcyto::findOrFail($dgCode);

        $inRegimen = DB::table('reg_d')->where('rd_medcode', $dgCode)->exists();
        $inOrder   = DB::table('order_d')->where('or_medcode', $dgCode)->exists();
        $inDayRec  = DB::table('onc_dayrecord')->where('or_medcode', $dgCode)->exists();

        if ($inRegimen || $inOrder || $inDayRec) {
            return redirect()
                ->route('medcyto.index')
                ->with('error', "ไม่สามารถลบยา [{$med->dg_code}] {$med->dg_name} ได้ เนื่องจากรหัสยานี้ถูกอ้างอิงอยู่ในสูตรยา (Regimen) หรือประวัติใบสั่งยาแล้ว");
        }

        $med->delete();

        return redirect()
            ->route('medcyto.index')
            ->with('success', "ลบรายการยาเคมีบำบัด [{$dgCode}] {$med->dg_name} เรียบร้อยแล้ว");
    }
}
