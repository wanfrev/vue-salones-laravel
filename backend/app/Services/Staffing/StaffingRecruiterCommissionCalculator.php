<?php

namespace App\Services\Staffing;

use App\Models\StaffingRecruitment;

/**
 * Pure recruiter commission calculator — zero DB, zero Eloquent queries.
 *
 * Resolves the effective rate (per-recruitment override > recruiter default) and computes
 * the exact dollar commission for one timesheet entry line, either as:
 *   - flat_per_hour: totalHours * value  (e.g. $1.50 per hour worked)
 *   - percentage:    basisAmount * (value / 100), where basisAmount is gross (default),
 *                    invoice_total, margin (clamped >= 0), or payout (clamped >= 0).
 */
class StaffingRecruiterCommissionCalculator
{
    /**
     * @return array{
     *   commissionType: ?string,
     *   commissionValue: float,
     *   commissionBasis: ?string,
     *   isOverride: bool,
     *   baseAmount: float,
     *   commission: float
     * }
     */
    public function calculateLine(
        float $totalHours,
        float $gross,
        float $invoiceTotal,
        float $margin,
        float $payout,
        ?string $defaultType,
        ?float $defaultValue,
        ?string $defaultBasis,
        ?string $overrideType = null,
        ?float $overrideValue = null,
        ?string $overrideBasis = null,
    ): array {
        $isOverride = $overrideType !== null && $overrideValue !== null;

        $type = $isOverride ? $overrideType : $defaultType;
        $value = $isOverride ? (float) $overrideValue : (float) ($defaultValue ?? 0.0);
        $basis = $type === StaffingRecruitment::COMMISSION_PERCENTAGE
            ? ($isOverride ? ($overrideBasis ?: ($defaultBasis ?: StaffingRecruitment::BASIS_GROSS)) : ($defaultBasis ?: StaffingRecruitment::BASIS_GROSS))
            : null;

        if ($type === null || $value <= 0.0 || $totalHours <= 0.0) {
            return [
                'commissionType' => $type,
                'commissionValue' => round($value, 4),
                'commissionBasis' => $basis,
                'isOverride' => $isOverride,
                'baseAmount' => 0.0,
                'commission' => 0.0,
            ];
        }

        if ($type === StaffingRecruitment::COMMISSION_FLAT_PER_HOUR) {
            return [
                'commissionType' => $type,
                'commissionValue' => round($value, 4),
                'commissionBasis' => null,
                'isOverride' => $isOverride,
                'baseAmount' => round($totalHours, 2),
                'commission' => round($totalHours * $value, 2),
            ];
        }

        if ($type === StaffingRecruitment::COMMISSION_PERCENTAGE) {
            $rawBase = match ($basis) {
                StaffingRecruitment::BASIS_INVOICE => max(0.0, $invoiceTotal),
                StaffingRecruitment::BASIS_MARGIN => max(0.0, $margin),
                StaffingRecruitment::BASIS_PAYOUT => max(0.0, $payout),
                default => max(0.0, $gross),
            };

            return [
                'commissionType' => $type,
                'commissionValue' => round($value, 4),
                'commissionBasis' => $basis,
                'isOverride' => $isOverride,
                'baseAmount' => round($rawBase, 2),
                'commission' => round($rawBase * ($value / 100.0), 2),
            ];
        }

        return [
            'commissionType' => null,
            'commissionValue' => 0.0,
            'commissionBasis' => null,
            'isOverride' => false,
            'baseAmount' => 0.0,
            'commission' => 0.0,
        ];
    }
}
