<?php

namespace App\Domain\Documents\Marangatu;

use App\Models\Company;
use App\Models\TaxDocument;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class Rg90Exporter
{
    /** @return Collection<int, list<string>> */
    public function rows(Company $company, string $from, string $to): Collection
    {
        $documents = TaxDocument::query()
            ->with('thirdParty')
            ->where('company_id', $company->id)
            ->where('status', 'confirmed')
            ->whereBetween('issued_on', [$from, $to])
            ->oldest('issued_on')
            ->oldest('id')
            ->get();

        if ($documents->count() > 5000) {
            throw ValidationException::withMessages(['period' => 'La especificación RG 90 admite un máximo de 5.000 filas por archivo.']);
        }

        return $documents->map(fn (TaxDocument $document): array => $this->documentRow($document));
    }

    public function filename(Company $company, string $from, string $identifier): string
    {
        $period = Carbon::parse($from)->format('mY');

        return $company->ruc.'_REG_'.$period.'_'.mb_strtoupper($identifier).'.csv';
    }

    /** @return list<string> */
    private function documentRow(TaxDocument $document): array
    {
        $recordCode = $document->book_type === 'sale' ? '1' : '2';
        $gross10 = bcadd($document->taxable_10_amount, $document->vat_10_amount, 0);
        $gross5 = bcadd($document->taxable_5_amount, $document->vat_5_amount, 0);

        $row = [
            $recordCode,
            $document->identification_type_code,
            (string) ($document->thirdParty->ruc ?? ''),
            $document->identification_type_code === '11' ? '' : $document->thirdParty->name,
            (string) $document->marangatu_document_code,
            $document->issued_on->format('d/m/Y'),
            (string) ($document->timbrado ?? '0'),
            $document->document_number,
            $gross10,
            $gross5,
            bcadd($document->exempt_amount, '0', 0),
            bcadd(bcadd($gross10, $gross5, 0), $document->exempt_amount, 0),
            $document->operation_condition,
            $document->currency_code === 'PYG' ? 'N' : 'S',
            $document->imputes_vat ? 'S' : 'N',
            $document->imputes_ire ? 'S' : 'N',
            $document->imputes_irp_rsp ? 'S' : 'N',
        ];

        if ($document->book_type === 'purchase') {
            $row[] = $document->not_imputed ? 'S' : 'N';
        }

        $row[] = (string) ($document->associated_document_number ?? '');
        $row[] = (string) ($document->associated_timbrado ?? '');

        return $row;
    }
}
