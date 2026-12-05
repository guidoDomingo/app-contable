<?php

namespace App\Livewire\Tax;

use App\Domain\Tax\TaxDraftCalculator;
use App\Models\Company;
use App\Models\TaxAdjustment;
use App\Models\TaxFormVersion;
use App\Models\TaxReturn;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Index extends Component
{
    public string $formCode = '120';

    public string $periodStart = '';

    public string $periodEnd = '';

    public string $adjustmentLabel = '';

    public string $adjustmentOperation = 'addition';

    public string $adjustmentAmount = '0';

    public string $adjustmentReason = '';

    public string $adjustmentLegalReference = '';

    public function mount(): void
    {
        $this->periodStart = now()->startOfMonth()->toDateString();
        $this->periodEnd = now()->endOfMonth()->toDateString();
    }

    public function generate(TaxDraftCalculator $calculator): void
    {
        [$user, $company] = $this->context('tax.manage');
        $data = $this->validate(['formCode' => ['required', Rule::in(['120', '500', '501'])], 'periodStart' => ['required', 'date'], 'periodEnd' => ['required', 'date', 'after_or_equal:periodStart']]);
        DB::transaction(function () use ($user, $company, $data, $calculator): void {
            $versions = [
                '120' => ['4', 'IVA General', 'https://www.dnit.gov.py/documents/44828/89027/Formulario%2BN%C2%B0%2B120%2BIVA%2BVersi%C3%B3n%2B4.pdf/ced4ba56-a201-5126-29ea-c233d01ed6a4?t=1680627132264'],
                '500' => ['3', 'IRE General', 'https://www.dnit.gov.py/documents/47797/47809/Instructivo%2BFormulario%2BN%C2%B0%2B500%2BIRE%2BGENERAL%2BVersi%C3%B3n%2B3%2B%282%29.pdf/49806a1b-eee5-89e8-cd56-9068d106911c?t=1681324724141'],
                '501' => ['2', 'IRE SIMPLE', 'https://www.dnit.gov.py/documents/47797/47809/Formulario%2BN%C2%B0%2B501%2BIRE%2BSIMPLE%2BVersi%C3%B3n%2B2.pdf/440c2072-7979-8a0d-d561-276b32b87cfd?t=1680733529014'],
            ];
            [$version, $name, $source] = $versions[$data['formCode']];
            $formVersion = TaxFormVersion::query()->updateOrCreate(
                ['form_code' => $data['formCode'], 'version' => $version],
                ['name' => $name, 'effective_from' => '2022-01-01', 'legal_source' => $source, 'field_definitions' => ['calculation' => 'internal_semantic_draft', 'official_mapping_pending_review' => true], 'is_verified' => false],
            );
            $return = TaxReturn::query()->updateOrCreate(
                ['company_id' => $company->id, 'tax_form_version_id' => $formVersion->id, 'period_start' => $data['periodStart'], 'period_end' => $data['periodEnd']],
                ['accounting_firm_id' => $company->accounting_firm_id, 'status' => 'draft_unverified', 'generated_by' => $user->id, 'generated_at' => now(), 'calculation_trace' => ['warning' => 'Borrador interno; requiere revisión profesional antes de presentar.']],
            );
            $return->values()->delete();
            foreach ($calculator->calculate($data['formCode'], $company, $data['periodStart'], $data['periodEnd']) as $code => [$label, $amount]) {
                $return->values()->create(['field_code' => $code, 'label' => $label, 'amount' => $amount, 'source_type' => 'calculated', 'trace' => ['from' => $data['periodStart'], 'to' => $data['periodEnd'], 'official_box' => str_starts_with($code, 'box_') ? mb_substr($code, 4) : null, 'legal_source' => $source]]);
            }
        });
        session()->flash('message', 'Borrador regenerado con trazabilidad.');
    }

    public function saveAdjustment(): void
    {
        [$user, $company] = $this->context('tax.manage');
        $data = $this->validate([
            'formCode' => ['required', Rule::in(['120', '500', '501'])],
            'periodStart' => ['required', 'date'],
            'periodEnd' => ['required', 'date', 'after_or_equal:periodStart'],
            'adjustmentLabel' => ['required', 'string', 'max:255'],
            'adjustmentOperation' => ['required', Rule::in(['addition', 'deduction'])],
            'adjustmentAmount' => ['required', 'numeric', 'gt:0'],
            'adjustmentReason' => ['required', 'string', 'min:5', 'max:1000'],
            'adjustmentLegalReference' => ['nullable', 'string', 'max:255'],
        ]);
        TaxAdjustment::query()->create([
            'accounting_firm_id' => $company->accounting_firm_id,
            'company_id' => $company->id,
            'form_code' => $data['formCode'],
            'period_start' => $data['periodStart'],
            'period_end' => $data['periodEnd'],
            'field_code' => 'manual_'.str()->lower(str()->random(10)),
            'label' => $data['adjustmentLabel'],
            'operation' => $data['adjustmentOperation'],
            'amount' => $data['adjustmentAmount'],
            'reason' => $data['adjustmentReason'],
            'legal_reference' => $data['adjustmentLegalReference'] ?: null,
            'created_by' => $user->id,
        ]);
        $this->reset(['adjustmentLabel', 'adjustmentAmount', 'adjustmentReason', 'adjustmentLegalReference']);
        session()->flash('message', 'Ajuste documentado. Regenere el borrador para incorporarlo.');
    }

    public function deleteAdjustment(int $adjustmentId): void
    {
        [, $company] = $this->context('tax.manage');
        TaxAdjustment::query()->where('company_id', $company->id)->findOrFail($adjustmentId)->delete();
        session()->flash('message', 'Ajuste eliminado. Regenere el borrador.');
    }

    public function render(): mixed
    {
        [, $company] = $this->context('reports.view');
        $returns = TaxReturn::query()->with(['formVersion', 'values'])->where('company_id', $company->id)->latest('generated_at')->get();
        $adjustments = TaxAdjustment::query()->where('company_id', $company->id)->latest()->get();

        return view('livewire.tax.index', compact('company', 'returns', 'adjustments'));
    }

    /** @return array{User, Company} */
    private function context(string $permission): array
    {
        /** @var User $user */
        $user = Auth::user();
        $company = Company::query()->whereKey(session('active_company_id'))->whereHas('users', fn ($query) => $query->where('users.id', $user->id))->whereHas('firm.memberships', fn ($query) => $query->where('user_id', $user->id)->where('status', 'active'))->firstOrFail();
        abort_unless($user->hasFirmPermission($company->accounting_firm_id, $permission), 403);

        return [$user, $company];
    }
}
