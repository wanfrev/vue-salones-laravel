<?php

namespace Tests\Feature;

use App\Services\ClientService;
use App\Support\PhoneNormalizer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ClientPhoneNormalizationTest extends TestCase
{
    private const BIZ = 'biz-1';

    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropAllTables();
        Schema::create('clients', function ($t) {
            $t->string('id')->primary();
            $t->string('business_id');
            $t->string('branch_id')->nullable();
            $t->string('full_name')->nullable();
            $t->string('phone')->nullable();
            $t->string('email')->nullable();
            $t->string('client_code')->nullable();
            $t->text('notes')->nullable();
            $t->date('birthday')->nullable();
            $t->text('metadata')->nullable();
            $t->string('middle_name')->nullable();
            $t->string('last_name')->nullable();
            $t->string('second_last_name')->nullable();
            $t->string('document_id')->nullable();
            $t->string('medical_insurance')->nullable();
            $t->string('emergency_phone')->nullable();
            $t->timestamps();
        });
        Schema::create('appointments', function ($t) {
            $t->string('id')->primary();
            $t->string('business_id');
            $t->string('client_id')->nullable();
            $t->timestamps();
        });
    }

    public function test_phone_normalizer_handles_venezuelan_and_international_numbers(): void
    {
        $this->assertSame('584121234567', PhoneNormalizer::canonical('04121234567'));
        $this->assertSame('584121234567', PhoneNormalizer::canonical('412-123-4567'));
        $this->assertSame('584121234567', PhoneNormalizer::canonical('+5804121234567'));
        $this->assertSame('+584121234567', PhoneNormalizer::toStorage('04121234567'));
        $this->assertSame('+13055551234', PhoneNormalizer::toStorage('+13055551234'));
    }

    public function test_updating_phone_to_add_plus58_merges_duplicate_client_and_preserves_appointments(): void
    {
        DB::table('clients')->insert([
            ['id' => 'c-with-58', 'business_id' => self::BIZ, 'full_name' => 'María Pérez', 'phone' => '+584121234567', 'email' => null],
            ['id' => 'c-no-58', 'business_id' => self::BIZ, 'full_name' => 'María Pérez', 'phone' => '04121234567', 'email' => 'maria@test.com'],
        ]);
        DB::table('appointments')->insert([
            'id' => 'a1', 'business_id' => self::BIZ, 'client_id' => 'c-no-58',
        ]);

        $saved = (new ClientService())->update('c-no-58', ['phone' => '+584121234567'], self::BIZ);

        $this->assertSame('c-with-58', $saved->id);
        $this->assertSame('+584121234567', $saved->phone);
        $this->assertSame('maria@test.com', $saved->email);
        $this->assertNull(DB::table('clients')->where('id', 'c-no-58')->first());
        $this->assertSame('c-with-58', DB::table('appointments')->where('id', 'a1')->value('client_id'));
    }

    public function test_updating_phone_to_another_clients_different_number_still_throws_422(): void
    {
        DB::table('clients')->insert([
            ['id' => 'c1', 'business_id' => self::BIZ, 'full_name' => 'Ana', 'phone' => '+584121111111'],
            ['id' => 'c2', 'business_id' => self::BIZ, 'full_name' => 'Berta', 'phone' => '+584142222222'],
        ]);

        $this->expectException(HttpException::class);
        (new ClientService())->update('c2', ['phone' => '+584121111111'], self::BIZ);
    }

    public function test_find_or_create_by_phone_reuses_existing_client_across_formats(): void
    {
        DB::table('clients')->insert([
            'id' => 'c1', 'business_id' => self::BIZ, 'full_name' => 'Ana', 'phone' => '+584121111111',
        ]);

        $found = (new ClientService())->findOrCreateByPhone(self::BIZ, '04121111111', ['full_name' => 'Ana']);

        $this->assertSame('c1', $found->id);
        $this->assertSame(1, DB::table('clients')->count());
    }
}
