<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PatientRight extends Model
{
    protected $table = 'patient_rights';
    public $timestamps = false;

    protected $fillable = [
        'right_code',
        'right_name',
        'fund_code',
        'hosxp_pttype',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function fund()
    {
        return $this->belongsTo(InsuranceFund::class, 'fund_code', 'fund_code');
    }
}
