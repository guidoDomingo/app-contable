<?php

namespace Tests\Feature;

use App\Models\BankTransaction;
use App\Models\Company;
use App\Models\InventorySnapshot;
use App\Models\JournalEntry;
use App\Models\Reconciliation;
use App\Models\TaxDocument;
use App\Models\TaxReturn;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_complete_demo_data_and_can_run_twice(): void
    {
        $this->seed(DemoSeeder::class);

        $countsAfterFirstRun = [
            'entries' => JournalEntry::query()->count(),
            'documents' => TaxDocument::query()->count(),
            'returns' => TaxReturn::query()->count(),
        ];

        $this->seed(DemoSeeder::class);

        $this->assertSame($countsAfterFirstRun, [
            'entries' => JournalEntry::query()->count(),
            'documents' => TaxDocument::query()->count(),
            'returns' => TaxReturn::query()->count(),
        ]);
        $this->assertDatabaseHas('users', ['email' => 'demo@contable.test']);
        $this->assertDatabaseHas('companies', ['legal_name' => 'Comercial Demo S.A.']);
        $this->assertSame(3, JournalEntry::query()->where('status', 'posted')->count());
        $this->assertSame(2, TaxDocument::query()->where('status', 'confirmed')->count());
        $this->assertTrue(InventorySnapshot::query()->where('status', 'approved')->exists());
        $this->assertTrue(BankTransaction::query()->where('status', 'matched')->exists());
        $this->assertTrue(Reconciliation::query()->where('status', 'approved')->exists());
        $this->assertTrue(TaxReturn::query()->where('status', 'draft_unverified')->exists());
        $this->assertTrue(User::query()->where('email', 'demo@contable.test')->exists());
        $this->assertTrue(Company::query()->where('ruc', '80000002')->exists());
    }
}
