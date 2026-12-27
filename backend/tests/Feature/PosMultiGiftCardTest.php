<?php

namespace Tests\Feature;

use App\Models\GiftCard;
use App\Models\Transaction;
use App\Services\DailyReportPosSummaryService;
use App\Services\PosService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Cobro con múltiples Gift Cards en una sola cita, en pago mixto y en ventas multi-servicio.
 */
class PosMultiGiftCardTest extends TestCase
{
    private const BIZ = '00000000-0000-4000-8000-0000000000b1';
    private const OTHER_BIZ = '00000000-0000-4000-8000-0000000000b2';
    private const CLIENT = '00000000-0000-4000-8000-0000000000c1';
    private const EMP = '00000000-0000-4000-8000-0000000000d1';
    private const SERVICE = '00000000-0000-4000-8000-0000000000e1';

    protected function setUp(): void
    {
        parent::setUp();
        Schema::disableForeignKeyConstraints();
        Schema::dropAllTables();

        Schema::create('businesses', function ($t) {
            $t->uuid('id')->primary();
            $t->string('name')->nullable();
            $t->string('niche_type')->nullable();
            $t->text('features')->nullable();
            $t->string('timezone')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });
        Schema::create('clients', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('business_id')->nullable();
            $t->uuid('branch_id')->nullable();
            $t->string('full_name')->nullable();
            $t->string('phone')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });
        Schema::create('profiles', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('business_id')->nullable();
            $t->string('full_name')->nullable();
            $t->string('role')->nullable();
            $t->decimal('pay_percentage', 6, 2)->nullable();
        });
        Schema::create('services', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('business_id')->nullable();
            $t->uuid('branch_id')->nullable();
            $t->string('name');
            $t->integer('duration_minutes')->nullable();
            $t->decimal('price', 10, 2)->nullable();
            $t->decimal('local_percentage', 6, 2)->nullable();
            $t->boolean('is_fixed_commission')->default(false);
            $t->decimal('fixed_commission_amount', 10, 2)->nullable();
            $t->decimal('fixed_commission_assistant_amount', 10, 2)->nullable();
            $t->uuid('linked_product_id')->nullable();
            $t->uuid('linked_variant_id')->nullable();
        });
        Schema::create('appointments', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('business_id');
            $t->uuid('branch_id')->nullable();
            $t->uuid('client_id')->nullable();
            $t->uuid('employee_id')->nullable();
            $t->uuid('assistant_employee_id')->nullable();
            $t->uuid('service_id')->nullable();
            $t->timestamp('start_time')->nullable();
            $t->timestamp('end_time')->nullable();
            $t->string('status')->nullable();
            $t->string('payment_status')->default('unpaid');
            $t->string('source')->nullable();
            $t->uuid('created_by')->nullable();
            $t->uuid('group_id')->nullable();
            $t->decimal('price_override', 10, 2)->nullable();
            $t->decimal('employee_percentage_override', 6, 2)->nullable();
            $t->decimal('assistant_percentage', 6, 2)->nullable();
            $t->boolean('is_fixed_commission_override')->nullable();
            $t->decimal('employee_amount_override', 10, 2)->nullable();
            $t->decimal('assistant_amount_override', 10, 2)->nullable();
            $t->text('service_notes')->nullable();
            $t->text('internal_notes')->nullable();
            $t->text('associated_products')->nullable();
            $t->text('clinical_history')->nullable();
            $t->timestamps();
        });
        Schema::create('transactions', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('business_id');
            $t->uuid('branch_id')->nullable();
            $t->uuid('appointment_id')->nullable();
            $t->uuid('employee_id')->nullable();
            $t->decimal('total_amount', 15, 2)->default(0);
            $t->decimal('local_amount', 15, 2)->default(0);
            $t->decimal('employee_amount', 15, 2)->default(0);
            $t->decimal('assistant_amount', 15, 2)->default(0);
            $t->decimal('local_percentage', 6, 2)->default(0);
            $t->decimal('employee_percentage', 6, 2)->default(0);
            $t->decimal('assistant_percentage', 6, 2)->default(0);
            $t->string('method');
            $t->decimal('exchange_rate_used', 15, 4)->nullable();
            $t->text('payments_breakdown')->nullable();
            $t->decimal('tip_amount', 15, 2)->default(0);
            $t->string('tip_currency')->nullable();
            $t->uuid('created_by')->nullable();
            $t->text('notes')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->string('receipt_code')->nullable();
            $t->timestamps();
        });
        Schema::create('gift_cards', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('business_id');
            $t->uuid('branch_id')->nullable();
            $t->string('code')->nullable();
            $t->string('buyer_name')->nullable();
            $t->string('buyer_phone')->nullable();
            $t->string('recipient_name');
            $t->string('recipient_phone')->nullable();
            $t->decimal('amount', 12, 2);
            $t->string('status')->default('active');
            $t->text('notes')->nullable();
            $t->timestamp('redeemed_at')->nullable();
            $t->uuid('created_by')->nullable();
            $t->timestamps();
        });
        Schema::create('gift_card_payments', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('business_id');
            $t->uuid('branch_id')->nullable();
            $t->uuid('gift_card_id');
            $t->decimal('amount', 12, 2);
            $t->text('payments_breakdown');
            $t->decimal('exchange_rate', 12, 4)->nullable();
            $t->timestamp('paid_at');
            $t->uuid('created_by')->nullable();
            $t->timestamps();
        });
        Schema::create('daily_reports', function ($t) {
            $t->uuid('id')->primary();
            $t->uuid('business_id');
            $t->uuid('branch_id')->nullable();
            $t->uuid('user_id')->nullable();
            $t->date('date');
            foreach (['exchange_rate', 'z_report_bs', 'z_report_usd', 'pos_bs', 'pago_movil_bs', 'cash_bs', 'transfer_bs', 'cash_usd', 'zelle_usd',
                'binance_usd', 'cashea_usd', 'card_usd', 'gift_card_usd', 'other_usd', 'other_bs', 'credit_usd', 'credit_bs', 'total_bs', 'total_usd'] as $col) {
                $t->decimal($col, 15, 2)->default(0);
            }
            $t->text('credits_detail')->nullable();
            $t->timestamps();
        });

        DB::table('businesses')->insert([
            ['id' => self::BIZ, 'name' => 'Salón Luma', 'niche_type' => 'salon', 'features' => '{"gift_cards":true}', 'timezone' => 'America/Caracas'],
            ['id' => self::OTHER_BIZ, 'name' => 'Otro Salón', 'niche_type' => 'salon', 'features' => '{"gift_cards":true}', 'timezone' => 'America/Caracas'],
        ]);
        DB::table('clients')->insert(['id' => self::CLIENT, 'business_id' => self::BIZ, 'full_name' => 'Ana Pérez', 'phone' => '0414-1']);
        DB::table('profiles')->insert(['id' => self::EMP, 'business_id' => self::BIZ, 'full_name' => 'Especialista', 'role' => 'empleado', 'pay_percentage' => 40]);
        DB::table('services')->insert(['id' => self::SERVICE, 'business_id' => self::BIZ, 'name' => 'Manicure', 'duration_minutes' => 45, 'price' => 25, 'local_percentage' => 60]);
    }

    private function createGiftCard(float $amount, string $businessId = self::BIZ): GiftCard
    {
        return GiftCard::create([
            'id' => Str::uuid()->toString(),
            'business_id' => $businessId,
            'recipient_name' => 'Ana Pérez',
            'amount' => $amount,
            'status' => 'active',
            'created_by' => self::EMP,
        ]);
    }

    private function createAppointment(float $price = 25.0): string
    {
        $id = Str::uuid()->toString();
        DB::table('appointments')->insert([
            'id' => $id,
            'business_id' => self::BIZ,
            'client_id' => self::CLIENT,
            'employee_id' => self::EMP,
            'service_id' => self::SERVICE,
            'start_time' => now()->toDateTimeString(),
            'end_time' => now()->addMinutes(45)->toDateTimeString(),
            'status' => 'confirmed',
            'payment_status' => 'unpaid',
            'price_override' => $price,
            'created_at' => now()->toDateTimeString(),
            'updated_at' => now()->toDateTimeString(),
        ]);

        return $id;
    }

    public function test_appointment_paid_with_two_gift_cards_redeems_both(): void
    {
        $gc5 = $this->createGiftCard(5.0);
        $gc20 = $this->createGiftCard(20.0);
        $apptId = $this->createAppointment(25.0);

        $txId = app(PosService::class)->processSale(
            appointmentId: $apptId,
            serviceAmount: 25.0,
            method: 'gift_card',
            products: [],
            notes: null,
            exchangeRate: 50.0,
            paymentsBreakdown: [
                ['method' => 'gift_card', 'currency' => 'USD', 'inputAmount' => 5.0, 'amount' => 5.0, 'gift_card_id' => $gc5->id],
                ['method' => 'gift_card', 'currency' => 'USD', 'inputAmount' => 20.0, 'amount' => 20.0, 'gift_card_id' => $gc20->id],
            ],
            tipAmount: 0.0,
            tipCurrency: 'USD',
            businessId: self::BIZ,
            createdBy: self::EMP,
            productsAmount: 0.0,
        );

        $tx = Transaction::findOrFail($txId);
        $this->assertEquals(25.0, (float) $tx->total_amount);

        $gc5->refresh();
        $gc20->refresh();
        $this->assertEquals(0.0, (float) $gc5->amount);
        $this->assertSame('redeemed', $gc5->status);
        $this->assertEquals(0.0, (float) $gc20->amount);
        $this->assertSame('redeemed', $gc20->status);

        $summary = app(DailyReportPosSummaryService::class)->summarize(
            businessId: self::BIZ,
            date: now('America/Caracas')->toDateString(),
            branchId: null,
        );
        $this->assertEquals(25.0, (float) ($summary['fields']['gift_card_usd'] ?? 0));
    }

    public function test_appointment_leaves_remaining_balance_on_second_gift_card(): void
    {
        $gc5 = $this->createGiftCard(5.0);
        $gc30 = $this->createGiftCard(30.0);
        $apptId = $this->createAppointment(25.0);

        app(PosService::class)->processSale(
            appointmentId: $apptId,
            serviceAmount: 25.0,
            method: 'gift_card',
            products: [],
            notes: null,
            exchangeRate: 50.0,
            paymentsBreakdown: [
                ['method' => 'gift_card', 'currency' => 'USD', 'inputAmount' => 5.0, 'amount' => 5.0, 'gift_card_id' => $gc5->id],
                ['method' => 'gift_card', 'currency' => 'USD', 'inputAmount' => 20.0, 'amount' => 20.0, 'gift_card_id' => $gc30->id],
            ],
            tipAmount: 0.0,
            tipCurrency: 'USD',
            businessId: self::BIZ,
            createdBy: self::EMP,
            productsAmount: 0.0,
        );

        $gc5->refresh();
        $gc30->refresh();
        $this->assertSame('redeemed', $gc5->status);
        $this->assertEquals(0.0, (float) $gc5->amount);
        $this->assertSame('active', $gc30->status);
        $this->assertEquals(10.0, (float) $gc30->amount);
    }

    public function test_mixed_payment_with_two_gift_cards_and_cash(): void
    {
        $gc5 = $this->createGiftCard(5.0);
        $gc10 = $this->createGiftCard(10.0);
        $apptId = $this->createAppointment(25.0);

        $txId = app(PosService::class)->processSale(
            appointmentId: $apptId,
            serviceAmount: 25.0,
            method: 'mixed',
            products: [],
            notes: null,
            exchangeRate: 50.0,
            paymentsBreakdown: [
                ['method' => 'gift_card', 'currency' => 'USD', 'inputAmount' => 5.0, 'amount' => 5.0, 'gift_card_id' => $gc5->id],
                ['method' => 'gift_card', 'currency' => 'USD', 'inputAmount' => 10.0, 'amount' => 10.0, 'gift_card_id' => $gc10->id],
                ['method' => 'cash', 'currency' => 'USD', 'inputAmount' => 10.0, 'amount' => 10.0],
            ],
            tipAmount: 0.0,
            tipCurrency: 'USD',
            businessId: self::BIZ,
            createdBy: self::EMP,
            productsAmount: 0.0,
        );

        $this->assertSame('mixed', Transaction::findOrFail($txId)->method);
        $this->assertSame('redeemed', $gc5->fresh()->status);
        $this->assertSame('redeemed', $gc10->fresh()->status);
    }

    public function test_multi_service_direct_sale_redeems_exact_cents_without_drift(): void
    {
        $gc5 = $this->createGiftCard(5.0);
        $gc20 = $this->createGiftCard(20.0);

        app(PosService::class)->processDirectServiceSale(
            serviceId: null,
            employeeId: null,
            assistantEmployeeId: null,
            clientId: self::CLIENT,
            serviceAmount: 25.0,
            method: 'gift_card',
            products: [],
            notes: null,
            exchangeRate: 50.0,
            paymentsBreakdown: [
                ['method' => 'gift_card', 'currency' => 'USD', 'inputAmount' => 5.0, 'amount' => 5.0, 'gift_card_id' => $gc5->id],
                ['method' => 'gift_card', 'currency' => 'USD', 'inputAmount' => 20.0, 'amount' => 20.0, 'gift_card_id' => $gc20->id],
            ],
            tipAmount: 0.0,
            businessId: self::BIZ,
            branchId: null,
            createdBy: self::EMP,
            productsAmount: 0.0,
            services: [
                ['service_id' => self::SERVICE, 'employee_id' => self::EMP, 'price' => 8.33],
                ['service_id' => self::SERVICE, 'employee_id' => self::EMP, 'price' => 8.33],
                ['service_id' => self::SERVICE, 'employee_id' => self::EMP, 'price' => 8.34],
            ],
            tipCurrency: 'USD',
        );

        $gc5->refresh();
        $gc20->refresh();
        $this->assertEquals(0.0, (float) $gc5->amount);
        $this->assertSame('redeemed', $gc5->status);
        $this->assertEquals(0.0, (float) $gc20->amount);
        $this->assertSame('redeemed', $gc20->status);
    }

    public function test_invalid_or_other_business_gift_card_id_never_drains_another_clients_card(): void
    {
        $innocentCard = $this->createGiftCard(50.0, self::BIZ);
        $otherBizCard = $this->createGiftCard(25.0, self::OTHER_BIZ);
        $apptId = $this->createAppointment(25.0);

        app(PosService::class)->processSale(
            appointmentId: $apptId,
            serviceAmount: 25.0,
            method: 'gift_card',
            products: [],
            notes: null,
            exchangeRate: 50.0,
            paymentsBreakdown: [
                ['method' => 'gift_card', 'currency' => 'USD', 'inputAmount' => 25.0, 'amount' => 25.0, 'gift_card_id' => $otherBizCard->id],
            ],
            tipAmount: 0.0,
            tipCurrency: 'USD',
            businessId: self::BIZ,
            createdBy: self::EMP,
            productsAmount: 0.0,
        );

        $innocentCard->refresh();
        $otherBizCard->refresh();
        $this->assertEquals(50.0, (float) $innocentCard->amount);
        $this->assertSame('active', $innocentCard->status);
        $this->assertEquals(25.0, (float) $otherBizCard->amount);
        $this->assertSame('active', $otherBizCard->status);
    }
}
