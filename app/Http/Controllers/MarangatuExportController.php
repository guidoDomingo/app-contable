<?php

namespace App\Http\Controllers;

use App\Domain\Documents\Marangatu\Rg90Exporter;
use App\Models\AuditEvent;
use App\Models\Company;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class MarangatuExportController extends Controller
{
    public function __invoke(Request $request, Rg90Exporter $exporter): BinaryFileResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $company = Company::query()->whereKey(session('active_company_id'))->whereHas('users', fn ($query) => $query->where('users.id', $user->id))->firstOrFail();
        abort_unless($user->hasFirmPermission($company->accounting_firm_id, 'reports.view'), 403);
        $data = $request->validate([
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
            'identifier' => ['nullable', 'string', 'regex:/^[A-Za-z0-9]{1,5}$/'],
        ]);
        $identifier = $data['identifier'] ?? 'C0001';
        $rows = $exporter->rows($company, $data['from'], $data['to']);
        $csvName = $exporter->filename($company, $data['from'], $identifier);
        $temporaryDirectory = storage_path('app/private/marangatu');
        if (! is_dir($temporaryDirectory)) {
            mkdir($temporaryDirectory, 0755, true);
        }
        $csvPath = $temporaryDirectory.DIRECTORY_SEPARATOR.$csvName;
        $handle = fopen($csvPath, 'wb');
        abort_if($handle === false, 500, 'No se pudo generar el archivo de exportación.');
        foreach ($rows as $row) {
            fputcsv($handle, $row, ',');
        }
        fclose($handle);

        $zipPath = $temporaryDirectory.DIRECTORY_SEPARATOR.pathinfo($csvName, PATHINFO_FILENAME).'.zip';
        $zip = new ZipArchive;
        abort_unless($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true, 500, 'No se pudo comprimir la exportación.');
        $zip->addFile($csvPath, $csvName);
        $zip->close();
        unlink($csvPath);
        AuditEvent::query()->create(['accounting_firm_id' => $company->accounting_firm_id, 'company_id' => $company->id, 'actor_user_id' => $user->id, 'event_type' => 'marangatu.rg90_exported', 'subject_type' => Company::class, 'subject_id' => $company->id, 'origin' => 'application', 'metadata' => ['from' => $data['from'], 'to' => $data['to'], 'rows' => $rows->count()], 'occurred_at' => now()]);

        return response()->download($zipPath, basename($zipPath), ['Content-Type' => 'application/zip'])->deleteFileAfterSend(true);
    }
}
