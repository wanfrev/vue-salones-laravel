<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffingRecruitment extends Model
{
    use BelongsToBusiness;

    public const STATUS_PENDING = 'pending';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_ACTIVE,
        self::STATUS_INACTIVE,
    ];

    public const COMMISSION_FLAT_PER_HOUR = 'flat_per_hour';
    public const COMMISSION_PERCENTAGE = 'percentage';

    public const COMMISSION_TYPES = [
        self::COMMISSION_FLAT_PER_HOUR,
        self::COMMISSION_PERCENTAGE,
    ];

    public const BASIS_GROSS = 'gross';
    public const BASIS_INVOICE = 'invoice';
    public const BASIS_MARGIN = 'margin';
    public const BASIS_PAYOUT = 'payout';

    public const COMMISSION_BASES = [
        self::BASIS_GROSS,
        self::BASIS_INVOICE,
        self::BASIS_MARGIN,
        self::BASIS_PAYOUT,
    ];

    public $incrementing = false;
    protected $keyType = 'string';
    protected $table = 'staffing_recruitments';

    protected $fillable = [
        'id',
        'business_id',
        'recruiter_id',
        'employee_id',
        'company_id',
        'candidate_name',
        'candidate_phone',
        'recruited_at',
        'ended_at',
        'status',
        'commission_type',
        'commission_value',
        'commission_basis',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'recruited_at' => 'date',
            'ended_at' => 'date',
            'commission_value' => 'float',
        ];
    }

    public function recruiter(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'recruiter_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'employee_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(StaffingCompany::class, 'company_id');
    }
}
