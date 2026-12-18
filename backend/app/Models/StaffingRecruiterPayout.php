<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffingRecruiterPayout extends Model
{
    use BelongsToBusiness;

    public $incrementing = false;
    protected $keyType = 'string';
    protected $table = 'staffing_recruiter_payouts';

    protected $fillable = [
        'id',
        'business_id',
        'recruiter_id',
        'week_start',
        'week_end',
        'total_hours',
        'total_commission',
        'employees_count',
        'paid_at',
        'paid_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'week_start' => 'date',
            'week_end' => 'date',
            'total_hours' => 'float',
            'total_commission' => 'float',
            'employees_count' => 'integer',
            'paid_at' => 'datetime',
        ];
    }

    public function recruiter(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'recruiter_id');
    }
}
