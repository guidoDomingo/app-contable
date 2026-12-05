<?php

use App\Http\Controllers\MarangatuExportController;
use App\Http\Controllers\ReportExportController;
use App\Livewire\Accounting\Accounts as AccountingAccounts;
use App\Livewire\Accounting\JournalEntries;
use App\Livewire\Accounting\Reports as AccountingReports;
use App\Livewire\Accounting\Setup as AccountingSetup;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Banking\Index as BankingIndex;
use App\Livewire\Companies\Index as CompaniesIndex;
use App\Livewire\Dashboard;
use App\Livewire\Documents\Index as DocumentsIndex;
use App\Livewire\Imports\Index as ImportsIndex;
use App\Livewire\Inventory\Index as InventoryIndex;
use App\Livewire\Members\Index as MembersIndex;
use App\Livewire\Tax\Index as TaxIndex;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function (): void {
    Route::get('/iniciar-sesion', Login::class)->name('login');
    Route::get('/registrarse', Register::class)->name('register');
});

Route::get('/dashboard', Dashboard::class)->middleware('auth')->name('dashboard');
Route::get('/empresas', CompaniesIndex::class)->middleware('auth')->name('companies.index');
Route::get('/miembros', MembersIndex::class)->middleware('auth')->name('members.index');
Route::middleware(['auth', 'active.company'])->group(function (): void {
    Route::get('/contabilidad/configuracion', AccountingSetup::class)->name('accounting.setup');
    Route::get('/contabilidad/plan-de-cuentas', AccountingAccounts::class)->name('accounting.accounts');
    Route::get('/contabilidad/asientos', JournalEntries::class)->name('accounting.entries');
    Route::get('/contabilidad/reportes', AccountingReports::class)->name('accounting.reports');
    Route::get('/documentos', DocumentsIndex::class)->name('documents.index');
    Route::get('/inventario', InventoryIndex::class)->name('inventory.index');
    Route::get('/bancos', BankingIndex::class)->name('banking.index');
    Route::get('/tributacion', TaxIndex::class)->name('tax.index');
    Route::get('/importaciones', ImportsIndex::class)->name('imports.index');
    Route::get('/reportes/exportar/{report}', ReportExportController::class)->name('reports.export');
    Route::get('/tributacion/marangatu/rg90', MarangatuExportController::class)->name('tax.marangatu.export');
});
