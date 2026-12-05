<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InsuranceFund extends Model
{
    protected $table = 'insurance_funds';
    protected $primaryKey = 'fund_code';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'fund_code',
        'fund_name',
        'fund_short',
        'drug_prefix',
        'name_prefix',
        'badge_color',
        'description',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function rights()
    {
        return $this->hasMany(PatientRight::class, 'fund_code', 'fund_code')->orderBy('sort_order');
    }

    public function badgeStyle(): string
    {
        return match ($this->fund_code) {
            'CSMBS' => 'background-color:#1d4ed8; color:#fff;',
            'UCS'   => 'background-color:#15803d; color:#fff;',
            'SSS'   => 'background-color:#7c3aed; color:#fff;',
            'SELF'  => 'background-color:#d97706; color:#fff;',
            default => 'background-color:#475569; color:#fff;',
        };
    }
}
