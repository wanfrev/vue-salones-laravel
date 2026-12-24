<?php

namespace Tests\Feature;

use App\Services\ClientService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ClientQuickPosTest extends TestCase
{
    private const BIZ = 'biz-1';
    private const OTHER_BIZ = 'biz-2';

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
    }

    public function test_store_persists_full_name_document_id_normalized_phone_and_branch(): void
    {
        $client = (new ClientService())->store([
            'full_name' => 'María Pérez',
            'document_id' => 'V-25123456',
            'phone' => '04121234567',
            'branch_id' => 'branch-a',
        ], self::BIZ);

        $this->assertSame('María Pérez', $client->full_name);
        $this->assertSame('V-25123456', $client->document_id);
        $this->assertSame('+584121234567', $client->phone);
        $this->assertSame('branch-a', $client->branch_id);
        $this->assertSame(self::BIZ, $client->business_id);
    }

    public function test_search_matches_substrings_in_name_phone_and_document_id(): void
    {
        DB::table('clients')->insert([
            [
                'id' => 'c1',
                'business_id' => self::BIZ,
                'branch_id' => 'branch-a',
                'full_name' => 'María Pérez',
                'phone' => '+584121234567',
                'document_id' => 'V-25123456',
                'client_code' => 'C-01',
            ],
            [
                'id' => 'c2',
                'business_id' => self::BIZ,
                'branch_id' => null,
                'full_name' => 'Carlos Gómez',
                'phone' => '+584149998877',
                'document_id' => 'E-87654321',
                'client_code' => null,
            ],
        ]);

        $service = new ClientService();

        $byLastName = $service->search(self::BIZ, 'Pérez', 'branch-a');
        $this->assertCount(1, $byLastName);
        $this->assertSame('c1', $byLastName->first()->id);

        $byPhoneMiddle = $service->search(self::BIZ, '4121234', 'branch-a');
        $this->assertCount(1, $byPhoneMiddle);
        $this->assertSame('c1', $byPhoneMiddle->first()->id);

        $byDocNumber = $service->search(self::BIZ, '25123456', 'branch-a');
        $this->assertCount(1, $byDocNumber);
        $this->assertSame('c1', $byDocNumber->first()->id);
        $this->assertSame('V-25123456', $byDocNumber->first()->document_id);

        $globalMatches = $service->search(self::BIZ, 'Gómez', 'branch-a');
        $this->assertCount(1, $globalMatches);
        $this->assertSame('c2', $globalMatches->first()->id);
    }

    public function test_search_isolates_by_business_and_branch(): void
    {
        DB::table('clients')->insert([
            [
                'id' => 'c-branch-a',
                'business_id' => self::BIZ,
                'branch_id' => 'branch-a',
                'full_name' => 'Ana Branch A',
                'phone' => '+584120001111',
                'document_id' => 'V-11111111',
            ],
            [
                'id' => 'c-branch-b',
                'business_id' => self::BIZ,
                'branch_id' => 'branch-b',
                'full_name' => 'Ana Branch B',
                'phone' => '+584120002222',
                'document_id' => 'V-22222222',
            ],
            [
                'id' => 'c-other-biz',
                'business_id' => self::OTHER_BIZ,
                'branch_id' => 'branch-a',
                'full_name' => 'Ana Otro Negocio',
                'phone' => '+584120003333',
                'document_id' => 'V-33333333',
            ],
        ]);

        $results = (new ClientService())->search(self::BIZ, 'Ana', 'branch-a');
        $this->assertCount(1, $results);
        $this->assertSame('c-branch-a', $results->first()->id);
    }
}
