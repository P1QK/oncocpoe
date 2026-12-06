<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Medcyto extends Model
{
    protected $table = 'medcyto';
    protected $primaryKey = 'dg_code';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'dg_code',
        'dg_base_code',
        'dg_fund_code',
        'dg_hosxp_icode',
        'dg_is_active',
        'dg_name',
        'dg_brand',
        'dg_price',
        'dg_saleprc',
        'dg_conc',
        'dg_vol',
        'dg_recon',
        'dg_precaution',
        'dg_exprecon',
        'dg_expdilute',
        'dg_forbidden_sol',
        'dg_rec_sol',
        'dg_min_conc',
        'dg_max_conc',
        'dg_stability_note',
        'dg_time',
        'dg_fullname',
    ];

    protected $casts = [
        'dg_is_active' => 'boolean',
    ];

    public function fund()
    {
        return $this->belongsTo(InsuranceFund::class, 'dg_fund_code', 'fund_code');
    }

    /**
     * ชื่อยาแบบสะอาดสำหรับพิมพ์สติกเกอร์ติดถุงยาให้ผู้ป่วย (ตัดสัญลักษณ์ UC - / SSO - / ฿฿ - ออก)
     */
    public function cleanDisplayName(): string
    {
        $name = (string) ($this->dg_name ?: $this->dg_code);
        return trim((string) preg_replace('/^(UC|SSO|฿฿)\s*-\s*/u', '', $name));
    }

    /**
     * คืนค่ารายการยาทั้งหมดในกลุ่มตัวยาสามัญเดียวกัน (dg_base_code) ที่เปิดใช้งานอยู่
     */
    public static function variantsForBase(string $medCode)
    {
        $current = self::find($medCode);
        $baseCode = $current ? ($current->dg_base_code ?: $current->dg_code) : preg_replace('/^(UC-|SSO-|฿฿-)/u', '', $medCode);

        return self::with('fund')
            ->where('dg_base_code', $baseCode)
            ->where('dg_is_active', true)
            ->orderByRaw("FIELD(dg_fund_code, 'CSMBS', 'UCS', 'SSS', 'SELF')")
            ->orderBy('dg_code')
            ->get();
    }

    /**
     * ตรวจสอบว่ายานี้ต้องแยกรหัสตามกองทุนหรือไม่ (มีรหัสยาในกลุ่มกองทุนอื่นนอกจาก CSMBS หรือไม่)
     */
    public static function hasFundVariants(string $medCode): bool
    {
        $current = self::find($medCode);
        $baseCode = $current ? ($current->dg_base_code ?: $current->dg_code) : preg_replace('/^(UC-|SSO-|฿฿-)/u', '', $medCode);

        return self::where('dg_base_code', $baseCode)
            ->where('dg_is_active', true)
            ->whereIn('dg_fund_code', ['UCS', 'SSS', 'SELF'])
            ->exists();
    }

    /**
     * คืนค่ารหัสยาที่ตรงกับกองทุนเป้าหมายจากรหัสยาต้นแบบ (dg_base_code)
     * หากเป็นยา ED พื้นฐานที่ไม่มีรหัสแยกตามกองทุน จะคืนค่า null (ให้คงรหัสเดิมไว้)
     */
    public static function resolveCodeForFund(string $medCode, string $targetFundCode): ?self
    {
        $current = self::find($medCode);
        $baseCode = $current ? ($current->dg_base_code ?: $current->dg_code) : preg_replace('/^(UC-|SSO-|฿฿-)/u', '', $medCode);

        return self::where('dg_base_code', $baseCode)
            ->where('dg_fund_code', $targetFundCode)
            ->where('dg_is_active', true)
            ->orderBy('dg_code')
            ->first();
    }
}
