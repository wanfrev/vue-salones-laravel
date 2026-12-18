<?php

namespace Tests\Unit\Staffing;

use App\Models\StaffingRecruitment;
use App\Services\Staffing\StaffingRecruiterCommissionCalculator;
use PHPUnit\Framework\TestCase;

class StaffingRecruiterCommissionCalculatorTest extends TestCase
{
    private StaffingRecruiterCommissionCalculator $calc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calc = new StaffingRecruiterCommissionCalculator();
    }

    public function test_flat_per_hour_multiplies_total_hours(): void
    {
        $res = $this->calc->calculateLine(
            totalHours: 45.5,
            gross: 910.0,
            invoiceTotal: 1365.0,
            margin: 350.0,
            payout: 840.0,
            defaultType: StaffingRecruitment::COMMISSION_FLAT_PER_HOUR,
            defaultValue: 1.25,
            defaultBasis: null,
        );

        $this->assertSame('flat_per_hour', $res['commissionType']);
        $this->assertSame(1.25, $res['commissionValue']);
        $this->assertNull($res['commissionBasis']);
        $this->assertFalse($res['isOverride']);
        $this->assertSame(45.5, $res['baseAmount']);
        $this->assertSame(56.88, $res['commission']);
    }

    public function test_percentage_defaults_to_gross_and_supports_all_bases(): void
    {
        $grossRes = $this->calc->calculateLine(40, 800, 1200, 300, 720, 'percentage', 5.0, null);
        $this->assertSame('gross', $grossRes['commissionBasis']);
        $this->assertSame(800.0, $grossRes['baseAmount']);
        $this->assertSame(40.0, $grossRes['commission']);

        $invoiceRes = $this->calc->calculateLine(40, 800, 1200, 300, 720, 'percentage', 3.5, 'invoice');
        $this->assertSame('invoice', $invoiceRes['commissionBasis']);
        $this->assertSame(1200.0, $invoiceRes['baseAmount']);
        $this->assertSame(42.0, $invoiceRes['commission']);

        $marginRes = $this->calc->calculateLine(40, 800, 1200, 300, 720, 'percentage', 10.0, 'margin');
        $this->assertSame(30.0, $marginRes['commission']);

        $payoutRes = $this->calc->calculateLine(40, 800, 1200, 300, 720, 'percentage', 5.0, 'payout');
        $this->assertSame(36.0, $payoutRes['commission']);
    }

    public function test_negative_margin_clamps_to_zero(): void
    {
        $res = $this->calc->calculateLine(40, 800, 700, -150, 720, 'percentage', 10.0, 'margin');
        $this->assertSame(0.0, $res['baseAmount']);
        $this->assertSame(0.0, $res['commission']);
    }

    public function test_per_recruitment_override_beats_recruiter_default(): void
    {
        $res = $this->calc->calculateLine(
            totalHours: 40.0,
            gross: 800.0,
            invoiceTotal: 1200.0,
            margin: 300.0,
            payout: 720.0,
            defaultType: 'flat_per_hour',
            defaultValue: 1.0,
            defaultBasis: null,
            overrideType: 'percentage',
            overrideValue: 5.0,
            overrideBasis: 'invoice',
        );

        $this->assertTrue($res['isOverride']);
        $this->assertSame('percentage', $res['commissionType']);
        $this->assertSame('invoice', $res['commissionBasis']);
        $this->assertSame(60.0, $res['commission']);
    }

    public function test_unconfigured_or_zero_hours_produces_zero_commission(): void
    {
        $noRate = $this->calc->calculateLine(40, 800, 1200, 300, 720, null, null, null);
        $this->assertSame(0.0, $noRate['commission']);

        $zeroHrs = $this->calc->calculateLine(0, 0, 0, 0, 0, 'flat_per_hour', 2.0, null);
        $this->assertSame(0.0, $zeroHrs['commission']);
    }
}
