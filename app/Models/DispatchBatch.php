<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DispatchBatch extends Model
{
    protected $table = 'dispatch_batches';

    protected $fillable = [
        'batch_no',
        'dispatch_date',
        'patients_count',
        'bags_count',
        'dispatched_by',
        'runner_name',
        'note',
        'dispatched_at',
    ];

    public function dayRecords(): HasMany
    {
        return $this->hasMany(OncDayRecord::class, 'or_dispatch_batch', 'batch_no')
            ->orderBy('or_id')
            ->orderBy('or_orderno');
    }
}
