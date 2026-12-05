<?php

namespace App\Models;

use Database\Factories\CompanyAccountingSettingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompanyAccountingSetting extends Model
{
    /** @use HasFactory<CompanyAccountingSettingFactory> */
    use HasFactory;

    protected $fillable = ['accounting_firm_id', 'company_id', 'purchase_expense_account_id', 'purchase_vat_account_id', 'purchase_payable_account_id', 'sale_receivable_account_id', 'sale_revenue_account_id', 'sale_vat_account_id'];
}
